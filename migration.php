<?php

namespace UplinkFontManagerForBricks;

defined( 'ABSPATH' ) || exit;

/** Preserve settings from pre-directory builds. Legacy names are read only here. */
function migrate_legacy_settings(): void {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'ufmfb_migrated_legacy_settings', false ) ) {
		return;
	}
	foreach ( [ 'bvf_block_google' => 'ufmfb_block_google', 'bvf_acss_roles' => 'ufmfb_acss_roles' ] as $old => $new ) {
		$missing = new \stdClass();
		$value = get_option( $old, $missing );
		if ( $value !== $missing ) {
			// add_option deliberately preserves any setting already saved under the new name.
			add_option( $new, $value, '', false );
		}
	}
	foreach ( [ '_bvf_family_settings' => META, '_bvf_woff2_conversion' => CONVERSION_META ] as $old => $new ) {
		$ids = get_posts( [ 'post_type' => [ 'attachment', defined( 'BRICKS_DB_CUSTOM_FONTS' ) ? BRICKS_DB_CUSTOM_FONTS : 'bricks_fonts' ], 'post_status' => [ 'publish', 'trash', 'inherit', 'private', 'draft', 'pending', 'future' ],
			'posts_per_page' => -1, 'fields' => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration of settings from pre-directory builds.
			'meta_key' => $old,
		] );
		foreach ( $ids as $id ) {
			if ( ! metadata_exists( 'post', $id, $new ) ) {
				add_post_meta( $id, $new, wp_slash( get_post_meta( $id, $old, true ) ), true );
			}
		}
	}
	add_option( 'ufmfb_migrated_legacy_settings', true, '', false );
}
add_action( 'init', __NAMESPACE__ . '\migrate_legacy_settings', 50 );
