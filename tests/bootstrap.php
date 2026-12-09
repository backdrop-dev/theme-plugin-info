<?php
/**
 * Minimal stand-ins for the WordPress/ClassicPress functions that the
 * package uses, so the tests run without an install.
 */

define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['transients']   = [];
$GLOBALS['http_calls']   = 0;
$GLOBALS['http_fixtures'] = [];

function add_filter( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $cb; }
function add_action( $hook, $cb, $priority = 10, $args = 1 ) { add_filter( $hook, $cb ); }
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? [] as $cb ) { $value = $cb( $value, ...$args ); }
	return $value;
}
function add_shortcode( $tag, $cb ) { $GLOBALS['shortcodes'][ $tag ] = $cb; }
function shortcode_atts( $defaults, $atts, $tag = '' ) { return array_merge( $defaults, (array) $atts ); }

function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['transients'][ $key ] = $value; return true; }

function wp_remote_get( $url, $args = [] ) {
	$GLOBALS['http_calls']++;
	foreach ( $GLOBALS['http_fixtures'] as $needle => $fixture ) {
		if ( false !== strpos( $url, $needle ) ) {
			return [ 'body' => $fixture['body'], 'response' => [ 'code' => $fixture['code'] ] ];
		}
	}
	return [ 'body' => '', 'response' => [ 'code' => 404 ] ];
}
function is_wp_error( $thing ) { return false; }
function wp_remote_retrieve_response_code( $response ) { return (int) ( $response['response']['code'] ?? 0 ); }
function wp_remote_retrieve_body( $response ) { return (string) ( $response['body'] ?? '' ); }

function sanitize_key( $key ) { return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $key ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, (array) $args ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $value, $domain = null ) { return esc_html( $value ); }
function __( $value, $domain = null ) { return (string) $value; }
function wp_nonce_field( $action, $name ) { return ''; }
function esc_url( $value ) { return (string) $value; }
function get_option( $key ) { return 'Y-m-d'; }
function post_type_exists( $post_type ) { return true; }
function selected( $selected, $current, $echo = true ) {
	$out = (string) $selected === (string) $current ? 'selected="selected"' : '';
	if ( $echo ) {
		echo $out;
	}
	return $out;
}

$GLOBALS['meta_boxes'] = [];
function add_meta_box( $id, $title, $callback, $screen, $context = null, $priority = null, $callback_args = null ) {
	$GLOBALS['meta_boxes'][] = [ 'id' => $id, 'title' => $title, 'screen' => $screen ];
}

if ( ! class_exists( 'WP_Widget' ) ) {
	class WP_Widget {
		public function __construct( $id_base = false, $name = '', $widget_options = [], $control_options = [] ) {}
		public function get_field_id( $field_name ) { return 'widget-' . $field_name; }
		public function get_field_name( $field_name ) { return $field_name; }
	}
}

$GLOBALS['post_meta'] = [];
function get_post_meta( $post_id, $key, $single = false ) {
	$value = $GLOBALS['post_meta'][ $post_id ][ $key ] ?? '';
	return $single ? $value : [ $value ];
}

spl_autoload_register( function ( $class ) {
	$prefix = 'Backdrop\\ThemePluginInfo\\';
	if ( 0 === strpos( $class, $prefix ) ) {
		$file = __DIR__ . '/../src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
} );

require __DIR__ . '/../src/functions-helpers.php';
