/**
 * GRG SST — Client-Side Tracking Pixel
 *
 * Drop this script on any site to:
 * 1. Capture UTM params + ad click IDs on landing
 * 2. Store attribution in a first-party cookie (survives ad blockers)
 * 3. Auto-track page views
 * 4. Hook into form submissions and send lead events with full attribution
 *
 * Usage:
 *   <script src="https://your-sst-domain.com/js/grg-sst.js"
 *           data-endpoint="https://your-sst-domain.com/api/events"></script>
 */
(function () {
  'use strict';

  // --- Config ---
  var script = document.currentScript;
  var ENDPOINT = script && script.getAttribute('data-endpoint');
  if (!ENDPOINT) {
    console.warn('[GRG SST] Missing data-endpoint attribute on script tag.');
    return;
  }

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
