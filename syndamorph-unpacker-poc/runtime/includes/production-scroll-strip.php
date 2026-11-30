<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_scroll_strip_css(): string {
    return '.wp-block-group.sm-scroll-strip{display:flex;flex-flow:row nowrap;align-items:stretch;'.
        'gap:12px;padding-inline-end:20px;width:100%;min-width:0;max-width:100%;box-sizing:border-box;'.
        'overflow-x:auto;scrollbar-width:none;scroll-snap-type:x mandatory}'.
        '.wp-block-group.sm-scroll-strip>:is(.wp-block-group){flex:0 0 80%;min-width:0;max-width:80%;'.
        'margin-inline:0;scroll-snap-align:start}'.
        '.wp-block-group.sm-scroll-strip:focus-visible{outline:2px solid currentColor;outline-offset:-2px}';
}

if(function_exists('add_filter'))syndamorph_runtime_add_filter('render_block_core/group',static function(string $html): string {
    if(!str_contains($html,'sm-scroll-strip')||!class_exists('WP_HTML_Tag_Processor'))return $html;
    $tag=new \WP_HTML_Tag_Processor($html);
    if(!$tag->next_tag()||!$tag->has_class('sm-scroll-strip'))return $html;
    $tag->set_attribute('tabindex','0');
    $tag->set_attribute('role','group');
    $tag->set_attribute('aria-label',__('Scrollable cards','syndamorph'));
    return $tag->get_updated_html();
});

if(function_exists('add_action'))syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    wp_register_style('syndamorph-scroll-strip',false);
    wp_enqueue_style('syndamorph-scroll-strip');
    wp_add_inline_style('syndamorph-scroll-strip',syndamorph_scroll_strip_css());
});

/** Measure the scroll strip in either the approved sketch or WordPress preview. */
