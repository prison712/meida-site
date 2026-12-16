<?php
/**
 * One-screen core page. Same visual system as the mini homepage.
 * No translation SDK and no script tag. Critical CSS is assets/home.css.
 */

if (!function_exists('meida_i18n__')) {
    require_once __DIR__ . '/meida-i18n.php';
}

if (!function_exists('meida_i18n_home_css')) {
    require_once __DIR__ . '/template-home.php';
}

if (!function_exists('meida_i18n_render_page')) {
    function meida_i18n_render_page(string $locale, string $page): string
    {
        $allowed = array('products', 'projects', 'about', 'contact');
        if (!in_array($page, $allowed, true)) {
            $page = 'products';
        }

        $row = meida_i18n_locale_row($locale);
        $lang = isset($row['hreflang']) ? (string) $row['hreflang'] : $locale;
        $dir = isset($row['dir']) ? (string) $row['dir'] : 'ltr';
        $paths = array(
            'products' => '/products/',
            'projects' => '/projects/',
            'about' => '/about-meida/',
            'contact' => '/contact-us/',
        );

        if ($page === 'contact') {
            $cta_href = 'mailto:lily900720@126.com';
        } else {
            $cta_href = meida_i18n_public_url(meida_i18n_map_path($paths[$page], $locale));
        }

        $actions = '<a class="meida-home__btn meida-home__btn--primary" href="'
            . meida_i18n_esc_attr($cta_href)
            . '">'
            . meida_i18n_esc_attr(meida_i18n__($page . '.cta', $locale))
            . '</a>';
        if ($page !== 'contact') {
            $inquiry_href = meida_i18n_public_url(meida_i18n_map_path('/contact-us/', $locale));
            $actions .= '<a class="meida-home__btn meida-home__btn--quiet" href="'
                . meida_i18n_esc_attr($inquiry_href)
                . '">'
                . meida_i18n_esc_attr(meida_i18n__('home.cta_inquiry', $locale))
                . '</a>';
        }

        $template = <<<'HTML'
<!DOCTYPE html>
<html lang="{{lang}}" dir="{{dir}}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="{{lead}}">
<title>{{title}}</title>
<style>
{{css}}
</style>
</head>
<body>
<header class="meida-home__bar">
<a class="meida-home__brand" href="{{brand_href}}">MEIDA</a>
{{nav}}
</header>
<main class="meida-home">
<p class="meida-home__eyebrow">{{eyebrow}}</p>
<h1 class="meida-home__title">{{title}}</h1>
<p class="meida-home__lead">{{lead}}</p>
<div class="meida-home__actions">
{{actions}}
</div>
</main>
</body>
</html>
HTML;
        $map = array(
            '{{lang}}' => meida_i18n_esc_attr($lang),
            '{{dir}}' => meida_i18n_esc_attr($dir),
            '{{css}}' => meida_i18n_home_css(),
            '{{title}}' => meida_i18n_esc_attr(meida_i18n__($page . '.title', $locale)),
            '{{eyebrow}}' => meida_i18n_esc_attr(meida_i18n__($page . '.eyebrow', $locale)),
            '{{lead}}' => meida_i18n_esc_attr(meida_i18n__($page . '.lead', $locale)),
            '{{actions}}' => $actions,
            '{{nav}}' => meida_i18n_shell_nav_html($locale, $page),
            '{{brand_href}}' => meida_i18n_esc_attr(meida_i18n_public_url(meida_i18n_map_path('/', $locale))),
        );
        return strtr($template, $map);
    }
}
