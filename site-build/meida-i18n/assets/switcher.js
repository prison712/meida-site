/* Open, close, remember language, and rewrite sibling hrefs from the live path.
   Cookie meida_lang is preferred; localStorage is the fallback.
   Navigation uses <a href>; this file does not assign location.href. */
(function () {
  var root = document.getElementById("meida-lang-switcher");
  if (!root || root.getAttribute("data-bound") === "1") {
    return;
  }
  root.setAttribute("data-bound", "1");

  var button = root.querySelector("[data-lazy-src]");
  var COOKIE = "meida_lang";
  var MAX_AGE = 180 * 24 * 60 * 60;
  var PREFIXES = {
    "zh-Hans": "zh",
    "zh-Hant": "zh-hant",
    en: "",
    es: "es",
    fr: "fr",
    de: "de",
    ru: "ru",
    pt: "pt",
    ja: "ja",
    ko: "ko",
    vi: "vi",
    th: "th",
    ar: "ar",
    id: "id",
    tr: "tr",
  };

  function isOpen() {
    return root.getAttribute("data-open") === "true";
  }

  function setOpen(open) {
    if (open) {
      root.setAttribute("data-open", "true");
      if (button) {
        button.setAttribute("aria-expanded", "true");
      }
      return;
    }
    root.removeAttribute("data-open");
    if (button) {
      button.setAttribute("aria-expanded", "false");
    }
  }

  function normalizePath(path) {
    path = String(path || "/").split("?")[0].split("#")[0].trim();
    if (!path) {
      return "/";
    }
    if (path.charAt(0) !== "/") {
      path = "/" + path;
    }
    path = path.replace(/\/+/g, "/");
    if (path !== "/" && path.charAt(path.length - 1) !== "/") {
      var last = path.split("/").pop();
      if (last.indexOf(".") === -1) {
        path += "/";
      }
    }
    return path;
  }

  function splitLocalePath(path) {
    path = normalizePath(path);
    var trim = path.replace(/^\/+|\/+$/g, "");
    if (!trim) {
      return { locale: "en", bare: "/" };
    }
    var segments = trim.split("/");
    var first = segments[0];
    var matchedCode = "en";
    var matchedPrefix = "";
    var code;
    for (code in PREFIXES) {
      if (!Object.prototype.hasOwnProperty.call(PREFIXES, code)) {
        continue;
      }
      var prefix = PREFIXES[code];
      if (!prefix) {
        continue;
      }
      if (
        first.toLowerCase() === prefix.toLowerCase() &&
        prefix.length > matchedPrefix.length
      ) {
        matchedCode = code;
        matchedPrefix = prefix;
      }
    }
    if (!matchedPrefix) {
      return { locale: "en", bare: path };
    }
    var rest = segments.slice(1);
    if (!rest.length) {
      return { locale: matchedCode, bare: "/" };
    }
    var bare = "/" + rest.join("/");
    var keepFile =
      rest[rest.length - 1].indexOf(".") !== -1 && path.charAt(path.length - 1) !== "/";
    if (!keepFile) {
      bare += "/";
    }
    return { locale: matchedCode, bare: bare };
  }

  var CORE_BARE = {
    "/": true,
    "/products/": true,
    "/projects/": true,
    "/about-meida/": true,
    "/contact-us/": true,
  };

  function mapPath(path, targetLocale) {
    var split = splitLocalePath(path);
    var bare = split.bare;
    var prefix = Object.prototype.hasOwnProperty.call(PREFIXES, targetLocale)
      ? PREFIXES[targetLocale]
      : "";
    var keep = targetLocale === "en" || targetLocale === "zh-Hans";
    if (!keep && prefix && CORE_BARE[bare]) {
      keep = true;
    }
    if (keep) {
      if (!prefix) {
        return bare;
      }
      if (bare === "/") {
        return "/" + prefix + "/";
      }
      return "/" + prefix + bare;
    }
    if (!prefix) {
      return "/";
    }
    return "/" + prefix + "/";
  }

  function syncFromLocation() {
    var path = window.location && window.location.pathname ? window.location.pathname : "/";
    var current = splitLocalePath(path).locale;
    root.setAttribute("data-current", current);
    var links = root.querySelectorAll("a[data-locale]");
    var i;
    for (i = 0; i < links.length; i++) {
      var link = links[i];
      var code = link.getAttribute("data-locale");
      if (!code) {
        continue;
      }
      link.setAttribute("href", mapPath(path, code));
      if (code === current) {
        link.setAttribute("aria-current", "page");
        var label = (link.textContent || "").replace(/^\s+|\s+$/g, "");
        var short = label.split(" · ")[0];
        if (button && short) {
          button.textContent = short;
        }
      } else {
        link.removeAttribute("aria-current");
      }
    }
  }

  function readCookie(name) {
    var parts = document.cookie ? document.cookie.split("; ") : [];
    var prefix = name + "=";
    var i;
    for (i = 0; i < parts.length; i++) {
      if (parts[i].indexOf(prefix) === 0) {
        return decodeURIComponent(parts[i].substring(prefix.length));
      }
    }
    return "";
  }

  function readSavedLang() {
    var fromCookie = readCookie(COOKIE);
    if (fromCookie) {
      return fromCookie;
    }
    try {
      return localStorage.getItem("meida_lang") || "";
    } catch (err) {
      return "";
    }
  }

  function persist(code) {
    try {
      localStorage.setItem("meida_lang", code);
    } catch (err) {}
    document.cookie =
      COOKIE +
      "=" +
      encodeURIComponent(code) +
      ";path=/;max-age=" +
      MAX_AGE +
      ";SameSite=Lax";
  }

  syncFromLocation();

  if (button) {
    button.addEventListener("click", function (event) {
      event.stopPropagation();
      syncFromLocation();
      setOpen(!isOpen());
    });
  }

  root.addEventListener("click", function (event) {
    var target = event.target;
    if (!target) {
      return;
    }
    if (target.nodeType !== 1) {
      target = target.parentNode;
    }
    if (!target || !target.closest) {
      return;
    }
    var link = target.closest("a[data-locale]");
    if (!link) {
      return;
    }
    var code = link.getAttribute("data-locale");
    if (code) {
      persist(code);
    }
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" || event.key === "Esc") {
      setOpen(false);
    }
  });

  document.addEventListener("click", function (event) {
    if (!root.contains(event.target)) {
      setOpen(false);
    }
  });

  var saved = readSavedLang();
  if (saved) {
    root.setAttribute("data-saved-lang", saved);
  }
})();
