/*
 * LifeLink Campus: client-side behaviour (jQuery).
 *  1. Form validation (data-rules, data-image) with inline messages
 *  2. AJAX: Lost & Found board, donor search, availability, blood requests
 *  3. Small UI helpers: mobile menu, confirmations, auto-submit selects
 * The server re-validates everything. These checks only improve the user experience.
 * All server data is inserted with .text(), never .html(), to prevent XSS.
 */
(function ($) {
  'use strict';

  var csrf = $('meta[name="csrf-token"]').attr('content') || '';

  // ---------- Shared helpers ----------
  function notify($el, type, text) {
    $el.attr({ 'class': 'alert alert-' + type, role: type === 'error' ? 'alert' : 'status' })
       .text(text || '')
       .prop('hidden', !text);
  }

  function setBusy($btn, busy, label) {
    if (!$btn.data('label')) { $btn.data('label', $btn.text()); }
    $btn.prop('disabled', busy).text(busy ? label : $btn.data('label'));
  }

  // jQuery AJAX wrapper. Returns a promise; .fail receives an Error with a friendly message.
  function api(method, url, data) {
    return $.ajax({
      url: url,
      method: method,
      data: data,
      dataType: 'json',
      timeout: 10000,
      headers: { 'X-CSRF-Token': csrf }
    }).then(null, function (xhr) {
      var serverMsg = xhr.responseJSON && xhr.responseJSON.error;
      var msg = serverMsg || (xhr.status === 0
        ? 'Network problem. Check your connection and try again.'
        : 'Something went wrong. Please try again.');
      return $.Deferred().reject(new Error(msg)).promise();
    });
  }

  // ---------- 1. Validation ----------
  var rules = {
    required: function (v) { return v.length > 0 || 'This field is required.'; },
    min: function (v, n) { return v === '' || v.length >= +n || 'Use at least ' + n + ' characters.'; },
    max: function (v, n) { return v.length <= +n || 'Use no more than ' + n + ' characters.'; },
    email: function (v) { return v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Enter a valid email address.'; },
    phone: function (v) { return v === '' || /^\+?\d{10,15}$/.test(v) || 'Use 10 to 15 digits, optionally starting with +.'; },
    match: function (v, selector) { return v === $(selector).val() || 'Passwords do not match.'; }
  };

  function fieldValue($input) {
    var raw = String($input.val() == null ? '' : $input.val());
    // Passwords are never trimmed, so leading or trailing spaces count
    return $input.attr('type') === 'password' ? raw : raw.trim();
  }

  function validateField($input) {
    var value = fieldValue($input);
    var parts = ($input.attr('data-rules') || '').split('|');
    for (var i = 0; i < parts.length; i++) {
      if (!parts[i]) { continue; }
      var bits = parts[i].split(':');
      var rule = rules[bits[0]];
      if (!rule) { continue; }
      var result = rule(value, bits[1]);
      if (result !== true) { return result; }
    }
    return '';
  }

  function checkImage($input) {
    var file = $input[0].files && $input[0].files[0];
    if (!file) { return ''; }
    if (file.size > 2 * 1024 * 1024) { return 'The image must be 2 MB or smaller.'; }
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) { return 'Upload a JPG, PNG or WEBP image.'; }
    return '';
  }

  function showFieldMessage($input, msg) {
    $input.attr('aria-invalid', msg ? 'true' : 'false');
    $('#err-' + $input.attr('name')).text(msg || '').prop('hidden', !msg);
  }

  $(document).on('submit', 'form[data-validate]', function (event) {
    var $form = $(this);
    var valid = true;

    $form.find('[data-rules]').each(function () {
      var msg = validateField($(this));
      showFieldMessage($(this), msg);
      if (msg) { valid = false; }
    });
    $form.find('input[type="file"][data-image]').each(function () {
      var msg = checkImage($(this));
      showFieldMessage($(this), msg);
      if (msg) { valid = false; }
    });

    if (!valid) {
      event.preventDefault();
      $form.find('[aria-invalid="true"]').first().trigger('focus');
      return;
    }
    setBusy($form.find('button[type="submit"]'), true, 'Please wait…');
  });

  // Re-check a field when the user leaves it, but only if it was already flagged
  $(document).on('blur', '[data-rules]', function () {
    if ($(this).attr('aria-invalid') === 'true') {
      showFieldMessage($(this), validateField($(this)));
    }
  });

  // ---------- 3. UI helpers ----------
  $(document).on('submit', 'form[data-confirm]', function (event) {
    if (!window.confirm($(this).attr('data-confirm'))) { event.preventDefault(); }
  });

  $(document).on('change', 'select[data-autosubmit]', function () {
    this.form.submit();
  });

  $('#navToggle').on('click', function () {
    var open = $('#siteNav').toggleClass('open').hasClass('open');
    $(this).attr('aria-expanded', String(open));
  });

  // ---------- 2a. Lost & Found board (SELECT + DELETE/UPDATE via AJAX) ----------
  function initItemsBoard() {
    var $list = $('#itemList');
    var $msg = $('#listMsg');
    var page = 1;
    var searchTimer = null;

    function query() {
      var data = { page: page };
      $.each($('#filterForm').serializeArray(), function (_, field) {
        if (field.value !== '') { data[field.name] = field.value; }
      });
      return data;
    }

    function itemCard(it) {
      var $li = $('<li class="card item">').attr('data-id', it.id);
      $li.append($('<div class="row between">').append(
        $('<h3>').text(it.title),
        $('<span class="badge">').addClass(it.kind === 'lost' ? 'badge-warn' : 'badge-ok').text(it.kind)
      ));

      // Only accept image paths the server produced: uploads/<32 hex chars>.<ext>
      if (it.image_url && /^uploads\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(it.image_url)) {
        $li.append($('<img class="item-img" alt="Photo of the item">').attr('src', it.image_url));
      }
      $li.append($('<p class="muted">').text(it.category + ' · ' + it.location + ' · ' + it.created_label + ' · posted by ' + it.posted_by));
      if (it.description) { $li.append($('<p>').text(it.description)); }
      $li.append($('<span class="pill">')
        .addClass(it.status === 'open' ? 'pill-open' : 'pill-ok')
        .text(it.status === 'open' ? 'Open' : 'Resolved'));

      if (it.can_manage) {
        var $actions = $('<div class="row actions-row">');
        $actions.append($('<button class="btn btn-outline" type="button">')
          .text(it.status === 'open' ? 'Mark returned' : 'Reopen')
          .on('click', function () { itemAction(it.id, it.status === 'open' ? 'resolve' : 'reopen'); }));
        $actions.append($('<a class="btn btn-ghost">').attr('href', 'item_edit.php?id=' + encodeURIComponent(it.id)).text('Edit'));
        $actions.append($('<button class="btn btn-ghost danger" type="button">').text('Delete')
          .on('click', function () {
            if (window.confirm('Delete this post? This cannot be undone.')) { itemAction(it.id, 'delete'); }
          }));
        $li.append($actions);
      }
      return $li;
    }

    function itemAction(id, action) {
      api('POST', 'api/items.php', { id: id, action: action })
        .done(function (res) { notify($msg, 'success', res.message); load(); })
        .fail(function (err) { notify($msg, 'error', err.message); });
    }

    function load() {
      $('#loadingText').prop('hidden', false);
      $list.attr('aria-busy', 'true');
      api('GET', 'api/items.php', query())
        .done(function (res) {
          $list.empty();
          $.each(res.items, function (_, it) { $list.append(itemCard(it)); });
          $('#emptyText').prop('hidden', res.items.length > 0);
          $('#pageLabel').text('Page ' + res.page);
          $('#prevBtn').prop('disabled', res.page <= 1);
          $('#nextBtn').prop('disabled', !res.has_more);
          notify($msg, 'info', '');
        })
        .fail(function (err) { $list.empty(); notify($msg, 'error', err.message); })
        .always(function () {
          $('#loadingText').prop('hidden', true);
          $list.removeAttr('aria-busy');
        });
    }

    $('#filterForm').on('change', 'select, input[type="checkbox"]', function () { page = 1; load(); });
    $('#q').on('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () { page = 1; load(); }, 400);
    });
    $('#prevBtn').on('click', function () { page = Math.max(1, page - 1); load(); });
    $('#nextBtn').on('click', function () { page += 1; load(); });
    load();
  }

  // Asks the browser for the position, rounded to about 1 km before it leaves the device
  function locate($btn, done, fail) {
    if (!navigator.geolocation) { fail('This browser cannot share location. Type the city instead.'); return; }
    setBusy($btn, true, 'Finding you…');
    navigator.geolocation.getCurrentPosition(function (pos) {
      setBusy($btn, false);
      done(pos.coords.latitude.toFixed(2), pos.coords.longitude.toFixed(2));
    }, function (err) {
      setBusy($btn, false);
      fail(err.code === 1 ? 'Location is blocked. Allow it in your browser, or type the city instead.'
        : 'Your location could not be found. Type the city instead.');
    }, { timeout: 10000, maximumAge: 600000 });
  }

  $(function () {
    $('#reqLocate').on('click', function () {
      locate($(this), function (lat, lng) {
        $('#reqLat').val(lat);
        $('#reqLng').val(lng);
        $('#reqLocStatus').text('Location added. Donors will be sorted by distance from here.');
      }, function (text) { $('#reqLocStatus').text(text); });
    });

    $('#saveArea').on('click', function () {
      locate($(this), function (lat, lng) {
        api('POST', 'api/location.php', { lat: lat, lng: lng })
          .done(function () { window.location.reload(); })
          .fail(function (err) { notify($('#areaMsg'), 'error', err.message); });
      }, function (text) { notify($('#areaMsg'), 'error', text); });
    });

    $('#removeArea').on('click', function () {
      api('POST', 'api/location.php', { action: 'remove' })
        .done(function () { window.location.reload(); })
        .fail(function (err) { notify($('#areaMsg'), 'error', err.message); });
    });
  });

  // ---------- 2b. Donor directory and availability ----------
  function initDonors() {
    var $msg = $('#searchMsg');
    var $results = $('#donorResults');
    var timer = null;
    var shown = '';
    var here = null; // set by "Show donors near me"
    var requestId = new URLSearchParams(window.location.search).get('request');

    function donorCard(d) {
      return $('<li class="donor">').append(
        $('<span class="drop">').append($('<b>').text(d.blood_group)),
        $('<div>').append($('<h3>').text(d.name), $('<p>').text(d.city),
          d.distance ? $('<strong class="distance">').text(d.distance) : null, $('<small>').text('Updated ' + d.updated)),
        $('<a class="btn btn-outline">').attr('href', 'messages.php?with=' + d.id).text('Message')
      );
    }

    function load(isRefresh) {
      if (!isRefresh && !shown) { $results.addClass('is-loading'); }
      $.ajax({
        url: 'api/directory.php',
        data: $.extend({ blood_group: $('#sBloodGroup').val(), city: $('#sCity').val().trim() },
          here || (requestId ? { request: requestId } : {})),
        dataType: 'json',
        headers: isRefresh ? { 'X-Poll': '1' } : {}
      }).always(function () {
        $results.removeClass('is-loading');
      }).done(function (res) {
        var next = JSON.stringify(res.data);
        if (next !== shown) { // redraw only when something changed
          shown = next;
          $results.empty().append($.map(res.data, function (d) { return donorCard(d)[0]; }));
        }
        var note = '';
        if (!res.data.length) {
          note = res.near ? 'No matching donors within 100 km. Type a city to search elsewhere.'
            : 'No available donors match. Try another city, or post a blood request.';
        } else if (res.near) {
          note = 'Nearest donors first. Donors without a saved location are listed last.';
        }
        notify($msg, 'info', note);
      }).fail(function (xhr) {
        notify($msg, 'error', (xhr.responseJSON && xhr.responseJSON.error) || 'Could not load donors.');
      });
    }

    $('#directoryFilter').on('submit', function (e) { e.preventDefault(); load(); })
      .on('change', 'select', function () { load(); });
    $('#sCity').on('input', function () {
      here = null; // typing a city means "search there instead"
      requestId = null;
      clearTimeout(timer);
      timer = setTimeout(load, 400);
    });
    $('#nearMe').on('click', function () {
      locate($(this), function (lat, lng) {
        here = { lat: lat, lng: lng };
        requestId = null;
        $('#sCity').val('');
        load();
      }, function (text) { notify($msg, 'error', text); });
    });
    load();
    setInterval(function () { if (!document.hidden) { load(true); } }, 20000);

    $('#availBtn').on('click', function () {
      var $btn = $(this);
      var next = $btn.attr('data-available') === '1' ? '0' : '1';
      setBusy($btn, true, 'Updating…');
      api('POST', 'api/donors.php', { action: 'availability', available: next })
        .done(function (res) {
          $btn.attr('data-available', res.available ? '1' : '0');
          $btn.data('label', res.available ? 'Mark unavailable' : 'Mark available');
          $('#availText').text(res.available ? 'You are visible to requesters.' : 'You are hidden from search.');
          $('#donorMsg').attr('class', 'alert alert-success').text(res.message).prop('hidden', false);
        })
        .fail(function (err) {
          $('#donorMsg').attr('class', 'alert alert-error').text(err.message).prop('hidden', false);
        })
        .always(function () { setBusy($btn, false); });
    });
  }

  // ---------- 2c. Blood requests (SELECT + UPDATE via AJAX) ----------
  function initRequests() {
    var $list = $('#reqList');
    var $msg = $('#reqMsg');

    function query() {
      var data = {};
      $.each($('#reqFilter').serializeArray(), function (_, f) {
        if (f.value !== '') { data[f.name] = f.value; }
      });
      return data;
    }

    function requestCard(r) {
      var $li = $('<li class="card">');
      $li.append($('<div class="row between">').append(
        $('<h3>').text(r.blood_group + ' needed in ' + r.city),
        $('<span class="badge">').addClass(r.urgency === 'critical' ? 'badge-warn' : 'badge-ok').text(r.urgency)
      ));
      $li.append($('<p class="muted">').text(r.hospital + ' · ' + r.created_label));
      $li.append($('<span class="pill">').addClass(r.status === 'open' ? 'pill-open' : 'pill-ok').text(r.status));
      if (r.contact) { $li.append($('<p>').text('Contact: ' + r.contact)); }
      if (r.donor_phone) { $li.append($('<p>').text('Donor phone: ' + r.donor_phone)); }

      var $actions = $('<div class="row actions-row">');
      if (r.is_mine && r.status === 'open') {
        $actions.append($('<a class="btn btn-primary">').text('See matching donors')
          .attr('href', 'donors.php?request=' + r.id + '&blood_group=' + encodeURIComponent(r.blood_group) + '&city=' + encodeURIComponent(r.city)));
      }
      if (r.can_accept) {
        $actions.append($('<button class="btn btn-primary" type="button">').text('I can donate')
          .on('click', function () { reqAction(r.id, 'accept'); }));
      }
      if (r.can_close) {
        $actions.append($('<button class="btn btn-outline" type="button">').text('Close request')
          .on('click', function () { reqAction(r.id, 'close'); }));
      }
      $li.append($actions);
      return $li;
    }

    function reqAction(id, action) {
      api('POST', 'api/requests.php', { id: id, action: action })
        .done(function (res) { notify($msg, 'success', res.message); load(); })
        .fail(function (err) { notify($msg, 'error', err.message); });
    }

    function load() {
      $list.attr('aria-busy', 'true');
      api('GET', 'api/requests.php', query())
        .done(function (res) {
          $list.empty();
          $.each(res.data, function (_, r) { $list.append(requestCard(r)); });
          $('#reqEmpty').prop('hidden', res.data.length > 0);
        })
        .fail(function (err) { $list.empty(); notify($msg, 'error', err.message); })
        .always(function () { $list.removeAttr('aria-busy'); });
    }

    var timer = null;
    $('#reqFilter').on('change', 'select', load);
    $('#rCity').on('input', function () { clearTimeout(timer); timer = setTimeout(load, 400); });
    load();
  }

  // Initialise only the widgets present on the current page
  $(function () {
    if ($('#itemList').length) { initItemsBoard(); }
    if ($('#directoryFilter').length) { initDonors(); }
    if ($('#reqList').length) { initRequests(); }
  });
})(jQuery);
