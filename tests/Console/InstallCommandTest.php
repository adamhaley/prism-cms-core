<?php

declare(strict_types=1);

namespace PrismCms\Tests\Console;

use Generator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Console\InstallCommand;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Models\Page;
use PrismCms\Models\SiteSetting;
use PrismCms\Tests\Fixtures\PageTemplate;
use PrismCms\Tests\TestCase;
use PrismCms\Theme\TokenContract;

#[CoversClass(InstallCommand::class)]
class InstallCommandTest extends TestCase
{
    private string $site;

    private const string WelcomeRoutes = <<<'PHP'
        <?php

        use Illuminate\Support\Facades\Route;

        Route::get('/', function () {
            return view('welcome');
        });

        Route::get('/health', fn () => 'ok');

        PHP;

    protected function setUp(): void
    {
        parent::setUp();

        // A throwaway app folder, so the command writes its files somewhere disposable.
        $this->site = sys_get_temp_dir().'/prism-install-'.bin2hex(random_bytes(4));
        $files = new Filesystem;
        $files->ensureDirectoryExists($this->site.'/bootstrap');
        $files->ensureDirectoryExists($this->site.'/routes');
        $files->put($this->site.'/bootstrap/providers.php', "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");
        $files->put($this->site.'/routes/web.php', self::WelcomeRoutes);
        $files->put($this->site.'/composer.json', '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');

        $this->app->setBasePath($this->site);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->site);

        parent::tearDown();
    }

    #[Test]
    public function it_publishes_the_config_templates_front_end_and_admin_panel(): void
    {
        $this->artisan('prism:install')->assertSuccessful();

        $published = array_filter([
            'config/prism.php',
            'app/Enums/PageTemplate.php',
            'app/Enums/Concerns/TranslatesLabels.php',
            'app/Providers/Filament/AdminPanelProvider.php',
            'lang/en/enums.php',
            'public/css/site.css',
            'resources/views/components/layouts/site.blade.php',
            'resources/views/pages/home.blade.php',
            'resources/views/pages/standard.blade.php',
            'resources/views/pages/service.blade.php',
            'resources/views/pages/contact.blade.php',
            'resources/views/pages/faq.blade.php',
        ], fn (string $path): bool => ! file_exists($this->site.'/'.$path));

        $this->assertSame([], array_values($published), 'Missing: '.implode(', ', $published));
    }

    #[Test]
    public function it_publishes_the_content_pull_script_executable(): void
    {
        $this->artisan('prism:install')->assertSuccessful();

        $this->assertTrue(is_executable($this->site.'/.scripts/pull-content.sh'));
    }

    #[Test]
    public function it_keeps_files_the_site_has_changed(): void
    {
        $this->artisan('prism:install');
        file_put_contents($this->site.'/public/css/site.css', 'body { color: tomato; }');

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertSame('body { color: tomato; }', file_get_contents($this->site.'/public/css/site.css'));
    }

    #[Test]
    public function it_overwrites_changed_files_when_forced(): void
    {
        $this->artisan('prism:install');
        file_put_contents($this->site.'/public/css/site.css', 'body { color: tomato; }');

        $this->artisan('prism:install', ['--force' => true])->assertSuccessful();

        $this->assertStringContainsString('--accent', file_get_contents($this->site.'/public/css/site.css'));
    }

    #[Test]
    public function it_registers_the_admin_panel_once(): void
    {
        $this->artisan('prism:install');
        $this->artisan('prism:install');

        $this->assertSame(1, substr_count(file_get_contents($this->site.'/bootstrap/providers.php'), 'AdminPanelProvider::class'));
    }

    #[Test]
    public function it_removes_only_the_default_welcome_route(): void
    {
        $this->artisan('prism:install');

        $this->assertSame(
            "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/health', fn () => 'ok');\n",
            file_get_contents($this->site.'/routes/web.php'),
        );
    }

    #[Test]
    public function it_adds_filament_upgrade_to_composer_scripts_once(): void
    {
        $this->artisan('prism:install');
        $this->artisan('prism:install');

        $this->assertSame(
            ['@php artisan filament:upgrade'],
            json_decode(file_get_contents($this->site.'/composer.json'), true)['scripts']['post-autoload-dump'],
        );
    }

    #[Test]
    public function it_ignores_filament_assets_once(): void
    {
        file_put_contents($this->site.'/.gitignore', "/vendor\n");

        $this->artisan('prism:install');
        $this->artisan('prism:install');

        $this->assertSame(
            "/vendor\n/public/css/filament\n/public/fonts/filament\n/public/js/filament\n",
            file_get_contents($this->site.'/.gitignore'),
        );
    }

    #[Test]
    public function it_publishes_a_stylesheet_defining_every_contract_token(): void
    {
        $this->artisan('prism:install');
        $css = file_get_contents($this->site.'/public/css/site.css');

        $undefined = array_filter(array_keys(TokenContract::Tokens), fn (string $token): bool => ! str_contains($css, $token.':'));

        $this->assertSame([], array_values($undefined));
    }

    #[Test]
    public function it_enables_its_boost_guidelines_on_boost_sites(): void
    {
        file_put_contents($this->site.'/boost.json', '{"packages": ["filament/filament"]}');

        $this->artisan('prism:install');
        $this->artisan('prism:install');

        $this->assertSame(
            ['filament/filament', 'adamhaley/prism-cms-core'],
            json_decode(file_get_contents($this->site.'/boost.json'), true)['packages'],
        );
    }

    #[Test]
    public function it_refreshes_boost_on_composer_update(): void
    {
        file_put_contents($this->site.'/boost.json', '{}');

        $this->artisan('prism:install');

        $this->assertSame(
            ['@php artisan boost:update --ansi'],
            json_decode(file_get_contents($this->site.'/composer.json'), true)['scripts']['post-update-cmd'],
        );
    }

    #[Test]
    public function it_leaves_sites_without_boost_alone(): void
    {
        $this->artisan('prism:install');

        $this->assertArrayNotHasKey('post-update-cmd', json_decode(file_get_contents($this->site.'/composer.json'), true)['scripts']);
    }

    #[Test]
    public function it_starts_a_fresh_install_behind_the_gate_with_its_own_preview_token(): void
    {
        file_put_contents($this->site.'/.env', "APP_NAME=Site\n");

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertMatchesRegularExpression('/PRISM_LAUNCH_MODE=gate\nPRISM_PREVIEW_TOKEN=\w{40}\n/', (string) file_get_contents($this->site.'/.env'));
    }

    #[Test]
    public function it_leaves_a_launch_mode_the_site_already_set(): void
    {
        file_put_contents($this->site.'/.env', "PRISM_LAUNCH_MODE=live\nPRISM_ADMIN_EMAIL=owner@example.com\n");

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertSame("PRISM_LAUNCH_MODE=live\nPRISM_ADMIN_EMAIL=owner@example.com\n", file_get_contents($this->site.'/.env'));
    }

    #[Test]
    public function it_removes_only_laravels_default_robots_txt(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->site.'/public');
        file_put_contents($this->site.'/public/robots.txt', "User-agent: *\nDisallow:\n");

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertFileDoesNotExist($this->site.'/public/robots.txt');
    }

    #[Test]
    public function it_creates_one_published_home_page(): void
    {
        $this->artisan('prism:install');
        $this->artisan('prism:install');

        $this->assertSame(1, Page::query()->where('template', PageTemplate::Home)->where('is_published', true)->count());
    }

    #[Test]
    public function it_renders_the_home_page_with_the_published_layout(): void
    {
        $this->artisan('prism:install');
        $this->useSiteViews();
        Page::factory()->create(['title' => 'About us', 'slug' => 'about', 'show_in_nav' => true]);
        $settings = SiteSetting::current();
        $settings->update(['contact_email' => 'hello@example.test']);
        $settings->socialLinks()->create(['platform' => SocialPlatform::GitHub, 'url' => 'https://github.com/example', 'sort_order' => 1]);

        $this->get('/')->assertOk()->assertSeeInOrder(['css/site.css', 'About us', 'hello@example.test', 'GitHub']);
    }

    #[Test]
    public function it_renders_every_published_page_view(): void
    {
        $this->artisan('prism:install');
        $this->useSiteViews();
        Page::factory()->create(['template' => PageTemplate::Contact, 'slug' => 'contact']);
        $page = Page::factory()->create([
            'title' => 'Websites',
            'slug' => 'websites',
            'body' => "## How long does it take?\n\nAbout a month.",
            'bullets' => ['Fast'],
            'buttons' => [['label' => 'Talk to us', 'url' => '/contact/', 'style' => 'primary']],
            'cta_heading' => 'Ready?',
        ]);

        $rendered = collect(['home', 'standard', 'service', 'contact', 'faq'])
            ->map(fn (string $view): string => view('pages.'.$view, ['page' => $page])->render());

        $this->assertTrue($rendered->every(fn (string $html): bool => str_contains($html, 'How long does it take?')));
    }

    private const string StockUser = <<<'PHP'
        <?php

        namespace App\Models;

        use Illuminate\Foundation\Auth\User as Authenticatable;

        class User extends Authenticatable
        {
            use Notifiable;
        }

        PHP;

    private const string StockSeeder = <<<'PHP'
        <?php

        class DatabaseSeeder extends Seeder
        {
            public function run(): void
            {
                User::factory()->create();
            }
        }

        PHP;

    #[Test]
    public function it_admits_the_stock_user_model_by_the_allow_list(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->site.'/app/Models');
        file_put_contents($this->site.'/app/Models/User.php', self::StockUser);

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertStringContainsString(
            "class User extends Authenticatable implements FilamentUser, HasAdminRole\n{\n    use AuthorizedByAllowList;",
            file_get_contents($this->site.'/app/Models/User.php'),
        );
    }

    #[Test]
    public function it_adds_the_break_glass_admin_to_the_database_seeder(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->site.'/database/seeders');
        file_put_contents($this->site.'/database/seeders/DatabaseSeeder.php', self::StockSeeder);

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertStringContainsString(
            "    {\n        \$this->call(\\PrismCms\\Auth\\BreakGlassAdminSeeder::class);\n        User::factory()",
            file_get_contents($this->site.'/database/seeders/DatabaseSeeder.php'),
        );
    }

    #[Test]
    public function it_writes_the_break_glass_admin_to_the_env_file(): void
    {
        file_put_contents($this->site.'/.env', "APP_NAME=Site\n");

        $this->artisan('prism:install', ['--admin-email' => 'owner@example.com'])->assertSuccessful();

        $this->assertStringContainsString("PRISM_ADMIN_EMAIL=owner@example.com\nPRISM_ADMIN_PASSWORD=password\n", file_get_contents($this->site.'/.env'));
    }

    #[Test]
    public function it_seeds_the_break_glass_admin_locally(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->artisan('prism:install', ['--admin-email' => 'owner@example.com'])->assertSuccessful();

        $this->assertTrue(Auth::validate(['email' => 'owner@example.com', 'password' => 'password']));
    }

    private function useSiteViews(): void
    {
        $this->app['view']->getFinder()->setPaths([$this->site.'/resources/views']);
    }

    public static function prismConstraintProvider(): Generator
    {
        yield 'a caret from composer require' => ['adamhaley/prism-cms-core', '^0.14.0', '>=0.14 <1.0'];
        yield 'a short caret' => ['adamhaley/prism-cms-blog', '^0.5', '>=0.5 <1.0'];
        yield 'a range the site already set' => ['adamhaley/prism-cms-core', '>=0.11 <1.0', '>=0.11 <1.0'];
        yield 'a caret past 1.0' => ['adamhaley/prism-cms-core', '^1.2', '^1.2'];
        yield 'another vendor\'s package' => ['laravel/framework', '^0.14.0', '^0.14.0'];
    }

    #[Test]
    #[DataProvider('prismConstraintProvider')]
    public function it_lets_prism_packages_follow_every_release_before_1_0(string $package, string $constraint, string $expected): void
    {
        file_put_contents($this->site.'/composer.json', json_encode(['require' => [$package => $constraint]]));

        $this->artisan('prism:install')->assertSuccessful();

        $this->assertSame($expected, json_decode(file_get_contents($this->site.'/composer.json'), true)['require'][$package]);
    }
}
