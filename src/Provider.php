<?php
/**
 * Theme Plugin Info service provider.
 *
 * Binds the shared fetcher as `theme-plugin-info` and
 * `Backdrop\ThemePluginInfo\Fetcher`, and boots the shortcodes, widget
 * and portfolio meta box.
 *
 * @package   Backdrop Theme Plugin Info
 * @author    Benjamin Lu <benlumia007@gmail.com>
 * @copyright 2026 Benjamin Lu
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 * @link      https://github.com/backdrop-dev/theme-plugin-info
 */

namespace Backdrop\ThemePluginInfo;

use Backdrop\Core\ServiceProvider;

/**
 * Registers the theme/plugin info service.
 *
 * @since  0.1.0
 * @access public
 */
class Provider extends ServiceProvider {

	/**
	 * Binds the shared fetcher.
	 *
	 * @since  0.1.0
	 * @return void
	 */
	public function register(): void {

		$this->app->singleton( Fetcher::class, function() {
			return new Fetcher();
		} );

		$this->app->alias( Fetcher::class, 'theme-plugin-info' );
	}

	/**
	 * Registers shortcodes, the widget and the meta box.
	 *
	 * @since  0.1.0
	 * @return void
	 */
	public function boot(): void {

		$fetcher = new Fetcher();

		( new Shortcodes( $fetcher ) )->register();
		( new MetaBox() )->register();

		add_action( 'widgets_init', function() {
			register_widget( Widget::class );
		} );
	}
}
