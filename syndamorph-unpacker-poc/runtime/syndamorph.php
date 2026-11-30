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

/** The producer owns shared block registrations whenever it is loaded.
 * Bundled helpers stay private and are also available for portable validation.
 */
function syndamorph_runtime_owns_components(): bool {
    return !function_exists('syndamorph_scope_document') && !function_exists('syndamorph_runtime_components');
}

function syndamorph_runtime_add_action(...$args): void {
    if (syndamorph_runtime_owns_components()) {
        \add_action(...$args);
    }
}

function syndamorph_runtime_add_filter(...$args): void {
    if (syndamorph_runtime_owns_components()) {
        \add_filter(...$args);
    }
}

function syndamorph_runtime_components(): array {
    $components = require __DIR__ . '/components.php';
    if (syndamorph_runtime_owns_components()) {
        return $components;
    }
    // Portable canvas and document CSS are still owned by Unpacker.
    // In producer mode, only advertise known V1 block contracts that are actually registered.
    $registry = \WP_Block_Type_Registry::get_instance();
    foreach (array(
        'recorded-header' => 'navigation',
        'booking-summary' => 'copy',
        'desktop-offer' => 'copy',
        'recorded-newsletter' => 'profile',
        'tabs' => 'panelData',
    ) as $name => $attribute) {
        $block = $registry->get_registered('syndamorph/' . $name);
        if (!$block || !is_callable($block->render_callback) ||
            !isset($block->attributes[$attribute])) {
            unset($components[$name]);
        }
    }
    if (!function_exists('syndamorph_rooms_asset')) {
        unset($components['rooms']);
    }
    if (!function_exists('syndamorph_native_visibility_css') ||
        !function_exists('syndamorph_native_square_grid_css')) {
        unset($components['native-layout']);
    }
    return $components;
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
    foreach (array('header', 'booking', 'offer', 'newsletter', 'rooms', 'tabs',
        'footer', 'views', 'scroll-strip', 'disclosures', 'linked-image', 'image-strip', 'reveals') as $name) {
        require_once __DIR__ . '/includes/production-' . $name . '.php';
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
        if (syndamorph_runtime_owns_components()) {
            wp_register_style('syndamorph-runtime-variants', false);
            wp_enqueue_style('syndamorph-runtime-variants');
            wp_add_inline_style('syndamorph-runtime-variants', syndamorph_native_visibility_css());
        }
        $post = is_singular('page') ? get_queried_object() : null;
        if ($post instanceof WP_Post && get_post_meta($post->ID, '_sm_portable_canvas', true) !== 'production-v1') {
            syndamorph_runtime_enqueue_document_css($post);
        }
    });
});
