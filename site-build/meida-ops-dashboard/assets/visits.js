(function () {
  try {
    if (location.protocol === "file:") return;
    var path = location.pathname || "/";
    if (/\/wp-(admin|login|json|content|includes)(\/|$)/i.test(path)) return;
    var vid = localStorage.getItem("meida_vid");
    if (!vid || !/^[a-f0-9]{32}$/.test(vid)) {
      var bytes = new Uint8Array(16);
      if (window.crypto && crypto.getRandomValues) {
        crypto.getRandomValues(bytes);
      } else {
        for (var i = 0; i < bytes.length; i += 1) bytes[i] = Math.floor(Math.random() * 256);
      }
      vid = Array.from(bytes, function (byte) {
        return byte.toString(16).padStart(2, "0");
      }).join("");
      localStorage.setItem("meida_vid", vid);
    }
    var body = JSON.stringify({ path: path, vid: vid });
    var endpoint = (window.meidaOps && window.meidaOps.endpoint) || location.origin + "/wp-json/meida/v1/visits";
    if (navigator.sendBeacon) {
      var blob = new Blob([body], { type: "application/json" });
      if (navigator.sendBeacon(endpoint, blob)) return;
    }
    fetch(endpoint, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: body,
      keepalive: true,
      credentials: "same-origin",
    }).catch(function () {});
  } catch (error) {}
})();
