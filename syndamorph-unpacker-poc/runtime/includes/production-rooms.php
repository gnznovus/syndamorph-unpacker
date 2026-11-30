<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_rooms_asset(string $filename): string {
    $path=dirname(__DIR__).'/assets/'.$filename;
    $content=is_readable($path)?file_get_contents($path):false;
    return is_string($content)?str_replace("\r\n","\n",$content):'';
}

function syndamorph_rooms_fingerprint(): string {
    return hash('sha256',syndamorph_rooms_asset('production-rooms.css')."\0".syndamorph_rooms_asset('production-rooms-view.js'));
}

syndamorph_runtime_add_action('enqueue_block_assets',static function():void {
    wp_enqueue_style('syndamorph-room-showcase',plugins_url('assets/production-rooms.css',dirname(__DIR__).'/syndamorph.php'),
        array(),syndamorph_rooms_fingerprint());
});
syndamorph_runtime_add_action('init',static function():void {
    wp_register_script('syndamorph-room-showcase',plugins_url('assets/production-rooms-view.js',dirname(__DIR__).'/syndamorph.php'),
        array(),syndamorph_rooms_fingerprint(),true);
});

syndamorph_runtime_add_filter('render_block_core/group',static function(string $html,array $block): string {
    $class=$block['attrs']['className']??'';
    if($class==='sm-rooms-layout'){
        wp_enqueue_script('syndamorph-room-showcase');
        return $html;
    }
    if(!in_array($class,array('sm-rooms-controls','sm-rooms-carousel','sm-rooms-category-header','sm-rooms-strip'),true)&&
        !preg_match('/^sm-rooms-(?:category|detail) sm-rooms-(?:category|detail)-[0-3]$/D',$class))return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    if(!$tags->next_tag('DIV'))return $html;
    if($class==='sm-rooms-carousel')$tags->set_attribute('data-sm-room-photo','0');
    elseif($class==='sm-rooms-category-header'){
        $tags->set_attribute('data-sm-room-category','');$tags->set_attribute('role','button');$tags->set_attribute('tabindex','0');
        $tags->set_attribute('aria-expanded','false');
    }elseif($class==='sm-rooms-strip'){
        $tags->set_attribute('tabindex','0');$tags->set_attribute('role','group');
        $tags->set_attribute('aria-label',__('Room categories','syndamorph'));
    }elseif(str_starts_with($class,'sm-rooms-category '))$tags->set_attribute('data-sm-room-active',str_ends_with($class,'-0')?'true':'false');
    elseif(str_starts_with($class,'sm-rooms-detail ')&&!str_ends_with($class,'-0'))$tags->set_attribute('hidden',true);
    elseif($class==='sm-rooms-controls'){
        $dots='';
        for($i=0;$i<3;$i++)$dots.='<button type="button" data-sm-room-dot="'.$i.'" aria-current="'.($i===0?'true':'false').'" aria-label="'.
            esc_attr(sprintf(__('Go to photo %d','syndamorph'),$i+1)).'"></button>';
        $pause=esc_attr(__('Pause slideshow','syndamorph'));$resume=esc_attr(__('Resume slideshow','syndamorph'));
        $controls='<div class="sm-rooms-dots">'.$dots.'</div>'.
            '<button type="button" class="sm-rooms-arrow" data-sm-room-previous aria-label="'.esc_attr(__('Previous photo','syndamorph')).'">←</button>'.
            '<button type="button" class="sm-rooms-arrow" data-sm-room-next aria-label="'.esc_attr(__('Next photo','syndamorph')).'">→</button>'.
            '<button type="button" data-sm-room-pause data-pause-label="'.$pause.'" data-resume-label="'.$resume.'" aria-label="'.$pause.'" aria-pressed="false"></button>';
        $at=strrpos($html,'</div>');
        return $at===false?$html:substr_replace($html,$controls,$at,0);
    }
    return $tags->get_updated_html();
},10,2);
