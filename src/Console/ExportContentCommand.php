<?php

declare(strict_types=1);

namespace PrismCms\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PrismCms\Snapshot\ContentSnapshot;
use PrismCms\Snapshot\ContentTables;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Exports the site's content (the tables in ContentTables) to a JSON snapshot, and copies the
 * public-disk files its rows use next to it at the same paths, removing files no longer used.
 * ContentSnapshotSeeder imports it into an empty database. Run on demand, usually on the
 * server through `.scripts/pull-content.sh`; the snapshot is never edited by hand.
 */
#[AsCommand(name: 'prism:content-export')]
class ExportContentCommand extends Command
{
    protected $signature = 'prism:content-export
        {--path= : Write here instead of the configured snapshot folder}
        {--drafts : Keep unpublished rows too (a preview carrying its owner\'s work across a rebuild)}';

    protected $description = "Export the site's content to a snapshot that seeds fresh databases";

    /** A file path inside a value: `pages/hero.jpg`, `/storage/blog/chart.png`. */
    private const string FilePattern = '#[\w\-]+(?:/[\w.\-]+)+\.[A-Za-z0-9]{2,5}#';

    public function handle(ContentTables $tables): int
    {
        $base = rtrim((string) ($this->option('path') ?: ContentSnapshot::path()), '/');
        $disk = Storage::disk('public');
        $snapshot = [];
        $files = [];

        foreach ($tables->all() as $table => $scope) {
            if (! Schema::hasTable($table)) {
                $this->components->warn("Skipping {$table}: no such table.");

                continue;
            }

            $query = DB::table($table)->orderBy('id');

            if ($scope !== null && ! $this->option('drafts') && ! ContentTables::includesDrafts()) {
                $scope($query);
            }

            $snapshot[$table] = $query->get()->map(fn (object $row): array => (array) $row)->all();

            foreach ($snapshot[$table] as $row) {
                foreach ($row as $value) {
                    foreach ($this->filesIn($value, $disk) as $file) {
                        $files[$file] = true;
                    }
                }
            }
        }

        $snapshot['exported_at'] = now()->toIso8601String();

        File::ensureDirectoryExists($base);

        foreach (array_keys($files) as $file) {
            File::ensureDirectoryExists(dirname("{$base}/{$file}"));
            File::put("{$base}/{$file}", (string) $disk->get($file));
        }

        $removed = $this->removeUnusedFiles($base, $files);

        File::put("{$base}/".ContentSnapshot::File, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        $this->components->info(sprintf('Exported %d tables and %d files to %s (%d unused files removed).', count($snapshot) - 1, count($files), $base, $removed));

        return self::SUCCESS;
    }

    /**
     * The public-disk files a value uses: the whole value (an image field) or paths inside it
     * (an image in a body), with or without the `/storage/` prefix.
     *
     * @return list<string>
     */
    private function filesIn(mixed $value, Filesystem $disk): array
    {
        if (! is_string($value) || ! preg_match_all(self::FilePattern, $value, $matches)) {
            return [];
        }

        $candidates = array_map(fn (string $path): string => preg_replace('#^storage/#', '', $path) ?? $path, $matches[0]);

        return array_values(array_filter(
            array_unique($candidates),
            fn (string $path): bool => ! str_contains($path, '..') && $disk->exists($path),
        ));
    }

    /** @param array<string, true> $used */
    private function removeUnusedFiles(string $base, array $used): int
    {
        $removed = 0;

        foreach (File::directories($base) as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (! isset($used[basename($directory).'/'.$file->getRelativePathname()])) {
                    File::delete($file->getPathname());
                    $removed++;
                }
            }

            if (File::allFiles($directory) === []) {
                File::deleteDirectory($directory);
            }
        }

        return $removed;
    }
}
