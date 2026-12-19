## Prism CMS

This site is built on Prism CMS (`adamhaley/prism-cms-core`): Laravel and Filament, with pages,
templates and site settings edited in the admin at `/admin`.

- **Templates:** `app/Enums/PageTemplate.php` lists them (labels in `lang/en/enums.php`). Each
  template has one view in `resources/views/pages/`, built from the partials in
  `resources/views/pages/partials/`. The shared layout is
  `resources/views/components/layouts/site.blade.php` (nav, footer, site settings).
- **Styles:** one plain stylesheet, `public/css/site.css`, with no build step. It defines every
  token in Prism's token contract (`PrismCms\Theme\TokenContract`, and the "Theme tokens"
  table in the package README); views use only those tokens. Restyle by changing token values;
  a token only this site needs may sit beside them.
- **Theme panel:** if `config/prism.php` declares `theme`, the owner tunes those tokens in Site
  settings. A design change edits the stylesheet and the theme's `defaults` and `presets` (keep
  `defaults` equal to the stylesheet's values), never the owner's stored choices.
- **Icons:** `<x-prism::icon name="…" />` gives an inline icon for each social platform (its
  `SocialPlatform` value) and `email`, `phone`, `address`; use it rather than adding icon files.
- **Content is CMS data:** page copy, navigation and contact details are edited in the admin.
  Don't change them with data migrations; update seeders for fresh databases and say when the
  owner must make the edit in the admin.
- **Package code stays in the package:** models, the Filament resources and settings come from
  `vendor/adamhaley/prism-cms-core`. Change the site's published files, never `vendor/`; a
  change every site needs belongs in the package.
- **Navigation:** the layout renders the main nav with `<x-prism::nav :page="$page" />`
  (child pages become dropdowns, phone menu with a hamburger included). Style its classes
  (README, "Navigation"); don't hand-write a nav in the layout. `<x-prism::back-to-top />` at the
  end of the layout's body gives the back-to-top arrow; don't write another.
- **Launch mode:** `PRISM_LAUNCH_MODE` (`gate`, `noindex`, `live`) decides who sees the site
  and what search engines may index; Prism serves the coming-soon page, `robots.txt` and
  `sitemap.xml` (README, "Launch mode"). Don't add a site-level coming-soon gate or a static
  `public/robots.txt`; add a module's or site's URLs to the sitemap through
  `PrismCms\Launch\Sitemap`.
- **Content snapshot:** `database/seeders/content/` holds the site's real content, written by
  `php artisan prism:content-export` (usually through `.scripts/pull-content.sh`) and imported
  by `PrismCms\Snapshot\ContentSnapshotSeeder` into empty tables. Never edit `snapshot.json`
  by hand; list the site's own content tables in `prism.snapshot.tables` (README, "Content
  snapshot").
- **Admin edit screens:** a site's own Filament resources' edit pages extend
  `PrismCms\Filament\Pages\EditRecord`, not Filament's `EditRecord`, and don't add Delete
  to `getHeaderActions()`: Delete sits with Save and Cancel. For a site-specific difference,
  override `getDeleteFormAction()`, `getFormActions()` or `getHeaderActions()` in that page.
- **Admin access:** the allow-list (Settings → Admin access, `PrismCms\Models\AuthorizedEmail`)
  decides who signs in and as what (`UserRole` Admin or Editor); the site's `User` uses
  `PrismCms\Auth\AuthorizedByAllowList` (README, "Roles"). Deployed sites sign in with Google
  only; email and password works only in `local` and `preview`. Don't add a password login,
  an always-true `canAccessPanel()` or a site-level allow-list.
- **First admin on a deployed site:** `php artisan prism:allow you@example.com --admin` on the
  server (`--off` turns an entry off). Use it instead of inserting `authorized_emails` rows by hand.
- **Break-glass admin:** `PRISM_ADMIN_EMAIL` and `PRISM_ADMIN_PASSWORD` in `.env`, seeded by
  `PrismCms\Auth\BreakGlassAdminSeeder` (called from the site's `DatabaseSeeder`) only in
  `local` and `preview`. That's the local admin login; don't create users by hand for it.
