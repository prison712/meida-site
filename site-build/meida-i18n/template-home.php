<?php
/**
 * One-screen mini homepage. No translation SDK and no script tag.
 * Critical CSS is inlined from assets/home.css.
 */

if (!function_exists('meida_i18n__')) {
    require_once __DIR__ . '/meida-i18n.php';
}

if (!function_exists('meida_i18n_shell_nav_html')) {
    /**
     * In-language top nav for the shell homepage and the four core pages.
     * $current is home, products, projects, about, or contact.
     */
    function meida_i18n_shell_nav_html(string $locale, string $current): string
    {
        $items = array(
            array('home', 'nav.home', '/'),
            array('products', 'nav.products', '/products/'),
            array('projects', 'nav.projects', '/projects/'),
            array('about', 'nav.about', '/about-meida/'),
            array('contact', 'nav.contact', '/contact-us/'),
        );
        $links = '';
        foreach ($items as $item) {
            $href = meida_i18n_public_url(meida_i18n_map_path($item[2], $locale));
            $attrs = ' href="' . meida_i18n_esc_attr($href) . '"';
            if ($item[0] === $current) {
                $attrs .= ' aria-current="page"';
            }
            $links .= '<a' . $attrs . '>' . meida_i18n_esc_attr(meida_i18n__($item[1], $locale)) . '</a>';
        }
        return '<nav class="meida-home__nav">' . $links . '</nav>';
    }
}

if (!function_exists('meida_i18n_home_css')) {
    function meida_i18n_home_css(): string
    {
        $path = __DIR__ . '/assets/home.css';
        if (!is_file($path)) {
            return '';
        }
        $css = file_get_contents($path);
        if (!is_string($css)) {
            return '';
        }
        return $css;
    }
}

if (!function_exists('meida_i18n_render_home')) {
    function meida_i18n_render_home(string $locale): string
    {
        $row = meida_i18n_locale_row($locale);
        $lang = isset($row['hreflang']) ? (string) $row['hreflang'] : $locale;
        $dir = isset($row['dir']) ? (string) $row['dir'] : 'ltr';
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
<a class="meida-home__btn meida-home__btn--primary" href="{{products_href}}">{{products_label}}</a>
<a class="meida-home__btn meida-home__btn--quiet" href="{{inquiry_href}}">{{inquiry_label}}</a>
</div>
</main>
</body>
</html>
HTML;
        $map = array(
            '{{lang}}' => meida_i18n_esc_attr($lang),
            '{{dir}}' => meida_i18n_esc_attr($dir),
            '{{css}}' => meida_i18n_home_css(),
            '{{title}}' => meida_i18n_esc_attr(meida_i18n__('home.title', $locale)),
            '{{eyebrow}}' => meida_i18n_esc_attr(meida_i18n__('home.eyebrow', $locale)),
            '{{lead}}' => meida_i18n_esc_attr(meida_i18n__('home.lead', $locale)),
            '{{products_label}}' => meida_i18n_esc_attr(meida_i18n__('home.cta_products', $locale)),
            '{{inquiry_label}}' => meida_i18n_esc_attr(meida_i18n__('home.cta_inquiry', $locale)),
            '{{nav}}' => meida_i18n_shell_nav_html($locale, 'home'),
            '{{brand_href}}' => meida_i18n_esc_attr(meida_i18n_public_url(meida_i18n_map_path('/', $locale))),
            '{{products_href}}' => meida_i18n_esc_attr(meida_i18n_public_url(meida_i18n_map_path('/products/', $locale))),
            '{{inquiry_href}}' => meida_i18n_esc_attr(meida_i18n_public_url(meida_i18n_map_path('/contact-us/', $locale))),
        );
        return strtr($template, $map);
    }
}
