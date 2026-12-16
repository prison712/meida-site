<?php
/**
 * Meida i18n path parsing and URL mapping.
 *
 * English keeps an empty prefix. Every other locale is the first path
 * segment from meida_i18n_locales().
 *
 * Published shells are zh-hant, es, ar, ru, vi, id, fr, de, pt, ja, ko, th,
 * and tr. en and zh-Hans keep the full sibling path. Shell locales keep `/`
 * and the four core pages (`/products/`, `/projects/`, `/about-meida/`,
 * `/contact-us/`) as a prefixed sibling. Any other bare path falls back to
 * that locale homepage and records a gap. Simplified /zh/ is not a shell.
 */

if (!function_exists('meida_i18n_locales')) {
    require_once __DIR__ . '/locales.php';
}

if (!function_exists('meida_i18n_normalize_path')) {
    function meida_i18n_normalize_path(string $path): string
    {
        $path = trim($path);
        $query = strpos($path, '?');
        if ($query !== false) {
            $path = substr($path, 0, $query);
        }
        $hash = strpos($path, '#');
        if ($hash !== false) {
            $path = substr($path, 0, $hash);
        }
        $path = trim($path);
        if ($path === '') {
            return '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        $collapsed = preg_replace('#/+#', '/', $path);
        if (!is_string($collapsed) || $collapsed === '') {
            return '/';
        }
        $path = $collapsed;
        if ($path !== '/' && substr($path, -1) !== '/') {
            $last = basename($path);
            if (strpos($last, '.') === false) {
                $path .= '/';
            }
        }
        return $path;
    }
}

if (!function_exists('meida_i18n_locale_prefixes')) {
    /**
     * @return array<string, string> locale code => URL prefix
     */
    function meida_i18n_locale_prefixes(): array
    {
        $map = array();
        foreach (meida_i18n_locales() as $row) {
            if (!isset($row['code'])) {
                continue;
            }
            $map[(string) $row['code']] = isset($row['prefix']) ? (string) $row['prefix'] : '';
        }
        return $map;
    }
}

if (!function_exists('meida_i18n_split_locale_path')) {
    /**
     * Match a whole path segment. `/zh-hant/` is Traditional, not Simplified,
     * and `/archive/` is not Arabic.
     *
     * @return array{0: string, 1: string} locale code, bare path
     */
    function meida_i18n_split_locale_path(string $path): array
    {
        $path = meida_i18n_normalize_path($path);
        $trim = trim($path, '/');
        if ($trim === '') {
            return array('en', '/');
        }

        $segments = explode('/', $trim);
        $first = $segments[0];
        $matched_code = 'en';
        $matched_prefix = '';
        foreach (meida_i18n_locale_prefixes() as $code => $prefix) {
            if ($prefix === '') {
                continue;
            }
            if (strcasecmp($first, $prefix) === 0 && strlen($prefix) > strlen($matched_prefix)) {
                $matched_code = (string) $code;
                $matched_prefix = $prefix;
            }
        }
        if ($matched_prefix === '') {
            return array('en', $path);
        }

        $rest = array_slice($segments, 1);
        if (count($rest) === 0) {
            return array($matched_code, '/');
        }

        $bare = '/' . implode('/', $rest);
        $last = $rest[count($rest) - 1];
        $keep_file = strpos($last, '.') !== false && substr($path, -1) !== '/';
        if (!$keep_file) {
            $bare .= '/';
        }
        return array($matched_code, $bare);
    }
}

if (!function_exists('meida_i18n_request_path')) {
    function meida_i18n_request_path(): string
    {
        $uri = '/';
        if (isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] !== '') {
            $uri = $_SERVER['REQUEST_URI'];
        }

        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        if (function_exists('home_url')) {
            $home = parse_url((string) home_url('/'), PHP_URL_PATH);
            if (is_string($home) && $home !== '' && $home !== '/') {
                $home = rtrim($home, '/');
                if ($home !== '' && ($path === $home || strpos($path, $home . '/') === 0)) {
                    $rest = substr($path, strlen($home));
                    $path = ($rest === '' || $rest === false) ? '/' : $rest;
                }
            }
        }

        return meida_i18n_normalize_path($path);
    }
}

if (!function_exists('meida_i18n_current_locale')) {
    function meida_i18n_current_locale(): string
    {
        $split = meida_i18n_split_locale_path(meida_i18n_request_path());
        return $split[0];
    }
}

if (!function_exists('meida_i18n_gap_store')) {
    /**
     * @return array<int, array{from: string, target: string, bare: string}>
     */
    function &meida_i18n_gap_store(): array
    {
        static $gaps = array();
        return $gaps;
    }
}

if (!function_exists('meida_i18n_record_gap')) {
    function meida_i18n_record_gap(string $from_path, string $target_locale, string $bare): void
    {
        $gaps = &meida_i18n_gap_store();
        $gaps[] = array(
            'from' => $from_path,
            'target' => $target_locale,
            'bare' => $bare,
        );
    }
}

if (!function_exists('meida_i18n_gaps')) {
    /**
     * @return array<int, array{from: string, target: string, bare: string}>
     */
    function meida_i18n_gaps(): array
    {
        return meida_i18n_gap_store();
    }
}

if (!function_exists('meida_i18n_core_page_slugs')) {
    /**
     * English slug => page key for the four publishable shells.
     *
     * @return array<string, string>
     */
    function meida_i18n_core_page_slugs(): array
    {
        return array(
            'products' => 'products',
            'projects' => 'projects',
            'about-meida' => 'about',
            'contact-us' => 'contact',
        );
    }
}

if (!function_exists('meida_i18n_core_page_key')) {
    function meida_i18n_core_page_key(string $bare): string
    {
        $slug = trim(meida_i18n_normalize_path($bare), '/');
        $map = meida_i18n_core_page_slugs();
        if ($slug !== '' && isset($map[$slug])) {
            return (string) $map[$slug];
        }
        return '';
    }
}

if (!function_exists('meida_i18n_map_path')) {
    function meida_i18n_map_path(string $path, string $target_locale): string
    {
        $split = meida_i18n_split_locale_path($path);
        $bare = $split[1];
        $prefixes = meida_i18n_locale_prefixes();
        $prefix = isset($prefixes[$target_locale]) ? $prefixes[$target_locale] : '';

        $keep_bare = ($target_locale === 'en' || $target_locale === 'zh-Hans');
        if (!$keep_bare && meida_i18n_is_shell_locale($target_locale)) {
            $keep_bare = ($bare === '/' || meida_i18n_core_page_key($bare) !== '');
        }

        if ($keep_bare) {
            if ($prefix === '') {
                return $bare;
            }
            if ($bare === '/') {
                return '/' . $prefix . '/';
            }
            return '/' . $prefix . $bare;
        }

        if ($bare !== '/') {
            meida_i18n_record_gap($path, $target_locale, $bare);
        }
        if ($prefix === '') {
            return '/';
        }
        return '/' . $prefix . '/';
    }
}

if (!function_exists('meida_i18n_shell_prefixes')) {
    /**
     * Prefixes whose homepage is a published mini shell (P1 and P2).
     * `zh` is omitted so the existing WordPress /zh/ page keeps its route.
     *
     * @return array<int, string>
     */
    function meida_i18n_shell_prefixes(): array
    {
        return array(
            'zh-hant',
            'es',
            'ar',
            'ru',
            'vi',
            'id',
            'fr',
            'de',
            'pt',
            'ja',
            'ko',
            'th',
            'tr',
        );
    }
}

if (!function_exists('meida_i18n_p1_shell_prefixes')) {
    /**
     * Compatibility name. The list is every published shell, not only P1.
     *
     * @return array<int, string>
     */
    function meida_i18n_p1_shell_prefixes(): array
    {
        return meida_i18n_shell_prefixes();
    }
}

if (!function_exists('meida_i18n_is_shell_locale')) {
    function meida_i18n_is_shell_locale(string $code): bool
    {
        $prefixes = meida_i18n_locale_prefixes();
        if (!isset($prefixes[$code])) {
            return false;
        }
        return in_array((string) $prefixes[$code], meida_i18n_shell_prefixes(), true);
    }
}

if (!function_exists('meida_i18n_is_p1_shell_locale')) {
    function meida_i18n_is_p1_shell_locale(string $code): bool
    {
        return meida_i18n_is_shell_locale($code);
    }
}
