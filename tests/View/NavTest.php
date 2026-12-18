<?php

declare(strict_types=1);

namespace PrismCms\Tests\View;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Models\Page;
use PrismCms\Tests\TestCase;

#[CoversNothing]
class NavTest extends TestCase
{
    private Page $services;

    protected function setUp(): void
    {
        parent::setUp();

        $this->services = Page::factory()->create(['title' => 'Services', 'slug' => 'services', 'show_in_nav' => true]);
        Page::factory()->create(['title' => 'Audits', 'slug' => 'audits', 'parent_id' => $this->services->id, 'sort_order' => 2]);
        Page::factory()->create(['title' => 'Validation', 'slug' => 'validation', 'parent_id' => $this->services->id, 'sort_order' => 1]);
        Page::factory()->draft()->create(['title' => 'Unfinished', 'slug' => 'unfinished', 'parent_id' => $this->services->id]);
    }

    #[Test]
    public function a_nav_page_with_published_children_lists_them_in_a_dropdown_in_order(): void
    {
        $this->blade('<x-prism::nav :page="$page" />', ['page' => $this->services])
            ->assertSeeInOrder(['class="has-dropdown', 'Services', 'nav-subtoggle', 'class="nav-dropdown"', 'Validation', 'Audits'], escape: false);
    }

    #[Test]
    public function an_unpublished_child_is_not_listed(): void
    {
        $this->blade('<x-prism::nav :page="$page" />', ['page' => $this->services])->assertDontSee('Unfinished');
    }

    #[Test]
    public function a_child_page_marks_its_section_as_current(): void
    {
        $audits = Page::query()->where('slug', 'audits')->firstOrFail();

        $this->blade('<x-prism::nav :page="$page" />', ['page' => $audits])
            ->assertSee('class="has-dropdown is-current-section"', escape: false);
    }

    #[Test]
    public function a_nav_page_without_children_is_a_plain_link(): void
    {
        $about = Page::factory()->create(['title' => 'About', 'slug' => 'about', 'show_in_nav' => true]);

        $this->blade('<x-prism::nav :page="$page" />', ['page' => $about])
            ->assertSeeInOrder(['<li><a href="'.$about->url().'"', 'aria-current="page"', '>About</a></li>'], escape: false);
    }

    #[Test]
    public function the_phone_menu_button_is_a_hamburger_that_turns_into_a_cross(): void
    {
        $this->blade('<x-prism::nav :page="$page" />', ['page' => $this->services])
            ->assertSeeInOrder(['class="nav-toggle"', '<span class="visually-hidden">Menu</span>', 'nav-toggle-open', 'nav-toggle-close'], escape: false);
    }
}
