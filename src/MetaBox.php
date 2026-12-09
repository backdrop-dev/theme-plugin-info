<?php
/**
 * Meta box.
 *
 * Minimal in 0.1.0: adds a Theme Slug / Plugin Slug meta box to portfolio
 * items, so a page can store which theme or plugin it is about instead of
 * relying on the post slug. The post types it appears on are filtered with
 * `backdrop/theme-plugin-info/portfolio_post_types` (default
 * `backdrop-portfolio` and `jetpack-portfolio`).
 *
 * The box is conditional on the item type: a theme shows only the Theme
 * slug (plus Platform and GitHub repo), a plugin shows only the Plugin
 * slug. The type is derived from the item's `portfolio_type` post meta
 * ("ClassicPress Theme", "WordPress Plugin", …) — no new field is needed.
 * When the type cannot be determined, both slug fields are shown, as
 * before.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

/**
 * Portfolio meta box for theme/plugin slugs.
 *
 * @since  0.1.0
 * @access public
 */
class MetaBox {

	/**
	 * Registers the meta box and its save handler.
	 *
	 * @since  0.1.0
	 * @return void
	 */
	public function register(): void {

		add_action( 'add_meta_boxes', [ $this, 'add' ], 10, 2 );
		add_action( 'save_post', [ $this, 'save' ] );
	}

	/**
	 * Post types the meta box appears on.
	 *
	 * @since  0.1.0
	 * @return array
	 */
	public function postTypes(): array {

		$types = apply_filters( 'backdrop/theme-plugin-info/portfolio_post_types', [
			'backdrop-portfolio',
			'jetpack-portfolio',
		] );

		return array_values( array_filter( array_map( 'sanitize_key', (array) $types ), 'post_type_exists' ) );
	}

	/**
	 * Works out whether a portfolio item is a theme or a plugin.
	 *
	 * Derived from the item's `portfolio_type` post meta, e.g.
	 * "ClassicPress Theme" or "WordPress Plugin" — the same meta the
	 * portfolio section already renders. When that meta is missing,
	 * falls back to whichever slug is already stored (a plugin slug
	 * alone means a plugin, a theme slug alone means a theme).
	 * Returns an empty string when the type cannot be determined.
	 *
	 * @since  0.1.0
	 * @param  int     $post_id
	 * @return string  `theme`, `plugin` or `''` (unknown).
	 */
	public static function itemType( int $post_id ): string {

		$type = (string) get_post_meta( $post_id, 'portfolio_type', true );

		if ( false !== stripos( $type, 'plugin' ) ) {
			return 'plugin';
		}

		if ( false !== stripos( $type, 'theme' ) ) {
			return 'theme';
		}

		$theme_slug  = (string) get_post_meta( $post_id, '_tpi_theme_slug', true );
		$plugin_slug = (string) get_post_meta( $post_id, '_tpi_plugin_slug', true );

		if ( '' !== $plugin_slug && '' === $theme_slug ) {
			return 'plugin';
		}

		if ( '' !== $theme_slug && '' === $plugin_slug ) {
			return 'theme';
		}

		return '';
	}

	/**
	 * Adds the meta box.
	 *
	 * The title is conditional on the item being edited: `Theme Info`
	 * for a theme, `Plugin Info` for a plugin, and the generic
	 * `Theme / Plugin Info` when the type cannot be determined (or
	 * when no post is available, e.g. a new item). The type comes
	 * from `itemType()`, the same derivation the fields use.
	 *
	 * @since  0.1.0
	 * @param  string        $post_type  Post type the box is added to.
	 * @param  \WP_Post|null $post       Post being edited, if any.
	 * @return void
	 */
	public function add( $post_type, $post = null ): void {

		$type  = $post && isset( $post->ID ) ? self::itemType( (int) $post->ID ) : '';
		$title = theme_plugin_info_title( $type );

		foreach ( $this->postTypes() as $post_type ) {
			add_meta_box(
				'theme-plugin-info',
				$title,
				[ $this, 'render' ],
				$post_type,
				'side'
			);
		}
	}

	/**
	 * Renders the meta box.
	 *
	 * Only the slug field for the item's type is shown: Theme slug for
	 * a theme, Plugin slug for a plugin. Platform and GitHub repo are
	 * shared by both. When the type is unknown, both slug fields are
	 * shown, as before.
	 *
	 * No client-side toggling is needed: the type comes from the
	 * `portfolio_type` meta, which is not edited in this box, so it
	 * cannot change while the editor is open.
	 *
	 * @since  0.1.0
	 * @param  \WP_Post  $post
	 * @return void
	 */
	public function render( $post ): void {

		wp_nonce_field( 'theme_plugin_info_save', 'theme_plugin_info_nonce' );

		$type = self::itemType( (int) $post->ID );

		$fields = [];

		if ( 'plugin' === $type ) {
			$fields['_tpi_plugin_slug'] = __( 'Plugin slug', 'theme-plugin-info' );
		} elseif ( 'theme' === $type ) {
			$fields['_tpi_theme_slug'] = __( 'Theme slug', 'theme-plugin-info' );
		} else {
			$fields['_tpi_theme_slug']  = __( 'Theme slug', 'theme-plugin-info' );
			$fields['_tpi_plugin_slug'] = __( 'Plugin slug', 'theme-plugin-info' );
		}

		$fields['_tpi_platform'] = __( 'Platform (ClassicPress, WordPress, GitHub, auto)', 'theme-plugin-info' );
		$fields['_tpi_repo']     = __( 'GitHub repo (owner/repo)', 'theme-plugin-info' );

		foreach ( $fields as $key => $label ) {
			$this->renderField( (int) $post->ID, $key, $label );
		}

		if ( '' === $type ) {
			echo '<p class="description">' . esc_html__( 'Portfolio Type is not set for this item, so both slug fields are shown.', 'theme-plugin-info' ) . '</p>';
		}
	}

	/**
	 * Renders one text field.
	 *
	 * @since  0.1.0
	 * @param  int     $post_id
	 * @param  string  $key
	 * @param  string  $label
	 * @return void
	 */
	protected function renderField( int $post_id, string $key, string $label ): void {

		printf(
			'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%1$s" type="text" value="%3$s"></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( (string) get_post_meta( $post_id, $key, true ) )
		);
	}

	/**
	 * Saves the meta box values.
	 *
	 * Only the slug field for the item's type is saved; a slug stored
	 * for the other type is deleted, so a stale value can never leak
	 * into a later fetch. When the type is unknown, both are saved,
	 * as before.
	 *
	 * @since  0.1.0
	 * @param  int  $post_id
	 * @return void
	 */
	public function save( int $post_id ): void {

		if ( ! isset( $_POST['theme_plugin_info_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['theme_plugin_info_nonce'] ) ), 'theme_plugin_info_save' )
			|| defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$type = self::itemType( $post_id );

		$save_slugs   = [];
		$delete_slugs = [];

		if ( 'plugin' === $type ) {
			$save_slugs   = [ '_tpi_plugin_slug' ];
			$delete_slugs = [ '_tpi_theme_slug' ];
		} elseif ( 'theme' === $type ) {
			$save_slugs   = [ '_tpi_theme_slug' ];
			$delete_slugs = [ '_tpi_plugin_slug' ];
		} else {
			$save_slugs = [ '_tpi_theme_slug', '_tpi_plugin_slug' ];
		}

		foreach ( $save_slugs as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
			'' === $value ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
		}

		foreach ( $delete_slugs as $key ) {
			delete_post_meta( $post_id, $key );
		}

		foreach ( [ '_tpi_platform', '_tpi_repo' ] as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			'' === $value ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
		}
	}
}
