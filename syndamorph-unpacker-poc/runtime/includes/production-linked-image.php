<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_linked_editorial_css(): string {
    $file=dirname(__DIR__).'/assets/production-linked-editorial.css';
    $css=is_readable($file)?file_get_contents($file):false;
    return is_string($css)?str_replace("\r\n","\n",$css):'';
}

syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    wp_register_style('syndamorph-linked-editorial',false,array(),null);
    wp_enqueue_style('syndamorph-linked-editorial');
    wp_add_inline_style('syndamorph-linked-editorial',syndamorph_linked_editorial_css());
});

/** Match the measured column spans, ordered text roles, and compact stack. */
