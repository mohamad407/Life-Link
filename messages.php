<?php
require_once __DIR__ . '/includes/init.php';
require_login();
$pageTitle = 'Messages';
$with = filter_var($_GET['with'] ?? null, FILTER_VALIDATE_INT) ?: 0;
require __DIR__ . '/includes/header.php';
?>
<h1>Messages</h1>
<p class="muted">Private conversations between you and donors or requesters.</p>

<div class="chat <?= $with ? 'has-active' : '' ?>" id="chat" data-with="<?= $with ?>">
  <aside class="chat-list">
    <ul id="threads"></ul>
    <p class="muted" id="noThreads" hidden>No conversations yet. <a href="donors.php">Find a donor</a> to start one.</p>
  </aside>

  <section class="chat-pane">
    <?php if ($with): ?>
      <header class="chat-head">
        <a href="messages.php" class="chat-back">Back</a>
        <div><strong id="partnerName">Loading…</strong><small id="partnerMeta"></small></div>
      </header>
      <div class="alert alert-error" id="chatMsg" role="alert" hidden></div>
      <ul class="bubbles" id="bubbles" aria-live="polite"></ul>
      <form class="chat-form" id="sendForm" hidden>
        <label class="visually-hidden" for="body">Message</label>
        <textarea id="body" rows="2" maxlength="1000" placeholder="Write a message"></textarea>
        <button class="btn btn-primary" type="submit">Send</button>
      </form>
    <?php else: ?>
      <p class="chat-empty">Choose a conversation to read it.</p>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
