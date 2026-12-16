<?php

declare(strict_types=1);

namespace PrismCms\Tests\Filament\Resources\Pages;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Filament\Pages\EditRecord;
use PrismCms\Filament\Resources\Pages\PageResource;
use PrismCms\Filament\Resources\Pages\Pages\CreatePage;
use PrismCms\Filament\Resources\Pages\Pages\EditPage;
use PrismCms\Filament\Resources\Pages\Pages\ListPages;
use PrismCms\Models\Page;
use PrismCms\Tests\Fixtures\PageTemplate;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(PageResource::class)]
#[CoversClass(EditRecord::class)]
#[CoversClass(ListPages::class)]
class PageResourceTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x']);
        $this->actingAs($this->user);
    }

    #[Test]
    public function it_lists_pages(): void
    {
        $pages = Page::factory()->count(2)->create();

        Livewire::test(ListPages::class)->assertCanSeeTableRecords($pages);
    }

    #[Test]
    public function it_lists_top_level_pages_in_their_nav_order_by_default(): void
    {
        $second = Page::factory()->create(['slug' => 'about', 'sort_order' => 2]);
        $first = Page::factory()->create(['slug' => 'services', 'sort_order' => 1]);
        $child = Page::factory()->create(['slug' => 'audits', 'parent_id' => $first->id]);

        Livewire::test(ListPages::class)
            ->assertCanSeeTableRecords([$first, $second], inOrder: true)
            ->assertCanNotSeeTableRecords([$child]);
    }

    #[Test]
    public function it_lists_every_page_by_path_on_the_all_pages_tab(): void
    {
        $services = Page::factory()->create(['slug' => 'services', 'sort_order' => 1]);
        $audits = Page::factory()->create(['slug' => 'audits', 'parent_id' => $services->id]);
        $about = Page::factory()->create(['slug' => 'about', 'sort_order' => 2]);

        Livewire::test(ListPages::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$about, $services, $audits], inOrder: true);
    }

    #[Test]
    public function it_reorders_top_level_pages(): void
    {
        $about = Page::factory()->create(['slug' => 'about', 'sort_order' => 1]);
        $services = Page::factory()->create(['slug' => 'services', 'sort_order' => 2]);

        Livewire::test(ListPages::class)->call('reorderTable', [(string) $services->id, (string) $about->id]);

        $this->assertSame(['services', 'about'], Page::query()->orderBy('sort_order')->pluck('slug')->all());
    }

    #[Test]
    public function it_does_not_reorder_pages_on_the_all_pages_tab(): void
    {
        $about = Page::factory()->create(['slug' => 'about', 'sort_order' => 1]);
        $services = Page::factory()->create(['slug' => 'services', 'sort_order' => 2]);

        Livewire::test(ListPages::class)
            ->set('activeTab', 'all')
            ->call('reorderTable', [(string) $services->id, (string) $about->id]);

        $this->assertSame(['about', 'services'], Page::query()->orderBy('sort_order')->pluck('slug')->all());
    }

    #[Test]
    public function it_creates_a_page(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'About us', 'template' => PageTemplate::Standard->value])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', ['path' => 'about-us', 'template' => 'standard']);
    }

    #[Test]
    public function a_page_stored_under_the_home_page_saves_as_top_level(): void
    {
        $home = Page::factory()->home()->create();
        $page = Page::factory()->create(['parent_id' => $home->id, 'slug' => 'audits', 'template' => PageTemplate::Standard]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormSet(['parent_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', ['id' => $page->id, 'parent_id' => null, 'path' => 'audits']);
    }

    #[Test]
    public function the_delete_button_is_not_in_the_header(): void
    {
        $page = Page::factory()->create();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->assertActionDoesNotExist('delete');
    }

    #[Test]
    public function the_delete_button_with_the_form_buttons_deletes_the_page(): void
    {
        $page = Page::factory()->create();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->callAction(TestAction::make('delete')->schemaComponent('form-actions', schema: 'content'));

        $this->assertModelMissing($page);
    }

    #[Test]
    public function it_hides_sections_the_template_does_not_use(): void
    {
        $page = Page::factory()->create(['template' => PageTemplate::Contact]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldHidden('bullets');
    }

    #[Test]
    public function it_shows_a_templates_own_fields_for_that_template(): void
    {
        $page = Page::factory()->create(['template' => PageTemplate::Contact, 'slug' => 'contact']);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldVisible('contact_note');
    }

    #[Test]
    public function it_hides_a_templates_own_fields_for_other_templates(): void
    {
        $page = Page::factory()->create();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldHidden('contact_note');
    }

    #[Test]
    public function it_offers_editors_no_system_templates(): void
    {
        $this->user->admin = false;

        Livewire::test(CreatePage::class)
            ->assertFormFieldExists('template', fn ($field): bool => array_keys($field->getOptions()) === ['service', 'standard']);
    }
}
