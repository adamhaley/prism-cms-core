<?php

declare(strict_types=1);

namespace PrismCms\Tests\Snapshot;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Console\ExportContentCommand;
use PrismCms\Models\Page;
use PrismCms\Snapshot\ContentSnapshot;
use PrismCms\Snapshot\ContentSnapshotSeeder;
use PrismCms\Snapshot\ContentTables;
use PrismCms\Tests\TestCase;

#[CoversClass(ExportContentCommand::class)]
#[CoversClass(ContentSnapshotSeeder::class)]
#[CoversClass(ContentTables::class)]
#[CoversClass(ContentSnapshot::class)]
class ContentSnapshotTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->base = sys_get_temp_dir().'/prism-snapshot-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);

        parent::tearDown();
    }

    #[Test]
    public function a_snapshot_restores_pages_with_their_ids_and_parents_into_an_empty_database(): void
    {
        $services = Page::factory()->create(['title' => 'Services', 'slug' => 'services']);
        Page::factory()->create(['title' => 'Audits', 'slug' => 'audits', 'parent_id' => $services->id]);

        $this->exportThenEmptyPages();
        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertSame('Services', Page::query()->where('slug', 'audits')->firstOrFail()->parent?->title);
    }

    #[Test]
    public function the_snapshot_leaves_out_unpublished_pages(): void
    {
        Page::factory()->draft()->create(['slug' => 'secret']);

        $this->exportThenEmptyPages();
        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertFalse(Page::query()->where('slug', 'secret')->exists());
    }

    #[Test]
    public function a_private_repository_can_keep_drafts_in_the_snapshot(): void
    {
        config(['prism.snapshot.drafts' => true]);
        Page::factory()->draft()->create(['slug' => 'secret']);

        $this->exportThenEmptyPages();
        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertTrue(Page::query()->where('slug', 'secret')->exists());
    }

    #[Test]
    public function a_preview_can_carry_its_drafts_across_a_rebuild(): void
    {
        Page::factory()->draft()->create(['slug' => 'secret']);

        $this->artisan('prism:content-export', ['--path' => $this->base, '--drafts' => true])->assertSuccessful();
        Schema::withoutForeignKeyConstraints(fn () => Page::query()->delete());
        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertTrue(Page::query()->where('slug', 'secret')->exists());
    }

    #[Test]
    public function files_a_page_uses_travel_with_the_snapshot(): void
    {
        Storage::disk('public')->put('pages/hero.jpg', 'hero');
        Storage::disk('public')->put('pages/chart.png', 'chart');
        Page::factory()->create(['hero_image' => 'pages/hero.jpg', 'body' => '![Chart](/storage/pages/chart.png)']);

        $this->exportThenEmptyPages();
        Storage::fake('public');
        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertSame(['pages/chart.png', 'pages/hero.jpg'], Storage::disk('public')->allFiles('pages'));
    }

    #[Test]
    public function seeding_never_overwrites_a_table_that_has_content(): void
    {
        Page::factory()->create(['title' => 'From the snapshot']);
        $this->exportThenEmptyPages();
        Page::factory()->create(['title' => 'Edited in the admin']);

        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertSame(['Edited in the admin'], Page::query()->pluck('title')->all());
    }

    #[Test]
    public function an_absolute_snapshot_path_is_used_as_given(): void
    {
        config(['prism.snapshot.path' => $this->base]);

        $this->assertSame($this->base, ContentSnapshot::path());
    }

    #[Test]
    public function private_tables_can_never_be_registered(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ContentTables::class)->register('users');
    }

    private function exportThenEmptyPages(): void
    {
        $this->artisan('prism:content-export', ['--path' => $this->base])->assertSuccessful();

        Schema::withoutForeignKeyConstraints(fn () => Page::query()->delete());
    }
}
