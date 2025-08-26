<?php
// Self-contained chatbot component (vanilla JS, no jQuery dependency).
?>
<style>
/* === AI CHATBOT STYLES === */
:root { --chat-primary: #470B49; --chat-secondary: #f4f4f8; --chat-text: #333; --chat-bot-bg: #e9e9f3; }
#chat-launcher { position: fixed; bottom: 25px; right: 25px; width: 60px; height: 60px; background-color: var(--chat-primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.2); transition: transform 0.2s ease-in-out; z-index: 999; }
#chat-launcher:hover { transform: scale(1.1); }
#chat-popup { position: fixed; bottom: 100px; right: 25px; width: 370px; max-width: 90vw; height: 550px; max-height: 75vh; background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); display: flex; flex-direction: column; overflow: hidden; transform: scale(0.95) translateY(10px); opacity: 0; pointer-events: none; transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out; z-index: 1000; }
#chat-popup.active { transform: scale(1) translateY(0); opacity: 1; pointer-events: auto; }
#chat-header { background-color: var(--chat-primary); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
#chat-header .header-content h4 { margin: 0; font-size: 1.1rem; font-weight: 600; }
#chat-header .header-content p { margin: 0; font-size: 0.8rem; opacity: 0.8; }
#close-chat-btn { background: none; border: none; color: white; font-size: 20px; cursor: pointer; opacity: 0.8; transition: opacity 0.2s; }
#close-chat-btn:hover { opacity: 1; }
#chat-log { flex-grow: 1; overflow-y: auto; padding: 20px; background-color: var(--chat-secondary); display: flex; flex-direction: column; gap: 12px; }

/* Message bubbles */
.chat-message { max-width: 85%; padding: 10px 15px; border-radius: 18px; line-height: 1.4; font-size: 0.95rem; word-wrap: break-word; }
.bot-message { background-color: var(--chat-bot-bg); color: var(--chat-text); border-bottom-left-radius: 4px; align-self: flex-start; }
.user-message { background-color: var(--chat-primary); color: white; border-bottom-right-radius: 4px; margin-left: auto; }

/* Rich content container */
.bot-block { align-self: flex-start; width: 100%; }
.bot-block-content { margin-top: 6px; }

/* Input */
#chat-form { display: flex; padding: 10px; border-top: 1px solid #ddd; flex-shrink: 0; }
#chat-input { flex-grow: 1; border: none; padding: 10px 15px; border-radius: 20px; background-color: var(--chat-secondary); outline: none; }
#send-btn { background: none; border: none; font-size: 20px; color: var(--chat-primary); cursor: pointer; padding: 0 15px; transition: color 0.2s; }
#send-btn:disabled { color: #ccc; cursor: not-allowed; }

/* Typing */
.typing-indicator { padding: 10px 15px; background-color: var(--chat-bot-bg); border-radius: 18px; border-bottom-left-radius: 4px; display: inline-block; }
.typing-indicator span { height: 8px; width: 8px; background-color: #888; border-radius: 50%; display: inline-block; animation: bounce 1.3s infinite; }
.typing-indicator span:nth-of-type(2) { animation-delay: 0.15s; } 
.typing-indicator span:nth-of-type(3) { animation-delay: 0.3s; }
@keyframes bounce { 0%, 60%, 100% { transform: translateY(0); } 30% { transform: translateY(-6px); } }

/* Rich cards */
.chat-response-grid { display: flex; flex-direction: column; gap: 10px; margin-top: 6px; }
.chat-product-card, .chat-order-product-link { display: flex; align-items: center; background: #fff; border-radius: 8px; padding: 8px; text-decoration: none; color: inherit; box-shadow: 0 1px 3px rgba(0,0,0,0.08); transition: box-shadow 0.2s; }
.chat-product-card:hover, .chat-order-product-link:hover { box-shadow: 0 2px 6px rgba(0,0,0,0.12); }
.chat-product-image { width: 50px; height: 50px; border-radius: 6px; object-fit: cover; margin-right: 12px; flex-shrink: 0; }
.chat-product-info { display: flex; flex-direction: column; }
.chat-product-name { font-weight: 600; font-size: 0.9rem; line-height: 1.2; }
.chat-order-card { background: #fff; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); overflow: hidden; margin-top: 6px; }
.chat-order-header { display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; font-weight: 600; padding: 10px 12px; background-color: #f7f7f7; }
.chat-order-items { display: flex; flex-direction: column; gap: 1px; background-color: #eee; }
.chat-order-product-link { padding: 8px 12px; background-color: #fff; }
.chat-order-status { padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; color: #fff; font-weight: 500; }
.status-pending { background-color: #f59e0b; } .status-processing { background-color: #3b82f6; } .status-shipped { background-color: #16a34a; } .status-delivered { background-color: #16a34a; } .status-cancelled { background-color: #ef4444; }
.chat-order-date { font-size: 0.8rem; color: #666; margin-top: 2px; }

/* Quick replies */
.quick-replies-container { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
.quick-reply-btn { background-color: #fff; border: 1px solid var(--chat-primary); color: var(--chat-primary); padding: 6px 12px; font-size: 0.85rem; border-radius: 16px; cursor: pointer; transition: background-color 0.2s, color 0.2s; }
.quick-reply-btn:hover { background-color: var(--chat-primary); color: #fff; }
</style>

<div id="chat-launcher" title="Chat with Us" aria-label="Open chat">
  <span style="font-size:24px;line-height:1">💬</span>
</div>

<div id="chat-popup" role="dialog" aria-modal="true" aria-labelledby="lk-chat-title">
  <div id="chat-header">
    <div class="header-content">
      <h4 id="lk-chat-title">AI Assistant</h4>
      <p>Your guide to Look Kool</p>
    </div>
    <button id="close-chat-btn" title="Close Chat" aria-label="Close chat">✖</button>
  </div>
  <div id="chat-log">
    <div class="chat-message bot-message">Hello! I'm your AI shopping assistant. Ask me for product suggestions or your order status!</div>
  </div>
  <form id="chat-form" autocomplete="off">
    <input type="text" id="chat-input" placeholder="e.g., show me black tops..." required>
    <button type="submit" id="send-btn" title="Send Message" disabled>➤</button>
  </form>
</div>

<script>
(() => {
  const popup = document.getElementById('chat-popup');
  const launcher = document.getElementById('chat-launcher');
  const closeBtn = document.getElementById('close-chat-btn');
  const chatLog = document.getElementById('chat-log');
  const chatForm = document.getElementById('chat-form');
  const chatInput = document.getElementById('chat-input');
  const sendBtn = document.getElementById('send-btn');
  let isRequestInProgress = false;

  const scrollToBottom = () => {
    chatLog.scrollTo({ top: chatLog.scrollHeight, behavior: 'smooth' });
  };

  const escapeHTML = (str) => {
    const div = document.createElement('div'); div.textContent = str; return div.innerHTML;
  };
  const formatText = (text) => escapeHTML(text).replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
  const typingIndicatorHTML = () => `<div class="typing-indicator"><span></span><span></span><span></span></div>`;

  const appendUserMessage = (message) => {
    const div = document.createElement('div');
    div.className = 'chat-message user-message';
    div.textContent = message;
    chatLog.appendChild(div);
    scrollToBottom();
  };

  const appendBotMessage = (res) => {
    const indicator = chatLog.querySelector('.typing-indicator');
    if (indicator) indicator.remove();

    let response = res;
    if (!response || typeof response.type !== 'string' || typeof response.content !== 'string') {
      response = { type: 'text', content: 'I encountered an issue. Please try again.' };
    }

    // Text bubble
    const msgDiv = document.createElement('div');
    msgDiv.className = 'chat-message bot-message';
    msgDiv.innerHTML = formatText(response.content);
    chatLog.appendChild(msgDiv);

    // Extra HTML block (products/orders) separate from bubble
    if (response.type === 'html' && typeof response.html_content === 'string') {
      const block = document.createElement('div');
      block.className = 'bot-block';
      block.innerHTML = `<div class="bot-block-content">${response.html_content}</div>`;
      chatLog.appendChild(block);
    }

    // Quick replies
    if (Array.isArray(response.quick_replies) && response.quick_replies.length > 0) {
      const qr = document.createElement('div');
      qr.className = 'quick-replies-container';
      response.quick_replies.forEach(txt => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'quick-reply-btn'; b.textContent = txt;
        b.addEventListener('click', () => { qr.remove(); sendMessage(txt); });
        qr.appendChild(b);
      });
      chatLog.appendChild(qr);
    }
    scrollToBottom();
  };

  const setLoading = (loading) => {
    isRequestInProgress = loading;
    chatInput.disabled = loading;
    sendBtn.disabled = loading || chatInput.value.trim() === '';
  };

  const sendMessage = (message) => {
    const trimmed = (message || '').trim();
    if (!trimmed || isRequestInProgress) return;
    setLoading(true);
    appendUserMessage(trimmed);
    chatInput.value = ''; sendBtn.disabled = true;
    chatLog.insertAdjacentHTML('beforeend', typingIndicatorHTML());
    scrollToBottom();

    fetch('gemini_chat.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: trimmed }),
    })
      .then(async (r) => {
        const text = await r.text(); let data = null;
        try { data = JSON.parse(text); } catch {}
        if (!r.ok || !data) {
          appendBotMessage({ type: 'text', content: 'Server error. Try again later.' });
          return;
        }
        appendBotMessage(data);
      })
      .catch(() => appendBotMessage({ type: 'text', content: 'Network error. Please check your connection.' }))
      .finally(() => {
        const indicator = chatLog.querySelector('.typing-indicator'); if (indicator) indicator.remove();
        setLoading(false); chatInput.focus();
      });
  };

  launcher.addEventListener('click', () => popup.classList.add('active'));
  closeBtn.addEventListener('click', () => popup.classList.remove('active'));
  chatInput.addEventListener('input', () => sendBtn.disabled = chatInput.value.trim() === '' || isRequestInProgress);
  chatForm.addEventListener('submit', (e) => { e.preventDefault(); sendMessage(chatInput.value); });
})();
</script>
