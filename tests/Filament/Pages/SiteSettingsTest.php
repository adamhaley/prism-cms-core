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

    private function useTheme(): void
    {
        config(['prism.theme' => [
            'tokens' => ['--accent' => ['label' => 'Accent', 'type' => 'color'], '--ground' => ['label' => 'Ground', 'type' => 'color']],
            'defaults' => ['--accent' => '#f0904a', '--ground' => '#3d1512'],
            'presets' => ['Blue' => ['--accent' => '#b3bddd']],
            'contrast' => [['--accent', '--ground', 'Accent on ground']],
        ]]);
    }

    #[Test]
    public function the_theme_panel_shows_only_for_a_site_with_a_theme(): void
    {
        Livewire::test(SiteSettings::class)->assertDontSee('Unlock to change')->assertSee('Accent colour');

        $this->useTheme();

        Livewire::test(SiteSettings::class)
            ->assertSee(['Unlock to change', 'Save theme', 'Reset all to design', 'Preview of the home page'])
            ->assertDontSee('Accent colour');
    }

    #[Test]
    public function a_locked_theme_is_left_as_it_was(): void
    {
        $this->useTheme();
        SiteSetting::current()->update(['theme_overrides' => ['--accent' => ['value' => '#ffffff', 'base' => '#f0904a']]]);

        Livewire::test(SiteSettings::class)
            ->fillForm(['contact_email' => 'hello@example.com'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('#ffffff', SiteSetting::current()->theme_overrides['--accent']['value']);
    }

    #[Test]
    public function an_unlocked_theme_saves_the_preset_and_overrides_with_their_design_value(): void
    {
        $this->useTheme();
        SiteSetting::current()->update(['accent_color' => '#ff0000']);

        Livewire::test(SiteSettings::class)
            ->fillForm(['theme_unlocked' => true, 'theme_preset' => 'Blue', 'theme' => ['accent' => null, 'ground' => '#000000']])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::current();
        $this->assertSame('Blue', $settings->theme_preset);
        $this->assertEquals(['--ground' => ['value' => '#000000', 'base' => '#3d1512']], $settings->theme_overrides);
        $this->assertNull($settings->accent_color);
    }

    #[Test]
    public function it_refuses_a_theme_with_unreadable_text(): void
    {
        $this->useTheme();

        Livewire::test(SiteSettings::class)
            ->fillForm(['theme_unlocked' => true, 'theme' => ['accent' => '#3a1411']])
            ->call('save')
            ->assertNotified('Some text would be hard to read');

        $this->assertNull(SiteSetting::current()->theme_overrides);
    }

    #[Test]
    public function locking_without_saving_puts_the_saved_theme_back(): void
    {
        $this->useTheme();
        SiteSetting::current()->update(['theme_overrides' => ['--ground' => ['value' => '#000000', 'base' => '#3d1512']]]);

        Livewire::test(SiteSettings::class)
            ->set('data.theme_unlocked', true)
            ->set('data.theme.ground', '#222222')
            ->set('data.theme_preset', 'Blue')
            ->set('data.theme_unlocked', false)
            ->assertSet('data.theme', ['ground' => '#000000'])
            ->assertSet('data.theme_preset', null)
            ->assertNotified('Unsaved theme changes discarded');
    }

    #[Test]
    public function saving_locks_the_theme_again(): void
    {
        $this->useTheme();

        Livewire::test(SiteSettings::class)
            ->set('data.theme_unlocked', true)
            ->set('data.theme.ground', '#000000')
            ->call('save')
            ->assertSet('data.theme_unlocked', false);

        $this->assertSame('#000000', SiteSetting::current()->theme_overrides['--ground']['value']);
    }

    #[Test]
    public function reset_all_clears_the_preset_and_overrides(): void
    {
        $this->useTheme();
        SiteSetting::current()->update(['theme_preset' => 'Blue', 'theme_overrides' => ['--ground' => ['value' => '#000000', 'base' => '#3d1512']]]);

        Livewire::test(SiteSettings::class)
            ->fillForm(['theme_unlocked' => true])
            ->call('resetTheme')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::current();
        $this->assertNull($settings->theme_preset);
        $this->assertNull($settings->theme_overrides);
    }

    #[Test]
    public function it_keeps_editors_out(): void
    {
        $editor = User::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'x']);
        $editor->admin = false;

        $this->actingAs($editor)->get(SiteSettings::getUrl())->assertForbidden();
    }
}
