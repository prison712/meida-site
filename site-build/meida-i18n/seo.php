<?php
/**
 * English-first SEO policy. This module never changes WordPress blog_public.
 */

if (!function_exists('meida_i18n_seo_policy')) {
    /** @return array<string, mixed> */
    function meida_i18n_seo_policy(): array
    {
        static $policy = null;
        if (is_array($policy)) {
            return $policy;
        }
        $decoded = json_decode((string) file_get_contents(__DIR__ . '/seo-policy.json'), true);
        $policy = is_array($decoded) ? $decoded : array();
        return $policy;
    }
}

if (!function_exists('meida_i18n_seo_is_eligible')) {
    /** @param array<string, mixed> $context */
    function meida_i18n_seo_is_eligible(array $context): bool
    {
        $policy = meida_i18n_seo_policy();
        if (($context['locale'] ?? 'en') !== 'en') {
            return false;
        }
        if (($context['taxonomy'] ?? '') !== '' || ($context['special'] ?? '') !== '') {
            return false;
        }
        $page_id = (int) ($context['page_id'] ?? 0);
        $post_type = (string) ($context['post_type'] ?? '');
        return in_array($page_id, (array) ($policy['indexable_page_ids'] ?? array()), true)
            || in_array($post_type, (array) ($policy['indexable_post_types'] ?? array()), true);
    }
}

if (!function_exists('meida_i18n_seo_should_index')) {
    /** @param array<string, mixed> $context */
    function meida_i18n_seo_should_index(array $context): bool
    {
        return meida_i18n_seo_is_eligible($context) && !empty($context['blog_public']);
    }
}

if (!function_exists('meida_i18n_seo_normalize_description')) {
    function meida_i18n_seo_normalize_description(string $value): string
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
}

if (!function_exists('meida_i18n_seo_core_profile')) {
    /** @return array<string, string> */
    function meida_i18n_seo_core_profile(int $page_id): array
    {
        $profiles = (array) (meida_i18n_seo_policy()['core_profiles'] ?? array());
        $profile = $profiles[(string) $page_id] ?? array();
        return is_array($profile) ? $profile : array();
    }
}

if (!function_exists('meida_i18n_seo_description_result')) {
    /**
     * @param array<string, mixed> $context
     * @return array{value:string, needs_review:bool, source:string}
     */
    function meida_i18n_seo_description_result(array $context, string $excerpt = '', string $summary = ''): array
    {
        $profile = meida_i18n_seo_core_profile((int) ($context['page_id'] ?? 0));
        if (!empty($profile['description'])) {
            return array('value' => (string) $profile['description'], 'needs_review' => false, 'source' => 'core_profile');
        }
        foreach (array('excerpt' => $excerpt, 'mc_summary' => $summary) as $source => $candidate) {
            $value = meida_i18n_seo_normalize_description((string) $candidate);
            if ($value !== '') {
                return array('value' => $value, 'needs_review' => false, 'source' => $source);
            }
        }
        return array('value' => '', 'needs_review' => true, 'source' => 'missing');
    }
}

if (!function_exists('meida_i18n_seo_title_value')) {
    /** @param array<string, mixed> $context */
    function meida_i18n_seo_title_value(array $context, string $post_title = ''): string
    {
        $profile = meida_i18n_seo_core_profile((int) ($context['page_id'] ?? 0));
        if (!empty($profile['title'])) {
            return (string) $profile['title'];
        }
        $post_title = trim($post_title);
        return $post_title === '' ? '' : $post_title . ' | Meida Furniture';
    }
}

if (!function_exists('meida_i18n_seo_canonical_value')) {
    function meida_i18n_seo_canonical_value(string $url): string
    {
        $parts = parse_url(trim($url));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $policy_host = strtolower((string) (meida_i18n_seo_policy()['site_host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || $host !== $policy_host) {
            return '';
        }
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }
        return 'https://' . $policy_host . $path;
    }
}

if (!function_exists('meida_i18n_seo_runtime_context')) {
    /** @return array<string, mixed> */
    function meida_i18n_seo_runtime_context(): array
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
            'locale' => function_exists('meida_i18n_current_locale') ? meida_i18n_current_locale() : 'en',
            'page_id' => $page_id,
            'post_type' => function_exists('get_post_type') ? (string) get_post_type($page_id) : '',
            'taxonomy' => $taxonomy,
            'special' => $special,
            'blog_public' => function_exists('get_option') ? ((int) get_option('blog_public', 0) === 1) : false,
        );
    }
}

if (!function_exists('meida_i18n_seo_runtime_values')) {
    /** @return array<string, mixed> */
    function meida_i18n_seo_runtime_values(): array
    {
        $context = meida_i18n_seo_runtime_context();
        $id = (int) ($context['page_id'] ?? 0);
        $title = function_exists('get_the_title') ? (string) get_the_title($id) : '';
        $excerpt = function_exists('get_the_excerpt') ? (string) get_the_excerpt($id) : '';
        $summary = function_exists('get_post_meta') ? (string) get_post_meta($id, 'mc_summary', true) : '';
        $permalink = function_exists('get_permalink') ? (string) get_permalink($id) : '';
        return array(
            'context' => $context,
            'title' => meida_i18n_seo_title_value($context, $title),
            'description' => meida_i18n_seo_description_result($context, $excerpt, $summary),
            'canonical' => meida_i18n_seo_canonical_value($permalink),
        );
    }
}

if (!function_exists('meida_i18n_seo_filter_title')) {
    function meida_i18n_seo_filter_title(string $current): string
    {
        $values = meida_i18n_seo_runtime_values();
        return meida_i18n_seo_is_eligible($values['context']) && $values['title'] !== '' ? $values['title'] : $current;
    }
}

if (!function_exists('meida_i18n_seo_filter_description')) {
    function meida_i18n_seo_filter_description(string $current): string
    {
        $values = meida_i18n_seo_runtime_values();
        return meida_i18n_seo_is_eligible($values['context']) && $values['description']['value'] !== ''
            ? $values['description']['value']
            : $current;
    }
}

if (!function_exists('meida_i18n_seo_filter_canonical')) {
    function meida_i18n_seo_filter_canonical(string $current): string
    {
        $values = meida_i18n_seo_runtime_values();
        return meida_i18n_seo_is_eligible($values['context']) && $values['canonical'] !== '' ? $values['canonical'] : $current;
    }
}

if (!function_exists('meida_i18n_seo_filter_wp_robots')) {
    /** @param array<string, mixed> $robots @return array<string, mixed> */
    function meida_i18n_seo_filter_wp_robots(array $robots): array
    {
        $context = meida_i18n_seo_runtime_context();
        if (meida_i18n_seo_should_index($context)) {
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
}

if (!function_exists('meida_i18n_seo_filter_yoast_robots')) {
    /** @param array<string, string> $robots @return array<string, string> */
    function meida_i18n_seo_filter_yoast_robots(array $robots): array
    {
        $context = meida_i18n_seo_runtime_context();
        $robots['index'] = meida_i18n_seo_should_index($context) ? 'index' : 'noindex';
        $robots['follow'] = empty($context['blog_public']) ? 'nofollow' : 'follow';
        return $robots;
    }
}

if (!function_exists('meida_i18n_hreflang_markup')) {
    /** @param array<string, mixed>|null $context */
    function meida_i18n_hreflang_markup(?string $path = null, ?array $context = null): string
    {
        if ($context === null) {
            $context = meida_i18n_seo_runtime_context();
        }
        if (!meida_i18n_seo_is_eligible($context)) {
            return '';
        }
        $canonical = isset($context['canonical']) ? meida_i18n_seo_canonical_value((string) $context['canonical']) : '';
        if ($canonical === '') {
            $values = meida_i18n_seo_runtime_values();
            $canonical = (string) $values['canonical'];
        }
        if ($canonical === '' && $path !== null && function_exists('meida_i18n_map_path') && function_exists('meida_i18n_public_url')) {
            $canonical = meida_i18n_public_url(meida_i18n_map_path($path, 'en'));
        }
        if ($canonical === '') {
            return '';
        }
        $escaped = function_exists('esc_url') ? esc_url($canonical) : htmlspecialchars($canonical, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return '<link rel="alternate" hreflang="en" href="' . $escaped . '" />' . "\n"
            . '<link rel="alternate" hreflang="x-default" href="' . $escaped . '" />';
    }
}

if (!function_exists('meida_i18n_seo_print_noindex_metadata')) {
    function meida_i18n_seo_print_noindex_metadata(): void
    {
        $values = meida_i18n_seo_runtime_values();
        if (!meida_i18n_seo_is_eligible($values['context']) || !empty($values['context']['blog_public'])) {
            return;
        }
        if ($values['description']['value'] !== '') {
            $description = function_exists('esc_attr') ? esc_attr($values['description']['value']) : htmlspecialchars($values['description']['value'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            echo '<meta name="description" content="' . $description . '" />' . "\n";
        }
        if ($values['canonical'] !== '') {
            $canonical = function_exists('esc_url') ? esc_url($values['canonical']) : htmlspecialchars($values['canonical'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            echo '<link rel="canonical" href="' . $canonical . '" />' . "\n";
        }
    }
}

if (function_exists('add_filter')) {
    add_filter('pre_get_document_title', 'meida_i18n_seo_filter_title', 20);
    add_filter('wpseo_title', 'meida_i18n_seo_filter_title', 20);
    add_filter('wpseo_metadesc', 'meida_i18n_seo_filter_description', 20);
    add_filter('wpseo_canonical', 'meida_i18n_seo_filter_canonical', 20);
    add_filter('wp_robots', 'meida_i18n_seo_filter_wp_robots', 20);
    add_filter('wpseo_robots_array', 'meida_i18n_seo_filter_yoast_robots', 20);
}
if (function_exists('add_action')) {
    add_action('wp_head', 'meida_i18n_seo_print_noindex_metadata', 1);
}
