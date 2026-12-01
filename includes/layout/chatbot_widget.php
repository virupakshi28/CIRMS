<?php
/**
 * Cyber Security Assistant - Widget markup
 * Used on landing page (guests) and authenticated module pages.
 */
$chatAssetsBase = rtrim(BASE_URL, '/') . '/../assets';
$chatApiUrl     = rtrim(BASE_URL, '/') . '/api/chatbot.php';
?>
<link rel="stylesheet" href="<?= e($chatAssetsBase) ?>/css/chatbot.css?v=<?= APP_VERSION ?>.4">

<!-- Root mount: kept outside flex layout via JS + fixed positioning -->
<div id="cyber-chat-root" class="cyber-chat-root" aria-hidden="false">
<button type="button" class="cyber-chat-fab" id="cyber-chat-fab" title="Cyber Security Assistant" aria-label="Open Cyber Security Assistant">
  🛡️
</button>

<div class="cyber-chat-window" id="cyber-chat-window" role="dialog" aria-label="Cyber Security Assistant chat">
  <div class="cyber-chat-header">
    <div class="cyber-chat-header-icon" aria-hidden="true">🛡️</div>
    <div class="cyber-chat-header-text">
      <h3>Cyber Security Assistant</h3>
      <span>Online</span>
    </div>
    <div class="cyber-chat-header-actions">
      <button type="button" class="cyber-chat-btn-icon" id="cyber-chat-minimize" title="Minimize">−</button>
      <button type="button" class="cyber-chat-btn-icon" id="cyber-chat-close" title="Close">✕</button>
    </div>
  </div>

  <div class="cyber-chat-body" id="cyber-chat-body"></div>

  <div class="cyber-chat-typing" id="cyber-chat-typing" aria-hidden="true">
    <span></span><span></span><span></span>
  </div>

  <div class="cyber-chat-suggestions" id="cyber-chat-suggestions"></div>

  <div class="cyber-chat-footer">
    <div class="cyber-chat-toolbar">
      <button type="button" class="cyber-chat-clear" id="cyber-chat-clear">Clear chat</button>
    </div>
    <div class="cyber-chat-input-row">
      <input
        type="text"
        class="cyber-chat-input"
        id="cyber-chat-input"
        placeholder="Ask a cybersecurity question..."
        maxlength="500"
        autocomplete="off"
      >
      <button type="button" class="cyber-chat-send" id="cyber-chat-send" title="Send">➤</button>
    </div>
  </div>
</div>
</div>

<script>
  window.CYBER_CHAT_CONFIG = {
    apiUrl: <?= json_encode($chatApiUrl) ?>,
    csrfToken: <?= json_encode(csrfToken()) ?>
  };
</script>
<script src="<?= e($chatAssetsBase) ?>/js/chatbot.js?v=<?= APP_VERSION ?>.4"></script>
