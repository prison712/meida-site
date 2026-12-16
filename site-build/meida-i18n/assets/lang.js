/**
 * Meida client i18n — URL prefix (B) + dictionary DOM replace + localStorage.
 * Pattern aligned with Nova/Vlegi lang.js; adapted for WordPress/Elementor.
 */
(function () {
  "use strict";

  var STORAGE_KEY = "meida_lang";
  var USER_SET_KEY = "meida_lang_user_set";
  var DEFAULT_LANG = "en";

  var LANGUAGES = [
    { code: "zh-Hans", mark: "简", label: "简体中文", prefix: "zh" },
    { code: "zh-Hant", mark: "繁", label: "繁體中文", prefix: "zh-hant" },
    { code: "en", mark: "EN", label: "English", prefix: "" },
    { code: "es", mark: "ES", label: "Español", prefix: "es" },
    { code: "fr", mark: "FR", label: "Français", prefix: "fr" },
    { code: "de", mark: "DE", label: "Deutsch", prefix: "de" },
    { code: "ru", mark: "RU", label: "Русский", prefix: "ru" },
    { code: "pt", mark: "PT", label: "Português", prefix: "pt" },
    { code: "ja", mark: "日", label: "日本語", prefix: "ja" },
    { code: "ko", mark: "한", label: "한국어", prefix: "ko" },
    { code: "vi", mark: "VI", label: "Tiếng Việt", prefix: "vi" },
    { code: "th", mark: "TH", label: "ไทย", prefix: "th" },
    { code: "ar", mark: "AR", label: "العربية", prefix: "ar", dir: "rtl" },
    { code: "id", mark: "ID", label: "Indonesia", prefix: "id" },
    { code: "tr", mark: "TR", label: "Türkçe", prefix: "tr" },
  ];

  var PREFIX_TO_CODE = {};
  LANGUAGES.forEach(function (row) {
    if (row.prefix) PREFIX_TO_CODE[row.prefix] = row.code;
  });

  var PACKS = window.MEIDA_I18N_PACKS || { en: {} };
  var BASE_TEXT = PACKS.en || {};

  function normalizePath(path) {
    path = String(path || "/").split("?")[0].split("#")[0].trim() || "/";
    if (path.charAt(0) !== "/") path = "/" + path;
    path = path.replace(/\/+/g, "/");
    if (path !== "/" && path.slice(-1) !== "/") {
      var last = path.split("/").pop();
      if (last.indexOf(".") === -1) path += "/";
    }
    return path;
  }

  function splitLocalePath(path) {
    path = normalizePath(path);
    var trim = path.replace(/^\/+|\/+$/g, "");
    if (!trim) return { locale: "en", bare: "/" };
    var segments = trim.split("/");
    var first = segments[0].toLowerCase();
    if (PREFIX_TO_CODE[first]) {
      var rest = segments.slice(1).join("/");
      return { locale: PREFIX_TO_CODE[first], bare: rest ? "/" + rest + "/" : "/" };
    }
    return { locale: "en", bare: path };
  }

  function mapPath(path, targetLocale) {
    var split = splitLocalePath(path);
    var bare = split.bare;
    var row = LANGUAGES.find(function (item) {
      return item.code === targetLocale;
    });
    var prefix = row ? row.prefix : "";
    if (!prefix) return bare === "/" ? "/" : bare;
    if (bare === "/") return "/" + prefix + "/";
    return "/" + prefix + bare;
  }

  function localeFromUrl() {
    return splitLocalePath(location.pathname).locale;
  }

  function getStoredLanguage() {
    var fromUrl = localeFromUrl();
    if (fromUrl && PACKS[fromUrl]) return fromUrl;
    var saved = localStorage.getItem(STORAGE_KEY);
    return PACKS[saved] ? saved : DEFAULT_LANG;
  }

  function t(key, lang) {
    var code = lang || getStoredLanguage();
    var pack = PACKS[code] || PACKS[DEFAULT_LANG] || {};
    return pack[key] || BASE_TEXT[key] || key;
  }

  function buildReverseMap(code) {
    var pack = PACKS[code] || {};
    var map = {};
    Object.keys(BASE_TEXT).forEach(function (key) {
      var en = BASE_TEXT[key];
      var local = pack[key] || en;
      if (en && typeof en === "string") map[en] = local;
    });
    return map;
  }

  function replaceInElement(el, map) {
    if (!el || el.nodeType !== 1) return;
    if (el.closest && el.closest("#meida-lang-switcher, [data-lang-switcher], script, style, noscript")) {
      return;
    }
    if (el.dataset && el.dataset.i18n) {
      var value = t(el.dataset.i18n);
      if (el.dataset.i18nHtml === "true") el.innerHTML = value;
      else el.textContent = value;
      return;
    }
    if (el.childNodes && el.childNodes.length === 1 && el.childNodes[0].nodeType === 3) {
      var raw = el.textContent;
      var trimmed = raw.replace(/^\s+|\s+$/g, "");
      if (map[trimmed] && map[trimmed] !== trimmed) {
        el.textContent = raw.replace(trimmed, map[trimmed]);
      }
    } else if (el.childNodes) {
      Array.prototype.forEach.call(el.childNodes, function (child) {
        if (child.nodeType === 3) {
          var traw = child.nodeValue;
          var ttrim = traw.replace(/^\s+|\s+$/g, "");
          if (map[ttrim] && map[ttrim] !== ttrim) {
            child.nodeValue = traw.replace(ttrim, map[ttrim]);
          }
        } else if (child.nodeType === 1) {
          replaceInElement(child, map);
        }
      });
    }
    ["placeholder", "title", "aria-label"].forEach(function (attr) {
      if (!el.getAttribute) return;
      var cur = el.getAttribute(attr);
      if (cur && map[cur]) el.setAttribute(attr, map[cur]);
    });
  }

  function rewriteLinks(code) {
    document.querySelectorAll("a[href]").forEach(function (a) {
      try {
        var url = new URL(a.getAttribute("href"), location.origin);
        if (url.origin !== location.origin) return;
        var next = mapPath(url.pathname, code);
        if (next !== normalizePath(url.pathname)) {
          url.pathname = next;
          a.setAttribute("href", url.pathname + url.search + url.hash);
        }
      } catch (e) {}
    });
  }

  function applyTranslations() {
    var code = getStoredLanguage();
    var meta =
      LANGUAGES.find(function (item) {
        return item.code === code;
      }) || LANGUAGES[2];
    document.documentElement.lang = code === "zh-Hans" ? "zh-CN" : code === "zh-Hant" ? "zh-TW" : code;
    document.documentElement.dir = meta.dir || "ltr";
    var map = buildReverseMap(code);
    replaceInElement(document.body, map);
    document.querySelectorAll("[data-i18n-placeholder]").forEach(function (el) {
      el.setAttribute("placeholder", t(el.dataset.i18nPlaceholder, code));
    });
    document.querySelectorAll("[data-i18n-title]").forEach(function (el) {
      el.setAttribute("title", t(el.dataset.i18nTitle, code));
    });
    document.querySelectorAll("[data-i18n-aria-label]").forEach(function (el) {
      el.setAttribute("aria-label", t(el.dataset.i18nAriaLabel, code));
    });
    rewriteLinks(code);
    var select = document.querySelector("[data-lang-select]");
    if (select) select.value = code;
    var btn = document.querySelector("#meida-lang-switcher .meida-lang__btn, [data-lang-switcher] [data-lang-mark]");
    if (btn && meta) btn.textContent = meta.mark;
    window.dispatchEvent(new CustomEvent("meida:lang-applied", { detail: { lang: code } }));
  }

  function setLanguage(code, navigate) {
    if (!PACKS[code] && code !== "en") return;
    localStorage.setItem(STORAGE_KEY, code);
    localStorage.setItem(USER_SET_KEY, "1");
    var target = mapPath(location.pathname, code);
    var here = normalizePath(location.pathname);
    if (navigate !== false && target !== here) {
      location.href = target + location.search + location.hash;
      return;
    }
    applyTranslations();
    window.dispatchEvent(new CustomEvent("meida:lang-change", { detail: { lang: code } }));
  }

  function enhanceExistingSwitcher() {
    var root = document.getElementById("meida-lang-switcher");
    if (!root) return false;
    root.querySelectorAll("a[data-locale], a[hreflang]").forEach(function (a) {
      a.addEventListener("click", function (event) {
        var code = a.getAttribute("data-locale");
        if (!code) {
          var hl = a.getAttribute("hreflang") || "";
          if (hl === "zh-CN") code = "zh-Hans";
          else if (hl === "zh-TW") code = "zh-Hant";
          else code = hl;
        }
        if (!code) return;
        event.preventDefault();
        setLanguage(code, true);
      });
    });
    return true;
  }

  function injectSwitcher() {
    if (enhanceExistingSwitcher()) return;
    if (document.querySelector("[data-lang-switcher]")) return;
    var wrapper = document.createElement("div");
    wrapper.setAttribute("data-lang-switcher", "");
    wrapper.className = "meida-lang-switcher-fallback";
    wrapper.innerHTML =
      '<label data-i18n="lang.label">Language</label>' +
      '<select data-lang-select data-i18n-aria-label="lang.aria_label">' +
      LANGUAGES.map(function (item) {
        return '<option value="' + item.code + '">' + item.mark + " · " + item.label + "</option>";
      }).join("") +
      "</select>";
    var host =
      document.querySelector("#meida-site-header .e-con-inner") ||
      document.querySelector("#meida-site-header") ||
      document.body;
    host.appendChild(wrapper);
    wrapper.querySelector("[data-lang-select]").addEventListener("change", function (event) {
      setLanguage(event.target.value, true);
    });
  }

  function injectStyles() {
    if (document.getElementById("meida-lang-runtime-style")) return;
    var style = document.createElement("style");
    style.id = "meida-lang-runtime-style";
    style.textContent =
      ".meida-lang-switcher-fallback{display:flex;align-items:center;gap:8px;margin-left:12px}" +
      ".meida-lang-switcher-fallback select{height:34px;min-width:120px}" +
      'html[dir="rtl"] body{text-align:right}';
    document.head.appendChild(style);
  }

  function observeDynamicI18n() {
    var timer = 0;
    var observer = new MutationObserver(function (mutations) {
      if (!mutations.some(function (m) {
        return m.addedNodes && m.addedNodes.length;
      }))
        return;
      clearTimeout(timer);
      timer = setTimeout(applyTranslations, 40);
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }

  function boot() {
    var urlLang = localeFromUrl();
    if (urlLang) {
      localStorage.setItem(STORAGE_KEY, urlLang);
    } else if (!localStorage.getItem(USER_SET_KEY)) {
      localStorage.setItem(STORAGE_KEY, DEFAULT_LANG);
    }
    injectStyles();
    injectSwitcher();
    applyTranslations();
    observeDynamicI18n();
  }

  window.i18nText = t;
  window.setMeidaLanguage = setLanguage;
  window.MEIDA_I18N = {
    languages: LANGUAGES,
    packs: PACKS,
    t: t,
    apply: applyTranslations,
    setLanguage: setLanguage,
    mapPath: mapPath,
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
