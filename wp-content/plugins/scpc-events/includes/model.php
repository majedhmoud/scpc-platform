<?php

namespace SCPC\Events;

defined( 'ABSPATH' ) || exit;

const POST_TYPE   = 'scpc_event';
const TAXONOMY    = 'scpc_event_type';
const META_PREFIX = '_scpc_';
const EVENT_TYPES = array(
	'competition' => 'مسابقة',
	'workshop'    => 'ورشة',
);
const META_FIELDS = array(
	'start_date'       => array( 'label' => 'تاريخ البداية', 'control' => 'date' ),
	'end_date'         => array( 'label' => 'تاريخ النهاية', 'control' => 'date' ),
	'location'         => array( 'label' => 'المكان', 'control' => 'text' ),
	'registration_url' => array( 'label' => 'رابط التسجيل', 'control' => 'url' ),
	'results_url'      => array( 'label' => 'رابط النتائج', 'control' => 'url' ),
	'recap_post_id'    => array( 'label' => 'معرّف مقال التغطية', 'control' => 'number' ),
);

function register_model(): void {
	register_post_type( POST_TYPE, array(
		'labels' => array(
			'name'          => 'الفعاليات',
			'singular_name' => 'فعالية',
			'add_new_item'  => 'إضافة فعالية جديدة',
			'edit_item'     => 'تعديل الفعالية',
			'all_items'     => 'كل الفعاليات',
		),
		'public'       => true,
		'show_in_rest' => true,
		'rest_base'    => 'scpc-events',
		'has_archive'  => 'events',
		'rewrite'      => array( 'slug' => 'events', 'with_front' => false ),
		'menu_icon'    => 'dashicons-calendar-alt',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
	) );

	register_taxonomy( TAXONOMY, POST_TYPE, array(
		'labels' => array(
			'name'          => 'أنواع الفعاليات',
			'singular_name' => 'نوع الفعالية',
		),
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'hierarchical'      => true,
		'rewrite'           => false,
	) );

	foreach ( META_FIELDS as $field => $settings ) {
		$type = 'number' === $settings['control'] ? 'integer' : 'string';
		register_post_meta( POST_TYPE, META_PREFIX . $field, array(
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => true,
			'default'           => 'integer' === $type ? 0 : '',
			'sanitize_callback' => match ( $field ) {
				'registration_url', 'results_url' => static fn( $value ) => sanitize_url( $value, array( 'http', 'https' ) ),
				'recap_post_id' => 'absint',
				default         => 'sanitize_text_field',
			},
			'auth_callback'     => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
		) );
	}
}

function is_event_date( string $value ): bool {
	return 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts )
		&& checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] );
}

function event_status( string $start, string $end = '' ): string {
	$today = current_time( 'Y-m-d' );

	if ( $today < $start ) {
		return 'upcoming';
	}

	return $today > ( $end ?: $start ) ? 'past' : 'ongoing';
}
