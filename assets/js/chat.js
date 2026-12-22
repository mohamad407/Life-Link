/* Messages page: conversation list and open thread. All text is inserted with .text(). */
(function ($) {
  'use strict';
  var $chat = $('#chat');
  if (!$chat.length) { return; }

  var csrf = $('meta[name="csrf-token"]').attr('content');
  var active = Number($chat.data('with')) || 0;
  var lastShown = null;

  function get(url, data) {
    return $.ajax({ url: url, data: data, dataType: 'json', headers: { 'X-Poll': '1' } });
  }
  function errorText(xhr) {
    return (xhr.responseJSON && xhr.responseJSON.error) || 'Network problem. Try again.';
  }
  function showError(text) { $('#chatMsg').text(text).prop('hidden', !text); }
  function when(seconds) {
    return new Date(seconds * 1000).toLocaleString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
  }

  function loadThreads() {
    get('api/chat.php').done(function (res) {
      var $list = $('#threads').empty();
      $('#noThreads').prop('hidden', res.threads.length > 0);
      $.each(res.threads, function (_, t) {
        var $a = $('<a class="thread">').attr('href', 'messages.php?with=' + t.id)
          .attr('aria-current', t.id === active ? 'page' : null);
        $a.append($('<strong>').text(t.name), $('<span class="thread-preview">').text(t.preview), $('<small>').text(when(t.sent)));
        if (t.unread && t.id !== active) { $a.append($('<span class="count">').text(t.unread)); }
        $list.append($('<li>').append($a));
      });
    }).fail(function (xhr) {
      $('#noThreads').prop('hidden', false).text(errorText(xhr));
    });
  }

  function loadThread() {
    if (!active) { return; }
    get('api/chat.php', { with: active }).done(function (res) {
      var p = res.partner;
      $('#partnerName').text(p.name);
      $('#partnerMeta').text(p.blood_group ? p.blood_group + ' donor in ' + p.city : '');
      $('#sendForm').prop('hidden', false);
      showError('');

      var newest = res.messages.length ? res.messages[res.messages.length - 1].id : 0;
      if (newest === lastShown) { return; }
      var $box = $('#bubbles').empty();
      if (!res.messages.length) {
        $box.append($('<li class="chat-empty">').text('Say what blood group you need, which hospital, and by when.'));
      }
      $.each(res.messages, function (_, m) {
        var $li = $('<li class="bubble">').toggleClass('mine', m.mine)
          .toggleClass('new', lastShown !== null && m.id > lastShown);
        $li.append($('<p>').text(m.body), $('<small>').text(when(m.sent)));
        $box.append($li);
      });
      lastShown = newest;
      $box.scrollTop($box[0].scrollHeight);
    }).fail(function (xhr) { showError(errorText(xhr)); });
  }

  $('#sendForm').on('submit', function (event) {
    event.preventDefault();
    var $input = $('#body');
    var body = $input.val().trim();
    if (!body) { return; }
    var $btn = $(this).find('button').prop('disabled', true);
    $.ajax({ url: 'api/chat.php', method: 'POST', data: { to: active, body: body }, dataType: 'json', headers: { 'X-CSRF-Token': csrf } })
      .done(function () { $input.val(''); loadThread(); loadThreads(); })
      .fail(function (xhr) { showError(errorText(xhr)); })
      .always(function () { $btn.prop('disabled', false); $input.trigger('focus'); });
  });

  // Enter sends, Shift+Enter makes a new line
  $('#body').on('keydown', function (event) {
    if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); $('#sendForm').trigger('submit'); }
  });

  loadThreads();
  loadThread();
  setInterval(function () { if (!document.hidden) { loadThread(); loadThreads(); } }, 5000);
})(jQuery);
