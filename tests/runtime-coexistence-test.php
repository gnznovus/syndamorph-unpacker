<?php
declare(strict_types=1);

// Exercise actual bundled component files with WordPress hook/registry stubs.
// Each mode runs in a fresh PHP process, as real activation order changes requests.
define('ABSPATH', '/test/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
$GLOBALS['wp_version'] = '6.7';
$GLOBALS['hooks'] = $GLOBALS['blocks'] = $GLOBALS['cron'] = array();
$GLOBALS['deactivation'] = null;

function check($value, string $message): void { if (!$value) throw new RuntimeException($message); }
function add_action($hook, $callback, $priority = 10, $accepted = 1): void {
    $GLOBALS['hooks'][$hook][$priority][] = $callback;
}
function add_filter(...$args): void { add_action(...$args); }
function fire(string $hook): void {
    $priority = PHP_INT_MIN;
    while (true) {
        $remaining = array_filter(array_keys($GLOBALS['hooks'][$hook] ?? array()), static fn($p) => $p > $priority);
        if (!$remaining) return;
        $priority = min($remaining);
        foreach ($GLOBALS['hooks'][$hook][$priority] as $callback) {
            check(is_callable($callback), 'Uncallable hook on ' . $hook);
            $callback();
        }
    }
}
function plugin_dir_path($file): string { return dirname($file) . '/'; }
function register_deactivation_hook($file, $callback): void { $GLOBALS['deactivation'] = $callback; }
function wp_next_scheduled($hook) { return $GLOBALS['cron'][$hook] ?? false; }
function wp_schedule_event($time, $schedule, $hook): void { $GLOBALS['cron'][$hook] = $time; }
function wp_clear_scheduled_hook($hook): void { unset($GLOBALS['cron'][$hook]); }
function wp_register_script(...$args): void {}
function wp_register_style(...$args): void {}
function wp_add_inline_script(...$args): void {}
function register_block_style(...$args): void {}
function plugins_url($path, $plugin): string { return 'https://example.test/' . $path; }
function wp_json_encode($data, $flags = 0) { return json_encode($data, $flags); }
function __($text, $domain = '') { return $text; }
function is_singular($type): bool { return $type === 'page'; }
function get_queried_object_id(): int { return 1; }
function get_post_meta($id, $key, $single) { return $key === '_sm_portable_canvas' ? 'production-v1' : ''; }
function register_block_type($name, $args): void {
    check(!isset($GLOBALS['blocks'][$name]), 'Duplicate block registration: ' . $name);
    check(is_callable($args['render_callback']), 'Invalid block callback: ' . $name);
    $GLOBALS['blocks'][$name] = (object) $args;
}
class WP_Block_Type_Registry {
    public static function get_instance(): self { return new self(); }
    public function get_registered($name) { return $GLOBALS['blocks'][$name] ?? null; }
    public function is_registered($name): bool { return isset($GLOBALS['blocks'][$name]); }
}

function load_producer(): void {
    // Match the actual global symbols implicated in the activation error.
    function syndamorph_scope_document() {}
    function syndamorph_tabs_panels($panels) { return 'producer'; }
    function syndamorph_rooms_asset($name) { return ''; }
    function syndamorph_native_visibility_css() { return ''; }
    function syndamorph_native_square_grid_css() { return ''; }
    add_action('init', static function (): void {
        foreach (array('recorded-header' => 'navigation', 'booking-summary' => 'copy',
            'desktop-offer' => 'copy', 'recorded-newsletter' => 'profile', 'tabs' => 'panelData') as $name => $attribute) {
            register_block_type('syndamorph/' . $name, array(
                'attributes' => array($attribute => array('type' => 'string')),
                'render_callback' => static fn() => 'producer',
            ));
        }
    });
}

$mode = $argv[1] ?? 'standalone';
check(in_array($mode, array('standalone', 'producer-first', 'unpacker-entry-first', 'activate-producer', 'legacy-first'), true), 'Unknown mode');
if ($mode === 'producer-first') load_producer();
if ($mode === 'legacy-first') {
    function syndamorph_runtime_components() { return array('tabs' => 1); }
    function syndamorph_tabs_decode($value) { return $value === 'legacy' ? array('legacy') : null; }
}

$root = dirname(__DIR__) . '/syndamorph-unpacker-poc';
require $root . '/syndamorph-unpacker-poc.php';
if ($mode === 'unpacker-entry-first') load_producer();
$before = get_defined_functions()['user'];
fire('plugins_loaded');
$added = array_diff(get_defined_functions()['user'], $before);
foreach ($added as $name) {
    check(!str_starts_with($name, 'syndamorph_'), 'Bundled component escaped namespace: ' . $name);
}
fire('init');

if ($mode === 'legacy-first') {
    check(!function_exists('SyndaMorph\Unpacker\Runtime\syndamorph_runtime_components'), 'Legacy owner was not respected');
    check(smup_portable_component_value('syndamorph_tabs_decode', 'legacy') === array('legacy'), 'Legacy validator unavailable');
} else {
    $ns = 'SyndaMorph\Unpacker\Runtime\\';
    check(function_exists($ns . 'syndamorph_tabs_panels'), 'Private Runtime not loaded');
    check(count($GLOBALS['blocks']) === 5, 'Expected exactly five custom block registrations');
    $producer = in_array($mode, array('producer-first', 'unpacker-entry-first'), true);
    check(($ns . 'syndamorph_runtime_owns_components')() === !$producer, 'Wrong component owner');
    if ($producer) {
        check(empty($GLOBALS['hooks']['render_block_core/group']), 'Bundled rendering filters registered alongside producer');
        check(($GLOBALS['blocks']['syndamorph/tabs']->render_callback)() === 'producer', 'Producer lost ownership');
    } else {
        check(!function_exists('syndamorph_tabs_panels'), 'Global tabs function already declared by Unpacker');
        check($GLOBALS['blocks']['syndamorph/tabs']->render_callback === $ns . 'syndamorph_tabs_render', 'Wrong standalone renderer');
    }

    $contract = ($ns . 'syndamorph_runtime_components')();
    check($contract === require $root . '/runtime/components.php', 'Portable component contract unavailable');
    check(smup_portable_component_value('syndamorph_tabs_decode', 'invalid') === null, 'Malformed tabs accepted');
    if (function_exists('mb_strlen')) {
        $panels = array(
            array('id'=>'one','label'=>'One','heading'=>'First','body'=>'First body'),
            array('id'=>'two','label'=>'Two','heading'=>'Second','body'=>'Second body'),
        );
        $encoded = base64_encode(json_encode($panels));
        check(smup_portable_component_value('syndamorph_tabs_decode', $encoded) === $panels, 'Private V1 validation failed');
        if (!$producer) {
            $html = ($GLOBALS['blocks']['syndamorph/tabs']->render_callback)(array('panelData'=>$encoded));
            check(str_contains($html, 'role="tablist"') && str_contains($html, 'Second body'), 'Standalone render failed');
        }
    }
    $canvas = $GLOBALS['hooks']['template_include'][10][0]('theme.php');
    check($canvas === $root . '/runtime/canvas.php', 'Portable canvas lost in coexistence mode');

    if ($producer) {
        $tabs = $GLOBALS['blocks']['syndamorph/tabs'];
        unset($GLOBALS['blocks']['syndamorph/tabs']);
        check(!isset(($ns . 'syndamorph_runtime_components')()['tabs']), 'Unavailable producer block advertised');
        $GLOBALS['blocks']['syndamorph/tabs'] = $tabs;
    }
    if ($mode === 'activate-producer') {
        // WordPress activation includes the producer after plugins_loaded and init.
        load_producer();
        check(function_exists('syndamorph_tabs_panels') && function_exists($ns . 'syndamorph_tabs_panels'), 'Activation collision');
        check(syndamorph_tabs_panels(null) === 'producer', 'Producer symbol was shadowed');
        check(count($GLOBALS['blocks']) === 5, 'Duplicate registrations during activation');
    }
}
check(isset($GLOBALS['cron'][SMUP_HEARTBEAT]), 'Heartbeat was not scheduled');
$GLOBALS['cron']['unrelated_event'] = 123;
check(is_callable($GLOBALS['deactivation']), 'Missing deactivation callback');
($GLOBALS['deactivation'])();
check(!isset($GLOBALS['cron'][SMUP_HEARTBEAT]), 'Heartbeat survived deactivation');
check(isset($GLOBALS['cron']['unrelated_event']), 'Unrelated event removed');
foreach ($GLOBALS['hooks']['init'] ?? array() as $callbacks) {
    foreach ($callbacks as $callback) {
        if ($callback instanceof Closure && str_ends_with((new ReflectionFunction($callback))->getFileName(), '/includes/updater.php')) $callback();
    }
}
check(isset($GLOBALS['cron'][SMUP_HEARTBEAT]), 'Heartbeat was not restored after reactivation');
echo "PASS: $mode; isolated symbols, component ownership, portability and heartbeat lifecycle\n";
