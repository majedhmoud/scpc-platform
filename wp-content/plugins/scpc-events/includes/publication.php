<?php

namespace SCPC\Events;

defined( 'ABSPATH' ) || exit;

function requires_complete_event( string $status ): bool {
	return in_array( $status, array( 'publish', 'future', 'private' ), true );
}

function event_field( int $post_id, array $incoming, string $field ): string {
	$key = META_PREFIX . $field;

	return array_key_exists( $key, $incoming )
		? trim( (string) $incoming[ $key ] )
		: (string) get_post_meta( $post_id, $key, true );
}

function publication_error( int $post_id, string $title, string $content, array $meta, array $terms ): ?\WP_Error {
	if ( '' === trim( $title ) || '' === trim( wp_strip_all_tags( $content ) ) ) {
		return invalid_event( 'أضف عنوانا ووصفا للفعالية قبل النشر.' );
	}

	$type = 1 === count( $terms ) ? get_term( (int) reset( $terms ), TAXONOMY ) : null;

	if ( ! $type instanceof \WP_Term || ! isset( EVENT_TYPES[ $type->slug ] ) ) {
		return invalid_event( 'اختر نوعا واحدا للفعالية، مسابقة أو ورشة.' );
	}

	$start = event_field( $post_id, $meta, 'start_date' );
	$end   = event_field( $post_id, $meta, 'end_date' );

	if ( ! is_event_date( $start ) || ( '' !== $end && ( ! is_event_date( $end ) || $end < $start ) ) ) {
		return invalid_event( 'أدخل تاريخ بداية صالحا. إذا أضفت تاريخ نهاية، لازم يكون من يوم البداية أو بعده.' );
	}

	foreach ( array( 'registration_url', 'results_url' ) as $field ) {
		$url = event_field( $post_id, $meta, $field );

		if ( '' !== $url ) {
			$parts = wp_parse_url( $url );
			if ( empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'https', 'http' ), true ) ) {
				return invalid_event( 'أدخل رابط تسجيل أو نتائج كاملا يبدأ بـ https:// أو http://.' );
			}
		}
	}

	$recap_id = (int) event_field( $post_id, $meta, 'recap_post_id' );
	$recap    = $recap_id ? get_post( $recap_id ) : null;

	if ( $recap_id && ( ! $recap || 'post' !== $recap->post_type || 'publish' !== $recap->post_status ) ) {
		return invalid_event( 'معرّف التغطية لازم يكون لمقال منشور بالموقع.' );
	}

	return null;
}

function invalid_event( string $message ): \WP_Error {
	return new \WP_Error( 'scpc_invalid_event', $message, array( 'status' => 400 ) );
}

function stored_event_types( int $post_id ): array {
	$terms = wp_get_object_terms( $post_id, TAXONOMY, array( 'fields' => 'ids' ) );
	return is_array( $terms ) ? $terms : array();
}

function validate_rest_write( object $prepared, \WP_REST_Request $request ): object {
	$post_id  = (int) $request['id'];
	$existing = $post_id ? get_post( $post_id ) : null;
	$status   = $prepared->post_status ?? $existing->post_status ?? 'draft';

	if ( ! requires_complete_event( $status ) ) {
		return $prepared;
	}

	$error = publication_error(
		$post_id,
		$prepared->post_title ?? $existing->post_title ?? '',
		$prepared->post_content ?? $existing->post_content ?? '',
		(array) ( $request['meta'] ?? array() ),
		(array) ( $request[ TAXONOMY ] ?? stored_event_types( $post_id ) )
	);

	return $error ?? $prepared;
}

function guard_non_rest_publication( array $data, array $postarr, array $original ): array {
	if (
		POST_TYPE !== $data['post_type']
		|| ! requires_complete_event( $data['post_status'] )
	) {
		return $data;
	}

	// The core REST controller validates the merged request before saving the post.
	if ( wp_is_rest_endpoint() ) {
		return $data;
	}

	$post_id = (int) ( $postarr['ID'] ?? 0 );
	$terms   = $original['tax_input'][ TAXONOMY ] ?? stored_event_types( $post_id );
	$error   = publication_error(
		$post_id,
		wp_unslash( $data['post_title'] ),
		wp_unslash( $data['post_content'] ),
		(array) ( $original['meta_input'] ?? array() ),
		(array) $terms
	);

	if ( $error ) {
		$data['post_status'] = 'draft';
	}

	return $data;
}
