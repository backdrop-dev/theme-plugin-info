<?php
/**
 * Theme Plugin Info.
 *
 * Displays information for a theme or plugin — version, last updated,
 * requirements, downloads and active installs — fetched from the
 * ClassicPress Directory, WordPress.org, or GitHub.
 *
 * A revival of Rudimentary Information (2017), now for both themes and
 * plugins, on both ClassicPress and WordPress, built on Backdrop 2.0.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 *
 * Plugin Name:       Theme Plugin Info
 * Plugin URI:        https://github.com/backdrop-dev/theme-plugin-info
 * Description:       Displays theme and plugin information from the ClassicPress Directory, WordPress.org, or GitHub.
 * Version:           0.1.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            Benjamin Lu
 * Author URI:        https://benjlu.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load the Composer autoloader, which also loads the framework and the
// helper functions in `src/functions-helpers.php`.
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
}

// Register the service provider with the Backdrop application. If a theme
// has already booted Backdrop, reuse that application — `provider()` boots
// a provider added after boot right away. Otherwise create and boot one.
add_action( 'plugins_loaded', function() {

	if ( \Backdrop\booted() ) {
		\Backdrop\app()->provider( Provider::class );
		return;
	}

	$app = new \Backdrop\Core\Application();
	$app->provider( Provider::class );

	do_action( 'theme-plugin-info/bootstrap', $app );

	$app->boot();
} );
