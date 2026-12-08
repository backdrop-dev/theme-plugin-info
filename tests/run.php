<?php
/**
 * Dependency free tests. Run with: php tests/run.php
 */

require __DIR__ . '/bootstrap.php';

use Backdrop\ThemePluginInfo\Fetcher;
use Backdrop\ThemePluginInfo\Info;
use Backdrop\ThemePluginInfo\Shortcodes;

$failed = 0;

function check( string $label, $actual, $expected ): void {
	global $failed;
	if ( $actual === $expected ) {
		echo "ok   - {$label}\n";
		return;
	}
	$failed++;
	echo "FAIL - {$label}\n       expected: " . var_export( $expected, true ) . "\n       actual:   " . var_export( $actual, true ) . "\n";
}

// ClassicPress Directory: Ecclesiastical, as returned live.
$cp = Fetcher::normalizeClassicPress( [
	'title' => [ 'rendered' => 'Ecclesiastical' ],
	'link'  => 'https://directory.classicpress.net/themes/ecclesiastical/',
	'meta'  => [
		'current_version'      => '0.0.1',
		'git_provider'         => 'github',
		'requires_cp'          => '2.0',
		'download_link'        => 'https://github.com/luthemes/ecclesiastical/releases/download/0.0.1/ecclesiastical.0.0.1.zip',
		'requires_php'         => '7.4',
		'slug'                 => 'ecclesiastical',
		'developer_name'       => 'luthemes',
		'tags'                 => 'blog',
		'active_installations' => '',
		'published_at'         => '1794818258',
	],
], 'theme' );

check( 'CP name', $cp->name, 'Ecclesiastical' );
check( 'CP version', $cp->version, '0.0.1' );
check( 'CP platform', $cp->platform, 'classicpress' );
check( 'CP updated timestamp', $cp->updated, 1794818258 );
check( 'CP updated field', $cp->field( 'updated' ), '2026-11-16' );
check( 'CP requires PHP', $cp->requires_php, '7.4' );
check( 'CP requires CP', $cp->requires_cp, '2.0' );
check( 'CP repository', $cp->repository, 'github' );
check( 'CP active installs blank, not zero', $cp->active_installs, '' );
check( 'CP active installs field blank', $cp->field( 'active_installs' ), '' );

// WordPress.org Themes API.
$wp = Fetcher::normalizeWordPress( [
	'name'              => 'Twenty Twenty-Five',
	'slug'              => 'twentytwentyfive',
	'version'           => '1.2',
	'last_updated'      => '2026-01-15',
	'last_updated_time' => '2026-01-15 12:00:00',
	'requires'          => '6.7',
	'requires_php'      => '7.2',
	'active_installs'   => 1000000,
	'downloaded'        => 5000000,
	'download_link'     => 'https://downloads.wordpress.org/theme/twentytwentyfive.1.2.zip',
	'homepage'          => 'https://wordpress.org/themes/twentytwentyfive/',
	'tags'              => [ 'blog' => 'Blog', 'custom-header' => 'Custom Header' ],
], 'theme' );

check( 'WP name', $wp->name, 'Twenty Twenty-Five' );
check( 'WP version', $wp->version, '1.2' );
check( 'WP platform', $wp->platform, 'wordpress' );
check( 'WP updated', $wp->field( 'updated' ), '2026-01-15' );
check( 'WP requires WP', $wp->requires_wp, '6.7' );
check( 'WP active installs', $wp->active_installs, '1000000' );
check( 'WP downloads alias', $wp->field( 'downloads' ), '5000000' );
check( 'WP unknown field', $wp->field( 'nope' ), '' );

// WordPress.org 404 body (no name) normalizes to null.
check( 'WP empty response', Fetcher::normalizeWordPress( [], 'theme' ), null );

// GitHub latest release.
$gh = Fetcher::normalizeGitHub( [
	'tag_name'     => 'v1.2.3',
	'name'         => 'Keepsake 1.2.3',
	'published_at' => '2026-12-01T10:00:00Z',
	'zipball_url'  => 'https://api.github.com/repos/luthemes/keepsake/zipball/v1.2.3',
	'html_url'     => 'https://github.com/luthemes/keepsake/releases/tag/v1.2.3',
], 'theme', 'keepsake', 'luthemes/keepsake' );

check( 'GitHub version strips v', $gh->version, '1.2.3' );
check( 'GitHub platform', $gh->platform, 'github' );
check( 'GitHub repository', $gh->repository, 'https://github.com/luthemes/keepsake' );
check( 'GitHub no active installs', $gh->active_installs, '' );

// Fetcher: ClassicPress first, cached on the second call.
$GLOBALS['http_fixtures'] = [
	'directory.classicpress.net' => [
		'code' => 200,
		'body' => json_encode( [ [
			'title' => [ 'rendered' => 'Ecclesiastical' ],
			'meta'  => [
				'current_version'      => '0.0.1',
				'requires_php'         => '7.4',
				'slug'                 => 'ecclesiastical',
				'published_at'         => '1794818258',
				'active_installations' => '',
			],
		] ] ),
	],
];
$GLOBALS['http_calls'] = 0;
$fetcher = new Fetcher();
$info = $fetcher->fetch( 'theme', 'ecclesiastical' );
check( 'fetch CP version', $info ? $info->version : null, '0.0.1' );
check( 'fetch CP one HTTP call', $GLOBALS['http_calls'], 1 );
$info2 = $fetcher->fetch( 'theme', 'ecclesiastical' );
check( 'second fetch uses transient', $GLOBALS['http_calls'], 1 );
check( 'cached version', $info2 ? $info2->version : null, '0.0.1' );

// Fetcher: all sources 404, last-good copy is returned.
$GLOBALS['transients']   = [];
$GLOBALS['http_fixtures'] = [];
$GLOBALS['http_calls'] = 0;
$key = 'backdrop_tpi_theme_missing_' . md5( 'auto|' );
$GLOBALS['transients'][ $key . '_last_good' ] = [
	'type' => 'theme', 'platform' => 'classicpress', 'slug' => 'missing',
	'name' => 'Missing', 'version' => '0.0.9', 'updated' => 0,
];
$fallback = $fetcher->fetch( 'theme', 'missing' );
check( 'last-good fallback', $fallback ? $fallback->version : null, '0.0.9' );

$GLOBALS['transients'] = [];
check( 'no source, no cache is null', $fetcher->fetch( 'theme', 'missing' ), null );

// Shortcodes.
$GLOBALS['http_fixtures'] = [
	'directory.classicpress.net' => [
		'code' => 200,
		'body' => json_encode( [ [
			'title' => [ 'rendered' => 'Ecclesiastical' ],
			'meta'  => [
				'current_version' => '0.0.1', 'requires_php' => '7.4',
				'slug' => 'ecclesiastical', 'published_at' => '1794818258',
			],
		] ] ),
	],
];
$shortcodes = new Shortcodes( new Fetcher() );
check( 'shortcode version', $shortcodes->themeInfo( [ 'slug' => 'ecclesiastical', 'field' => 'version' ] ), '0.0.1' );
check( 'shortcode requires php', $shortcodes->themeInfo( [ 'slug' => 'ecclesiastical', 'field' => 'requires_php' ] ), '7.4' );
check( 'shortcode unknown field', $shortcodes->themeInfo( [ 'slug' => 'ecclesiastical', 'field' => 'nope' ] ), '' );
check( 'shortcode missing slug', $shortcodes->themeInfo( [ 'field' => 'version' ] ), '' );

echo $failed ? "\n{$failed} failed\n" : "\nAll passed\n";
exit( $failed ? 1 : 0 );
