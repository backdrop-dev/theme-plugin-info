# Changelog

## 0.1.0 - December 8, 2026
The first release.

Added
* `Backdrop\ThemePluginInfo\theme_info()`, `plugin_info()`, `theme_plugin_info()`, `theme_info_field()` and `plugin_info_field()` helpers.
* `Backdrop\ThemePluginInfo\Fetcher`, which fetches from the ClassicPress Directory, WordPress.org Themes/Plugins API, or GitHub (latest release + `style.css` header), normalizes the result onto `Backdrop\ThemePluginInfo\Info`, caches it in a 12-hour transient, and falls back to the last-good copy when a fetch fails.
* `[theme-info]` and `[plugin-info]` shortcodes, the same shortcodes Rudimentary Information used, extended with `platform` and `repo` attributes and fields for name, version, updated, requires PHP/CP/WP, repository, active installs, downloads, download link, homepage and screenshot URL.
* `Backdrop\ThemePluginInfo\Provider`, which binds the shared fetcher as `theme-plugin-info` and registers the shortcodes, widget and meta box.
* Theme / Plugin Info widget (minimal: version, last updated, downloads) and a portfolio meta box for theme/plugin slug, platform and GitHub repo.
* Dependency free tests (`php tests/run.php`) and a GitHub Action that lints and runs them on PHP 7.4 to 8.3.
