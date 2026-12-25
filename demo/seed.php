<?php
/**
 * Installs the local demo content. Invoke through WordPress Studio WP-CLI.
 */

namespace SCPC\Demo;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

use WP_CLI;

const DEMO_KEY = '_scpc_demo_key';

function existing_item( string $key, string $type ): int {
	$ids = get_posts( array(
		'post_type'      => $type,
		'post_status'    => 'attachment' === $type ? 'inherit' : array( 'draft', 'publish' ),
		'meta_key'       => DEMO_KEY,
		'meta_value'     => $key,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	return (int) ( $ids[0] ?? 0 );
}

function require_success( $value, string $label ) {
	if ( is_wp_error( $value ) ) {
		WP_CLI::error( $label . ': ' . $value->get_error_message() );
	}
	return $value;
}

function demo_media( string $filename, string $title, string $alt = '' ): int {
	$existing = existing_item( $filename, 'attachment' );
	if ( $existing ) {
		return $existing;
	}

	$temp = wp_tempnam( $filename );
	if ( ! $temp || ! copy( __DIR__ . '/assets/' . $filename, $temp ) ) {
		WP_CLI::error( 'Could not stage demo media: ' . $filename );
	}

	$id = media_handle_sideload( array( 'name' => $filename, 'tmp_name' => $temp ), 0, null, array(
		'post_title' => $title,
		'meta_input' => array( DEMO_KEY => $filename ),
	) );

	if ( is_file( $temp ) ) {
		unlink( $temp );
	}

	$id = require_success( $id, $filename );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return $id;
}

function demo_recap( int $image_id, int $attachment_id ): int {
	$id = existing_item( 'scpc-2023-recap', 'post' );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}

	$category = get_term_by( 'slug', 'competitions', 'category' );
	if ( ! $category ) {
		$inserted = require_success( wp_insert_term( 'مسابقات', 'category', array( 'slug' => 'competitions' ) ), 'Recap category' );
		$category = get_term( $inserted['term_id'], 'category' );
	}

	$lines = array(
		'شاركت يومي 23 و24 آب 2023 في المسابقة البرمجية السورية للجامعات <strong>SCPC</strong> ضمن فريق جامعة القلمون. تنافست فرق الجامعات في حل مسائل برمجية خلال وقت محدد.',
		'حصل فريقنا على <strong>تنويه شرفي (Honorable Mention)</strong>. خلال المسابقة وزعنا المسائل وتبادلنا الأفكار أثناء العمل على الحلول.',
		'<a href="https://acpcsb.acpc.global/SCPC2023/">لوحة النتائج الرسمية للمسابقة</a>',
		'<a href="' . esc_url( wp_get_attachment_url( $attachment_id ) ) . '">ملف تجريبي للفعالية (PDF)</a>',
	);
	$content = implode( "\n\n", array_map(
		static fn( $line ) => "<!-- wp:paragraph -->\n<p>$line</p>\n<!-- /wp:paragraph -->",
		$lines
	) );

	return (int) require_success( wp_insert_post( array(
		'ID'            => $id,
		'post_type'     => 'post',
		'post_name'     => 'scpc-2023-university-of-kalamoon',
		'post_title'    => 'من مشاركتي في المسابقة البرمجية السورية للجامعات | SCPC 2023',
		'post_content'  => $content,
		'post_category' => array( $category->term_id ),
		'post_date'     => '2023-08-24 12:00:00',
		'post_status'   => 'publish',
		'meta_input'    => array( DEMO_KEY => 'scpc-2023-recap', '_thumbnail_id' => $image_id ),
	), true ), 'SCPC 2023 recap' );
}

function demo_event( string $slug, string $type, array $event ): int {
	$id = existing_item( $slug, 'scpc_event' );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}

	$term = get_term_by( 'slug', $type, 'scpc_event_type' );
	if ( ! $term ) {
		WP_CLI::error( 'Event type missing: ' . $type );
	}

	$meta = $event['meta_input'] ?? array();
	$meta[ DEMO_KEY ] = $slug;
	$event['meta_input'] = $meta;

	// Save the metadata and taxonomy before publishing so the plugin validates the complete record.
	$id = require_success( wp_insert_post( array_merge( $event, array(
		'ID'          => $id,
		'post_type'   => 'scpc_event',
		'post_name'   => $slug,
		'post_status' => 'draft',
	) ), true ), $slug );

	require_success( wp_set_object_terms( $id, array( (int) $term->term_id ), 'scpc_event_type' ), $slug );
	require_success( wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true ), $slug );
	if ( 'publish' !== get_post_status( $id ) ) {
		WP_CLI::error( 'Demo event did not pass publication validation: ' . $slug );
	}
	return (int) $id;
}

$administrator = get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => 1 ) );
if ( ! post_type_exists( 'scpc_event' ) || ! $administrator ) {
	WP_CLI::error( 'Activate SCPC Events and run the import on an installed WordPress site.' );
}
wp_set_current_user( (int) $administrator[0] );

$default_post = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $default_post && 'Hello world!' === $default_post->post_title && 'publish' === $default_post->post_status ) {
	require_success( wp_update_post( array( 'ID' => $default_post->ID, 'post_status' => 'draft' ), true ), 'Starter post' );
}

$image = demo_media( 'scpc-2023-facebook.jpg', 'من أجواء SCPC 2023', 'متسابقون يعملون على حل المسائل البرمجية خلال SCPC 2023' );
$attachment = demo_media( 'scpc-2023-demo-attachment.pdf', 'ملف تجريبي للفعالية' );
$recap = demo_recap( $image, $attachment );

demo_event( 'scpc-2023', 'competition', array(
	'post_title'   => 'المسابقة البرمجية السورية للجامعات — SCPC 2023',
	'post_content' => 'شارك فريق جامعة القلمون في المسابقة البرمجية السورية للجامعات يومي 23 و24 آب 2023 وحصل على تنويه شرفي.',
	'post_excerpt' => 'مشاركة فريق جامعة القلمون وحصوله على تنويه شرفي.',
	'meta_input'   => array(
		'_scpc_start_date'    => '2023-08-23',
		'_scpc_end_date'      => '2023-08-24',
		'_scpc_results_url'   => 'https://acpcsb.acpc.global/SCPC2023/',
		'_scpc_recap_post_id' => $recap,
		'_thumbnail_id'      => $image,
	),
) );

demo_event( 'intro-to-competitive-programming-demo', 'workshop', array(
	'post_title'   => 'مقدمة في البرمجة التنافسية — ورشة تجريبية',
	'post_content' => 'فعالية افتراضية لعرض طريقة تصنيف الورشات وترتيبها على الموقع. يطبّق المشاركون في هذا المثال أساسيات قراءة المسائل واختيار الخوارزمية المناسبة.',
	'post_excerpt' => 'مثال محلي لورشة قادمة بدون تسجيل فعلي.',
	'meta_input'   => array(
		'_scpc_start_date' => current_datetime()->modify( '+14 days' )->format( 'Y-m-d' ),
		'_scpc_location'   => 'عن بعد',
	),
) );

WP_CLI::success( 'Installed SCPC 2023, its recap and media, and the demo workshop.' );
