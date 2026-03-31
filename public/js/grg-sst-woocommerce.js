/**
 * GRG SST — WooCommerce Ecommerce Tracking
 *
 * Reads product/order data from window.grgWooData (set by PHP snippet)
 * and fires ecommerce events via grgSST.track().
 *
 * Load AFTER grg-sst.js:
 *   <script src="https://your-sst-domain.com/js/grg-sst.js"
 *           data-endpoint="https://your-sst-domain.com/api/events"
 *           data-site-token="YOUR_TOKEN"></script>
 *   <script src="https://your-sst-domain.com/js/grg-sst-woocommerce.js" defer></script>
 */
(function () {
  'use strict';

  if (!window.grgSST) {
    console.warn('[GRG SST WooCommerce] grgSST not found. Load grg-sst.js first.');
    return;
  }

  var data = window.grgWooData;
  if (!data || !data.page_type) return;

  // --- Helpers ---

  function sumItemValues(items) {
    var total = 0;
    for (var i = 0; i < items.length; i++) {
      total += (items[i].price || 0) * (items[i].quantity || 1);
    }
    return Math.round(total * 100) / 100;
  }

  function buildProperties(data) {
    var items = data.items || [];
    var props = {
      currency: data.currency,
      value: data.value || sumItemValues(items),
      items: items,
      // Meta-compatible fields (MetaConnector can also derive from items)
      content_ids: [],
      content_type: 'product',
      num_items: 0,
      contents: []
    };

    for (var i = 0; i < items.length; i++) {
      var item = items[i];
      props.content_ids.push(item.item_id || item.sku || '');
      props.num_items += (item.quantity || 1);
      props.contents.push({
        id: item.item_id || item.sku || '',
        quantity: item.quantity || 1,
        item_price: item.price || 0
      });
    }

    return props;
  }

  // --- Page type handlers ---

  // Product page: view_item
  if (data.page_type === 'product' && data.items && data.items.length) {
    var viewProps = buildProperties(data);
    viewProps.content_name = data.items[0].item_name;
    grgSST.track('view_item', viewProps);
  }

  // Checkout page: begin_checkout
  if (data.page_type === 'checkout') {
    grgSST.track('begin_checkout', buildProperties(data));
  }

  // Thank you page: purchase
  if (data.page_type === 'thankyou' && data.transaction_id) {
    // Deduplicate: prevent double tracking on page refresh
    var txId = String(data.transaction_id);
    try {
      var tracked = JSON.parse(sessionStorage.getItem('_grg_tracked_orders') || '[]');
      var alreadyTracked = false;
      for (var t = 0; t < tracked.length; t++) {
        if (tracked[t] === txId) { alreadyTracked = true; break; }
      }
      if (alreadyTracked) return;
      tracked.push(txId);
      sessionStorage.setItem('_grg_tracked_orders', JSON.stringify(tracked));
    } catch (e) { /* proceed anyway */ }

    var purchaseProps = buildProperties(data);
    purchaseProps.transaction_id = data.transaction_id;
    purchaseProps.value = data.value; // order total overrides calculated
    if (data.tax) purchaseProps.tax = data.tax;
    if (data.shipping) purchaseProps.shipping = data.shipping;
    if (data.coupon) purchaseProps.coupon = data.coupon;

    grgSST.track('purchase', purchaseProps, data.user_data || {});
  }

  // --- Add to cart: WooCommerce AJAX ---
  if (typeof jQuery !== 'undefined') {
    jQuery(document.body).on('added_to_cart', function () {
      if (data.page_type === 'product' && data.items && data.items[0]) {
        var item = data.items[0];
        grgSST.track('add_to_cart', {
          currency: data.currency,
          value: item.price || 0,
          items: [item],
          content_ids: [item.item_id || item.sku || ''],
          content_type: 'product',
          content_name: item.item_name,
          num_items: 1,
          contents: [{ id: item.item_id || item.sku || '', quantity: 1, item_price: item.price || 0 }]
        });
      }
    });
  }

  // --- Add to cart: non-AJAX redirect (data set via PHP session) ---
  if (data.added_to_cart) {
    var atcItem = data.added_to_cart;
    grgSST.track('add_to_cart', {
      currency: data.currency,
      value: (atcItem.price || 0) * (atcItem.quantity || 1),
      items: [atcItem],
      content_ids: [atcItem.item_id || atcItem.sku || ''],
      content_type: 'product',
      content_name: atcItem.item_name,
      num_items: atcItem.quantity || 1,
      contents: [{ id: atcItem.item_id || atcItem.sku || '', quantity: atcItem.quantity || 1, item_price: atcItem.price || 0 }]
    });
  }
})();
