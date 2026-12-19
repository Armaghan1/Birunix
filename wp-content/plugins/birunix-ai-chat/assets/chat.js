(function () {
  if (!window.BXC) return;
  var history = [];
  var busy = false;

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text) e.textContent = text;
    return e;
  }

  // Turn plain URLs into links, escape everything else.
  function render(text) {
    var div = el('div');
    var parts = String(text).split(/(https?:\/\/[^\s)]+)/g);
    parts.forEach(function (p) {
      if (/^https?:\/\//.test(p)) {
        var a = el('a', null, p);
        a.href = p; a.target = '_blank'; a.rel = 'noopener';
        div.appendChild(a);
      } else {
        // simple **bold** support
        p.split(/(\*\*[^*]+\*\*)/g).forEach(function (s) {
          if (/^\*\*[^*]+\*\*$/.test(s)) div.appendChild(el('strong', null, s.slice(2, -2)));
          else div.appendChild(document.createTextNode(s));
        });
      }
    });
    return div;
  }

  var root = el('div', 'bxc-root');
  var bubble = el('button', 'bxc-bubble');
  bubble.setAttribute('aria-label', 'Open chat');
  bubble.innerHTML = '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path fill="currentColor" d="M12 3C6.5 3 2 6.9 2 11.7c0 2.4 1.1 4.6 3 6.2L4 22l4.6-2.3c1.1.3 2.2.5 3.4.5 5.5 0 10-3.9 10-8.7S17.5 3 12 3z"/></svg>';

  var panel = el('div', 'bxc-panel');
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-label', BXC.name);

  var head = el('div', 'bxc-head');
  var title = el('div', 'bxc-title');
  title.appendChild(el('strong', null, BXC.name));
  title.appendChild(el('span', null, 'Usually replies instantly'));
  head.appendChild(title);
  if (BXC.whatsapp) {
    var wa = el('a', 'bxc-head-wa', 'WhatsApp');
    wa.href = 'https://wa.me/' + BXC.whatsapp;
    wa.target = '_blank'; wa.rel = 'noopener';
    head.appendChild(wa);
  }
  var close = el('button', 'bxc-close', '×');
  close.setAttribute('aria-label', 'Close chat');
  head.appendChild(close);

  var log = el('div', 'bxc-log');
  var form = el('form', 'bxc-form');
  var input = el('textarea');
  input.rows = 1;
  input.placeholder = 'Type your message…';
  input.maxLength = 1500;
  var send = el('button', 'bxc-send', 'Send');
  send.type = 'submit';
  form.appendChild(input);
  form.appendChild(send);

  panel.appendChild(head);
  panel.appendChild(log);
  panel.appendChild(form);
  root.appendChild(panel);
  root.appendChild(bubble);
  document.body.appendChild(root);

  function add(role, text) {
    var m = el('div', 'bxc-msg bxc-' + role);
    m.appendChild(render(text));
    log.appendChild(m);
    log.scrollTop = log.scrollHeight;
    return m;
  }

  var greeted = false;
  function toggle(open) {
    root.classList.toggle('bxc-open', open);
    if (open) {
      if (!greeted && BXC.welcome) { add('model', BXC.welcome); greeted = true; }
      setTimeout(function () { input.focus(); }, 50);
    }
  }
  bubble.addEventListener('click', function () { toggle(!root.classList.contains('bxc-open')); });
  close.addEventListener('click', function () { toggle(false); });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit')); }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text || busy) return;
    busy = true;
    input.value = '';
    add('user', text);
    history.push({ role: 'user', text: text });
    var typing = add('model bxc-typing', '…');

    fetch(BXC.endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': BXC.nonce },
      credentials: 'same-origin',
      body: JSON.stringify({ history: history })
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        typing.remove();
        if (d && d.reply) {
          add('model', d.reply);
          history.push({ role: 'model', text: d.reply });
        } else {
          add('model', (d && d.error) || 'Something went wrong. Please try again.');
          history.pop();
        }
      })
      .catch(function () {
        typing.remove();
        add('model', 'Connection problem. Please try again.');
        history.pop();
      })
      .finally(function () { busy = false; });
  });
})();
