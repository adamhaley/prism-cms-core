# Prism CMS core

The shared core of Prism CMS for Laravel 13 and Filament 5 sites: a page tree with catch-all
routing, self-describing page templates, a Markdown body with site-defined `[[tokens]]`, and a
Filament page editor.

Sites keep their own templates, views, CSS and content. Optional modules (chatbot, leads, and
others) are separate packages.

## Install

### A new site

```bash
laravel new my-site && cd my-site
composer require adamhaley/prism-cms-core
php artisan prism:install --admin-email=you@example.com
```

`prism:install` gives a working site and admin in one step:

- publishes `config/prism.php`, the site's page templates (`App\Enums\PageTemplate`: Home,
  Standard, Service, Contact and FAQ, labelled in `lang/en/enums.php`) and an admin panel
  provider with the plugin registered;
- publishes a plain front end: a layout with navigation from the page tree and a footer from
  Site settings, a view per template, and one CSS file (`public/css/site.css`) driven by custom
  properties, with no build step. These are the site's to restyle;
- removes Laravel's default welcome route, publishes Filament's assets (adds `filament:upgrade`
  to Composer's `post-autoload-dump` and the asset folders to `.gitignore`), links storage,
  migrates and creates a published home page.
- widens `composer require`'s `^0.x` constraint on each Prism package to every release before
  1.0 (`>=0.14 <1.0`), so a plain `composer update` picks up new Prism releases;
- on a site with Laravel Boost (`boost.json`), lists this package there and adds
  `boost:update` to Composer's `post-update-cmd`, so coding agents get Prism's guidelines;
- admits users by the allow-list: gives Laravel's stock `App\Models\User` the
  `AuthorizedByAllowList` trait ([Roles](#roles); a changed model is left for you), and sets
  up the [break-glass admin](#break-glass-admin), signed in at `/admin` with
  `--admin-email` and the password `password`.

It's safe to run again: files that already exist are kept. `--force` overwrites them.

Deployed sites sign in with Google: see [Signing in](#signing-in).

### An existing site

```bash
composer require adamhaley/prism-cms-core
php artisan migrate
```

The `pages` migration skips a `pages` table that already exists, so a site with its own table
keeps it unchanged.

Add the plugin to your Filament panel:

```php
use PrismCms\Filament\PrismCmsPlugin;

$panel->plugin(PrismCmsPlugin::make());
```

### Navigation

The site's layout renders the main navigation with `<x-prism::nav :page="$page" />`: the
published top-level pages marked "show in navigation", in order. A page with published
children becomes a dropdown: its link, a button that opens the list (also on hover where the
device has hover), Escape and moving focus away close it, and the phone menu lists the
children under their parent. The component carries its own script, including the phone
menu's button: a hamburger whose bars turn into a cross while the menu is open.

Style it in the site's stylesheet: `.site-nav`, `.nav-toggle` (its icons `.nav-toggle-icon`,
`.nav-toggle-open` and `.nav-toggle-close`), `.has-dropdown`, `.is-current-section`,
`.nav-subtoggle`, `.nav-dropdown`, `.nav-caret`, and on the header `.js-nav` (the script is
running) and `.nav-open` (the phone menu is open). The hamburger's own look and its bars-to-cross
turn are defaults with zero specificity, so any rule in the site's stylesheet overrides them.
The menu button's visibility decides when the phone menu applies, so the breakpoint lives in
the stylesheet. The stub `site.css` has a working set. Publish the views to change the markup.

### Back to top

`<x-prism::back-to-top />`, placed once at the end of the layout's body (the stub layout has
it), gives a back-to-top arrow in `--accent` that fades in once the page has scrolled past
`threshold` pixels (default 200) and scrolls smoothly back up (instantly with reduced motion).
It sits in the bottom right corner; `position="left"` moves it to the bottom left. Style it
through `.back-to-top-link`, its `.in` and `.visible` states and `data-position`; its defaults
have zero specificity.

### Edit screens

A site's own Filament resources extend `PrismCms\Filament\Pages\EditRecord` for their edit
page, as the package's do, so every admin screen puts Delete with Save and Cancel at the foot
of the form rather than in the header:

```php
use PrismCms\Filament\Pages\EditRecord;

class EditTalk extends EditRecord
{
    protected static string $resource = TalkResource::class;
}
```

A site that needs something else overrides the usual methods: `getDeleteFormAction()` to
change Delete (or hide it with `->hidden()`), `getFormActions()` for the whole row, and
`getHeaderActions()` to add header buttons.

## Coding agents

The package ships Laravel Boost guidelines (`resources/boost/guidelines/core.md`): how a Prism
site is laid out (templates, views, the stylesheet and token contract, CMS content, the admin).
Boost adds them to a site's `CLAUDE.md` and `AGENTS.md` when the package is listed in
`boost.json`, which `prism:install` does. Keep a site's own `CLAUDE.md` to what only that site
knows. Boost loads skills only from packages a site requires directly, so require
`filament/filament` in the site too (its admin panel provider uses it) and list it in
`boost.json` to get Filament's skill.

## Theme tokens

Every Prism site's stylesheet defines the same CSS custom properties, by role
(`PrismCms\Theme\TokenContract`). The published views use only these, so a design that defines
them all styles every template, and a design pass works in the same vocabulary as the site.
Sites may add their own tokens beside them. `prism:install` publishes `public/css/site.css` with
plain defaults for each.

| Token | Role |
|---|---|
| `--ground-deepest` | deepest ground: footer |
| `--ground-deep` | deep ground: header |
| `--ground` | page ground |
| `--ground-raised` | raised panels and cards |
| `--ground-light` | contrasting light sections |
| `--text` | body text on the grounds |
| `--text-dim` | secondary text on the grounds |
| `--ink` | text on the light ground |
| `--ink-soft` | secondary text on the light ground |
| `--accent` | buttons and emphasis |
| `--accent-deep` | non-text accents: markers, rules, glows |
| `--accent-ink` | text on accent buttons |
| `--highlight` | headings, links and focus rings |
| `--rule` | hairlines and borders |
| `--logo-color` | the logo or site name |
| `--logo-height` | the logo in the header |
| `--font-display` | headings |
| `--font-body` | body text |
| `--tracking-display` | heading letter spacing |
| `--step--1` | small print, labels and buttons |
| `--step-0` | body text size |
| `--step-1` | lead text and h3 |
| `--step-2` | h2 in content |
| `--step-3` | section headings |
| `--step-4` | hero heading |
| `--space-xs` | spacing, extra small |
| `--space-s` | spacing, small |
| `--space-m` | spacing, medium |
| `--space-l` | spacing, large |
| `--space-xl` | spacing between sections |
| `--gutter` | page side margin |
| `--max` | content width |

The layout prints `<x-prism::theme />` after the stylesheet: the tokens chosen in the admin, or
nothing, so the stylesheet's own values stand until the owner changes one.

## Theme panel

A site that declares a theme (`prism.theme` in `config/prism.php`) gets a **Theme** section in
Site settings, where the owner can fine-tune the design without fighting later design passes:

- **The design stays in code.** The site's config lists the tunable tokens (colours, fonts from
  a list, lengths with limits), the design's value of each (as in `public/css/site.css`), named
  presets and the text pairs that must stay readable. A preset may also set tokens that aren't
  tunable, such as shades the design works out.
- **The database keeps only the owner's choices:** the preset by name and single-token
  overrides, each with the design value it replaced. Changing a default or a preset in code
  reaches the live site on deploy; a field whose design value has changed since the owner set
  it is flagged, with **Reset to design**.
- **Locked by default.** Unlock, change, save; it locks again. A live preview of the home page
  shows unsaved changes.
- **Contrast guard:** saving is refused, with the pair named, when a listed pair falls below
  4.5:1 (pairs that aren't plain hex colours can't be measured and are skipped).

Without a theme, Site settings offers only the accent colour, as before. With one, an accent
chosen earlier counts as an `--accent` override until the panel is saved. For the panel to
reach every component, derive shades from the tunable tokens in the stylesheet (with
`color-mix()`, say) rather than hard-coding them.

**Upgrading an existing install:** run `php artisan migrate`, then in the layout replace the
`<style>:root { --accent: … }</style>` line with `<x-prism::theme />`. The old line keeps
working, but it always prints an accent, so the stylesheet's own `--accent` never shows.

## Templates

Each page has a template. The site defines its templates as a backed enum implementing
`PrismCms\Contracts\PageTemplate`, and names it in `config/prism.php`
(`php artisan vendor:publish --tag=prism-config`):

```php
use PrismCms\Contracts\PageTemplate as PageTemplateContract;
use PrismCms\Enums\PageSection;
use PrismCms\Templates\DescribesPageTemplate;

enum PageTemplate: string implements PageTemplateContract
{
    use DescribesPageTemplate; // view `pages.{value}`, `home` is the home page, no extras

    case Home = 'home';
    case Standard = 'standard';

    public function getLabel(): string { /* ... */ }

    /** Which core form sections the page editor shows. */
    public function sections(): array
    {
        return match ($this) {
            self::Home => [PageSection::Hero],
            self::Standard => [PageSection::Hero, PageSection::HeroImage, PageSection::Content, PageSection::CallToAction],
        };
    }

    /** Only admins may apply, re-template or delete system templates. */
    public function isSystem(): bool
    {
        return $this === self::Home;
    }
}
```

Override `fields()` to add site form fields shown only for that template, and
`data(Page $page, Request $request)` to pass extra data to its view. Adding a template never
changes the package.

## Extending the Page model

Extend `PrismCms\Models\Page` to add the site's own columns (with the site's own migrations) and
relations, and set `prism.models.page` to your class. If you override `casts()`, merge
`parent::casts()`.

## Body tokens

A line holding only `[[name]]` or `[[name:argument]]` places whatever the site registered for
that token. Register renderers in a service provider:

```php
use PrismCms\Body\TokenRegistry;

app(TokenRegistry::class)->register('packages', fn (Page $page, ?string $argument) => view('partials.packages', ['page' => $page]));
```

`$page->bodyHtml()` renders the whole body (Markdown with raw HTML escaped, tokens replaced;
unknown tokens render nothing). Templates that lay segments out themselves use
`$page->bodySegments()`.

## Site settings

**Settings → Site settings** in the admin holds the contact email, phone, address, an ordered list
of social profiles, and the accent colour or, for a site with a theme, the theme panel. Read
them with `SiteSetting::current()`, and `accentColor()` for the accent in use (the owner's,
else the theme's design value, else `prism.accent_color` or `PRISM_ACCENT_COLOR` in `.env`).
The admin panel uses the accent colour too.

Sites add their own settings by extending `PrismCms\Models\SiteSetting` and setting
`prism.models.site_setting`.

### Icons

`<x-prism::icon name="linkedin" />` prints an inline icon for each social platform (named by its
`PrismCms\Enums\SocialPlatform` value: `<x-prism::icon :name="$link->platform->value" />`) and
for `email`, `phone` and `address`. Icons take the text colour and are hidden from screen
readers, so give the link around one a label (`aria-label`) when it has no text. Extra
attributes, such as a class, go on the `<svg>`; size them in the site's CSS (`.icon`). The
published layout uses them in the footer.

## Roles

**Settings → Admin access** is the allow-list: the emails that may sign in to the admin, each
an **Admin** or an **Editor** (`PrismCms\Enums\UserRole`). Editors edit content; admins also
manage site settings, system pages and the allow-list. Admins can't change or remove their own
entry, so a site always keeps one. To use it, give your user model the trait:

```php
use Filament\Models\Contracts\FilamentUser;
use PrismCms\Auth\AuthorizedByAllowList;
use PrismCms\Contracts\HasAdminRole;

class User extends Authenticatable implements FilamentUser, HasAdminRole
{
    use AuthorizedByAllowList;
}
```

Access is read from the allow-list on every request, so turning an entry off, deleting it or
changing its role applies at the user's next click. An existing `authorized_emails` table is
kept; one without roles gets the column, and its entries become admins.

### First admin on a deployed site

A deployed site has no password sign-in, and Google admits only allow-listed emails, so the first
entry can't be added from the admin. Add it on the server:

```bash
php artisan prism:allow you@example.com --admin
```

`prism:allow {email}` adds an email or turns its entry back on. A new entry is an Editor unless
`--admin` is given; `--admin` also promotes an existing entry, and otherwise an entry keeps its
role. `--off` turns an entry off. Then sign in with Google and manage the rest from
**Settings → Admin access**.

A user model without `HasAdminRole` is treated as an admin everywhere, as on a site without
roles; outside local, Filament still admits only a model that implements `FilamentUser`.

## Signing in

Prism's sign-in page (installed by `PrismCmsPlugin`) offers **Continue with Google**. A Google
account gets in when its verified email is active on the allow-list ([Roles](#roles)); its user
is created on the first sign-in. Add the client to `config/services.php`:

```php
'google' => [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
],
```

and register `https://your-host/prism/auth/google/callback` (each host the site answers on) as
an authorised redirect URI in Google Cloud. Without a client the button is hidden.

Email and password sign-in is a break-glass for local development and agent previews
(`APP_ENV` `local` or `preview`, where Google isn't registered). Everywhere else the form is
gone and a password sign-in is refused, so a deployed site never accepts one.

### Break-glass admin

`PrismCms\Auth\BreakGlassAdminSeeder` seeds one Admin with a password from `.env`:

```dotenv
PRISM_ADMIN_EMAIL=you@example.com
PRISM_ADMIN_PASSWORD=password
```

It puts the email on the allow-list as an Admin and sets the user's password, again on each
run. It runs only where passwords are accepted (`local`, `preview`) and does nothing anywhere
else, even with the variables set, so a weak local password is never exposed. `prism:install`
adds it to the site's `DatabaseSeeder`; on an existing site, call it there yourself. Agent
previews pass their own generated password as `PRISM_ADMIN_PASSWORD`.

## Routes

The package registers `/` (`page.home`) and a fallback route (`page.show`) that resolves every
other URL to a page by its path. Drafts are visible only to signed-in users. Set
`prism.routes` to `false` to register `PrismCms\Http\Controllers\PageController` yourself.

## Launch mode

`PRISM_LAUNCH_MODE` in `.env` sets who sees the public site, per environment:

| Mode | Visitors see | Search engines |
|---|---|---|
| `gate` | a coming-soon page (503, `Retry-After`) | `X-Robots-Tag: noindex`, `robots.txt` disallows all |
| `noindex` | the site | `X-Robots-Tag: noindex`, `robots.txt` disallows all |
| `live` | the site | open `robots.txt` naming `/sitemap.xml` |

The default is `live`, so an existing install is unchanged; `prism:install` starts a fresh one
at `gate`. An unknown value gates the site.

Behind the gate, signed-in users, the admin panel and Livewire still get through. Anyone else
opens `/prism/preview/{PRISM_PREVIEW_TOKEN}` once, which sets a cookie for that browser.
Changing the token revokes every earlier preview link.

The coming-soon page uses the site's stylesheet, theme, name (`APP_NAME`) and contact email.
Publish it to change it: `php artisan vendor:publish --tag=prism-views`.

`/robots.txt` and `/sitemap.xml` follow the mode. Delete `public/robots.txt` (Laravel's
default), which the web server would serve first; `prism:install` removes the default one.
The sitemap lists published pages; modules and sites add their own URLs:

```php
app(\PrismCms\Launch\Sitemap::class)->register(fn () => [
    ['url' => '/insights/first-post', 'lastmod' => now()],
]);
```

## Content snapshot

The content edited in the admin lives in the database, so a fresh database (a new developer, a
preview, a test of the seeders) would otherwise start from the starter content. A snapshot keeps
the real content in the repository:

```bash
php artisan prism:content-export      # writes database/seeders/content/
```

It writes `snapshot.json` (the content tables' rows) and copies the public-disk files those rows
use (image fields, and `/storage/…` images in bodies) next to it at the same paths. Commit the
folder. Call the seeder first in `DatabaseSeeder`, so the starter seeders only fill what the
snapshot lacks:

```php
$this->call(\PrismCms\Snapshot\ContentSnapshotSeeder::class);
```

It inserts rows with their original ids, and only into empty tables: seeding again never
overwrites content edited in the admin.

**Which tables.** Core exports `pages` (published ones), `site_settings` and `social_links`;
modules register theirs (the blog's published posts, for example). Add the site's own in
`prism.snapshot.tables`, after the tables they point to. Users, sessions, queues and leads can
never be exported. Unpublished rows stay out unless `prism.snapshot.drafts` is true, which is
only for a private repository, or the export runs with `--drafts` (an agent preview carrying
its owner's work across a rebuild, never committed).

**Pulling from production.** `prism:install` adds `.scripts/pull-content.sh`, which runs the
export where the content is edited (the production server, or an agent preview before launch)
and copies the result into the repository. Set its source in `.scripts/pull-content.env`; the
script's header lists the settings. Then review the change and commit it.

A module registers its tables in its service provider's `boot()`, with a scope for its public
rows:

```php
app(\PrismCms\Snapshot\ContentTables::class)
    ->register('blog_posts', fn ($query) => $query->whereNotNull('published_at'));
```

## Development

Tests run against MySQL (database `prism_cms_core_test`, user `root`, no password):

```bash
composer test
```

Releases are cut by semantic-release from Conventional Commit titles on `main`. Versions come
from git tags; `composer.json` has no `version` field.

## License

MIT. The icons in `resources/icons` are [Font Awesome Free](https://fontawesome.com/license/free)
(CC BY 4.0); each file keeps its credit.
