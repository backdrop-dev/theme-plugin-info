<?php
/**
 * Shortcodes.
 *
 * `[theme-info slug="ecclesiastical" field="version"]` and
 * `[plugin-info slug="my-plugin" field="version"]`, the same shortcodes
 * Rudimentary Information (2017) used, extended with `platform` and `repo`.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

/**
 * Registers the `[theme-info]` and `[plugin-info]` shortcodes.
 *
 * @since  0.1.0
 * @access public
 */
class Shortcodes {

	/**
	 * Fields a shortcode may display.
	 *
	 * @since  0.1.0
	 * @var    array
	 */
	const FIELDS = [
		'name',
		'version',
		'updated',
		'last_updated',
		'requires_php',
		'requires_cp',
		'requires_wp',
		'repository',
		'active_installs',
		'downloads',
		'downloaded',
		'download_link',
		'homepage',
		'screenshot_url',
		'slug',
		'type',
		'platform',
	];

	/**
	 * The shared fetcher.
	 *
	 * @since  0.1.0
	 * @var    Fetcher
	 */
	protected $fetcher;

	/**
	 * @since  0.1.0
	 * @param  Fetcher  $fetcher
	 */
	public function __construct( Fetcher $fetcher ) {

		$this->fetcher = $fetcher;
	}

	/**
	 * Registers both shortcodes.
	 *
	 * @since  0.1.0
	 * @return void
	 */
	public function register(): void {

		add_shortcode( 'theme-info', [ $this, 'themeInfo' ] );
		add_shortcode( 'plugin-info', [ $this, 'pluginInfo' ] );
	}

	/**
	 * `[theme-info slug="…" field="version"]`.
	 *
	 * @since  0.1.0
	 * @param  array  $atts
	 * @return string
	 */
	public function themeInfo( $atts ): string {

		return $this->render( 'theme', $atts );
	}

	/**
	 * `[plugin-info slug="…" field="version"]`.
	 *
	 * @since  0.1.0
	 * @param  array  $atts
	 * @return string
	 */
	public function pluginInfo( $atts ): string {

		return $this->render( 'plugin', $atts );
	}

	/**
	 * Renders one shortcode. Returns an empty string when the slug is
	 * missing, the field is not supported, or no source has the item —
	 * a shortcode must never print an error on the page.
	 *
	 * @since  0.1.0
	 * @param  string  $type
	 * @param  array   $atts
	 * @return string
	 */
	protected function render( string $type, $atts ): string {

		$atts = shortcode_atts( [
			'slug'     => '',
			'field'    => 'version',
			'platform' => 'auto',
			'repo'     => '',
		], (array) $atts, $type . '-info' );

		$field = sanitize_key( (string) $atts['field'] );

		if ( '' === $atts['slug'] || ! in_array( $field, self::FIELDS, true ) ) {
			return '';
		}

		$info = $this->fetcher->fetch( $type, (string) $atts['slug'], [
			'platform' => sanitize_key( (string) $atts['platform'] ),
			'repo'     => sanitize_text_field( (string) $atts['repo'] ),
		] );

		if ( ! $info ) {
			return '';
		}

		$value = $info->field( $field );

		if ( '' === $value ) {
			return '';
		}

		// URLs are escaped as URLs; everything else as text.
		if ( in_array( $field, [ 'download_link', 'homepage', 'screenshot_url', 'repository' ], true )
			&& 0 === strpos( $value, 'http' )
		) {
			return esc_url( $value );
		}

		return esc_html( $value );
	}
}
