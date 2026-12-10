<?php

declare(strict_types=1);

namespace PrismCms\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use PrismCms\Contracts\PageTemplate;
use PrismCms\Models\Page;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Sets up Prism CMS in a Laravel app: publishes the config, the site's page templates and a plain
 * working front end, registers the admin panel, migrates and creates the home page. Safe to run
 * again: files that already exist are left alone unless --force is given.
 */
#[AsCommand(name: 'prism:install')]
class InstallCommand extends Command
{
    protected $signature = 'prism:install {--force : Overwrite files that already exist}';

    protected $description = 'Install Prism CMS: config, page templates, front end, admin panel and home page';

    private const string FilamentUpgradeScript = '@php artisan filament:upgrade';

    private const string PanelProvider = 'App\\Providers\\Filament\\AdminPanelProvider';

    /** Laravel's default welcome route, which would shadow the home page. */
    private const string WelcomeRoutePattern = "/^Route::(get\\('\\/', function \\(\\) \\{\\s*return view\\('welcome'\\);\\s*\\}\\)|view\\('\\/', 'welcome'\\));\\n\\n?/m";

    public function handle(Filesystem $files): int
    {
        $this->publish($files, __DIR__.'/../../config/prism.php', config_path('prism.php'));

        $stubs = realpath(__DIR__.'/../../stubs');
        foreach ($files->allFiles($stubs, hidden: true) as $stub) {
            /** @var SplFileInfo $stub */
            $this->publish($files, $stub->getPathname(), base_path($stub->getRelativePathname()));
        }

        $this->registerPanelProvider();
        $this->removeWelcomeRoute($files);
        $this->keepFilamentAssetsCurrent($files);
        $this->callSilently('filament:assets');

        $this->call('migrate', ['--force' => true]);

        if (! $files->exists(public_path('storage'))) {
            $this->callSilently('storage:link');
        }

        $this->createHomePage();

        $this->components->info('Prism CMS is installed. Sign in at /admin to edit pages and site settings.');
        $this->components->warn('Outside local, Filament admits only users whose model implements FilamentUser.');

        return self::SUCCESS;
    }

    private function publish(Filesystem $files, string $from, string $to): void
    {
        $relative = str_replace(base_path().'/', '', $to);

        if ($files->exists($to) && ! $this->option('force')) {
            $this->components->twoColumnDetail($relative, '<fg=gray>kept</>');

            return;
        }

        $files->ensureDirectoryExists(dirname($to));
        $files->copy($from, $to);
        $this->components->twoColumnDetail($relative, '<fg=green>written</>');
    }

    private function registerPanelProvider(): void
    {
        $path = $this->laravel->getBootstrapProvidersPath();

        if (! file_exists($path) || in_array(self::PanelProvider, require $path, true)) {
            return;
        }

        ServiceProvider::addProviderToBootstrapFile(self::PanelProvider, $path);
        $this->components->twoColumnDetail('bootstrap/providers.php', '<fg=green>admin panel registered</>');
    }

    private function removeWelcomeRoute(Filesystem $files): void
    {
        $routes = base_path('routes/web.php');

        if (! $files->exists($routes)) {
            return;
        }

        $contents = $files->get($routes);
        $updated = preg_replace(self::WelcomeRoutePattern, '', $contents);

        if ($updated !== $contents) {
            $files->put($routes, $updated);
            $this->components->twoColumnDetail('routes/web.php', '<fg=green>welcome route removed</>');
        }
    }

    /** Runs Filament's upgrade after each `composer update`, so its published assets match the code. */
    private function keepFilamentAssetsCurrent(Filesystem $files): void
    {
        $path = base_path('composer.json');

        if (! $files->exists($path)) {
            return;
        }

        $composer = json_decode($files->get($path), true, flags: JSON_THROW_ON_ERROR);
        $scripts = $composer['scripts']['post-autoload-dump'] ?? [];

        if (in_array(self::FilamentUpgradeScript, $scripts, true)) {
            return;
        }

        $composer['scripts']['post-autoload-dump'] = [...$scripts, self::FilamentUpgradeScript];
        $files->put($path, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);
        $this->components->twoColumnDetail('composer.json', '<fg=green>filament:upgrade added</>');
    }

    private function createHomePage(): void
    {
        /** @var class-string<PageTemplate> $templates */
        $templates = config('prism.page_template');
        /** @var class-string<Page> $pageModel */
        $pageModel = config('prism.models.page');

        $home = collect($templates::cases())->first(fn (PageTemplate $template): bool => $template->isHome());

        if ($home === null || $pageModel::query()->where('template', $home->value)->exists()) {
            return;
        }

        $pageModel::query()->create([
            'title' => 'Home',
            'template' => $home,
            'hero_heading' => config('app.name'),
            'is_published' => true,
        ]);
        $this->components->twoColumnDetail('Home page', '<fg=green>created</>');
    }
}
