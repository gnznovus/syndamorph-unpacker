<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_native_square_grid_css(): string {
    return '.wp-block-group.sm-square-grid{width:100%}.wp-block-group.sm-square-grid>.wp-block-group{aspect-ratio:1;min-width:0;margin:0}';
}

function syndamorph_native_paragraph_wrap_css(): string {
    return 'p.sm-text-wrap-pretty{text-wrap:pretty}p.sm-text-wrap-wrap{text-wrap:wrap}';
}

function syndamorph_native_compact_css(): string {
    return file_get_contents(dirname(__DIR__).'/assets/production-compact.css');
}

/** Protect the exact source character before core applies smart punctuation to rendered post content. */
function syndamorph_native_literal_apostrophes(string $html,array $block): string {
    $classes=preg_split('/\s+/',(string)($block['attrs']['className']??''));
    if(!in_array('sm-literal-apostrophes',$classes,true)||!str_contains($html,"'"))return $html;
    $segments=wp_html_split($html);
    for($i=0,$count=count($segments);$i<$count;$i+=2){
        $segments[$i]=str_replace("'",'&#039;',$segments[$i]);
    }
    return implode('',$segments);
}

if(function_exists('add_filter')){
    syndamorph_runtime_add_filter('render_block_core/paragraph',__NAMESPACE__ . '\\syndamorph_native_literal_apostrophes',10,2);
    syndamorph_runtime_add_filter('render_block_core/heading',__NAMESPACE__ . '\\syndamorph_native_literal_apostrophes',10,2);
}

if(function_exists('add_action'))syndamorph_runtime_add_action('init',static function():void {
    register_block_style('core/group',array('name'=>'sm-compact-guarantee','label'=>__('Compact guarantee','syndamorph')));
    register_block_style('core/group',array('name'=>'sm-compact-booking','label'=>__('Compact booking summary','syndamorph')));
});

function syndamorph_native_text_smoothing_css(): string {
    // Chromium may otherwise paint RGB subpixel fringes on opaque text.
    // An identity filter requests grayscale compositing without recoloring the text.
    return ':is(p,h1,h2,h3,h4,h5,h6).sm-font-smoothing-grayscale{-webkit-font-smoothing:antialiased;filter:brightness(1)}';
}

function syndamorph_native_tile_aspect_css(): string {
    return '.wp-block-group.sm-aspect-4-3{width:100%;aspect-ratio:4/3}'.
        '.wp-block-group.sm-aspect-3-4{width:100%;aspect-ratio:3/4}';
}

function syndamorph_native_recorded_desktop_width_css(): string {
    return '@media(min-width:1024px){.wp-block-group.sm-recorded-desktop-width{min-width:1280px}}';
}

if(function_exists('add_action'))syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    wp_register_style('syndamorph-square-grid',false);
    wp_enqueue_style('syndamorph-square-grid');
    wp_add_inline_style('syndamorph-square-grid',syndamorph_native_square_grid_css());
    wp_register_style('syndamorph-paragraph-wrap',false);
    wp_enqueue_style('syndamorph-paragraph-wrap');
    wp_add_inline_style('syndamorph-paragraph-wrap',syndamorph_native_paragraph_wrap_css());
    wp_add_inline_style('syndamorph-paragraph-wrap',syndamorph_native_text_smoothing_css());
    wp_register_style('syndamorph-tile-aspect',false);
    wp_enqueue_style('syndamorph-tile-aspect');
    wp_add_inline_style('syndamorph-tile-aspect',syndamorph_native_tile_aspect_css());
    wp_register_style('syndamorph-production-compact',false);
    wp_enqueue_style('syndamorph-production-compact');
    wp_add_inline_style('syndamorph-production-compact',syndamorph_native_compact_css());
    wp_register_style('syndamorph-recorded-desktop-width',false);
    wp_enqueue_style('syndamorph-recorded-desktop-width');
    wp_add_inline_style('syndamorph-recorded-desktop-width',syndamorph_native_recorded_desktop_width_css());
});

function syndamorph_native_visibility_css(): string {
    return '@media(max-width:1023px){.sm-view-desktop{display:none!important}}'.
        '@media(min-width:1024px){.sm-view-compact,.sm-view-tablet,.sm-view-mobile{display:none!important}}'.
        '@media(max-width:599px){.sm-view-tablet{display:none!important}}'.
        '@media(min-width:600px){.sm-view-mobile{display:none!important}}';
}
