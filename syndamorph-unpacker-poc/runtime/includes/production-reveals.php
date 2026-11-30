<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_reveal_layout_css(): string {
    $file=dirname(__DIR__).'/assets/production-reveal-layout.css';
    $css=is_readable($file)?file_get_contents($file):false;
    return is_string($css)?str_replace("\r\n","\n",$css):'';
}

syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    wp_register_style('syndamorph-reveal-layout',false,array(),null);
    wp_enqueue_style('syndamorph-reveal-layout');
    wp_add_inline_style('syndamorph-reveal-layout',syndamorph_reveal_layout_css());
});

syndamorph_runtime_add_filter('render_block_core/group',static function(string $html,array $block): string {
    if(!preg_match('/^sm-reveal-card sm-reveal-id-([a-f0-9]{24})$/D',$block['attrs']['className']??'',$match))return $html;
    $caption=$block['innerBlocks'][0]['innerBlocks'][0]['innerHTML']??'';
    $label=trim(wp_strip_all_tags(html_entity_decode($caption,ENT_QUOTES,'UTF-8')));
    if($label===''||mb_strlen($label)>180)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    if(!$tags->next_tag('DIV'))return $html;
    $tags->set_attribute('data-sm-reveal-card',$match[1]);
    $tags->set_attribute('tabindex','0');
    $tags->set_attribute('role','group');
    $tags->set_attribute('aria-label',$label);
    return $tags->get_updated_html();
},10,2);
