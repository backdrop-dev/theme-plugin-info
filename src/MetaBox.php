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

		add_action( 'add_meta_boxes', [ $this, 'add' ] );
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
	 * Adds the meta box.
	 *
	 * @since  0.1.0
	 * @return void
	 */
	public function add(): void {

		foreach ( $this->postTypes() as $post_type ) {
			add_meta_box(
				'theme-plugin-info',
				__( 'Theme / Plugin Info', 'theme-plugin-info' ),
				[ $this, 'render' ],
				$post_type,
				'side'
			);
		}
	}

	/**
	 * Renders the meta box.
	 *
	 * @since  0.1.0
	 * @param  \WP_Post  $post
	 * @return void
	 */
	public function render( $post ): void {

		wp_nonce_field( 'theme_plugin_info_save', 'theme_plugin_info_nonce' );

		$fields = [
			'_tpi_theme_slug'  => __( 'Theme slug', 'theme-plugin-info' ),
			'_tpi_plugin_slug' => __( 'Plugin slug', 'theme-plugin-info' ),
			'_tpi_platform'    => __( 'Platform (classicpress, wordpress, github, auto)', 'theme-plugin-info' ),
			'_tpi_repo'        => __( 'GitHub repo (owner/repo)', 'theme-plugin-info' ),
		];

		foreach ( $fields as $key => $label ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%1$s" type="text" value="%3$s"></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( (string) get_post_meta( $post->ID, $key, true ) )
			);
		}
	}

	/**
	 * Saves the meta box values.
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

		foreach ( [ '_tpi_theme_slug', '_tpi_plugin_slug' ] as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
			'' === $value ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
		}

		foreach ( [ '_tpi_platform', '_tpi_repo' ] as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			'' === $value ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
		}
	}
}
