<?php
/**
 * Plugin Name: Meida i18n 1.1.1 SEO-ready
 * Description: Hybrid language switcher, hreflang, and UI strings. English is the source; each other language uses one URL prefix.
 * Version: 1.1.1
 * Author: Meida Group
 * Text Domain: meida-i18n
 *
 * Version 1.1.1: English-first SEO policy with guarded metadata and hreflang.
 * Version 1.1.0: client lang.js (URL prefix B + DOM dictionary replace).
 * Prefixed paths use real WordPress/Elementor pages — plugin does not
 * replace page HTML with thin shells. redirect_canonical is still disabled
 * for known locale prefixes so /es/products/ stays put.
 */

require_once __DIR__ . '/locales.php';
require_once __DIR__ . '/router.php';
require_once __DIR__ . '/switcher.php';

if (!function_exists('meida_i18n_esc_attr')) {
    function meida_i18n_esc_attr(string $value): string
    {
        if (function_exists('esc_attr')) {
            return esc_attr($value);
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('meida_i18n_string_catalog')) {
    /**
     * Load one locale dictionary. strings-en.php and strings-zh-Hans.php
     * must be required (not require_once) so the returned array is kept.
     *
     * @return array<string, string>
     */
    function meida_i18n_string_catalog(string $locale): array
    {
        static $cache = array();
        if (array_key_exists($locale, $cache)) {
            return $cache[$locale];
        }

        $files = array(
            'en' => __DIR__ . '/strings-en.php',
            'zh-Hans' => __DIR__ . '/strings-zh-Hans.php',
            'zh-Hant' => __DIR__ . '/strings-zh-Hant.php',
            'es' => __DIR__ . '/strings-es.php',
            'ar' => __DIR__ . '/strings-ar.php',
            'ru' => __DIR__ . '/strings-ru.php',
            'vi' => __DIR__ . '/strings-vi.php',
            'id' => __DIR__ . '/strings-id.php',
            'fr' => __DIR__ . '/strings-fr.php',
            'de' => __DIR__ . '/strings-de.php',
            'pt' => __DIR__ . '/strings-pt.php',
            'ja' => __DIR__ . '/strings-ja.php',
            'ko' => __DIR__ . '/strings-ko.php',
            'th' => __DIR__ . '/strings-th.php',
            'tr' => __DIR__ . '/strings-tr.php',
        );
        if (!isset($files[$locale]) || !is_file($files[$locale])) {
            $cache[$locale] = array();
            return $cache[$locale];
        }

        $loaded = require $files[$locale];
        if (!is_array($loaded)) {
            $loaded = array();
        }
        $cache[$locale] = $loaded;
        return $cache[$locale];
    }
}

if (!function_exists('meida_i18n__')) {
    function meida_i18n__(string $key, ?string $locale = null): string
    {
        if ($locale === null || $locale === '') {
            $locale = function_exists('meida_i18n_current_locale')
                ? meida_i18n_current_locale()
                : 'en';
        }

        $catalog = meida_i18n_string_catalog($locale);
        if (isset($catalog[$key]) && is_string($catalog[$key]) && $catalog[$key] !== '') {
            return $catalog[$key];
        }

        if ($locale !== 'en') {
            $english = meida_i18n_string_catalog('en');
            if (isset($english[$key]) && is_string($english[$key]) && $english[$key] !== '') {
                return $english[$key];
            }
        }

        return $key;
    }
}

if (!function_exists('meida_i18n_locale_row')) {
    /**
     * @return array<string, string>
     */
    function meida_i18n_locale_row(string $code): array
    {
        foreach (meida_i18n_locales() as $row) {
            if (isset($row['code']) && (string) $row['code'] === $code) {
                return $row;
            }
        }
        return array(
            'code' => 'en',
            'hreflang' => 'en',
            'dir' => 'ltr',
        );
    }
}

if (!function_exists('meida_i18n_public_url')) {
    function meida_i18n_public_url(string $path): string
    {
        if (function_exists('home_url')) {
            return (string) home_url($path);
        }
        return $path;
    }
}

require_once __DIR__ . '/seo.php';

if (!function_exists('meida_i18n_print_hreflang')) {
    function meida_i18n_print_hreflang(): void
    {
        echo meida_i18n_hreflang_markup() . "\n";
    }
}

if (!function_exists('meida_i18n_filter_language_attributes')) {
    function meida_i18n_filter_language_attributes(string $output): string
    {
        $code = meida_i18n_current_locale();
        $row = meida_i18n_locale_row($code);
        $hreflang = isset($row['hreflang']) ? (string) $row['hreflang'] : 'en';
        $dir = isset($row['dir']) ? (string) $row['dir'] : 'ltr';
        $attrs = 'lang="' . meida_i18n_esc_attr($hreflang) . '"';
        if ($dir === 'rtl') {
            $attrs .= ' dir="rtl"';
        }
        return $attrs;
    }
}

if (!function_exists('meida_i18n_lang_switcher_shortcode')) {
    function meida_i18n_lang_switcher_shortcode(): string
    {
        return meida_i18n_render_switcher(meida_i18n_current_locale());
    }
}

if (!function_exists('meida_i18n_enqueue_switcher_css')) {
    function meida_i18n_enqueue_switcher_css(): void
    {
        if (!function_exists('wp_enqueue_style') || !function_exists('plugins_url')) {
            return;
        }
        wp_enqueue_style(
            'meida-i18n-switcher',
            plugins_url('assets/switcher.css', __FILE__),
            array(),
            '0.1.0'
        );
    }
}

if (!function_exists('meida_i18n_rtl_stylesheet_href')) {
    function meida_i18n_rtl_stylesheet_href(string $locale): string
    {
        if ($locale !== 'ar') {
            return '';
        }
        if (function_exists('plugins_url')) {
            return (string) plugins_url('assets/rtl.css', __FILE__);
        }
        return 'assets/rtl.css';
    }
}

if (!function_exists('meida_i18n_enqueue_rtl_css')) {
    function meida_i18n_enqueue_rtl_css(): void
    {
        if (!function_exists('wp_enqueue_style')) {
            return;
        }
        $href = meida_i18n_rtl_stylesheet_href(meida_i18n_current_locale());
        if ($href === '') {
            return;
        }
        wp_enqueue_style('meida-i18n-rtl', $href, array(), '0.1.0');
    }
}

if (!function_exists('meida_i18n_prefixed_home_plan')) {
    /**
     * Locale-prefix guard only. Real Elementor pages render the content;
     * lang.js swaps copy. Unknown deep paths still redirect to locale home.
     *
     * @return array<string, int|string>
     */
    function meida_i18n_prefixed_home_plan(?string $path = null): array
    {
        if ($path === null) {
            $path = meida_i18n_request_path();
        }
        $path = meida_i18n_normalize_path($path);
        $split = meida_i18n_split_locale_path($path);
        $locale = $split[0];
        $bare = $split[1];
        if (!meida_i18n_is_p1_shell_locale($locale)) {
            return array('action' => 'skip');
        }

        $prefixes = meida_i18n_locale_prefixes();
        $prefix = isset($prefixes[$locale]) ? (string) $prefixes[$locale] : '';
        $home = '/' . $prefix . '/';

        // Home + four cores: let WordPress/Elementor serve (skip takeover).
        if ($bare === '/' || meida_i18n_core_page_key($bare) !== '') {
            return array(
                'action' => 'passthrough',
                'locale' => $locale,
                'status' => 200,
                'location' => ($bare === '/') ? $home : (($prefix === '') ? $bare : '/' . $prefix . $bare),
                'bare' => $bare,
            );
        }

        meida_i18n_record_gap($path, $locale, $bare);
        return array(
            'action' => 'redirect',
            'locale' => $locale,
            'status' => 302,
            'location' => $home,
            'bare' => $bare,
        );
    }
}

if (!function_exists('meida_i18n_prefixed_shell_document')) {
    /**
     * Shell HTML plus an inline switcher so the page can return to English.
     * Switcher CSS is inlined. switcher.js stays on data-lazy-src.
     */
    function meida_i18n_prefixed_shell_document(string $locale, string $html): string
    {
        $css_path = __DIR__ . '/assets/switcher.css';
        $css = '';
        if (is_file($css_path)) {
            $loaded = file_get_contents($css_path);
            if (is_string($loaded)) {
                $css = $loaded;
            }
        }
        $css .= '.meida-home__bar{display:flex;align-items:center;justify-content:space-between;gap:16px}';
        $css .= '.meida-home__bar #meida-lang-switcher{flex:0 0 auto}';
        $css .= '.meida-home__bar #meida-lang-switcher .meida-lang__btn{color:#F4F7FA}';
        $head = '<style>' . $css . '</style>' . meida_i18n_hreflang_markup();
        $rtl = meida_i18n_rtl_stylesheet_href($locale);
        if ($rtl !== '') {
            $head .= '<link rel="stylesheet" href="' . meida_i18n_esc_attr($rtl) . '" />';
        }
        $switcher = meida_i18n_render_switcher($locale);
        $html = str_replace('</head>', $head . '</head>', $html);
        $html = str_replace('</header>', $switcher . '</header>', $html);
        return $html;
    }
}

if (!function_exists('meida_i18n_prefixed_home_document')) {
    /**
     * Mini homepage plus an inline switcher so the shell can return to English.
     */
    function meida_i18n_prefixed_home_document(string $locale): string
    {
        return meida_i18n_prefixed_shell_document($locale, meida_i18n_render_home($locale));
    }
}

if (!function_exists('meida_i18n_prefixed_page_document')) {
    /**
     * Core page shell plus the same switcher chrome as the mini homepage.
     */
    function meida_i18n_prefixed_page_document(string $locale, string $page): string
    {
        return meida_i18n_prefixed_shell_document($locale, meida_i18n_render_page($locale, $page));
    }
}

if (!function_exists('meida_i18n_try_serve_prefixed_home')) {
    function meida_i18n_try_serve_prefixed_home(): void
    {
        $plan = meida_i18n_prefixed_home_plan();
        if ($plan['action'] === 'skip' || $plan['action'] === 'passthrough') {
            return;
        }
        if ($plan['action'] === 'redirect') {
            $url = meida_i18n_public_url((string) $plan['location']);
            if (function_exists('wp_safe_redirect')) {
                wp_safe_redirect($url, 302);
            } elseif (!headers_sent()) {
                header('Location: ' . $url, true, 302);
            }
            exit;
        }
    }
}

if (!function_exists('meida_i18n_filter_redirect_canonical')) {
    /**
     * Stop WP guessing /es/products/ → /products/.
     *
     * @param string|false $redirect
     * @param string       $requested
     * @return string|false
     */
    function meida_i18n_filter_redirect_canonical($redirect, $requested = '')
    {
        $plan = meida_i18n_prefixed_home_plan();
        if (isset($plan['action']) && $plan['action'] !== 'skip') {
            return false;
        }
        return $redirect;
    }
}

if (!function_exists('meida_i18n_enqueue_lang_runtime')) {
    function meida_i18n_enqueue_lang_runtime(): void
    {
        if (!function_exists('wp_enqueue_script') || !function_exists('plugins_url')) {
            return;
        }
        $packs_path = __DIR__ . '/assets/lang-packs.json';
        $packs = array();
        if (is_file($packs_path)) {
            $raw = file_get_contents($packs_path);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $packs = $decoded;
                }
            }
        }
        wp_register_script(
            'meida-i18n-lang',
            plugins_url('assets/lang.js', __FILE__),
            array(),
            '1.1.0',
            true
        );
        wp_add_inline_script(
            'meida-i18n-lang',
            'window.MEIDA_I18N_PACKS = ' . wp_json_encode($packs) . ';',
            'before'
        );
        wp_enqueue_script('meida-i18n-lang');
    }
}

if (function_exists('add_shortcode')) {
    add_shortcode('meida_lang_switcher', 'meida_i18n_lang_switcher_shortcode');
}
if (function_exists('add_action')) {
    add_action('wp_head', 'meida_i18n_print_hreflang', 2);
    add_action('wp_enqueue_scripts', 'meida_i18n_enqueue_switcher_css');
    add_action('wp_enqueue_scripts', 'meida_i18n_enqueue_rtl_css');
    add_action('wp_enqueue_scripts', 'meida_i18n_enqueue_lang_runtime');
    // Priority 0: before redirect_canonical (10).
    add_action('template_redirect', 'meida_i18n_try_serve_prefixed_home', 0);
}
if (function_exists('add_filter')) {
    add_filter('language_attributes', 'meida_i18n_filter_language_attributes');
    add_filter('redirect_canonical', 'meida_i18n_filter_redirect_canonical', 10, 2);
}

require_once __DIR__ . '/template-home.php';
require_once __DIR__ . '/template-page.php';
