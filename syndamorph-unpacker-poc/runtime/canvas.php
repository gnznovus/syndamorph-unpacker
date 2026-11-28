<?php
/** Isolated frontend canvas for an installed production page. */
if (!defined('ABSPATH')) {
    exit;
}
the_post();
$page = get_post();
$blocks = array_filter(parse_blocks($page->post_content), static fn(array $block): bool => $block['blockName'] !== null);
$body = implode('', array_map('render_block', $blocks));
$styles = (string) get_post_meta($page->ID, '_sm_portable_css', true);
$types = array_column($blocks, 'blockName');
$scripts = array();
foreach (array(
    'syndamorph/recorded-header' => 'syndamorph-header-view',
    'syndamorph/desktop-offer' => 'syndamorph-offer-view',
    'syndamorph/recorded-newsletter' => 'syndamorph-newsletter-view',
    'syndamorph/tabs' => 'syndamorph-tabs-view',
    'syndamorph/booking-summary' => 'syndamorph-booking-view',
) as $name => $handle) {
    if (in_array($name, $types, true) || wp_script_is($handle, 'enqueued')) {
        $scripts[] = $handle;
    }
}
if (str_contains($body, 'data-sm-room-photo=')) {
    $scripts[] = 'syndamorph-room-showcase';
}
?>
<!doctype html><html lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html($page->post_title); ?></title>
<style><?php echo preg_replace('~</style~i', '', $styles); // Stored, validated document CSS. ?></style>
</head>
<body><main id="syndamorph-page"><?php echo $body; // Rendered native WordPress blocks. ?></main>
<?php wp_print_scripts($scripts); ?>
</body></html>
