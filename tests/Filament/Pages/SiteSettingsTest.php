<?php

declare(strict_types=1);

namespace PrismCms\Tests\Filament\Pages;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Filament\Pages\SiteSettings;
use PrismCms\Models\SiteSetting;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(SiteSettings::class)]
class SiteSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x']));
    }

    #[Test]
    public function it_saves_contact_details(): void
    {
        Livewire::test(SiteSettings::class)
            ->fillForm(['contact_email' => 'hello@example.com', 'address' => '1 Main St'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('site_settings', ['contact_email' => 'hello@example.com', 'address' => '1 Main St']);
    }

    #[Test]
    public function it_saves_social_links_in_order(): void
    {
        Livewire::test(SiteSettings::class)
            ->fillForm(['socialLinks' => [
                ['platform' => SocialPlatform::LinkedIn->value, 'url' => 'https://linkedin.com/in/a'],
                ['platform' => SocialPlatform::GitHub->value, 'url' => 'https://github.com/a'],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            ['linkedin' => 1, 'github' => 2],
            SiteSetting::current()->socialLinks->mapWithKeys(fn ($link): array => [$link->platform->value => $link->sort_order])->all(),
        );
    }

    #[Test]
    public function it_rejects_an_accent_color_that_is_not_plain_hex(): void
    {
        Livewire::test(SiteSettings::class)
            ->fillForm(['accent_color' => 'red;}body{display:none'])
            ->call('save')
            ->assertHasFormErrors(['accent_color']);
    }
}
