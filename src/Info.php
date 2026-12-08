<?php
/**
 * Normalized theme/plugin information.
 *
 * Every source — ClassicPress Directory, WordPress.org, GitHub — is mapped
 * onto this one shape, so shortcodes, widgets and templates never have to
 * know which API a value came from.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

/**
 * A single theme or plugin's information, in a source-neutral shape.
 *
 * @since  0.1.0
 * @access public
 */
class Info {

	/**
	 * `theme` or `plugin`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $type = '';

	/**
	 * `classicpress`, `wordpress` or `github` — where the data came from.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $platform = '';

	/**
	 * Directory slug, such as `ecclesiastical`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $slug = '';

	/**
	 * Display name.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $name = '';

	/**
	 * Current version, such as `0.0.1`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $version = '';

	/**
	 * Last updated, as a Unix timestamp. 0 when unknown.
	 *
	 * @since  0.1.0
	 * @var    int
	 */
	public $updated = 0;

	/**
	 * Minimum PHP version required, such as `7.4`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $requires_php = '';

	/**
	 * Minimum ClassicPress version required, such as `2.0`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $requires_cp = '';

	/**
	 * Minimum WordPress version required, such as `6.0`.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $requires_wp = '';

	/**
	 * Repository provider, such as `github`, or a repository URL.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $repository = '';

	/**
	 * `owner/repo` on GitHub, when known.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $git_repo = '';

	/**
	 * Active installs. Empty string when the source does not report it.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $active_installs = '';

	/**
	 * Download count. Empty string when the source does not report it.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $downloaded = '';

	/**
	 * Download URL for the current version.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $download_link = '';

	/**
	 * Homepage URL.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $homepage = '';

	/**
	 * Screenshot URL, themes only.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	public $screenshot_url = '';

	/**
	 * Feature tags, slug => label. Empty when the source has none.
	 *
	 * @since  0.1.0
	 * @var    array
	 */
	public $tags = [];

	/**
	 * Creates an Info object from a normalized array.
	 *
	 * @since  0.1.0
	 * @param  array  $data
	 * @return static
	 */
	public static function fromArray( array $data ) {

		$info = new static();

		foreach ( get_object_vars( $info ) as $key => $default ) {
			if ( array_key_exists( $key, $data ) ) {
				$info->$key = $data[ $key ];
			}
		}

		$info->updated = (int) $info->updated;

		return $info;
	}

	/**
	 * Returns the Info object as a normalized array, for caching.
	 *
	 * @since  0.1.0
	 * @return array
	 */
	public function toArray(): array {

		return get_object_vars( $this );
	}

	/**
	 * Returns one field, formatted for display.
	 *
	 * Supported fields: name, version, updated, last_updated, requires_php,
	 * requires_cp, requires_wp, repository, active_installs, downloads,
	 * downloaded, download_link, homepage, screenshot_url, slug, type,
	 * platform. `updated` / `last_updated` return a date in the site's date
	 * format; every other field returns its raw value. Unknown fields and
	 * empty values return an empty string.
	 *
	 * @since  0.1.0
	 * @param  string  $field
	 * @return string
	 */
	public function field( string $field ): string {

		if ( 'downloads' === $field ) {
			$field = 'downloaded';
		}

		if ( 'last_updated' === $field ) {
			$field = 'updated';
		}

		if ( ! property_exists( $this, $field ) ) {
			return '';
		}

		$value = $this->$field;

		if ( 'updated' === $field ) {
			if ( ! $value ) {
				return '';
			}
			return function_exists( 'date_i18n' )
				? date_i18n( get_option( 'date_format' ), (int) $value )
				: gmdate( 'Y-m-d', (int) $value );
		}

		if ( is_array( $value ) ) {
			return implode( ', ', $value );
		}

		return (string) $value;
	}
}
