<?php
namespace SyndaMorph\Unpacker\Runtime;

use WP_Post;

/**
 * Plugin Name: SyndaMorph Runtime
 * Description: Renders installed Gutenberg components and isolated portable pages.
 * Version: 0.1.0
 * Requires at least: 6.7
 * Requires PHP: 8.1
 */
if (!defined('ABSPATH')) {
    exit;
}

function syndamorph_runtime_components(): array {
    if (function_exists('syndamorph_scope_document')) {
        return array();
    }
    return require __DIR__ . '/components.php';
}

function syndamorph_runtime_enqueue_document_css(WP_Post $post): void {
    $css = get_post_meta($post->ID, '_sm_portable_css', true);
    if (is_string($css) && $css !== '') {
        wp_register_style('syndamorph-portable-document', false);
        wp_enqueue_style('syndamorph-portable-document');
        wp_add_inline_style('syndamorph-portable-document', $css);
    }
}

function syndamorph_runtime_enqueue_pattern_typography(): void {
    // Unsynced insertions contain the original blocks with no Pattern back-reference.
    // Font faces are available for those copies and only fetched when a block uses them.
    $patterns = get_posts(array(
        'post_type' => 'wp_block', 'post_status' => 'publish', 'numberposts' => -1,
        'fields' => 'ids', 'meta_key' => '_sm_portable_css', 'orderby' => 'ID', 'order' => 'ASC',
    ));
    if (!$patterns) {
        return;
    }
    update_meta_cache('post', $patterns);
    $rules = array();
    foreach ($patterns as $id) {
        $css = (string) get_post_meta($id, '_sm_portable_css', true);
        if (preg_match_all('/(?:@font-face|\.has-[a-z][a-z0-9-]{0,63}-font-family)\{[^{}]+\}/', $css, $matches)) {
            foreach ($matches[0] as $rule) {
                $rules[$rule] = true;
            }
        }
    }
    if ($rules) {
        wp_register_style('syndamorph-portable-pattern-fonts', false);
        wp_enqueue_style('syndamorph-portable-pattern-fonts');
        wp_add_inline_style('syndamorph-portable-pattern-fonts', implode('', array_keys($rules)));
    }
}

add_action('plugins_loaded', static function (): void {
    if (function_exists('syndamorph_scope_document')) {
        return;
    }
    foreach (array('header', 'booking', 'offer', 'newsletter', 'rooms', 'tabs',
        'footer', 'views', 'scroll-strip', 'disclosures', 'linked-image', 'image-strip', 'reveals') as $name) {
        require __DIR__ . '/includes/production-' . $name . '.php';
    }
    add_filter('template_include', static function (string $template): string {
        if (is_singular('page') && get_post_meta(get_queried_object_id(), '_sm_portable_canvas', true) === 'production-v1') {
            return __DIR__ . '/canvas.php';
        }
        return $template;
    });
    add_action('enqueue_block_assets', static function (): void {
        if (!is_admin() || !function_exists('get_current_screen')) {
            return;
        }
        $screen = get_current_screen();
        $post = $GLOBALS['post'] ?? null;
        if (!$screen || !$screen->is_block_editor() || !$post instanceof WP_Post) {
            return;
        }
        syndamorph_runtime_enqueue_pattern_typography();
        syndamorph_runtime_enqueue_document_css($post);
    });
    add_action('wp_enqueue_scripts', static function (): void {
        syndamorph_runtime_enqueue_pattern_typography();
        wp_register_style('syndamorph-runtime-variants', false);
        wp_enqueue_style('syndamorph-runtime-variants');
        wp_add_inline_style('syndamorph-runtime-variants', syndamorph_native_visibility_css());
        $post = is_singular('page') ? get_queried_object() : null;
        if ($post instanceof WP_Post && get_post_meta($post->ID, '_sm_portable_canvas', true) !== 'production-v1') {
            syndamorph_runtime_enqueue_document_css($post);
        }
    });
});
