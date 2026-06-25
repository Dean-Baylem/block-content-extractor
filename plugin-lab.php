<?php
/**
 * Plugin Name: Plugin Lab
 * Plugin URI:
 * Description: Testing ground for plugin development
 * Version: 1.0.0
 * Author:
 * Author URI:
 * License: GPL-2.0+
 * Text Domain: plugin-lab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Analyses blocks within a WordPress post.
 */
class Block_Analyser {

    /**
     * Get blocks from a post grouped by block name.
     *
     * @param int|false $post_id Post ID or false for current page.
     * @return array|WP_Error Blocks grouped by block name or WP_Error on failure.
     */
    public function get_grouped_blocks( $post_id = false ) {
        $post_id = $post_id ? $post_id : get_queried_object_id();
        $post    = get_post( $post_id );

        if ( ! $post ) {
            return new WP_Error( 'invalid_post', 'Post not found.' );
        }

        if ( empty( $post->post_content ) ) {
            return [];
        }

        $parsed  = $this->parse_blocks( $post->post_content );
        $flat    = $this->flatten_blocks( $parsed );
        return $this->group_blocks( $flat );
    }

    /**
     * Get all instances of a specific block from a post.
     *
     * @param string    $block_name Full block name e.g. 'core/paragraph'.
     * @param int|false $post_id    Post ID or false for current page.
     * @return array|WP_Error Array of matching block instances or WP_Error on failure.
     */
    public function get_blocks_by_name( $block_name, $post_id = false ) {
        $grouped = $this->get_grouped_blocks( $post_id );

        if ( is_wp_error( $grouped ) ) {
            return $grouped;
        }

        return $grouped[ $block_name ] ?? [];
    }

    /**
     * Parse raw post content into blocks.
     *
     * @param string $content Raw post content.
     * @return array Parsed blocks.
     */
    public function parse_blocks( $content ) {
        return parse_blocks( $content );
    }

    /**
     * Flatten nested blocks into a single array.
     *
     * @param array $blocks Array of blocks.
     * @return array Flattened array of blocks.
     */
    public function flatten_blocks( $blocks ) {
        $flat = [];

        foreach ( $blocks as $block ) {
            if ( empty( $block['blockName'] ) ) {
                continue;
            }

            $block['attrs'] = $this->decode_block_attributes( $block['attrs'] );
            $flat[]         = $block;

            if ( ! empty( $block['innerBlocks'] ) ) {
                $flat = array_merge( $flat, $this->flatten_blocks( $block['innerBlocks'] ) );
            }
        }

        return $flat;
    }

    /**
     * Group blocks by block name.
     *
     * @param array $blocks Flat array of blocks.
     * @return array Blocks grouped by block name.
     */
    public function group_blocks( $blocks ) {
        $grouped = [];

        foreach ( $blocks as $block ) {
            $name              = $block['blockName'];
            $grouped[ $name ][] = $block;
        }

        return $grouped;
    }

    /**
     * Decode all attributes in a block.
     *
     * @param array $attrs Block attributes.
     * @return array Decoded attributes.
     */
    public function decode_block_attributes( $attrs ) {
        return array_map( [ $this, 'decode_block_attribute' ], $attrs );
    }

    /**
     * Decode a potentially URL-encoded or JSON-encoded attribute value.
     *
     * @param mixed $value The value to decode.
     * @return mixed Decoded value or original if not decodable.
     */
    public function decode_block_attribute( $value ) {
        if ( empty( $value ) || ! is_string( $value ) ) {
            return $value;
        }

        $decoded = urldecode( $value );
        $json    = json_decode( $decoded, true );

        return json_last_error() === JSON_ERROR_NONE ? $json : $decoded;
    }
}