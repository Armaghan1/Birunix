(function(){
  if(window.__bxaLoaded)return;window.__bxaLoaded=1;
  var C=window.BXA||{};var BOOK=C.book||'/get-started/';var WA=C.wa||'';
  var KEY='bxa_history_v1',history=[];
  try{history=JSON.parse(sessionStorage.getItem(KEY)||'[]')||[]}catch(e){history=[]}
  function save(){try{sessionStorage.setItem(KEY,JSON.stringify(history.slice(-14)))}catch(e){}}
  function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function safeUrl(u){u=String(u).trim();if(/^https?:\/\//i.test(u))return u;if(/^\//.test(u))return u;return null}
  // minimal, safe markdown: escape first, then **bold**, [text](url), bare URLs, "- " lists, paragraphs
  function md(t){
    var lines=esc(t).split(/\n/),out=[],list=null,para=[];
    function inl(s){
      s=s.replace(/\*\*([^*]+)\*\*/g,'<b>$1</b>');
      s=s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g,function(m,txt,url){var u=safeUrl(url.replace(/&amp;/g,'&'));return u?'<a href="'+esc(u)+'"'+(/^https?:/i.test(u)&&u.indexOf(location.host)<0?' target="_blank" rel="noopener"':'')+'>'+txt+'</a>':txt});
      s=s.replace(/(^|[\s(])(https?:\/\/[^\s<)]+)/g,function(m,p,u){return p+'<a href="'+u+'"'+(u.indexOf(location.host)<0?' target="_blank" rel="noopener"':'')+'>'+u.replace(/^https?:\/\//,'').replace(/\/$/,'')+'</a>'});
      return s}
    function flushP(){if(para.length){out.push('<p>'+inl(para.join('<br>'))+'</p>');para=[]}}
    function flushL(){if(list){out.push('<ul>'+list.map(function(x){return'<li>'+inl(x)+'</li>'}).join('')+'</ul>');list=null}}
    lines.forEach(function(l){var m=l.match(/^\s*(?:[-*•]|\d+[.)])\s+(.*)$/);if(m){flushP();(list=list||[]).push(m[1])}else if(!l.trim()){flushP();flushL()}else{flushL();para.push(l)}});
    flushP();flushL();return out.join('')}

  var face='<svg viewBox="0 0 32 32" aria-hidden="true"><rect x="6" y="9" width="20" height="16" rx="5" fill="#1a2a48" stroke="#78b6ff" stroke-width="1.5"/><rect x="10" y="14" width="12" height="6" rx="3" fill="#05080f"/><rect x="12" y="15.5" width="3" height="3" rx="1" fill="#78b6ff"/><rect x="17" y="15.5" width="3" height="3" rx="1" fill="#78b6ff"/><line x1="16" y1="9" x2="16" y2="5" stroke="#78b6ff" stroke-width="1.5"/><circle cx="16" cy="4.5" r="1.6" fill="#78b6ff"/></svg>';
  var root=document.createElement('div');root.id='bxa';
  root.innerHTML='<button class="bxa-launch" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="bxa-panel"><span class="bxa-face">'+face+'</span><span class="bxa-dot" aria-hidden="true"></span><span class="bxa-label">Ask Birunix</span></button>'+
  '<div class="bxa-panel" id="bxa-panel" role="dialog" aria-modal="false" aria-label="Birunix assistant"><div class="bxa-head"><span class="bxa-face">'+face+'</span><div><b>Birunix Assistant</b><small><i></i>Usually answers in seconds</small></div><button class="bxa-x" type="button" aria-label="Close chat">×</button></div>'+
  '<div class="bxa-log" role="log" aria-live="polite"></div><div class="bxa-sugg"></div>'+
  '<form novalidate><label class="bxa-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><textarea rows="1" maxlength="1500" placeholder="Describe what you want to build…" aria-label="Your message"></textarea><button class="bxa-send" type="submit" aria-label="Send"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l16-8-6 16-2.5-6.5L4 12z" fill="currentColor"/></svg></button></form>'+
  '<div class="bxa-foot">AI assistant. Answers can be incomplete; a free call gives you a real quote. <a href="'+esc(BOOK)+'">Book a call</a></div></div>';
  document.body.appendChild(root);
  var btn=root.querySelector('.bxa-launch'),panel=root.querySelector('.bxa-panel'),log=root.querySelector('.bxa-log'),sugg=root.querySelector('.bxa-sugg'),form=root.querySelector('form'),ta=root.querySelector('textarea'),send=root.querySelector('.bxa-send'),hp=root.querySelector('.bxa-hp input');
  var busy=false;
  var STARTERS=['I want to build an AI agent','How much does an MVP cost?','I need a mobile app','Can you review our cloud setup?','How do you price projects?'];
  var WELCOME='Hi, I’m the Birunix assistant. Tell me what you’re building (an AI agent, a SaaS product, a mobile app, or cloud and infrastructure work) and I’ll point you to the right service, explain the approach, and give an indicative budget and timeline when I have enough detail.';

  function add(role,html,cls){var d=document.createElement('div');d.className='bxa-m '+(role==='user'?'me':'bot')+(cls?' '+cls:'');d.innerHTML=html;log.appendChild(d);log.scrollTop=log.scrollHeight;return d}
  function cta(d){var c=document.createElement('div');c.className='bxa-cta';c.innerHTML='<a href="'+esc(BOOK)+'">Book a free 30-min call</a>'+(WA?'<a class="alt" href="'+esc(WA)+'" target="_blank" rel="noopener">WhatsApp</a>':'');d.appendChild(c)}
  function renderSugg(){sugg.innerHTML='';if(history.length)return;STARTERS.forEach(function(s){var b=document.createElement('button');b.type='button';b.textContent=s;b.onclick=function(){ask(s)};sugg.appendChild(b)})}
  function render(){log.innerHTML='';add('assistant',md(WELCOME));history.forEach(function(m){var d=add(m.role,m.role==='user'?esc(m.content).replace(/\n/g,'<br>'):md(m.content));if(m.role==='assistant'&&/get-started|book a (free )?call/i.test(m.content))cta(d)});renderSugg()}
  function open(){root.classList.add('open');btn.setAttribute('aria-expanded','true');if(!log.children.length)render();setTimeout(function(){ta.focus()},120)}
  function close(){root.classList.remove('open');btn.setAttribute('aria-expanded','false');btn.focus()}
  btn.addEventListener('click',open);root.querySelector('.bxa-x').addEventListener('click',close);
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&root.classList.contains('open'))close()});
  ta.addEventListener('input',function(){ta.style.height='auto';ta.style.height=Math.min(120,ta.scrollHeight)+'px'});
  ta.addEventListener('keydown',function(e){if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit?form.requestSubmit():form.dispatchEvent(new Event('submit',{cancelable:true}))}});
  form.addEventListener('submit',function(e){e.preventDefault();var t=ta.value.trim();if(t)ask(t)});

  function ask(text){
    if(busy)return;busy=true;send.disabled=true;sugg.innerHTML='';
    text=text.slice(0,1500);history.push({role:'user',content:text});save();add('user',esc(text).replace(/\n/g,'<br>'));ta.value='';ta.style.height='auto';
    var typing=document.createElement('div');typing.className='bxa-typing';typing.setAttribute('aria-label','Assistant is typing');typing.innerHTML='<i></i><i></i><i></i>';log.appendChild(typing);log.scrollTop=log.scrollHeight;
    var ctl=('AbortController' in window)?new AbortController():null;var to=setTimeout(function(){ctl&&ctl.abort()},40000);
    fetch(C.endpoint,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'omit',signal:ctl?ctl.signal:undefined,body:JSON.stringify({messages:history.slice(-12),website:hp.value})})
      .then(function(r){return r.json().catch(function(){return{ok:false,reply:'Something went wrong. Please try again.'}})})
      .then(function(j){
        typing.remove();
        var reply=(j&&j.reply)||'Something went wrong. Please try again.';
        if(j&&j.ok){history.push({role:'assistant',content:reply});save();var d=add('assistant',md(reply));if(/get-started|book a (free )?call|schedule a call/i.test(reply))cta(d)}
        else{history.pop();save();var d2=add('assistant',md(reply),'err');cta(d2)}
      })
      .catch(function(){typing.remove();history.pop();save();var d=add('assistant',md('I couldn’t connect just now. Please check your connection and try again, or talk to the team directly.'),'err');cta(d)})
      .then(function(){clearTimeout(to);busy=false;send.disabled=false;ta.focus()});
  }
})();
