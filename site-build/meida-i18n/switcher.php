<?php
/**
 * Language switcher HTML. No translation SDK and no eager script tag.
 *
 * Markup and the first-click loader must stay byte-identical with
 * site-build/meida_i18n_switcher_render.py (BOOT_JS).
 */

if (!function_exists('meida_i18n_map_path')) {
    require_once __DIR__ . '/router.php';
}

if (!function_exists('meida_i18n_switcher_esc')) {
    function meida_i18n_switcher_esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('meida_i18n_switcher_short')) {
    function meida_i18n_switcher_short(string $label): string
    {
        $parts = explode(' · ', $label, 2);
        return $parts[0];
    }
}

if (!function_exists('meida_i18n_render_switcher')) {
    function meida_i18n_render_switcher(string $current): string
    {
        if (!function_exists('meida_i18n_map_path')) {
            require_once __DIR__ . '/router.php';
        }

        $path = meida_i18n_request_path();
        $lazy = 'assets/switcher.js';
        if (function_exists('plugins_url')) {
            $lazy = plugins_url('assets/switcher.js', __FILE__);
        }
        $short = $current;
        $lines = array();

        foreach (meida_i18n_locales() as $row) {
            $code = isset($row['code']) ? (string) $row['code'] : '';
            $label = isset($row['label']) ? (string) $row['label'] : '';
            $hreflang = isset($row['hreflang']) ? (string) $row['hreflang'] : '';
            $direction = isset($row['dir']) ? (string) $row['dir'] : 'ltr';
            if ($code === $current) {
                $short = meida_i18n_switcher_short($label);
            }
            $extra = '';
            if ($direction === 'rtl') {
                $extra .= ' dir="rtl"';
            }
            if ($code === $current) {
                $extra .= ' aria-current="page"';
            }
            $lines[] = '<li role="none"><a role="menuitem" href="' . meida_i18n_switcher_esc(meida_i18n_map_path($path, $code))
                . '" hreflang="' . meida_i18n_switcher_esc($hreflang)
                . '" data-locale="' . meida_i18n_switcher_esc($code)
                . '"' . $extra . '>'
                . meida_i18n_switcher_esc($label) . '</a></li>';
        }

        $items = implode("\n", $lines);
        $boot = <<<'JS'
(function(){
var root=document.getElementById("meida-lang-switcher");
if(!root)return;
var btn=root.querySelector("[data-lazy-src]");
if(!btn)return;
var started=false;
function setOpen(open){
if(open){root.setAttribute("data-open","true");btn.setAttribute("aria-expanded","true");}
else{root.removeAttribute("data-open");btn.setAttribute("aria-expanded","false");}
}
function onBtn(e){
e.stopPropagation();
if(root.getAttribute("data-bound")==="1")return;
if(!started){
started=true;
setOpen(true);
var s=document.createElement("script");
s.src=btn.getAttribute("data-lazy-src");
document.head.appendChild(s);
return;
}
setOpen(root.getAttribute("data-open")!=="true");
}
function onKey(e){
if(root.getAttribute("data-bound")==="1")return;
if(e.key==="Escape"||e.key==="Esc")setOpen(false);
}
function onDoc(e){
if(root.getAttribute("data-bound")==="1")return;
if(!root.contains(e.target))setOpen(false);
}
btn.addEventListener("click",onBtn);
document.addEventListener("keydown",onKey);
document.addEventListener("click",onDoc);
})();
JS;

        return '<div id="meida-lang-switcher" class="meida-lang" data-current="'
            . meida_i18n_switcher_esc($current)
            . '"><button type="button" class="meida-lang__btn" aria-expanded="false" aria-haspopup="menu" aria-controls="meida-lang-menu" data-lazy-src="'
            . meida_i18n_switcher_esc($lazy)
            . '">'
            . meida_i18n_switcher_esc($short)
            . '</button><ul id="meida-lang-menu" class="meida-lang__menu" role="menu">' . "\n"
            . $items
            . "\n</ul></div>\n<script>\n"
            . $boot
            . "\n</script>\n";
    }
}
