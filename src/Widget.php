<?php
/**
 * Widget.
 *
 * Minimal in 0.1.0: shows version, last updated and downloads for one
 * theme or plugin, for the slug / type / platform set in the widget
 * settings. The full info-box widget (name, requirements, repository,
 * active installs, feature checklist) is planned for 0.2.0.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

/**
 * Theme/plugin information widget.
 *
 * @since  0.1.0
 * @access public
 */
class Widget extends \WP_Widget {

	/**
	 * @since  0.1.0
	 */
	public function __construct() {

		// The registered widget name stays generic: WordPress
		// registers a widget type once, before any instance (and
		// therefore any type) is known. The per-instance title
		// shown on the front end is conditional — see widget().
		parent::__construct(
			'theme-plugin-info',
			__( 'Theme / Plugin Info', 'theme-plugin-info' ),
			[ 'description' => __( 'Displays version, last updated and downloads for a theme or plugin.', 'theme-plugin-info' ) ]
		);
	}

	/**
	 * Outputs the widget.
	 *
	 * @since  0.1.0
	 * @param  array  $args
	 * @param  array  $instance
	 * @return void
	 */
	public function widget( $args, $instance ): void {

		$slug     = isset( $instance['slug'] ) ? sanitize_key( (string) $instance['slug'] ) : '';
		$type     = isset( $instance['type'] ) && 'plugin' === $instance['type'] ? 'plugin' : 'theme';
		$platform = isset( $instance['platform'] ) ? sanitize_key( (string) $instance['platform'] ) : 'auto';

		if ( '' === $slug ) {
			return;
		}

		$info = theme_plugin_info( $type, $slug, [ 'platform' => $platform ] );

		if ( ! $info ) {
			return;
		}

		echo $args['before_widget'];

		// The title is conditional on the widget's type: `Theme
		// Info` for a theme, `Plugin Info` for a plugin. A title
		// set in the widget settings is used as-is.
		$title = ! empty( $instance['title'] )
			? (string) $instance['title']
			: theme_plugin_info_title( $type );

		echo $args['before_title'] . esc_html( $title ) . $args['after_title'];

		echo '<dl class="theme-plugin-info">';
		foreach ( [ 'version', 'updated', 'downloaded' ] as $field ) {
			$value = $info->field( $field );
			if ( '' === $value ) {
				continue;
			}
			printf(
				'<dt>%s</dt><dd>%s</dd>',
				esc_html( ucwords( str_replace( '_', ' ', $field ) ) ),
				esc_html( $value )
			);
		}
		echo '</dl>';

		echo $args['after_widget'];
	}

	/**
	 * Widget settings form.
	 *
	 * @since  0.1.0
	 * @param  array  $instance
	 * @return void
	 */
	public function form( $instance ): void {

		$title    = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		$slug     = isset( $instance['slug'] ) ? (string) $instance['slug'] : '';
		$type     = isset( $instance['type'] ) ? (string) $instance['type'] : 'theme';
		$platform = isset( $instance['platform'] ) ? (string) $instance['platform'] : 'auto';

		foreach ( [ 'title' => __( 'Title:', 'theme-plugin-info' ), 'slug' => __( 'Slug:', 'theme-plugin-info' ) ] as $key => $label ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s"></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $label ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $$key )
			);
		}

		echo '<p class="description">' . esc_html__( 'Leave the title blank to use “Theme Info” or “Plugin Info” for the selected type.', 'theme-plugin-info' ) . '</p>';

		foreach ( [ 'type' => [ 'theme' => 'Theme', 'plugin' => 'Plugin' ], 'platform' => [ 'auto' => 'Auto', 'classicpress' => 'ClassicPress', 'wordpress' => 'WordPress', 'github' => 'GitHub' ] ] as $key => $options ) {
			printf( '<p><label for="%s">%s</label><select class="widefat" id="%s" name="%s">', esc_attr( $this->get_field_id( $key ) ), esc_html( ucfirst( $key ) ), esc_attr( $this->get_field_id( $key ) ), esc_attr( $this->get_field_name( $key ) ) );
			foreach ( $options as $value => $label ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $value ),
					selected( $$key, $value, false ),
					esc_html( $label )
				);
			}
			echo '</select></p>';
		}
	}

	/**
	 * Saves widget settings.
	 *
	 * @since  0.1.0
	 * @param  array  $new_instance
	 * @param  array  $old_instance
	 * @return array
	 */
	public function update( $new_instance, $old_instance ): array {

		return [
			'title'    => sanitize_text_field( $new_instance['title'] ?? '' ),
			'slug'     => sanitize_key( $new_instance['slug'] ?? '' ),
			'type'     => isset( $new_instance['type'] ) && 'plugin' === $new_instance['type'] ? 'plugin' : 'theme',
			'platform' => sanitize_key( $new_instance['platform'] ?? 'auto' ),
		];
	}
}
