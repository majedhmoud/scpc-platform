<?php
/**
 * Load the SCPC child theme stylesheet after the Ipsum stylesheet.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', static function () {
	wp_enqueue_style(
		'scpc-platform-style',
		get_stylesheet_uri(),
		array( 'ipsum-style' ),
		wp_get_theme()->get( 'Version' )
	);
}, 20 );

add_action( 'wp_enqueue_scripts', static function () {
	$is_event = is_singular( 'scpc_event' );

	if ( ! post_type_exists( 'scpc_event' ) || ! ( is_home() || is_post_type_archive( 'scpc_event' ) || $is_event ) ) {
		return;
	}

	wp_enqueue_style(
		'scpc-event-views',
		get_theme_file_uri( 'assets/events.css' ),
		array( 'scpc-platform-style' ),
		wp_get_theme()->get( 'Version' )
	);

	wp_enqueue_script(
		'scpc-events-view',
		get_theme_file_uri( 'assets/events.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	wp_localize_script( 'scpc-events-view', 'scpcEventView', array(
		'restBase' => rest_url( 'wp/v2/' ),
		'archive'  => get_post_type_archive_link( 'scpc_event' ),
		'eventId'  => $is_event ? get_queried_object_id() : 0,
	) );
}, 20 );
