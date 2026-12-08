<?php

namespace UplinkFontManagerForBricks;

defined( 'ABSPATH' ) || exit;

/** Decode, validate the complete request shape, and sanitize fields before dispatch. */
function clean_request( string $payload ) {
	if ( strlen( $payload ) > MB_IN_BYTES ) {
		return failure( 'The font request is too large.' );
	}
	$input = json_decode( $payload, true, 16 );
	if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $input ) || array_is_list( $input ) ) {
		return failure( 'Invalid font request JSON.' );
	}
	$text = [ 'type' => 'string', 'maxLength' => 600 ];
	$id = [ 'type' => [ 'integer', 'string' ], 'pattern' => '^[0-9]{1,18}$', 'minimum' => 0 ];
	$source = [ 'type' => [ 'integer', 'string' ], 'minimum' => 1,
		'pattern' => '^(?:[1-9][0-9]{0,17}|bricks/fonts/google/[1-9][0-9]*/[a-zA-Z0-9_-]+\.(?:woff2|woff|ttf))$' ];
	$boolean = [ 'type' => 'boolean' ];
	$list = [ 'type' => 'array', 'maxItems' => 200, 'items' => $text ];
	$settings = [ 'type' => 'object', 'additionalProperties' => false, 'properties' => [
		'enabled' => $boolean, 'preload' => $boolean,
		'display' => [ 'type' => 'string', 'enum' => [ 'swap', 'optional', 'fallback', 'block', 'auto' ] ],
		'variable' => $text, 'fallback' => [ 'type' => 'string', 'maxLength' => 2200 ],
		'roles' => [ 'type' => 'array', 'maxItems' => 2, 'items' => [ 'type' => 'string', 'enum' => array_keys( ROLES ) ] ],
		'metrics' => [ 'type' => 'object', 'additionalProperties' => false, 'properties' => [
			'local' => [ 'type' => 'string', 'enum' => array_keys( LOCAL_FONTS ) ],
			'size' => [ 'type' => 'number', 'minimum' => 25, 'maximum' => 400 ],
			'ascent' => [ 'type' => 'number', 'minimum' => 1, 'maximum' => 400 ],
			'descent' => [ 'type' => 'number', 'minimum' => 0, 'maximum' => 400 ],
			'gap' => [ 'type' => 'number', 'minimum' => 0, 'maximum' => 400 ],
		] ],
	] ];
	$family = [ 'id' => $id, 'name' => $text, 'settings' => $settings,
		'revision' => [ 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$' ] ];
	$actions = [
		'read' => [ 'native' => $boolean ],
		'settings' => [ 'blockGoogle' => $boolean ],
		'upload-files' => [], 'google-list' => [],
		'convert-file' => [ 'source' => $id, 'sha256' => [ 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$' ] ],
		'save' => array_merge( $family, [ 'faces' => [ 'type' => 'array', 'maxItems' => 160, 'items' => [
			'type' => 'object', 'additionalProperties' => false, 'required' => [ 'min', 'max', 'style', 'sources' ], 'properties' => [
				'min' => [ 'type' => [ 'number', 'string' ], 'pattern' => '^\d+(?:\.\d+)?$', 'minimum' => 1, 'maximum' => 1000 ],
				'max' => [ 'type' => [ 'number', 'string' ], 'pattern' => '^\d+(?:\.\d+)?$', 'minimum' => 1, 'maximum' => 1000 ],
				'style' => [ 'type' => 'string', 'enum' => [ 'normal', 'italic', 'oblique' ] ],
				'unicode' => [ 'type' => 'string', 'maxLength' => 4000 ],
				'sources' => [ 'type' => 'object', 'additionalProperties' => false, 'properties' => array_fill_keys( FORMATS, $source ) ],
			],
		] ] ] ),
		'google-save' => array_merge( $family, [ 'cuts' => $list, 'subsets' => $list, 'variable' => $boolean ] ),
		'delete-files' => [ 'files' => [ 'type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => [
			'type' => 'object', 'additionalProperties' => false, 'required' => [ 'id', 'families' ],
			'properties' => [ 'id' => $source, 'families' => [ 'type' => 'array', 'maxItems' => 10000, 'items' => $id ] ],
		] ] ],
		'trash' => array_intersect_key( $family, array_flip( [ 'id', 'revision' ] ) ),
		'restore' => array_intersect_key( $family, array_flip( [ 'id', 'revision' ] ) ),
	];
	$op = $input['op'] ?? null;
	if ( ! is_string( $op ) || ! isset( $actions[ $op ] ) ) {
		return failure( 'Unknown font action.' );
	}
	$required = [ 'save' => [ 'name', 'faces' ], 'google-save' => [ 'name', 'cuts', 'subsets' ],
		'convert-file' => [ 'source', 'sha256' ], 'settings' => [ 'blockGoogle' ],
		'delete-files' => [ 'files' ], 'trash' => [ 'id', 'revision' ], 'restore' => [ 'id', 'revision' ] ];
	$schema = [ 'required' => array_merge( [ 'op' ], $required[ $op ] ?? [] ), 'type' => 'object', 'additionalProperties' => false,
		'properties' => array_merge( [ 'op' => [ 'type' => 'string', 'enum' => [ $op ] ] ], $actions[ $op ] ) ];
	$valid = rest_validate_value_from_schema( $input, $schema, 'payload' );
	if ( is_wp_error( $valid ) ) {
		return failure( 'Invalid font request: ' . $valid->get_error_message() );
	}
	$input = rest_sanitize_value_from_schema( $input, $schema );
	if ( is_wp_error( $input ) ) {
		return $input;
	}
	// Preserve JSON syntax during decoding, then sanitize the actual text values.
	array_walk_recursive( $input, static function ( &$value ) {
		if ( is_string( $value ) ) {
			$value = sanitize_text_field( $value );
		}
	} );
	if ( isset( $input['settings'] ) ) {
		$input['settings'] = clean_settings( $input['settings'] );
	}
	return $input;
}

/** Accept only flat, genuine PHP uploads; never trust client MIME types or paths. */
function clean_uploads( array $files ) {
	if ( count( $files ) > 160 ) {
		return failure( 'Too many font uploads.' );
	}
	$clean = [];
	foreach ( $files as $key => $file ) {
		if ( ! preg_match( '/^face_\d{1,3}(?:_(?:woff2|woff|ttf|otf|eot))?$/D', (string) $key )
			|| ! is_array( $file ) || ! is_string( $file['name'] ?? null )
			|| ! is_string( $file['tmp_name'] ?? null ) || ! is_int( $file['error'] ?? null )
			|| $file['error'] !== UPLOAD_ERR_OK || ! is_int( $file['size'] ?? null )
			|| $file['size'] < 1 || $file['size'] > \Bricks\Abilities\Fonts::MAX_FILE_BYTES
			|| ! is_uploaded_file( $file['tmp_name'] ) ) {
			return failure( 'Invalid font upload.' );
		}
		$name = sanitize_file_name( $file['name'] );
		if ( ! in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), FORMATS, true ) ) {
			return failure( 'Unsupported font upload format.' );
		}
		$clean[ $key ] = [ 'name' => $name, 'tmp_name' => $file['tmp_name'], 'error' => UPLOAD_ERR_OK, 'size' => $file['size'] ];
	}
	return $clean;
}
