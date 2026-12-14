<?php

declare(strict_types=1);

namespace PrismCms\Snapshot;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the content snapshot written by `prism:content-export`, rows with their original
 * ids. Each table is filled only while it is empty, so seeding again never overwrites content
 * edited in the admin. The snapshot's files are copied to the public disk where missing.
 * Call it first in the site's DatabaseSeeder, so the starter seeders only fill what the
 * snapshot lacks.
 */
class ContentSnapshotSeeder extends Seeder
{
    public function run(?string $base = null): void
    {
        $base = rtrim($base ?? ContentSnapshot::path(), '/');
        $file = "{$base}/".ContentSnapshot::File;

        if (! File::exists($file)) {
            return;
        }

        /** @var array<string, mixed> $snapshot */
        $snapshot = json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
        unset($snapshot['exported_at']);

        Schema::withoutForeignKeyConstraints(function () use ($snapshot): void {
            foreach ($snapshot as $table => $rows) {
                if (! is_array($rows) || $rows === [] || ! Schema::hasTable($table) || DB::table($table)->exists()) {
                    continue;
                }

                foreach (array_chunk($rows, 100) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });

        $disk = Storage::disk('public');

        foreach (File::allFiles($base) as $asset) {
            $path = $asset->getRelativePathname();

            if ($path !== ContentSnapshot::File && ! $disk->exists($path)) {
                $disk->put($path, $asset->getContents());
            }
        }
    }
}
