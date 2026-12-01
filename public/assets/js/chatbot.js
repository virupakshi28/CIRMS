/**
 * Cyber Security Assistant - Frontend Controller
 * AJAX communication, UI, typing animation, history
 */
(function () {
  'use strict';

  const config = window.CYBER_CHAT_CONFIG || {};
  const apiUrl = config.apiUrl || '';
  const csrfToken = config.csrfToken || '';

  const WELCOME =
    'Welcome to Cyber Security Assistant. Ask me cybersecurity-related questions.';

  const SUGGESTIONS = [
    'What is cyber security?',
    'What is phishing?',
    'What is ransomware?',
    'What is malware?',
    'What is firewall?',
    'What is incident response?',
  ];

  const els = {
    fab: document.getElementById('cyber-chat-fab'),
    window: document.getElementById('cyber-chat-window'),
    body: document.getElementById('cyber-chat-body'),
    input: document.getElementById('cyber-chat-input'),
    send: document.getElementById('cyber-chat-send'),
    close: document.getElementById('cyber-chat-close'),
    minimize: document.getElementById('cyber-chat-minimize'),
    clear: document.getElementById('cyber-chat-clear'),
    typing: document.getElementById('cyber-chat-typing'),
    suggestions: document.getElementById('cyber-chat-suggestions'),
  };

  if (!els.fab || !els.window) return;

  let isOpen = false;
  let isLoading = false;
  let welcomeShown = false;

  function init() {
    mountChatToBody();
    renderSuggestions();
    bindEvents();
  }

  /** Move widget out of .app-layout flex so it does not stretch fullscreen */
  function mountChatToBody() {
    const root = document.getElementById('cyber-chat-root');
    if (root && root.parentElement !== document.body) {
      document.body.appendChild(root);
    }
  }

  function bindEvents() {
    els.fab.addEventListener('click', toggleWindow);
    els.close.addEventListener('click', closeWindow);
    els.minimize.addEventListener('click', toggleMinimize);
    els.send.addEventListener('click', sendMessage);
    els.clear.addEventListener('click', clearChat);
    els.input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
      }
    });
  }

  function renderSuggestions() {
    if (!els.suggestions) return;
    els.suggestions.innerHTML = SUGGESTIONS.map(function (text) {
      return (
        '<button type="button" class="cyber-chat-chip" data-q="' +
        escapeAttr(text) +
        '">' +
        escapeHtml(text) +
        '</button>'
      );
    }).join('');

    els.suggestions.querySelectorAll('.cyber-chat-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        els.input.value = chip.getAttribute('data-q') || '';
        sendMessage();
      });
    });
  }

  function toggleWindow() {
    if (isOpen) {
      closeWindow();
    } else {
      openWindow();
    }
  }

  function openWindow() {
    isOpen = true;
    els.window.classList.add('open');
    els.window.classList.remove('minimized');
    els.fab.classList.add('hidden');

    if (!welcomeShown) {
      welcomeShown = true;
      appendBotMessage(WELCOME, formatTime());
      loadHistory();
    }

    els.input.focus();
  }

  function closeWindow() {
    isOpen = false;
    els.window.classList.remove('open');
    els.fab.classList.remove('hidden');
  }

  function toggleMinimize() {
    els.window.classList.toggle('minimized');
    els.minimize.textContent = els.window.classList.contains('minimized') ? '□' : '−';
  }

  function formatTime() {
    const d = new Date();
    return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
  }

  function appendUserMessage(text, time) {
    const div = document.createElement('div');
    div.className = 'cyber-chat-msg user';
    div.innerHTML =
      escapeHtml(text) + '<span class="cyber-chat-msg-time">' + escapeHtml(time) + '</span>';
    els.body.appendChild(div);
    scrollToBottom();
  }

  function appendBotMessage(html, time, rejected) {
    const div = document.createElement('div');
    div.className = 'cyber-chat-msg bot' + (rejected ? ' rejected' : '');
    div.innerHTML =
      sanitizeBotHtml(html) + '<span class="cyber-chat-msg-time">' + escapeHtml(time) + '</span>';
    els.body.appendChild(div);
    scrollToBottom();
  }

  function appendBotMessagePlain(text, time, rejected) {
    const div = document.createElement('div');
    div.className = 'cyber-chat-msg bot' + (rejected ? ' rejected' : '');
    div.innerHTML =
      escapeHtml(text) + '<span class="cyber-chat-msg-time">' + escapeHtml(time) + '</span>';
    els.body.appendChild(div);
    scrollToBottom();
  }

  function showTyping(show) {
    if (els.typing) {
      els.typing.classList.toggle('visible', show);
      if (show) scrollToBottom();
    }
  }

  function scrollToBottom() {
    requestAnimationFrame(function () {
      els.body.scrollTop = els.body.scrollHeight;
    });
  }

  function setLoading(loading) {
    isLoading = loading;
    els.send.disabled = loading;
    els.input.disabled = loading;
    showTyping(loading);
  }

  function sendMessage() {
    const text = (els.input.value || '').trim();
    if (!text || isLoading) return;

    els.input.value = '';
    const time = formatTime();
    appendUserMessage(text, time);
    setLoading(true);

    const formData = new FormData();
    formData.append('action', 'chat');
    formData.append('message', text);
    formData.append('csrf_token', csrfToken);

    fetch(apiUrl, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (res) {
        return res.json().then(function (data) {
          return { ok: res.ok, data: data };
        });
      })
      .then(function (result) {
        setLoading(false);
        if (!result.ok || !result.data.success) {
          appendBotMessage(
            result.data.error || 'Unable to process your request. Please try again.',
            formatTime(),
            true
          );
          return;
        }
        appendBotMessage(result.data.response, result.data.time || formatTime(), !result.data.allowed);
      })
      .catch(function () {
        setLoading(false);
        appendBotMessage('Connection error. Please check your network and try again.', formatTime(), true);
      });
  }

  function loadHistory() {
    const formData = new FormData();
    formData.append('action', 'history');
    formData.append('csrf_token', csrfToken);

    fetch(apiUrl, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (!data.success || !data.history || !data.history.length) return;
        els.body.innerHTML = '';
        data.history.forEach(function (row) {
          appendUserMessage(row.message, row.time);
          const rejected =
            row.response.indexOf('Sorry, I can answer only cybersecurity') === 0;
          appendBotMessagePlain(row.response, row.time, rejected);
        });
      })
      .catch(function () {});
  }

  function clearChat() {
    if (!confirm('Clear all chat history?')) return;

    const formData = new FormData();
    formData.append('action', 'clear');
    formData.append('csrf_token', csrfToken);

    fetch(apiUrl, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (data.success) {
          els.body.innerHTML = '';
          welcomeShown = true;
          appendBotMessage(WELCOME, formatTime());
        }
      })
      .catch(function () {});
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function escapeAttr(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  /** Allow only safe tags from server knowledge base */
  function sanitizeBotHtml(html) {
    const allowed = ['strong', 'em', 'br', 'ul', 'ol', 'li'];
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    tmp.querySelectorAll('*').forEach(function (node) {
      if (allowed.indexOf(node.tagName.toLowerCase()) === -1) {
        node.replaceWith(document.createTextNode(node.textContent));
      }
    });
    return tmp.innerHTML;
  }

  init();
})();
