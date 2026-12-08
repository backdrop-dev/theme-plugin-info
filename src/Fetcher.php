<?php
/**
 * Fetcher.
 *
 * Fetches theme/plugin information from the ClassicPress Directory, the
 * WordPress.org API, or GitHub, and normalizes it onto `Info`. Responses
 * are cached in a transient (12 hours by default); on a failed fetch the
 * last-good cached copy is returned instead, so a page never blocks or
 * breaks because a directory is down.
 *
 * Routing, `auto` by default:
 * - ClassicPress Directory first, then WordPress.org, then GitHub (when a
 *   `repo` is given). Pass `platform` to skip straight to one source.
 * - ClassicPress: `https://directory.classicpress.net/wp-json/wp/v2/{themes,plugins}/?byslug={slug}`
 * - WordPress themes: `https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]={slug}`
 *   (with `fields[active_installs]=true` — it is `false` by default).
 * - WordPress plugins: `https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]={slug}`
 * - GitHub: `https://api.github.com/repos/{owner}/{repo}/releases/latest`,
 *   plus the raw `style.css` header for a theme's Requires PHP. GitHub
 *   allows 60 unauthenticated requests per hour, so set a token with the
 *   `BACKDROP_THEME_PLUGIN_INFO_GITHUB_TOKEN` constant or the
 *   `backdrop/theme-plugin-info/github_token` filter, and rely on the
 *   transient cache — never call GitHub on every page load.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

/**
 * Fetches and caches theme/plugin information.
 *
 * @since  0.1.0
 * @access public
 */
class Fetcher {

	/**
	 * ClassicPress Directory REST base.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	const CP_API = 'https://directory.classicpress.net/wp-json/wp/v2/';

	/**
	 * WordPress.org Themes API.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	const WP_THEME_API = 'https://api.wordpress.org/themes/info/1.2/';

	/**
	 * WordPress.org Plugins API.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	const WP_PLUGIN_API = 'https://api.wordpress.org/plugins/info/1.2/';

	/**
	 * GitHub API base.
	 *
	 * @since  0.1.0
	 * @var    string
	 */
	const GH_API = 'https://api.github.com/';

	/**
	 * Fetches information for one theme or plugin.
	 *
	 * @since  0.1.0
	 * @param  string  $type      `theme` or `plugin`.
	 * @param  string  $slug      Directory slug, such as `ecclesiastical`.
	 * @param  array   $args      Optional. `platform` (`auto`, `classicpress`,
	 *                           `wordpress`, `github`), `repo` (`owner/repo`
	 *                           for the GitHub fallback), `refresh` (bool,
	 *                           skip the cache).
	 * @return Info|null          Null when no source has the item.
	 */
	public function fetch( string $type, string $slug, array $args = [] ): ?Info {

		$type = 'plugin' === $type ? 'plugin' : 'theme';
		$slug = sanitize_key( $slug );

		if ( '' === $slug ) {
			return null;
		}

		$args = wp_parse_args( $args, [
			'platform' => 'auto',
			'repo'     => '',
			'refresh'  => false,
		] );

		$key = $this->cacheKey( $type, $slug, $args['platform'], $args['repo'] );

		if ( ! $args['refresh'] ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return Info::fromArray( $cached );
			}
		}

		$info = $this->fetchRemote( $type, $slug, $args );

		if ( $info ) {
			$this->store( $key, $info );
			return $info;
		}

		// Remote fetch failed: fall back to the last-good copy, if any.
		$last_good = get_transient( $key . '_last_good' );
		if ( is_array( $last_good ) ) {
			return Info::fromArray( $last_good );
		}

		return null;
	}

	/**
	 * Tries each source in turn, in platform order.
	 *
	 * @since  0.1.0
	 * @param  string  $type
	 * @param  string  $slug
	 * @param  array   $args
	 * @return Info|null
	 */
	protected function fetchRemote( string $type, string $slug, array $args ): ?Info {

		$platform = $args['platform'];
		$order    = 'auto' === $platform
			? [ 'classicpress', 'wordpress', 'github' ]
			: [ $platform ];

		foreach ( $order as $source ) {
			if ( 'github' === $source && '' === $args['repo'] ) {
				continue;
			}

			$info = $this->fetchFrom( $source, $type, $slug, $args['repo'] );

			if ( $info ) {
				return $info;
			}
		}

		return null;
	}

	/**
	 * Fetches from one source.
	 *
	 * @since  0.1.0
	 * @param  string  $source  `classicpress`, `wordpress` or `github`.
	 * @param  string  $type
	 * @param  string  $slug
	 * @param  string  $repo    `owner/repo`, GitHub only.
	 * @return Info|null
	 */
	protected function fetchFrom( string $source, string $type, string $slug, string $repo ): ?Info {

		if ( 'classicpress' === $source ) {
			$endpoint = self::CP_API . ( 'plugin' === $type ? 'plugins' : 'themes' )
				. '/?byslug=' . rawurlencode( $slug );
			$data = $this->getJson( $endpoint );

			if ( is_array( $data ) && isset( $data[0] ) && is_array( $data[0] ) ) {
				return $this->normalizeClassicPress( $data[0], $type );
			}

			return null;
		}

		if ( 'wordpress' === $source ) {
			if ( 'plugin' === $type ) {
				$endpoint = self::WP_PLUGIN_API . '?action=plugin_information&request[slug]=' . rawurlencode( $slug );
			} else {
				// `active_installs` is false by default — ask for it explicitly.
				$endpoint = self::WP_THEME_API . '?action=theme_information&request[slug]=' . rawurlencode( $slug )
					. '&request[fields][active_installs]=true';
			}

			$data = $this->getJson( $endpoint );

			return is_array( $data ) ? $this->normalizeWordPress( $data, $type ) : null;
		}

		if ( 'github' === $source ) {
			return $this->fetchGitHub( $type, $slug, $repo );
		}

		return null;
	}

	/**
	 * Fetches from GitHub: latest release, plus the theme `style.css`
	 * header for Requires PHP.
	 *
	 * @since  0.1.0
	 * @param  string  $type
	 * @param  string  $slug
	 * @param  string  $repo
	 * @return Info|null
	 */
	protected function fetchGitHub( string $type, string $slug, string $repo ): ?Info {

		$release = $this->getJson(
			self::GH_API . 'repos/' . $repo . '/releases/latest',
			$this->githubHeaders()
		);

		if ( ! is_array( $release ) || empty( $release['tag_name'] ) ) {
			return null;
		}

		$info = $this->normalizeGitHub( $release, $type, $slug, $repo );

		if ( 'theme' === $type ) {
			$info->requires_php = $this->fetchGitHubHeader( $repo );
		}

		return $info;
	}

	/**
	 * Normalizes a ClassicPress Directory item.
	 *
	 * The Directory returns a one-element array; `meta` carries the fields.
	 * `active_installations` is an empty string when unreported, and
	 * `published_at` is a Unix timestamp.
	 *
	 * @since  0.1.0
	 * @param  array   $item
	 * @param  string  $type
	 * @return Info
	 */
	public static function normalizeClassicPress( array $item, string $type ): Info {

		$meta = isset( $item['meta'] ) && is_array( $item['meta'] ) ? $item['meta'] : [];

		return Info::fromArray( [
			'type'             => 'plugin' === $type ? 'plugin' : 'theme',
			'platform'         => 'classicpress',
			'slug'             => isset( $meta['slug'] ) ? (string) $meta['slug'] : '',
			'name'             => isset( $item['title']['rendered'] ) ? wp_strip_all_tags( (string) $item['title']['rendered'] ) : '',
			'version'          => isset( $meta['current_version'] ) ? (string) $meta['current_version'] : '',
			'updated'          => isset( $meta['published_at'] ) ? (int) $meta['published_at'] : 0,
			'requires_php'     => isset( $meta['requires_php'] ) ? (string) $meta['requires_php'] : '',
			'requires_cp'      => isset( $meta['requires_cp'] ) ? (string) $meta['requires_cp'] : '',
			'repository'       => isset( $meta['git_provider'] ) ? (string) $meta['git_provider'] : '',
			'active_installs'  => isset( $meta['active_installations'] ) ? (string) $meta['active_installations'] : '',
			'download_link'    => isset( $meta['download_link'] ) ? (string) $meta['download_link'] : '',
			'homepage'         => isset( $item['link'] ) ? (string) $item['link'] : '',
			'screenshot_url'   => isset( $item['featured_image'] ) ? (string) $item['featured_image'] : '',
			'tags'             => self::splitTags( isset( $meta['tags'] ) ? (string) $meta['tags'] : '' ),
		] );
	}

	/**
	 * Normalizes a WordPress.org Themes/Plugins API response.
	 *
	 * @since  0.1.0
	 * @param  array   $data
	 * @param  string  $type
	 * @return Info|null  Null when the response has no name (e.g. a 404 body).
	 */
	public static function normalizeWordPress( array $data, string $type ): ?Info {

		if ( empty( $data['name'] ) ) {
			return null;
		}

		$updated = 0;
		if ( ! empty( $data['last_updated_time'] ) ) {
			$updated = strtotime( (string) $data['last_updated_time'] );
		} elseif ( ! empty( $data['last_updated'] ) ) {
			$updated = strtotime( (string) $data['last_updated'] );
		}

		$tags = [];
		if ( isset( $data['tags'] ) && is_array( $data['tags'] ) ) {
			$tags = $data['tags'];
		}

		return Info::fromArray( [
			'type'            => 'plugin' === $type ? 'plugin' : 'theme',
			'platform'        => 'wordpress',
			'slug'            => isset( $data['slug'] ) ? (string) $data['slug'] : '',
			'name'            => wp_strip_all_tags( (string) $data['name'] ),
			'version'         => isset( $data['version'] ) ? (string) $data['version'] : '',
			'updated'         => $updated ? $updated : 0,
			'requires_php'    => isset( $data['requires_php'] ) ? (string) $data['requires_php'] : '',
			'requires_wp'     => isset( $data['requires'] ) ? (string) $data['requires'] : '',
			'repository'      => isset( $data['external_repository_url'] ) ? (string) $data['external_repository_url'] : '',
			'active_installs' => isset( $data['active_installs'] ) ? (string) $data['active_installs'] : '',
			'downloaded'      => isset( $data['downloaded'] ) ? (string) $data['downloaded'] : '',
			'download_link'   => isset( $data['download_link'] ) ? (string) $data['download_link'] : '',
			'homepage'        => isset( $data['homepage'] ) ? (string) $data['homepage'] : '',
			'screenshot_url'  => isset( $data['screenshot_url'] ) ? (string) $data['screenshot_url'] : '',
			'tags'            => $tags,
		] );
	}

	/**
	 * Normalizes a GitHub latest-release response.
	 *
	 * GitHub reports no active installs and no Requires PHP; the latter is
	 * read from the theme's `style.css` header by `fetchGitHubHeader()`
	 * when it is available.
	 *
	 * @since  0.1.0
	 * @param  array   $release
	 * @param  string  $type
	 * @param  string  $slug
	 * @param  string  $repo
	 * @return Info
	 */
	public static function normalizeGitHub( array $release, string $type, string $slug, string $repo ): Info {

		$version = isset( $release['tag_name'] ) ? ltrim( (string) $release['tag_name'], 'v' ) : '';

		return Info::fromArray( [
			'type'          => 'plugin' === $type ? 'plugin' : 'theme',
			'platform'      => 'github',
			'slug'          => $slug,
			'name'          => isset( $release['name'] ) && '' !== $release['name'] ? (string) $release['name'] : $slug,
			'version'       => $version,
			'updated'       => ! empty( $release['published_at'] ) ? (int) strtotime( (string) $release['published_at'] ) : 0,
			'git_repo'      => $repo,
			'repository'    => 'https://github.com/' . $repo,
			'download_link' => isset( $release['zipball_url'] ) ? (string) $release['zipball_url'] : '',
			'homepage'      => isset( $release['html_url'] ) ? (string) $release['html_url'] : 'https://github.com/' . $repo,
		] );
	}

	/**
	 * Reads a `Requires PHP:` header from a theme's raw `style.css`.
	 *
	 * @since  0.1.0
	 * @param  string  $repo  `owner/repo`.
	 * @return string         Empty string when the header is not found.
	 */
	protected function fetchGitHubHeader( string $repo ): string {

		foreach ( [ 'HEAD', 'main', 'master' ] as $branch ) {
			$body = $this->getBody( 'https://raw.githubusercontent.com/' . $repo . '/' . $branch . '/style.css' );

			if ( '' === $body ) {
				continue;
			}

			if ( preg_match( '/^Requires PHP:\s*(.+)$/mi', $body, $matches ) ) {
				return trim( $matches[1] );
			}

			return '';
		}

		return '';
	}

	/**
	 * Performs a GET request and returns the decoded JSON body, or null.
	 * A non-200 response, a WP_Error, or invalid JSON all return null —
	 * callers fall back to the next source or the last-good cache.
	 *
	 * @since  0.1.0
	 * @param  string  $url
	 * @param  array   $headers
	 * @return array|null
	 */
	protected function getJson( string $url, array $headers = [] ) {

		$response = wp_remote_get( $url, [
			'timeout' => (int) apply_filters( 'backdrop/theme-plugin-info/timeout', 10 ),
			'headers' => $headers,
		] );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) ? $data : null;
	}

	/**
	 * Performs a GET request and returns the raw body, or an empty string.
	 *
	 * @since  0.1.0
	 * @param  string  $url
	 * @return string
	 */
	protected function getBody( string $url ): string {

		$response = wp_remote_get( $url, [
			'timeout' => (int) apply_filters( 'backdrop/theme-plugin-info/timeout', 10 ),
		] );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return '';
		}

		return (string) wp_remote_retrieve_body( $response );
	}

	/**
	 * Headers for GitHub API requests, with a token when one is set.
	 *
	 * @since  0.1.0
	 * @return array
	 */
	protected function githubHeaders(): array {

		$token = defined( 'BACKDROP_THEME_PLUGIN_INFO_GITHUB_TOKEN' )
			? (string) BACKDROP_THEME_PLUGIN_INFO_GITHUB_TOKEN
			: '';

		$token = (string) apply_filters( 'backdrop/theme-plugin-info/github_token', $token );

		$headers = [ 'Accept' => 'application/vnd.github+json' ];

		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		return $headers;
	}

	/**
	 * Stores a fetched Info in the cache and as the last-good copy.
	 *
	 * @since  0.1.0
	 * @param  string  $key
	 * @param  Info    $info
	 * @return void
	 */
	protected function store( string $key, Info $info ): void {

		$ttl = (int) apply_filters( 'backdrop/theme-plugin-info/cache_ttl', 12 * HOUR_IN_SECONDS );

		set_transient( $key, $info->toArray(), $ttl );
		set_transient( $key . '_last_good', $info->toArray(), 30 * DAY_IN_SECONDS );
	}

	/**
	 * Cache key for one item.
	 *
	 * @since  0.1.0
	 * @param  string  $type
	 * @param  string  $slug
	 * @param  string  $platform
	 * @param  string  $repo
	 * @return string
	 */
	protected function cacheKey( string $type, string $slug, string $platform, string $repo ): string {

		return 'backdrop_tpi_' . $type . '_' . $slug . '_' . md5( $platform . '|' . $repo );
	}

	/**
	 * Splits a comma-separated tag string into an array.
	 *
	 * @since  0.1.0
	 * @param  string  $tags
	 * @return array
	 */
	protected static function splitTags( string $tags ): array {

		if ( '' === trim( $tags ) ) {
			return [];
		}

		return array_values( array_filter( array_map( 'trim', explode( ',', $tags ) ) ) );
	}
}
