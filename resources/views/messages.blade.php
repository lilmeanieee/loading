@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}
<style>
.mx{display:flex;height:calc(100vh - 92px);height:calc(100dvh - 92px);min-height:440px;background:#fff;border:1px solid #dce2db;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(16,20,17,.06);margin-bottom:8px}
.mx *{box-sizing:border-box}
.mx-list{width:340px;flex:0 0 340px;display:flex;flex-direction:column;min-height:0;border-right:1px solid #e3e8e2;background:#fbfcfb}
.mx-lhead{padding:14px 14px 10px;border-bottom:1px solid #e8ece7}
.mx-lhead h2{margin:0 0 10px;font-size:18px;color:#143d24;display:flex;align-items:center;gap:8px}
.mx-total{margin:0}
.mx-search{width:100%;padding:9px 14px;border:1px solid #d3dbd4;border-radius:999px;background:#fff;font-size:14px;outline:none}
.mx-search:focus{border-color:#43b978;box-shadow:0 0 0 3px rgba(67,185,120,.15)}
.mx-convs{flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain}
.mx-conv{display:flex;align-items:center;gap:11px;padding:11px 14px;color:#222;text-decoration:none;border-bottom:1px solid #eef1ed;border-left:3px solid transparent;transition:background-color .15s ease}
.mx-conv:hover{background:#f1f6f1}
.mx-conv.on{background:#e6f2e8;border-left-color:#43b978}
.mx-av{flex:0 0 42px;width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e3f1e5;border:1px solid #b9d9c0;color:#1f4d2e;font-weight:700;font-size:16px}
.mx-cbody{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}
.mx-crow{display:flex;align-items:center;justify-content:space-between;gap:8px;min-width:0}
.mx-cname{font-size:14px;color:#143d24;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mx-crow time{flex:0 0 auto;font-size:11px;color:#7a847b}
.mx-prev{font-size:13px;color:#5d685f;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.mx-conv.unread .mx-prev,.mx-conv.unread .mx-cname{font-weight:700;color:#111}
.mx-role{font-size:11px;color:#8a948b}
.mx-badge{flex:0 0 auto;min-width:20px;height:20px;padding:0 6px;border-radius:10px;background:#d32f2f;color:#fff;font:700 11px/20px Arial,sans-serif;text-align:center}
.mx-empty-list{padding:18px 14px;color:#667068;font-size:14px}
.mx-chat{flex:1;min-width:0;display:flex;flex-direction:column;min-height:0;background:#f6f8f5}
.mx-chead{display:flex;align-items:center;gap:11px;padding:10px 14px;background:#fff;border-bottom:1px solid #e3e8e2}
.mx-chead .mx-av{flex-basis:38px;width:38px;height:38px;font-size:15px}
.mx-ctitle{min-width:0;line-height:1.25}
.mx-ctitle b{display:block;font-size:15px;color:#143d24;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mx-ctitle small{color:#7a847b;font-size:12px}
.mx-back{display:none;align-items:center;justify-content:center;width:38px;height:38px;flex:0 0 38px;border-radius:9px;border:1px solid #d3dbd4;background:#fff;color:#143d24;text-decoration:none;font-size:20px;line-height:1}
.mx-wrap{position:relative;flex:1;min-height:0}
.mx-scroll{position:absolute;inset:0;overflow-y:auto;overflow-x:hidden;padding:14px 14px 8px;overflow-anchor:none;overscroll-behavior:contain}
.mx-more{text-align:center;margin-bottom:10px}
.mx-more button{border:1px solid #cfd8d0;background:#fff;color:#1f4d2e;border-radius:999px;padding:6px 14px;font-size:13px;cursor:pointer}
.mx-more button:disabled{opacity:.6;cursor:default}
.mx-more[hidden],.mx-pill[hidden]{display:none}
.mx-row{display:flex;margin:3px 0}
.mx-row.mine{justify-content:flex-end}
.mx-bub{max-width:min(620px,82%);min-width:0;padding:8px 12px 6px;border-radius:16px;background:#fff;border:1px solid #dbe2da;box-shadow:0 1px 1px rgba(0,0,0,.03)}
.mx-row.mine .mx-bub{background:#dff0e3;border-color:#bddbc4;border-bottom-right-radius:5px}
.mx-row.theirs .mx-bub{border-bottom-left-radius:5px}
.mx-text{white-space:pre-wrap;overflow-wrap:anywhere;font-size:14.5px;line-height:1.4;color:#1c231d}
.mx-unsent{font-style:italic;color:#6a756b;font-size:14px}
.mx-img{display:block;margin-top:6px}
.mx-img img{display:block;max-width:min(100%,340px);max-height:300px;object-fit:contain;border-radius:10px;background:#eef1ed;min-height:48px}
.mx-meta{display:flex;flex-wrap:wrap;gap:4px;margin-top:3px;font-size:11px;color:#778178}
.mx-read{color:#3b7a4b}
.mx-menu{margin-top:2px;font-size:12px}
.mx-menu summary{display:inline-block;cursor:pointer;list-style:none;color:#6a756b;padding:0 6px;border-radius:6px;font-size:16px;line-height:18px;user-select:none}
.mx-menu summary::-webkit-details-marker{display:none}
.mx-menu summary:hover{background:rgba(0,0,0,.06)}
.mx-pop{display:flex;flex-direction:column;align-items:flex-start;gap:6px;margin-top:6px}
.mx-pop form{margin:0;display:flex;gap:6px;flex-wrap:wrap}
.mx-pop .mx-edit input{width:min(260px,62vw);min-height:36px;border:1px solid #cbd5cb;border-radius:8px;padding:6px 9px;font-size:14px}
.mx-pill{position:absolute;left:50%;bottom:10px;transform:translateX(-50%);z-index:3;border:0;border-radius:999px;background:#1f4d2e;color:#fff;padding:7px 14px;font-size:13px;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.2)}
.mx-placeholder{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#6a756b;text-align:center;padding:24px}
.mx-placeholder svg{width:46px;height:46px;stroke:#9db5a3;fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
.mx-nomsg{text-align:center;color:#6a756b;font-size:14px;padding:30px 10px}
.mx-comp{padding:10px 12px;background:#fff;border-top:1px solid #e3e8e2}
.mx-prevwrap{display:flex;align-items:center;gap:10px;margin-bottom:8px}
.mx-prevwrap[hidden]{display:none}
.mx-prevwrap img{max-width:96px;max-height:72px;object-fit:contain;border:1px solid #d9e0d8;border-radius:8px}
.mx-crow2{display:flex;align-items:flex-end;gap:8px}
.mx-attach{flex:0 0 42px;width:42px;height:42px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #d3dbd4;border-radius:50%;background:#fff;color:#315b39;cursor:pointer}
.mx-attach svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.mx-attach:hover{background:#f1f6f1}
.mx-comp textarea{flex:1;min-width:0;min-height:42px;max-height:120px;resize:none;padding:10px 14px;border:1px solid #cbd5cb;border-radius:21px;font-size:15px;line-height:1.35;outline:none;background:#fbfcfb}
.mx-comp textarea:focus{border-color:#43b978;box-shadow:0 0 0 3px rgba(67,185,120,.15);background:#fff}
.mx-send{flex:0 0 auto;min-height:42px;padding:0 18px;border:0;border-radius:21px;background:#1f4d2e;color:#fff;font-size:14px;font-weight:600;cursor:pointer}
.mx-send:hover{background:#17472a}
.mx-send:disabled{opacity:.6;cursor:default}
.mx-hint{margin:6px 4px 0;font-size:11px;color:#8a948b}
.mx-banner{padding:8px 14px;background:#fff6e0;border-bottom:1px solid #ecd9a3;color:#6b5311;font-size:13px}
.mx-toast{position:fixed;z-index:99999;left:50%;bottom:22px;transform:translateX(-50%);max-width:calc(100vw - 32px);padding:10px 16px;border-radius:9px;background:#143d24;color:#fff;font:600 14px/1.35 system-ui,Arial;box-shadow:0 8px 28px #0003;animation:mxIn .2s ease-out both}
.mx-toast.err{background:#8b1e1e}
.mx-toast.hide{animation:mxOut .25s ease-in both}
@keyframes mxIn{from{opacity:0;transform:translate(-50%,8px)}to{opacity:1;transform:translate(-50%,0)}}
@keyframes mxOut{to{opacity:0;transform:translate(-50%,8px)}}
@media(max-width:800px){
 .mx{height:calc(100vh - 80px);height:calc(100dvh - 80px);border-radius:10px}
 .mx-list{width:100%;flex:1 1 100%;border-right:0}
 .mx.has-chat .mx-list{display:none}
 .mx:not(.has-chat) .mx-chat{display:none}
 .mx-back{display:inline-flex}
 .mx-bub{max-width:88%}
 .mx-comp textarea,.mx-pop .mx-edit input{font-size:16px}
 .mx-send{padding:0 14px}
}
@media(prefers-reduced-motion:reduce){.mx-toast,.mx-conv{animation:none!important;transition:none!important}}
</style>
<div class="mx{!! $targetUser !== '' ? ' has-chat' : '' !!}" id="mx">
<aside class="mx-list" aria-label="Conversations">
 <div class="mx-lhead"><h2>Available people to chat <span class="auth-badge mx-total" id="mxTotal"{!! $unread > 0 ? '' : ' hidden' !!}>{!! $unread > 99 ? '99+' : (int)$unread !!}</span></h2><div style="font-size:12px;color:#7a847b">Select a person below to open a chat.</div></div>
 <div class="mx-convs" id="mxConvs"><?php if ($loadError) echo '<div class="mx-empty-list">Messages are temporarily unavailable. Please try again shortly.</div>';
 elseif (!$allowed) echo '<div class="mx-empty-list">No other user accounts are available for messaging.</div>';
 else echo $convHtml; ?></div>
</aside>
<section class="mx-chat" aria-label="Conversation">
@if ($targetUser === '')
 <div class="mx-placeholder"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg><b>Select a conversation</b><span>Choose a person on the left to start messaging.</span></div>
@else
 <div class="mx-chead"><a class="mx-back" href="messages.php" aria-label="Back to conversations">&#8592;</a><span class="mx-av" aria-hidden="true">{{ pf_initial($tuName) }}</span><span class="mx-ctitle"><b>{{ $tuName }}</b><small>{{ pf_role_label((string)$tu['role']) }} · {{ $tu['username'] }}</small></span></div>
 <div class="mx-wrap">
  <div class="mx-scroll" id="mxScroll" tabindex="-1">
   <div class="mx-more" id="mxMore"{!! $hasMore ? '' : ' hidden' !!}><button type="button" id="mxMoreBtn">Load older messages</button></div>
   <div id="mxMsgs">{!! pf_render_messages($messages, $me, $targetUser) !!}</div>
   @if (!$messages && !$loadError)<div class="mx-nomsg" id="mxNoMsg">No messages yet. Say hello below.</div>@endif
  </div>
  <button type="button" class="mx-pill" id="mxPill" hidden>New messages ↓</button>
 </div>
 <form class="mx-comp" id="mxForm" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="{{ app_csrf() }}"><input type="hidden" name="to" value="{{ $targetUser }}">
  <div class="mx-prevwrap" id="mxPrevWrap" hidden><img id="mxPrev" alt="Image preview"><button type="button" class="btn g" id="mxRemoveFile">Remove image</button></div>
  <div class="mx-crow2">
   <label class="mx-attach" for="mxFile" title="Attach image (JPG, PNG, WEBP; max 5 MB)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 12-8.6 8.6a5.5 5.5 0 0 1-7.8-7.8l9-9a3.7 3.7 0 0 1 5.2 5.2l-9 9a1.8 1.8 0 0 1-2.6-2.6l8.3-8.3"/></svg><span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Attach image</span></label>
   <input id="mxFile" type="file" name="attachment" accept="image/jpeg,image/png,image/webp" hidden>
   <textarea id="mxText" name="message" maxlength="4000" rows="1" placeholder="Write a message…" aria-label="Message"></textarea>
   <button class="mx-send" id="mxSend" type="submit">Send</button>
  </div>
  <div class="mx-hint">JPG, PNG or WEBP images up to 5 MB. Enter sends, Shift+Enter adds a new line.</div>
 </form>
@endif
</section>
</div>
<script>window.PFMX={!! json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
<script>
(function(){
 var root=document.getElementById('mx');if(!root)return;
 var CFG=window.PFMX||{},to=CFG.to||'',gsig=CFG.gsig||'',asig=CFG.asig||'';
 var convs=document.getElementById('mxConvs'),total=document.getElementById('mxTotal');
 function enc(s){return encodeURIComponent(s);}
 function toast(m,err){var t=document.createElement('div');t.className='mx-toast'+(err?' err':'');t.textContent=m;document.body.appendChild(t);setTimeout(function(){t.classList.add('hide');setTimeout(function(){if(t.parentNode)t.parentNode.removeChild(t);},260);},2600);}

 /* Desktop: open the most recent conversation automatically; mobile keeps the list first. */
 if(!to&&CFG.first&&window.matchMedia&&window.matchMedia('(min-width:801px)').matches){location.replace(CFG.first);return;}
 function el(id){return document.getElementById(id)||document.createElement('div');}

 var scroller=el('mxScroll'),list=el('mxMsgs'),more=el('mxMore'),moreBtn=el('mxMoreBtn'),pill=el('mxPill');
 var form=el('mxForm'),ta=el('mxText'),sendBtn=el('mxSend'),file=el('mxFile'),pw=el('mxPrevWrap'),pv=el('mxPrev'),rm=el('mxRemoveFile'),objUrl=null;
 var busy=false,timer=null,fails=0,expired=false,forceNext=false,scrollNext=false,stick=true;

 function near(){return scroller.scrollHeight-scroller.scrollTop-scroller.clientHeight<80;}
 function toBottom(){scroller.scrollTop=scroller.scrollHeight;stick=true;pill.hidden=true;}
 function lastId(){var r=list.querySelectorAll('.mx-row');return r.length?Number(r[r.length-1].getAttribute('data-id')):0;}
 function menuOpen(){return !!list.querySelector('details[open]');}
 function noMsg(){var n=document.getElementById('mxNoMsg');if(n&&list.querySelector('.mx-row'))n.parentNode.removeChild(n);}

 /* Always open at the newest message; keep pinned while images finish loading. */
 toBottom();
 requestAnimationFrame(function(){requestAnimationFrame(function(){if(stick)toBottom();});});
 window.addEventListener('load',function(){if(stick)toBottom();});
 window.addEventListener('pageshow',function(){if(stick)toBottom();});
 scroller.addEventListener('load',function(){if(stick)toBottom();},true);
 scroller.addEventListener('scroll',function(){stick=near();if(stick)pill.hidden=true;},{passive:true});
 pill.addEventListener('click',toBottom);

 function applyMsgs(d){
  var wasNear=near(),top=scroller.scrollTop,prev=lastId(),oldHeight=scroller.scrollHeight;
  var box=document.createElement('div');box.innerHTML=d.html||'';
  var incoming=Array.prototype.slice.call(box.querySelectorAll('.mx-row'));
  var pending=Array.prototype.slice.call(list.querySelectorAll('.mx-row[data-pending="sent"]'));
  pending.forEach(function(p){
   var text=(p.querySelector('.mx-text')||{}).textContent||'';
   var hasAttachment=!!p.querySelector('.mx-text')&&text.indexOf('📎 ')===0;
   if(incoming.some(function(r){
    if(!r.classList.contains('mine'))return false;
    var serverText=(r.querySelector('.mx-text')||{}).textContent||'';
    if(hasAttachment)return !!r.querySelector('.mx-img')&&(!text||serverText===text);
    return serverText===text;
   }))p.remove();
  });
  var existing=Array.prototype.slice.call(list.querySelectorAll('.mx-row')),byId={},wanted={};
  existing.forEach(function(r){byId[r.getAttribute('data-id')]=r;});
  incoming.forEach(function(n){
   var id=n.getAttribute('data-id');wanted[id]=true;var old=byId[id];
   if(!old){list.appendChild(n);return;}
   if(old.outerHTML!==n.outerHTML){
    var active=document.activeElement;
    if(old.querySelector('details[open]')||(active&&old.contains(active)&&active.matches('input,textarea,button')))return;
    old.replaceWith(n);
   }
  });
  existing.forEach(function(r){var id=r.getAttribute('data-id');if(!wanted[id]&&!r.hasAttribute('data-pending'))r.remove();});
  incoming.forEach(function(n){var cur=Array.prototype.slice.call(list.querySelectorAll('.mx-row')).find(function(r){return r.getAttribute('data-id')===n.getAttribute('data-id');});if(cur)list.appendChild(cur);});
  more.hidden=!d.more;noMsg();
  if(scrollNext||wasNear||stick){toBottom();}
  else{scroller.scrollTop=top;if(lastId()>prev||scroller.scrollHeight>oldHeight)pill.hidden=false;}
 }
 function apply(d){
  gsig=d.gsig||gsig;
  if(typeof d.unread==='number'&&Number.isFinite(d.unread)&&d.unread>=0){if(total){total.textContent=d.unread>99?'99+':String(d.unread);total.hidden=d.unread<1;}if(window.pfSetUnread)window.pfSetUnread(d.unread,d.pop);}
  if(typeof d.list==='string'){
   var oldScroll=convs.scrollTop,wrap=document.createElement('div');wrap.innerHTML=d.list;
   var incoming=Array.prototype.slice.call(wrap.querySelectorAll('.mx-conv'));
   var existing=Array.prototype.slice.call(convs.querySelectorAll('.mx-conv')),byHref={},wanted={};
   existing.forEach(function(n){byHref[n.getAttribute('href')]=n;});
   incoming.forEach(function(n){
    var href=n.getAttribute('href');wanted[href]=true;var old=byHref[href];
    if(!old)convs.appendChild(n);
    else if(old.outerHTML!==n.outerHTML&&!old.contains(document.activeElement))old.replaceWith(n);
   });
   existing.forEach(function(n){if(!wanted[n.getAttribute('href')])n.remove();});
   incoming.forEach(function(n){var cur=byHref[n.getAttribute('href')];if(cur&&cur.parentNode===convs)convs.appendChild(cur);else if(n.parentNode===convs)convs.appendChild(n);});
   applyFilter();convs.scrollTop=oldScroll;
  }
  if(typeof d.asig==='string')asig=d.asig;
  if(typeof d.html==='string'){
   /* Don't interrupt an open message-options menu; the next poll will retry. */
   applyMsgs(d);
scrollNext=false;
  }
 }
 function schedule(){
  clearTimeout(timer);if(expired)return;
  var base=document.hidden?30000:2000;
  timer=setTimeout(tick,Math.min(60000,base*Math.pow(2,Math.min(fails,4))));
 }
 function tick(){
  clearTimeout(timer);if(busy||expired)return;
  busy=true;var force=forceNext;forceNext=false;
  var ctl=window.AbortController?new AbortController():null,guard=setTimeout(function(){if(ctl)ctl.abort();},12000);
  var url='messages.php?poll=1&to='+enc(to)+'&gsig='+enc(gsig)+'&asig='+enc(asig)+'&limit='+list.querySelectorAll('.mx-row').length+'&vis='+(document.hidden?0:1)+(force?'&force=1':'')+'&_='+Date.now();
  fetch(url,{credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'fetch'},signal:ctl?ctl.signal:undefined})
   .then(function(r){if(r.redirected){expired=true;throw new Error('session');}if(!r.ok)throw new Error('http '+r.status);return r.json();})
   .then(function(d){if(!d||!d.ok)throw new Error('bad');fails=0;apply(d);})
   .catch(function(){fails++;if(expired&&!document.getElementById('mxBanner')){var b=document.createElement('div');b.id='mxBanner';b.className='mx-banner';b.innerHTML='Your session needs attention. <a href="messages.php">Reload</a> to continue.';root.parentNode.insertBefore(b,root);}})
   .then(function(){clearTimeout(guard);busy=false;if(forceNext)tick();else schedule();});
 }
 function refreshNow(bottom){forceNext=true;if(bottom)scrollNext=true;if(busy)return;tick();}
 document.addEventListener('visibilitychange',function(){if(!document.hidden){fails=0;tick();}else schedule();});
 schedule();

 /* Older history */
 moreBtn.addEventListener('click',function(){
  var first=list.querySelector('.mx-row');if(!first)return;moreBtn.disabled=true;
  fetch('messages.php?older=1&to='+enc(to)+'&at='+enc(first.getAttribute('data-at'))+'&id='+enc(first.getAttribute('data-id')),{credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'fetch'}})
   .then(function(r){if(r.redirected||!r.ok)throw new Error('x');return r.json();})
   .then(function(d){if(!d||!d.ok)throw new Error('x');var h=scroller.scrollHeight,t=scroller.scrollTop;list.insertAdjacentHTML('afterbegin',d.html);scroller.scrollTop=t+(scroller.scrollHeight-h);more.hidden=!d.more;stick=false;})
   .catch(function(){toast('Could not load older messages.',true);})
   .then(function(){moreBtn.disabled=false;});
 });

 /* Posting (send / edit / unsend / delete for me) without leaving the conversation */
 function post(f,quiet,done){
  fetch('messages.php',{method:'POST',body:new FormData(f),credentials:'same-origin',headers:{'X-Requested-With':'fetch'}})
   .then(function(r){if(r.redirected)throw new Error('session');return r.json().catch(function(){return {ok:false,msg:'Unexpected response.'};});})
   .then(function(d){if(!d.ok||!quiet)toast(d.msg||(d.ok?'Done.':'Request failed.'),!d.ok);done(!!d.ok);})
   .catch(function(){toast('Network problem. Please try again.',true);done(false);});
 }
 list.addEventListener('submit',function(e){
  var f=e.target;if(!f||!f.classList||!f.classList.contains('mx-act'))return;
  e.preventDefault();var c=f.getAttribute('data-confirm');if(c&&!confirm(c))return;
  var isEdit=f.classList.contains('mx-edit');
  var actionInput=f.querySelector('input[name="message_action"]');
  var action=actionInput?actionInput.value:'';
  var row=f.closest('.mx-row');
  var details=f.closest('details');
  var editInput=isEdit?f.querySelector('input[name="edit_body"]'):null;
  var newBody=editInput?editInput.value.trim():'';
  post(f,false,function(ok){
   if(!ok)return;
   /* Close the options menu first; open menus are deliberately not replaced by polling. */
   if(details)details.open=false;

   if(action==='unsend'&&row){
    /* Update the visible bubble immediately after the server confirms the unsend. */
    var bubble=row.querySelector('.mx-bub');
    if(bubble){
     bubble.querySelectorAll('.mx-text,.mx-img').forEach(function(n){n.remove();});
     var unsent=document.createElement('div');
     unsent.className='mx-unsent';
     unsent.textContent='This message was unsent.';
     var meta=bubble.querySelector('.mx-meta');
     if(meta)bubble.insertBefore(unsent,meta);else bubble.appendChild(unsent);
     var menu=bubble.querySelector('.mx-menu');
     if(menu)menu.remove();
    }
   }else if(action==='delete_me'&&row){
    row.remove();
    if(!list.querySelector('.mx-row')){
     var empty=document.getElementById('mxNoMsg');
     if(!empty){empty=document.createElement('div');empty.id='mxNoMsg';empty.className='mx-nomsg';empty.textContent='No messages yet. Say hello below.';list.appendChild(empty);}
    }
   }

   /* Show a saved edit immediately; don't make the user refresh the page. */
   if(isEdit&&row){
    var text=row.querySelector('.mx-text');
    if(text)text.textContent=newBody;
    var meta=row.querySelector('.mx-meta');
    if(meta&&!Array.from(meta.children).some(function(n){return n.textContent.trim()==='· edited';})){
     var edited=document.createElement('span');edited.textContent='· edited';meta.appendChild(edited);
    }
   }
   /* Force a fresh server snapshot after every successful message action. */
   refreshNow(false);
  });
 });
 function clearFile(){file.value='';if(objUrl)URL.revokeObjectURL(objUrl);objUrl=null;pv.removeAttribute('src');pw.hidden=true;}
 function autosize(){ta.style.height='auto';ta.style.height=Math.min(ta.scrollHeight,120)+'px';}
 ta.addEventListener('input',autosize);
 ta.addEventListener('keydown',function(e){
  if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing&&window.matchMedia&&window.matchMedia('(pointer:fine)').matches){e.preventDefault();if(form.requestSubmit)form.requestSubmit();else form.dispatchEvent(new Event('submit',{cancelable:true}));}
 });
 file.addEventListener('change',function(){
  if(objUrl)URL.revokeObjectURL(objUrl);objUrl=null;pw.hidden=true;pv.removeAttribute('src');
  var f=file.files&&file.files[0];if(!f)return;
  if(!/^image\/(jpeg|png|webp)$/.test(f.type)||f.size>5*1024*1024){toast('Choose a JPG, PNG, or WEBP image up to 5 MB.',true);file.value='';return;}
  objUrl=URL.createObjectURL(f);pv.src=objUrl;pw.hidden=false;
 });
 rm.addEventListener('click',clearFile);
 form.addEventListener('submit',function(e){
  e.preventDefault();if(form.dataset.sending==='1')return;
  if(ta.value.trim()===''&&!(file.files&&file.files[0])){toast('Type a message or attach an image.',true);return;}
  form.dataset.sending='1';sendBtn.disabled=true;sendBtn.textContent='Sending…';
  var body=ta.value.trim(),chosen=file.files&&file.files[0],temp=null;
  if(body||chosen){
   temp=document.createElement('div');temp.className='mx-row mine';temp.setAttribute('data-id','pending-'+Date.now());temp.setAttribute('data-pending','1');
   var bub=document.createElement('div');bub.className='mx-bub';
   if(body){var txt=document.createElement('div');txt.className='mx-text';txt.textContent=body;bub.appendChild(txt);}
   if(chosen){var attachment=document.createElement('div');attachment.className='mx-text';attachment.textContent='📎 '+chosen.name;bub.appendChild(attachment);}
   var meta=document.createElement('div');meta.className='mx-meta';meta.textContent='Sending…';bub.appendChild(meta);temp.appendChild(bub);list.appendChild(temp);noMsg();toBottom();
  }
  post(form,true,function(ok){
   form.dataset.sending='0';sendBtn.disabled=false;sendBtn.textContent='Send';
   if(ok){
    ta.value='';autosize();clearFile();
    if(temp){temp.setAttribute('data-pending','sent');var meta=temp.querySelector('.mx-meta');if(meta)meta.textContent='Sent';}
    refreshNow(true);if(window.matchMedia&&window.matchMedia('(pointer:fine)').matches)ta.focus();
   }else if(temp){
    temp.classList.add('mx-failed');var meta=temp.querySelector('.mx-meta');if(meta)meta.textContent='Failed to send';
   }
  });
 });
})();
</script>
@endsection
