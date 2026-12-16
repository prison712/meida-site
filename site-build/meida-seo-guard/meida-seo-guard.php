<?php
/**
 * Plugin Name: Meida SEO Guard
 * Description: UI-isolated English-first SEO metadata, robots, canonical, and hreflang signals.
 * Version: 1.0.1
 * Author: Meida Group
 */

if (!defined('ABSPATH')) {
    exit;
}

function meida_seo_guard_policy(): array
{
    static $policy = null;
    if (is_array($policy)) {
        return $policy;
    }
    $decoded = json_decode((string) file_get_contents(__DIR__ . '/seo-policy.json'), true);
    $policy = is_array($decoded) ? $decoded : array();
    return $policy;
}

function meida_seo_guard_locale(): string
{
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $first = strtolower((string) strtok(ltrim($path, '/'), '/'));
    $prefixes = (array) (meida_seo_guard_policy()['locale_prefixes'] ?? array());
    return isset($prefixes[$first]) ? (string) $prefixes[$first] : 'en';
}

/** @return array<string, mixed> */
function meida_seo_guard_context(): array
{
    $special = '';
    foreach (array('search' => 'is_search', 'author' => 'is_author', 'date' => 'is_date', 'attachment' => 'is_attachment') as $name => $function) {
        if (function_exists($function) && $function()) {
            $special = $name;
            break;
        }
    }
    $taxonomy = '';
    if (function_exists('is_tax') && is_tax() && function_exists('get_queried_object')) {
        $object = get_queried_object();
        $taxonomy = is_object($object) && isset($object->taxonomy) ? (string) $object->taxonomy : 'taxonomy';
    }
    $page_id = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
    return array(
        'locale' => meida_seo_guard_locale(),
        'page_id' => $page_id,
        'post_type' => function_exists('get_post_type') ? (string) get_post_type($page_id) : '',
        'taxonomy' => $taxonomy,
        'special' => $special,
        'blog_public' => function_exists('get_option') ? ((int) get_option('blog_public', 0) === 1) : false,
    );
}

/** @param array<string, mixed> $context */
function meida_seo_guard_is_eligible(array $context): bool
{
    $policy = meida_seo_guard_policy();
    if (($context['locale'] ?? 'en') !== 'en') {
        return false;
    }
    if (($context['taxonomy'] ?? '') !== '' || ($context['special'] ?? '') !== '') {
        return false;
    }
    return in_array((int) ($context['page_id'] ?? 0), (array) ($policy['indexable_page_ids'] ?? array()), true)
        || in_array((string) ($context['post_type'] ?? ''), (array) ($policy['indexable_post_types'] ?? array()), true);
}

/** @param array<string, mixed> $context */
function meida_seo_guard_should_index(array $context): bool
{
    return meida_seo_guard_is_eligible($context) && !empty($context['blog_public']);
}

/** @return array<string, string> */
function meida_seo_guard_profile(int $page_id): array
{
    $profiles = (array) (meida_seo_guard_policy()['core_profiles'] ?? array());
    $profile = $profiles[(string) $page_id] ?? array();
    return is_array($profile) ? $profile : array();
}

function meida_seo_guard_plain(string $value): string
{
    $plain = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($value, true) : strip_tags($value);
    $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));
    $length = function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
    if ($length <= 160) {
        return $plain;
    }
    $cut = function_exists('mb_substr') ? mb_substr($plain, 0, 157, 'UTF-8') : substr($plain, 0, 157);
    $cut = (string) preg_replace('/\s+\S*$/u', '', $cut);
    return rtrim($cut, " \t\n\r\0\x0B,.;:-") . '...';
}

/** @return array{value:string,needs_review:bool,source:string} */
function meida_seo_guard_description(array $context, string $excerpt = '', string $summary = ''): array
{
    $profile = meida_seo_guard_profile((int) ($context['page_id'] ?? 0));
    if (!empty($profile['description'])) {
        return array('value' => (string) $profile['description'], 'needs_review' => false, 'source' => 'core_profile');
    }
    foreach (array('excerpt' => $excerpt, 'mc_summary' => $summary) as $source => $candidate) {
        $value = meida_seo_guard_plain((string) $candidate);
        if ($value !== '') {
            return array('value' => $value, 'needs_review' => false, 'source' => $source);
        }
    }
    return array('value' => '', 'needs_review' => true, 'source' => 'missing');
}

function meida_seo_guard_canonical(string $url): string
{
    $parts = parse_url(trim($url));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $policy_host = strtolower((string) (meida_seo_guard_policy()['site_host'] ?? ''));
    if (($parts['scheme'] ?? '') !== 'https' || $host !== $policy_host) {
        return '';
    }
    $path = (string) ($parts['path'] ?? '/');
    return 'https://' . $policy_host . ($path === '' ? '/' : $path);
}

/** @return array<string, mixed> */
function meida_seo_guard_values(): array
{
    $context = meida_seo_guard_context();
    $id = (int) $context['page_id'];
    $profile = meida_seo_guard_profile($id);
    $post_title = function_exists('get_the_title') ? trim((string) get_the_title($id)) : '';
    $title = !empty($profile['title']) ? (string) $profile['title'] : ($post_title === '' ? '' : $post_title . ' | Meida Furniture');
    $excerpt = function_exists('get_the_excerpt') ? (string) get_the_excerpt($id) : '';
    $summary = function_exists('get_post_meta') ? (string) get_post_meta($id, 'mc_summary', true) : '';
    $permalink = function_exists('get_permalink') ? (string) get_permalink($id) : '';
    return array(
        'context' => $context,
        'title' => $title,
        'description' => meida_seo_guard_description($context, $excerpt, $summary),
        'canonical' => meida_seo_guard_canonical($permalink),
    );
}

function meida_seo_guard_filter_title($current)
{
    $values = meida_seo_guard_values();
    return meida_seo_guard_is_eligible($values['context']) && $values['title'] !== '' ? $values['title'] : $current;
}

function meida_seo_guard_filter_description($current)
{
    $values = meida_seo_guard_values();
    return meida_seo_guard_is_eligible($values['context']) && $values['description']['value'] !== ''
        ? $values['description']['value']
        : $current;
}

function meida_seo_guard_filter_canonical($current)
{
    $values = meida_seo_guard_values();
    return meida_seo_guard_is_eligible($values['context']) && $values['canonical'] !== '' ? $values['canonical'] : $current;
}

function meida_seo_guard_filter_wp_robots(array $robots): array
{
    $context = meida_seo_guard_context();
    if (meida_seo_guard_should_index($context)) {
        unset($robots['noindex'], $robots['nofollow']);
        return $robots;
    }
    $robots['noindex'] = true;
    if (empty($context['blog_public'])) {
        $robots['nofollow'] = true;
    } else {
        unset($robots['nofollow']);
    }
    return $robots;
}

function meida_seo_guard_filter_yoast_robots(array $robots): array
{
    $context = meida_seo_guard_context();
    $robots['index'] = meida_seo_guard_should_index($context) ? 'index' : 'noindex';
    $robots['follow'] = empty($context['blog_public']) ? 'nofollow' : 'follow';
    return $robots;
}

function meida_seo_guard_print_head(): void
{
    $values = meida_seo_guard_values();
    if (!meida_seo_guard_is_eligible($values['context'])) {
        return;
    }
    if (empty($values['context']['blog_public'])) {
        if ($values['canonical'] !== '') {
            echo '<link rel="canonical" href="' . esc_url($values['canonical']) . '" />' . "\n";
        }
    }
    if ($values['canonical'] !== '') {
        $url = esc_url($values['canonical']);
        echo '<link rel="alternate" hreflang="en" href="' . $url . '" />' . "\n";
        echo '<link rel="alternate" hreflang="x-default" href="' . $url . '" />' . "\n";
    }
}

add_filter('pre_get_document_title', 'meida_seo_guard_filter_title', 20);
add_filter('wpseo_title', 'meida_seo_guard_filter_title', 20);
add_filter('wpseo_metadesc', 'meida_seo_guard_filter_description', 20);
add_filter('wpseo_canonical', 'meida_seo_guard_filter_canonical', 20);
add_filter('wp_robots', 'meida_seo_guard_filter_wp_robots', 20);
add_filter('wpseo_robots_array', 'meida_seo_guard_filter_yoast_robots', 20);
add_action('wp_head', 'meida_seo_guard_print_head', 2);
