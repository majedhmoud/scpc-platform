<?php
/**
 * Plugin Name: SCPC Events
 * Description: Manages competitions and workshops for SCPC Platform.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 */

namespace SCPC\Events;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/model.php';
require_once __DIR__ . '/includes/publication.php';
require_once __DIR__ . '/includes/admin.php';

add_action( 'init', __NAMESPACE__ . '\\register_model' );
add_filter( 'rest_pre_insert_' . POST_TYPE, __NAMESPACE__ . '\\validate_rest_write', 10, 2 );
add_filter( 'wp_insert_post_data', __NAMESPACE__ . '\\guard_non_rest_publication', 10, 3 );

register_activation_hook( __FILE__, static function () {
	register_model();

	foreach ( EVENT_TYPES as $slug => $label ) {
		if ( ! term_exists( $slug, TAXONOMY ) ) {
			wp_insert_term( $label, TAXONOMY, array( 'slug' => $slug ) );
		}
	}

	flush_rewrite_rules( false );
} );

add_action( 'rest_api_init', static function () {
	register_rest_field( POST_TYPE, 'scpc_status', array(
		'get_callback' => static function ( array $post ): ?string {
			$start = get_post_meta( $post['id'], META_PREFIX . 'start_date', true );
			$end   = get_post_meta( $post['id'], META_PREFIX . 'end_date', true );

			return is_event_date( $start ) ? event_status( $start, $end ) : null;
		},
		'schema' => array(
			'type'     => array( 'string', 'null' ),
			'enum'     => array( 'upcoming', 'ongoing', 'past', null ),
			'readonly' => true,
		),
	) );
} );
