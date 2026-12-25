<?php
/**
 * Title: SCPC header
 * Slug: scpc-platform/header
 * Inserter: no
 */

$scpc_links = array(
	array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ),
);

$scpc_archive_url = get_post_type_archive_link( 'scpc_event' );

if ( $scpc_archive_url ) {
	$scpc_links[] = array( 'label' => 'المسابقات', 'url' => add_query_arg( 'type', 'competition', $scpc_archive_url ) );
	$scpc_links[] = array( 'label' => 'الورشات', 'url' => add_query_arg( 'type', 'workshop', $scpc_archive_url ) );
}
?>
<!-- wp:group {"className":"scpc-header","layout":{"type":"default"}} -->
<div class="wp-block-group scpc-header">
	<!-- wp:site-title {"level":0} /-->

	<!-- wp:navigation {"overlayMenu":"never","className":"scpc-nav","ariaLabel":"التنقل الرئيسي","layout":{"type":"flex","justifyContent":"center"}} -->
	<?php foreach ( $scpc_links as $scpc_link ) : ?>
		<?php echo get_comment_delimited_block_content( 'core/navigation-link', $scpc_link, '' ); ?>
	<?php endforeach; ?>
	<!-- /wp:navigation -->
</div>
<!-- /wp:group -->
