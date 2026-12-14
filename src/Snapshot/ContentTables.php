<?php

declare(strict_types=1);

namespace PrismCms\Snapshot;

use Closure;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;

/**
 * The tables whose rows are the site's content, in the order a snapshot exports and imports
 * them (a table after the tables its foreign keys point to). Core registers its own; modules
 * register theirs in a service provider's boot(), with a scope when only some rows are
 * public:
 *
 *     app(ContentTables::class)->register('blog_posts', fn (Builder $query) => $query->whereNotNull('published_at'));
 *
 * A site lists its own tables in `prism.snapshot.tables`. Users, sessions, queues and other
 * private or transient tables can never be registered.
 */
class ContentTables
{
    /** Tables that hold accounts, personal data or machinery, never content. */
    private const array Never = [
        'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'migrations', 'personal_access_tokens', 'notifications', 'leads',
    ];

    /** @var array<string, ?Closure(Builder): mixed> */
    private array $tables = [];

    /** @param ?Closure(Builder): mixed $scope narrows the exported rows, e.g. to published ones */
    public function register(string $table, ?Closure $scope = null): static
    {
        if (in_array($table, self::Never, true)) {
            throw new InvalidArgumentException("The {$table} table is not content and can't be in a content snapshot.");
        }

        $this->tables[$table] = $scope;

        return $this;
    }

    /**
     * The registered tables, then the site's own from config, each with its scope.
     *
     * @return array<string, ?Closure(Builder): mixed>
     */
    public function all(): array
    {
        $tables = $this->tables;

        foreach ((array) config('prism.snapshot.tables', []) as $table) {
            if (! array_key_exists($table, $tables)) {
                $this->register($table);
                $tables[$table] = null;
            }
        }

        return $tables;
    }

    /** Whether unpublished rows (drafts) go into the snapshot: only for a private repository. */
    public static function includesDrafts(): bool
    {
        return (bool) config('prism.snapshot.drafts', false);
    }
}
