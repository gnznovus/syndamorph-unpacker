<?php
namespace SyndaMorph\Unpacker\Runtime;

if (!defined('ABSPATH')) exit;

function syndamorph_tabs_panels($panels): ?array {
    if(!is_array($panels)||!array_is_list($panels)||count($panels)<2||count($panels)>6)return null;
    $result=array();
    foreach($panels as $panel){
        if(!is_array($panel)||array_diff(array_keys($panel),array('id','label','heading','body'))||
            !is_string($panel['id']??null)||preg_match('/^[a-z][a-z0-9-]{0,31}$/D',$panel['id'])!==1||
            isset($result[$panel['id']]))return null;
        $limits=array('label'=>80,'heading'=>160,'body'=>1600);
        $normalized=array('id'=>$panel['id']);
        foreach($limits as $field=>$limit){
            if(!is_string($panel[$field]??null)||trim($panel[$field])===''||mb_strlen(trim($panel[$field]))>$limit)return null;
            $normalized[$field]=trim($panel[$field]);
        }
        $result[$panel['id']]=$normalized;
    }
    return array_values($result);
}

function syndamorph_tabs_render(array $attributes): string {
    $panels=syndamorph_tabs_decode($attributes['panelData']??null);
    if($panels===null)return '';
    $escape=static fn(string $text): string => htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $component=$attributes['component']??'';
    static $fallback=0;
    $prefix=function_exists('wp_unique_id')?wp_unique_id('sm-tabs-'):'sm-tabs-'.(++$fallback);
    $appearance=($attributes['appearance']??null)==='standard'?' sm-tabs-standard':'';
    $markup='<div class="wp-block-syndamorph-tabs'.$appearance.'" data-sm-tabs'.
        (is_string($component)&&$component!==''?' data-sm-node="'.$escape($component).'"':'').'>';
    $markup.='<div class="sm-tabs-list" role="tablist" aria-label="Content tabs">';
    foreach($panels as $index=>$panel){
        $tab=$prefix.'-'.$panel['id'];
        $markup.='<button type="button" id="'.$escape($tab).'" role="tab" aria-controls="'.$escape($tab.'-panel').'"'.
            ' aria-selected="'.($index===0?'true':'false').'" tabindex="'.($index===0?'0':'-1').'">'.
            $escape($panel['label']).'</button>';
    }
    $markup.='</div>';
    foreach($panels as $index=>$panel){
        $tab=$prefix.'-'.$panel['id'];
        $markup.='<div class="sm-tabs-panel" id="'.$escape($tab.'-panel').'" role="tabpanel" aria-labelledby="'.
            $escape($tab).'" tabindex="0"'.($index===0?'':' hidden').'><h3>'.$escape($panel['heading']).
            '</h3><p>'.$escape($panel['body']).'</p></div>';
    }
    return $markup.'</div>';
}

/** Use a plain-text transport that WordPress's HTML attribute filter preserves. */
function syndamorph_tabs_decode($encoded): ?array {
    if(!is_string($encoded)||strlen($encoded)>64000)return null;
    $json=base64_decode($encoded,true);
    return $json===false?null:syndamorph_tabs_panels(json_decode($json,true,8));
}

function syndamorph_tabs_asset(string $name): string {
    $path=dirname(__DIR__).'/assets/'.$name;
    $content=is_readable($path)?file_get_contents($path):false;
    return is_string($content)?$content:'';
}

function syndamorph_tabs_register(): void {
    $plugin=dirname(__DIR__).'/syndamorph.php';
    $url=static fn(string $name): string => plugins_url('assets/'.$name,$plugin);
    $version=static fn(string $name): string => (string)filemtime(dirname(__DIR__).'/assets/'.$name);
    wp_register_script('syndamorph-tabs-editor',$url('production-tabs-editor.js'),
        array('wp-blocks','wp-element','wp-components','wp-block-editor'),$version('production-tabs-editor.js'),true);
    wp_register_script('syndamorph-tabs-view',$url('production-tabs-view.js'),array(),$version('production-tabs-view.js'),true);
    wp_register_style('syndamorph-tabs',$url('production-tabs.css'),array(),$version('production-tabs.css'));
    register_block_type('syndamorph/tabs',array(
        'api_version'=>3,'title'=>'Content Tabs','category'=>'design','supports'=>array('html'=>false),
        'attributes'=>array('panelData'=>array('type'=>'string','default'=>''),'component'=>array('type'=>'string'),
            'appearance'=>array('type'=>'string','enum'=>array('standard'))),
        'editor_script'=>'syndamorph-tabs-editor','view_script'=>'syndamorph-tabs-view','style'=>'syndamorph-tabs',
        'render_callback'=>__NAMESPACE__ . '\\syndamorph_tabs_render',
    ));
}

if(function_exists('add_action'))syndamorph_runtime_add_action('init',__NAMESPACE__ . '\\syndamorph_tabs_register');
