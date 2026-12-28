<?php

namespace UplinkFontManagerForBricks;

use Bricks\Custom_Fonts;

defined( 'ABSPATH' ) || exit;

/**
 * Add enabled Bricks families to WordPress' native typography presets.
 *
 * IDs keep saved block selections stable when a family is renamed.
 * Existing theme presets and unrelated settings remain intact.
 *
 * @param \WP_Theme_JSON_Data $theme_json Theme settings supplied by WordPress.
 * @return \WP_Theme_JSON_Data
 */
function block_editor_font_presets( \WP_Theme_JSON_Data $theme_json ): \WP_Theme_JSON_Data {
	if ( ! is_callable( [ Custom_Fonts::class, 'get_custom_fonts' ] ) ) {
		return $theme_json;
	}
	$data = $theme_json->get_data();
	$families = $data['settings']['typography']['fontFamilies']['theme'] ?? [];
	$slugs = array_column( $families, 'slug' );
	$added = false;
	foreach ( active_families() as [ $post, $font, $settings ] ) {
		$slug = 'ufmfb-' . $post->ID;
		if ( ! $settings['enabled'] || in_array( $slug, $slugs, true ) ) {
			continue;
		}
		$families[] = [
			'name' => html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ),
			'slug' => $slug,
			'fontFamily' => family_stack( $post, $settings ),
		];
		$slugs[] = $slug;
		$added = true;
	}
	if ( ! $added ) {
		return $theme_json;
	}
	return $theme_json->update_with( [
		'version' => 3,
		'settings' => [ 'typography' => [ 'fontFamilies' => $families ] ],
	] );
}
add_filter( 'wp_theme_json_data_theme', __NAMESPACE__ . '\\block_editor_font_presets', 20 );

/**
 * Load font faces and custom properties in the block editor content iframe.
 *
 * Reuse Bricks' CSS rather than registering a second set of font files. Only
 * font declarations and variables are added, leaving editor UI typography alone.
 */
function enqueue_block_editor_fonts(): void {
	if ( ! is_admin() || ! is_callable( [ Custom_Fonts::class, 'get_custom_fonts' ] ) ) {
		return;
	}
	$css = '';
	foreach ( active_families() as [ $post, $font, $settings ] ) {
		$css .= transform_faces( $font['fontFaces'], $settings );
		$css .= family_extra_css( $post, $settings );
	}
	if ( $css === '' ) {
		return;
	}
	wp_register_style( 'ufmfb-block-fonts', false, [], VERSION );
	wp_enqueue_style( 'ufmfb-block-fonts' );
	wp_add_inline_style( 'ufmfb-block-fonts', $css );
}
add_action( 'enqueue_block_assets', __NAMESPACE__ . '\\enqueue_block_editor_fonts', 20 );
