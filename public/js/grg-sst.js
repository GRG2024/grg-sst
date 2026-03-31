/**
 * GRG SST — Client-Side Tracking Pixel
 *
 * Drop this script on any site to:
 * 1. Capture UTM params + ad click IDs on landing
 * 2. Store attribution in a first-party cookie (survives ad blockers)
 * 3. Auto-track page views
 * 4. Hook into form submissions and send lead events with full attribution
 * 5. Server-side cookie sync for ITP bypass (Safari 400-day cookies)
 *
 * Usage:
 *   <script src="https://t.example.com/js/grg-sst.js"
 *           data-token="YOUR_SITE_TOKEN"
 *           async></script>
 *
 * Legacy (explicit endpoint):
 *   <script src="https://your-sst-domain.com/js/grg-sst.js"
 *           data-endpoint="https://your-sst-domain.com/api/events"
 *           data-site-token="YOUR_SITE_TOKEN"></script>
 */
(function () {
  'use strict';

  // --- Config ---
  var script = document.currentScript;
  var SITE_TOKEN = script && (script.getAttribute('data-token') || script.getAttribute('data-site-token'));
  var ENDPOINT = script && script.getAttribute('data-endpoint');
  var BASE_URL = '';

  // Auto-derive endpoint from script src if data-token is used
  if (!ENDPOINT && SITE_TOKEN && script && script.src) {
    try {
      var u = new URL(script.src);
      BASE_URL = u.origin;
      ENDPOINT = BASE_URL + '/api/events';
    } catch (e) { /* ignore */ }
  }

  if (!ENDPOINT) {
    console.warn('[GRG SST] Missing data-token or data-endpoint attribute.');
    return;
  }
  if (!SITE_TOKEN) {
    console.warn('[GRG SST] Missing data-token attribute on script tag.');
    return;
  }

  // Append site token to endpoint URL
  ENDPOINT += (ENDPOINT.indexOf('?') === -1 ? '?' : '&') + 'site_token=' + encodeURIComponent(SITE_TOKEN);

  var COOKIE_NAME = '_grg_attr';
  var CLIENT_COOKIE = '_grg_cid';
  var COOKIE_DAYS = 365;

  // --- Helpers ---
  function setCookie(name, value, days) {
    var d = new Date();
    d.setTime(d.getTime() + days * 86400000);
    document.cookie =
      name + '=' + encodeURIComponent(value) +
      ';expires=' + d.toUTCString() +
      ';path=/;SameSite=Lax';
  }

  function getCookie(name) {
    var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[2]) : null;
  }

  function generateClientId() {
    var ts = Math.floor(Date.now() / 1000);
    var rand = Math.floor(Math.random() * 2147483647);
    return 'grg.' + rand + '.' + ts;
  }

  function getParams() {
    var params = {};
    var search = window.location.search.substring(1);
    if (!search) return params;
    search.split('&').forEach(function (pair) {
      var parts = pair.split('=');
      if (parts.length === 2) {
        params[parts[0]] = decodeURIComponent(parts[1]);
      }
    });
    return params;
  }

  // --- Client ID (persistent) ---
  var clientId = getCookie(CLIENT_COOKIE);
  if (!clientId) {
    clientId = generateClientId();
    setCookie(CLIENT_COOKIE, clientId, COOKIE_DAYS);
  }

  // --- Cookie Sync (ITP bypass) ---
  // If server hasn't set cookies yet, trigger a sync request
  // This sets HttpOnly server cookies that survive Safari ITP (400 days)
  function cookieSync() {
    if (getCookie('__grg_ss')) return; // Already synced
    if (!BASE_URL) return; // Need base URL for sync endpoint

    var syncUrl = BASE_URL + '/c/sync?t=' + encodeURIComponent(SITE_TOKEN) + '&_=' + Date.now();

    // Use fetch with credentials to send and receive cookies
    if (window.fetch) {
      fetch(syncUrl, { method: 'GET', credentials: 'include', mode: 'cors' }).catch(function () {});
    } else {
      // Fallback: image pixel (cookies still sent via img request)
      var img = new Image();
      img.src = syncUrl;
    }
  }

  // --- Attribution capture ---
  var CLICK_IDS = ['gclid', 'fbclid', 'ttclid', 'epik', 'msclkid'];
  var UTM_PARAMS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

  function captureAttribution() {
    var params = getParams();
    var hasNewAttribution = false;

    // Check if URL has any attribution params
    var attribution = {};
    UTM_PARAMS.forEach(function (key) {
      if (params[key]) {
        attribution[key] = params[key];
        hasNewAttribution = true;
      }
    });
    CLICK_IDS.forEach(function (key) {
      if (params[key]) {
        attribution[key] = params[key];
        hasNewAttribution = true;
      }
    });

    if (!hasNewAttribution) return;

    attribution.landing_page = window.location.pathname;
    attribution.timestamp = Math.floor(Date.now() / 1000);

    // Load existing cookie
    var existing = {};
    try {
      existing = JSON.parse(getCookie(COOKIE_NAME) || '{}');
    } catch (e) { /* ignore */ }

    // First touch: only set once
    if (!existing.ft) {
      existing.ft = attribution;
    }

    // Last touch: always update
    existing.lt = attribution;

    setCookie(COOKIE_NAME, JSON.stringify(existing), COOKIE_DAYS);
  }

  function getAttribution() {
    try {
      return JSON.parse(getCookie(COOKIE_NAME) || '{}');
    } catch (e) {
      return {};
    }
  }

  // Build fbc from fbclid (Meta click ID cookie format)
  function buildFbc(fbclid) {
    if (!fbclid) return null;
    return 'fb.1.' + Date.now() + '.' + fbclid;
  }

  // --- Send event ---
  function sendEvent(eventName, properties, userData) {
    var attribution = getAttribution();
    var lt = attribution.lt || {};
    var ft = attribution.ft || {};

    var payload = {
      event_name: eventName,
      client_id: clientId,
      properties: Object.assign({}, properties || {}, {
        page_url: window.location.href,
        page_title: document.title,
        page_referrer: document.referrer || null,
      }),
      user_data: Object.assign({}, userData || {}),
      attribution: {
        first_touch: ft,
        last_touch: lt,
      },
    };

    // Pass through click IDs for connector matching
    if (lt.fbclid || ft.fbclid) {
      payload.user_data.fbc = buildFbc(lt.fbclid || ft.fbclid);
    }
    // Read Meta browser ID cookie if present
    var fbp = getCookie('_fbp');
    if (fbp) {
      payload.user_data.fbp = fbp;
    }
    if (lt.gclid || ft.gclid) {
      payload.user_data.gclid = lt.gclid || ft.gclid;
    }
    if (lt.ttclid || ft.ttclid) {
      payload.user_data.ttclid = lt.ttclid || ft.ttclid;
    }
    if (lt.epik || ft.epik) {
      payload.user_data.epik = lt.epik || ft.epik;
    }

    // Send via Beacon API (non-blocking, survives page unload)
    if (navigator.sendBeacon) {
      navigator.sendBeacon(ENDPOINT, JSON.stringify(payload));
    } else {
      // Fallback: XHR
      var xhr = new XMLHttpRequest();
      xhr.open('POST', ENDPOINT, true);
      xhr.setRequestHeader('Content-Type', 'application/json');
      xhr.send(JSON.stringify(payload));
    }
  }

  // --- Form tracking ---
  function hookForms() {
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form || form.tagName !== 'FORM') return;
      // Skip forms marked with data-grg-ignore
      if (form.getAttribute('data-grg-ignore') !== null) return;

      var formData = {};
      var userData = {};

      // Extract form fields
      var inputs = form.querySelectorAll('input, select, textarea');
      for (var i = 0; i < inputs.length; i++) {
        var input = inputs[i];
        var name = (input.name || '').toLowerCase();
        var value = input.value || '';

        if (!name || !value) continue;
        // Skip sensitive fields
        if (input.type === 'password' || input.type === 'hidden' || input.type === 'submit') continue;

        // Route PII to user_data (will be hashed server-side)
        if (name.match(/email|e-mail|e_mail/)) {
          userData.email = value;
        } else if (name.match(/phone|tel|telefoon|mobile/)) {
          userData.phone = value;
        } else {
          // Non-PII goes to properties
          formData[name] = value;
        }
      }

      formData.form_id = form.id || form.getAttribute('data-form-id') || 'unknown';
      formData.form_action = form.action || window.location.href;

      sendEvent('generate_lead', formData, userData);
    });
  }

  // --- Initialize ---
  captureAttribution();

  // Cookie sync (ITP bypass)
  cookieSync();

  // Auto page view
  sendEvent('page_view', {});

  // Hook forms on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hookForms);
  } else {
    hookForms();
  }

  // --- Public API ---
  window.grgSST = {
    track: sendEvent,
    getAttribution: getAttribution,
    getClientId: function () { return clientId; },
  };
})();
