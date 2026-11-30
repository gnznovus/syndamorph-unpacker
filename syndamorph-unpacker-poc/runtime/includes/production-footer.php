<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_footer_css(): string {
    return (string)file_get_contents(dirname(__DIR__).'/assets/production-footer.css');
}

syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    $file='assets/production-footer.css';
    $plugin=dirname(__DIR__).'/syndamorph.php';
    wp_enqueue_style('syndamorph-recorded-footer',plugins_url($file,$plugin),array(),
        (string)filemtime(dirname($plugin).'/'.$file));
});
