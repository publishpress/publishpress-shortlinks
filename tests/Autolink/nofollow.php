<?php
/** Isolated regression checks; run with php tests/Autolink/nofollow.php. */
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) {
    throw new RuntimeException('Run this fixture in a standalone PHP CLI process.');
}
define('ABSPATH', __DIR__ . '/');
define('HOUR_IN_SECONDS', 3600);

$GLOBALS['fixture_hooks'] = [];
$GLOBALS['fixture_settings'] = [];
$GLOBALS['fixture_meta'] = [];
$GLOBALS['fixture_cache'] = [];
$GLOBALS['fixture_transients'] = [];
$GLOBALS['fixture_admin'] = true;
$GLOBALS['fixture_queries'] = 0;
$GLOBALS['fixture_href'] = 'https://example.test/links/cart';
$checks = 0;

function check($condition, $message) {
    global $checks;
    ++$checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function add_filter($tag, $callback, $priority = 10, $accepted_args = 1) {
    $GLOBALS['fixture_hooks'][$tag][$priority][] = [$callback, $accepted_args];
}
function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {
    add_filter($tag, $callback, $priority, $accepted_args);
}
function apply_filters($tag, $value, ...$arguments) {
    $priorities = $GLOBALS['fixture_hooks'][$tag] ?? [];
    ksort($priorities);
    foreach ($priorities as $callbacks) {
        foreach ($callbacks as [$callback, $accepted_args]) {
            $value = $callback(...array_slice([$value, ...$arguments], 0, $accepted_args));
        }
    }
    return $value;
}
function do_action($tag, ...$arguments) {
    $priorities = $GLOBALS['fixture_hooks'][$tag] ?? [];
    ksort($priorities);
    foreach ($priorities as $callbacks) {
        foreach ($callbacks as [$callback, $accepted_args]) {
            $callback(...array_slice($arguments, 0, $accepted_args));
        }
    }
}
function get_option($key, $default = false) {
    return $key === 'tinypress_settings' ? $GLOBALS['fixture_settings'] : $default;
}
function update_fixture_settings($settings) {
    $old = $GLOBALS['fixture_settings'];
    $GLOBALS['fixture_settings'] = $settings;
    do_action('update_option_tinypress_settings', $old, $settings, 'tinypress_settings');
}
function get_post_meta($post_id, $key, $single = false) {
    return $GLOBALS['fixture_meta'][$post_id][$key] ?? ($single ? '' : []);
}
function metadata_exists($type, $post_id, $key) {
    return array_key_exists($key, $GLOBALS['fixture_meta'][$post_id] ?? []);
}
function update_fixture_meta($post_id, $key, $value) {
    $exists = metadata_exists('post', $post_id, $key);
    $GLOBALS['fixture_meta'][$post_id][$key] = $value;
    do_action($exists ? 'updated_post_meta' : 'added_post_meta', 1, $post_id, $key, $value);
}
function get_post_type($post_id) {
    return $post_id === 1001 ? 'tinypress_link' : 'post';
}
function get_post($post_id = null) {
    return (object) ['ID' => $post_id ?: 42, 'post_type' => get_post_type($post_id ?: 42), 'post_title' => 'PublishPress Cart'];
}
function get_posts($arguments) {
    ++$GLOBALS['fixture_queries'];
    return ($arguments['paged'] ?? 1) === 1 ? [1001] : [];
}
function get_post_types($arguments = [], $output = 'names') {
    return ['post' => 'post', 'page' => 'page', 'tinypress_link' => 'tinypress_link'];
}
function tinypress_get_tinyurl($post_id) { return $GLOBALS['fixture_href']; }
function is_admin() { return $GLOBALS['fixture_admin']; }
function is_feed() { return false; }
function doing_filter($tag) { return false; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($value)); }
function sanitize_hex_color($value) { return preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?$/i', $value) ? $value : ''; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function absint($value) { return abs((int) $value); }
function esc_url($value) { return $value; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function __($value, $domain = '') { return $value; }
function wp_cache_get($key, $group = '') { return $GLOBALS['fixture_cache'][$group . ':' . $key] ?? false; }
function wp_cache_set($key, $value, $group = '', $expiration = 0) { $GLOBALS['fixture_cache'][$group . ':' . $key] = $value; }
function wp_cache_delete($key, $group = '') { unset($GLOBALS['fixture_cache'][$group . ':' . $key]); }
function get_transient($key) { return $GLOBALS['fixture_transients'][$key] ?? false; }
function set_transient($key, $value, $expiration = 0) { $GLOBALS['fixture_transients'][$key] = $value; }
function delete_transient($key) { unset($GLOBALS['fixture_transients'][$key]); }

$root = dirname(__DIR__, 2);
require $root . '/includes/wp-dev-kit/classes/class-utils.php';
require $root . '/includes/classes/class-meta-boxes.php';
require $root . '/includes/classes/class-redirection.php';
require $root . '/includes/classes/class-autolink.php';
(new ReflectionProperty(WPDK\Utils::class, 'settings_id'))->setValue(null, 'tinypress_settings');
$admin_autolink = new TINYPRESS_AutoLink();
$GLOBALS['fixture_admin'] = false;
$redirection = (new ReflectionClass(TINYPRESS_Redirection::class))->newInstanceWithoutConstructor();
$resolve_redirect = new ReflectionMethod(TINYPRESS_Redirection::class, 'resolve_toggle_setting');

function reset_fixture($settings = [], $meta = []) {
    $GLOBALS['fixture_settings'] = $settings;
    $GLOBALS['fixture_meta'] = [1001 => $meta + ['link_status' => '1', 'autolink_keywords' => 'PublishPress Cart', 'autolink_alt_text' => 'custom', 'autolink_alt_text_custom' => 'PublishPress Cart']];
    $GLOBALS['fixture_cache'] = [];
    $GLOBALS['fixture_transients'] = [];
    $GLOBALS['fixture_queries'] = 0;
    $GLOBALS['fixture_href'] = 'https://example.test/links/cart';
}
function render_link($autolink, $label, $expected_nofollow) {
    $html = $autolink->filter_content('<p>Try PublishPress Cart today.</p>');
    $dom = new DOMDocument();
    $dom->loadHTML($html);
    $links = $dom->getElementsByTagName('a');
    check($links->length === 1, $label . ': expected an actual rendered link');
    $link = $links->item(0);
    check($link->getAttribute('href') === $GLOBALS['fixture_href'], $label . ': changed destination');
    check($link->getAttribute('class') === 'tinypress-autolink', $label . ': missing autolink class');
    $rel = preg_split('/\s+/', $link->getAttribute('rel'), -1, PREG_SPLIT_NO_EMPTY);
    check(in_array('nofollow', $rel, true) === $expected_nofollow, $label . ': rendered nofollow does not match the effective setting');
    return $link;
}

// The reported regression: saved global off must override the default on.
reset_fixture(['tinypress_global_no_follow' => '0']);
render_link(new TINYPRESS_AutoLink(), 'Global disabled', false);

// Current dropdowns, legacy inheritance arrays and links without saved overrides.
$global_values = [false, '0', 0, true, '1', 1, null];
$modes = [
    'missing' => [],
    'global' => ['redirection_no_follow_use_global' => '1', 'redirection_no_follow' => true],
    'legacy global' => ['redirection_no_follow_use_global' => ['1'], 'redirection_no_follow' => false],
    'enabled' => ['redirection_no_follow_use_global' => 'enabled', 'redirection_no_follow' => false],
    'disabled' => ['redirection_no_follow_use_global' => 'disabled', 'redirection_no_follow' => true],
    'legacy enabled' => ['redirection_no_follow_use_global' => [], 'redirection_no_follow' => '1'],
    'legacy disabled' => ['redirection_no_follow_use_global' => [], 'redirection_no_follow' => '0'],
];
foreach ($global_values as $global_value) {
    foreach ($modes as $mode => $meta) {
        $settings = $global_value === null ? [] : ['tinypress_global_no_follow' => $global_value];
        $global_enabled = $global_value === null ? true : (bool) $global_value;
        $expected = in_array($mode, ['enabled', 'legacy enabled'], true) || (!in_array($mode, ['disabled', 'legacy disabled'], true) && $global_enabled);
        reset_fixture($settings, $meta);
        render_link(new TINYPRESS_AutoLink(), $mode . '/' . var_export($global_value, true), $expected);
        $redirect_value = $resolve_redirect->invoke($redirection, 'redirection_no_follow', 'redirection_no_follow_use_global', 1001, 'tinypress_global_no_follow', true);
        check($redirect_value === ($expected ? '1' : '0'), $mode . ': autolink and redirect inheritance disagree');
    }
}

// An unrelated old key must not override the global field the UI actually saves.
foreach ([false, true] as $enabled) {
    reset_fixture(['tinypress_global_no_follow' => $enabled, 'redirection_no_follow' => !$enabled]);
    render_link(new TINYPRESS_AutoLink(), 'Global field takes precedence', $enabled);
}

// Ignore rules cached by the buggy selector, including persistent/transient caches.
reset_fixture(['tinypress_global_no_follow' => '0']);
$old_rules = [['link_id' => 1001, 'href' => $GLOBALS['fixture_href'], 'keywords' => ['PublishPress Cart'], 'post_types' => ['post', 'page'], 'rel' => ['nofollow']]];
wp_cache_set('tinypress_autolink_rules', $old_rules, 'tinypress_autolink');
set_transient('tinypress_autolink_rules', $old_rules);
render_link(new TINYPRESS_AutoLink(), 'Pre-fix cached rules', false);

// Saving either state must invalidate both cache layers without waiting an hour.
reset_fixture(['tinypress_global_no_follow' => '1']);
$autolink = new TINYPRESS_AutoLink();
render_link($autolink, 'Warm enabled cache', true);
$warm_queries = $GLOBALS['fixture_queries'];
render_link($autolink, 'Reused enabled cache', true);
check($GLOBALS['fixture_queries'] === $warm_queries, 'The rules cache was bypassed unnecessarily');
update_fixture_settings(['tinypress_global_no_follow' => '0']);
render_link($autolink, 'Saved global off', false);
check($GLOBALS['fixture_queries'] > $warm_queries, 'Global change did not rebuild cached rules');
update_fixture_settings(['tinypress_global_no_follow' => '1']);
render_link($autolink, 'Saved global on', true);
update_fixture_settings(['tinypress_global_no_follow' => false]);
render_link($autolink, 'Saved boolean off', false);
update_fixture_settings([]);
render_link($autolink, 'Restored missing-setting default', true);
$warm_queries = $GLOBALS['fixture_queries'];
update_fixture_settings(['unrelated_setting' => 'changed']);
render_link($autolink, 'Unrelated settings preserve cache', true);
check($GLOBALS['fixture_queries'] === $warm_queries, 'Unrelated settings invalidated cached rules');

// Per-link dropdown edits and legacy toggle edits also change cached rel output.
reset_fixture(['tinypress_global_no_follow' => '0']);
$autolink = new TINYPRESS_AutoLink();
render_link($autolink, 'Before explicit override', false);
update_fixture_meta(1001, 'redirection_no_follow_use_global', 'enabled');
render_link($autolink, 'Saved enabled override', true);
update_fixture_meta(1001, 'redirection_no_follow_use_global', 'disabled');
render_link($autolink, 'Saved disabled override', false);
update_fixture_meta(1001, 'redirection_no_follow', '1');
update_fixture_meta(1001, 'redirection_no_follow_use_global', []);
render_link($autolink, 'Saved legacy enabled override', true);
update_fixture_meta(1001, 'redirection_no_follow', '0');
render_link($autolink, 'Saved legacy disabled override', false);

// Preserve other intentional rel attributes and authored links.
reset_fixture(['tinypress_global_no_follow' => '0', 'tinypress_autolink_target' => 'new_tab'], ['redirection_sponsored_use_global' => 'enabled']);
$link = render_link(new TINYPRESS_AutoLink(), 'New-tab sponsored link', false);
$rel = preg_split('/\s+/', $link->getAttribute('rel'), -1, PREG_SPLIT_NO_EMPTY);
foreach (['sponsored', 'noopener', 'noreferrer'] as $attribute) {
    check(in_array($attribute, $rel, true), 'Lost intentional rel attribute: ' . $attribute);
}
reset_fixture(['tinypress_global_no_follow' => '0']);
$authored = '<p><a href="https://example.test/manual" rel="nofollow">PublishPress Cart</a></p>';
check((new TINYPRESS_AutoLink())->filter_content($authored) === $authored, 'Existing authored nofollow markup was rewritten');
$GLOBALS['fixture_href'] = 'https://another.example/short/cart';
$admin_autolink->invalidate_cache();
render_link(new TINYPRESS_AutoLink(), 'Configured setting also governs external links', false);

echo $checks . ' autolink nofollow regression checks passed.' . PHP_EOL;
