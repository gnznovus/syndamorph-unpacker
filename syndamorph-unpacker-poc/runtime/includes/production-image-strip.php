<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_image_strip_css(): string {
    return '.wp-block-group.sm-source-image-strip{display:block;box-sizing:border-box;width:100%;max-width:100%;margin:0;background:#fff;padding:56px 60px 64px}'.
        '.sm-source-image-strip>.wp-block-image{display:block;max-width:none;margin:0}'.
        '.sm-source-image-strip>.wp-block-image>img{display:block;width:100%;height:auto;max-width:100%}'.
        '.wp-block-group.sm-source-image-strip:focus-visible{outline:2px solid #333;outline-offset:-2px}'.
        '@media(max-width:1023px){.wp-block-group.sm-source-image-strip{overflow-x:auto;scrollbar-width:none;padding:40px 0 48px 20px}'.
        '.sm-source-image-strip>.wp-block-image{width:max-content}'.
        '.sm-source-image-strip>.wp-block-image>img{box-sizing:content-box;width:auto;max-width:none;height:180px;padding-right:20px}}';
}

if(function_exists('add_action')){
    syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
        wp_register_style('syndamorph-source-image-strip',false,array(),null);
        wp_enqueue_style('syndamorph-source-image-strip');
        wp_add_inline_style('syndamorph-source-image-strip',syndamorph_image_strip_css());
    });
    syndamorph_runtime_add_filter('render_block_core/group',static function(string $html,array $block):string {
        if(($block['attrs']['className']??null)!=='sm-source-image-strip')return $html;
        $tags=new \WP_HTML_Tag_Processor($html);
        if($tags->next_tag()&&$tags->has_class('sm-source-image-strip')){
            $tags->set_attribute('tabindex','0');
            $tags->set_attribute('role','group');
            $tags->set_attribute('aria-label',__('Scrollable artwork','syndamorph'));
        }
        return $tags->get_updated_html();
    },10,2);
    syndamorph_runtime_add_filter('render_block_core/image',static function(string $html,array $block):string {
        if(!in_array($block['attrs']['className']??null,array('sm-source-strip-image','sm-source-linked-image','sm-source-compact-badge','sm-source-footer-logo'),true))return $html;
        $id=$block['attrs']['id']??null;
        $hash=is_int($id)?get_post_meta($id,'_syndamorph_source_strip_sha256',true):null;
        $tags=new \WP_HTML_Tag_Processor($html);
        if(is_string($hash)&&preg_match('/^[a-f0-9]{64}$/D',$hash)&&
            $tags->next_tag('IMG')&&$tags->get_attribute('src')===wp_get_attachment_url($id)){
            $tags->set_attribute('data-sm-source-image',$id.':'.$hash);
        }
        return $tags->get_updated_html();
    },10,2);
    syndamorph_runtime_add_filter('wp_content_img_tag',static function(string $html):string {
        if(!str_contains($html,'data-sm-source-image'))return $html;
        $tags=new \WP_HTML_Tag_Processor($html);
        if(!$tags->next_tag('IMG'))return $html;
        $image=syndamorph_image_strip_attachment($tags);
        if($image!==null){
            $tags->remove_attribute('srcset');
            $tags->remove_attribute('sizes');
        }
        return $tags->get_updated_html();
    },99);
}
