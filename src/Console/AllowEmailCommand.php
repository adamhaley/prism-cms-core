<?php

declare(strict_types=1);

namespace PrismCms\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Adds an email to the admin allow-list, or changes its entry, from the command line. This is how
 * a deployed site gets its first admin: it has no password sign-in, and Google admits only
 * allow-listed emails, so nobody can add the first entry from the admin itself.
 *
 * A new entry is an Editor unless `--admin` is given; `--admin` also promotes an existing entry,
 * and an existing entry otherwise keeps its role. `--off` turns the entry off (its role is kept);
 * without it the entry is turned on.
 */
#[AsCommand(name: 'prism:allow')]
class AllowEmailCommand extends Command
{
    protected $signature = 'prism:allow
        {email : The email to allow, as it appears on the Google account}
        {--admin : Make it an Admin (new entries are Editors otherwise)}
        {--off : Turn the entry off instead of on}';

    protected $description = 'Add an email to the admin allow-list, or turn its entry on or off';

    public function handle(): int
    {
        $email = AuthorizedEmail::normalize((string) $this->argument('email'));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->components->error("Not an email address: {$email}");

            return self::FAILURE;
        }

        $entry = AuthorizedEmail::query()->firstOrNew(['email' => $email]);

        if ($this->option('admin')) {
            $entry->role = UserRole::Admin;
        } elseif (! $entry->exists) {
            $entry->role = UserRole::Editor;
        }

        $entry->is_active = ! $this->option('off');
        $isNew = ! $entry->exists;
        $entry->save();

        $this->components->info(sprintf(
            '%s %s: %s, %s.',
            $isNew ? 'Added' : 'Updated',
            $email,
            $entry->role->getLabel(),
            $entry->is_active ? 'on' : 'off',
        ));

        return self::SUCCESS;
    }
}
