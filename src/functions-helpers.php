<?php
/**
 * Helper functions.
 *
 * Loaded by Composer's autoloader, so they work without registering the
 * service provider. Each is defined only once, in case a theme and a
 * plugin both bundle this package.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

if ( ! function_exists( __NAMESPACE__ . '\\theme_plugin_info' ) ) {
	/**
	 * Fetches information for one theme or plugin.
	 *
	 * @since  0.1.0
	 * @param  string  $type  `theme` or `plugin`.
	 * @param  string  $slug  Directory slug, such as `ecclesiastical`.
	 * @param  array   $args  Optional. `platform` (`auto`, `classicpress`,
	 *                       `wordpress`, `github`), `repo` (`owner/repo`),
	 *                       `refresh` (bool, skip the cache).
	 * @return Info|null       Null when no source has the item.
	 */
	function theme_plugin_info( string $type, string $slug, array $args = [] ): ?Info {

		$fetcher = new Fetcher();

		return $fetcher->fetch( $type, $slug, $args );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\theme_plugin_info_title' ) ) {
	/**
	 * Returns the display title for a theme or a plugin.
	 *
	 * `Theme Info` for a theme, `Plugin Info` for a plugin, and the
	 * generic `Theme / Plugin Info` when the type is unknown — the
	 * generic form is only used where no type is known yet, e.g. the
	 * widget type name in the admin, or a meta box for an item whose
	 * type cannot be determined.
	 *
	 * @since  0.1.0
	 * @param  string  $type  `theme`, `plugin` or `''` (unknown).
	 * @return string
	 */
	function theme_plugin_info_title( string $type ): string {

		if ( 'plugin' === $type ) {
			return __( 'Plugin Info', 'theme-plugin-info' );
		}

		if ( 'theme' === $type ) {
			return __( 'Theme Info', 'theme-plugin-info' );
		}

		return __( 'Theme / Plugin Info', 'theme-plugin-info' );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\theme_info' ) ) {
	/**
	 * Fetches information for one theme.
	 *
	 * @since  0.1.0
	 * @param  string  $slug
	 * @param  array   $args
	 * @return Info|null
	 */
	function theme_info( string $slug, array $args = [] ): ?Info {

		return theme_plugin_info( 'theme', $slug, $args );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\plugin_info' ) ) {
	/**
	 * Fetches information for one plugin.
	 *
	 * @since  0.1.0
	 * @param  string  $slug
	 * @param  array   $args
	 * @return Info|null
	 */
	function plugin_info( string $slug, array $args = [] ): ?Info {

		return theme_plugin_info( 'plugin', $slug, $args );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\theme_info_field' ) ) {
	/**
	 * Returns one field for a theme, formatted for display.
	 *
	 * @since  0.1.0
	 * @param  string  $slug
	 * @param  string  $field  See `Info::field()`.
	 * @param  array   $args
	 * @return string
	 */
	function theme_info_field( string $slug, string $field, array $args = [] ): string {

		$info = theme_info( $slug, $args );

		return $info ? $info->field( $field ) : '';
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\plugin_info_field' ) ) {
	/**
	 * Returns one field for a plugin, formatted for display.
	 *
	 * @since  0.1.0
	 * @param  string  $slug
	 * @param  string  $field  See `Info::field()`.
	 * @param  array   $args
	 * @return string
	 */
	function plugin_info_field( string $slug, string $field, array $args = [] ): string {

		$info = plugin_info( $slug, $args );

		return $info ? $info->field( $field ) : '';
	}
}
