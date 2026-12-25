<?php

namespace SCPC\Events;

defined( 'ABSPATH' ) || exit;

add_action( 'enqueue_block_editor_assets', static function () {
	$screen = get_current_screen();

	if ( ! $screen || POST_TYPE !== $screen->post_type ) {
		return;
	}

	wp_enqueue_script(
		'scpc-events-editor',
		plugins_url( 'assets/editor.js', dirname( __DIR__ ) . '/scpc-events.php' ),
		array( 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-plugins' ),
		'1.1.0',
		true
	);

	$fields = array();

	foreach ( META_FIELDS as $field => $settings ) {
		$fields[] = array(
			'key'   => META_PREFIX . $field,
			'label' => $settings['label'],
			'type'  => $settings['control'],
		);
	}

	wp_localize_script( 'scpc-events-editor', 'scpcEventEditor', array( 'fields' => $fields ) );
} );

add_filter( 'manage_' . POST_TYPE . '_posts_columns', static function ( array $columns ): array {
	$columns['scpc_event_dates'] = 'تاريخ الفعالية';
	return $columns;
} );

add_action( 'manage_' . POST_TYPE . '_posts_custom_column', static function ( string $column, int $post_id ) {
	if ( 'scpc_event_dates' !== $column ) {
		return;
	}

	$start = get_post_meta( $post_id, META_PREFIX . 'start_date', true );
	$end   = get_post_meta( $post_id, META_PREFIX . 'end_date', true );

	echo $start
		? '<bdi dir="ltr">' . esc_html( $end && $end !== $start ? "$start – $end" : $start ) . '</bdi>'
		: '—';

	if ( is_event_date( $start ) ) {
		$labels = array( 'upcoming' => 'قادمة', 'ongoing' => 'جارية', 'past' => 'سابقة' );
		echo ' · ' . esc_html( $labels[ event_status( $start, $end ) ] );
	}
}, 10, 2 );
