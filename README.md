# Backdrop Theme Plugin Info

Displays information for a theme or plugin — version, last updated, requirements, downloads and active installs — fetched from the ClassicPress Directory, WordPress.org, or GitHub, for ClassicPress and WordPress themes and plugins built on [Backdrop](https://github.com/backdrop-dev/framework).

A revival of [Rudimentary Information](https://wordpress.org/plugins/rudimentary-information/) (2017), which did the same for WordPress themes and plugins only. This version covers both themes and plugins, on both ClassicPress and WordPress, with a GitHub fallback for items that are listed in neither directory.

## Requirements

* PHP 7.4 or later
* [backdrop-dev/framework](https://github.com/backdrop-dev/framework) ^2.0, for the service provider

## Installation

```
composer require backdrop-dev/theme-plugin-info
```

Or install it as a plugin: upload this folder to `wp-content/plugins/` and activate it. The helper functions load with Composer's autoloader. Register the provider to also get the shortcodes, widget and meta box:

```php
$app->provider( \Backdrop\ThemePluginInfo\Provider::class );
```

## Usage

### Shortcodes

The same shortcodes Rudimentary Information used, extended with `platform` and `repo`:

```
[theme-info slug="ecclesiastical" field="version"]
[plugin-info slug="classicpress-directory-integration" field="version"]
```

Fields: `name`, `version`, `updated` (or `last_updated`), `requires_php`, `requires_cp`, `requires_wp`, `repository`, `active_installs`, `downloads` (or `downloaded`), `download_link`, `homepage`, `screenshot_url`, `slug`, `type`, `platform`.

`platform` is `auto` by default — ClassicPress Directory first, then WordPress.org, then GitHub when a `repo` is given:

```
[theme-info slug="keepsake" field="version" platform="github" repo="luthemes/keepsake"]
```

### Helpers

```php
use function Backdrop\ThemePluginInfo\theme_info;
use function Backdrop\ThemePluginInfo\plugin_info;
use function Backdrop\ThemePluginInfo\theme_info_field;

$info = theme_info( 'ecclesiastical' );

echo $info->version;                    // 0.0.1
echo $info->field( 'updated' );         // November 16, 2026
echo theme_info_field( 'ecclesiastical', 'requires_php' ); // 7.4
```

### Widget and meta box

The **Theme / Plugin Info** widget shows version, last updated and downloads for the slug, type and platform set in its settings. The meta box on portfolio items (post types filtered with `backdrop/theme-plugin-info/portfolio_post_types`, default `backdrop-portfolio` and `jetpack-portfolio`) stores a theme slug, plugin slug, platform and GitHub repo for the item, instead of relying on the post slug.

## How it works

Every source is normalized onto one shape (`Backdrop\ThemePluginInfo\Info`), so shortcodes, widgets and templates never have to know which API a value came from.

| Source | Endpoint | Notes |
|---|---|---|
| ClassicPress Directory | `https://directory.classicpress.net/wp-json/wp/v2/{themes,plugins}/?byslug={slug}` | `meta.current_version`, `meta.published_at` (Unix timestamp), `meta.requires_php`, `meta.git_provider`, `meta.active_installations` (empty string when unreported) |
| WordPress.org themes | `https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]={slug}` | `active_installs` is `false` by default — it is requested explicitly |
| WordPress.org plugins | `https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]={slug}` | |
| GitHub | `https://api.github.com/repos/{owner}/{repo}/releases/latest` | Version from `tag_name`, updated from `published_at`; Requires PHP from the theme's raw `style.css` header. No active installs. |

Responses are cached in a transient for 12 hours (`backdrop/theme-plugin-info/cache_ttl` filter). On a failed fetch the last-good cached copy is returned instead, so a page never blocks or breaks because a directory is down. Nothing is fetched live on every page load.

GitHub allows 60 unauthenticated requests per hour, so set a token with the `BACKDROP_THEME_PLUGIN_INFO_GITHUB_TOKEN` constant or the `backdrop/theme-plugin-info/github_token` filter. Other filters: `backdrop/theme-plugin-info/timeout` (default 10 seconds), `backdrop/theme-plugin-info/portfolio_post_types`.

## Tests

```
php tests/run.php
```

## Copyright and License

This project is licensed under the GNU GPL, version 2 or later.

2026 © Benjamin Lu
