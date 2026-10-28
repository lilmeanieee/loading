@extends('layouts.app')
@section('content')
{!! $pfPre ?? '' !!}
<div id="scadaHost" data-demo="{{ config('scada.demo') ? 1 : 0 }}" data-url="{{ url('/scada_data.php') }}"></div>
@verbatim
<template id="scadaTpl"><style>
:host{display:block;--bg:#f3f6f4;--ink:#14231b;--muted:#5d6b63;--line:#dde3df;--green:#1f4d2e;--ok:#166534;--ok-bg:#e8f5ec;--ok-bd:#b7dfc3;--warn:#8a5a00;--warn-bg:#fff4d6;--warn-bd:#f0d58a;--bad:#a61b1b;--bad-bg:#fde8e8;--bad-bd:#f2b8b8;--neu:#4b5563;--neu-bg:#eef0ee;--neu-bd:#d5dbd6;
--f:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif;--fh:Bahnschrift,'Bahnschrift Light','Segoe UI',Arial,sans-serif;--fm:Consolas,'Courier New',ui-monospace,monospace;
--c-gas:#16a34a;--c-dsl:#ca8a04;--c-eth:#2563eb;--c-cme:#92400e}
*{box-sizing:border-box}
.sc{color:var(--ink);font:500 14px/1.45 var(--f)}
.wrap{max-width:1280px;margin:0 auto}
button{font:inherit;color:inherit}
h1,h2,h3{margin:0;font-family:var(--fh)}
.muted{color:var(--muted)}.small{font-size:12px}.num{font-variant-numeric:tabular-nums}.mono{font-family:var(--fm)}.r{text-align:right}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(16,24,20,.05)}
.demo{display:flex;gap:10px;align-items:flex-start;background:var(--warn-bg);border:1px solid var(--warn-bd);color:var(--warn);border-radius:10px;padding:8px 14px;margin-bottom:12px;font-size:13px}
.demo b{white-space:nowrap}.demo span{color:var(--ink)}
.head{display:flex;gap:10px 20px;align-items:center;flex-wrap:wrap;padding:14px 18px;border-top:5px solid var(--green)}
.head h1{font-size:25px;font-weight:700;color:#0d3a21;line-height:1.1}
.meta{display:flex;gap:4px 16px;flex-wrap:wrap;font-size:12.5px;color:var(--muted);margin-top:4px}.meta b{color:var(--ink)}
.head .right{margin-left:auto}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:38px;padding:7px 16px;border:0;border-radius:8px;background:#1f4d2e;color:#fff;cursor:pointer;font-weight:700}
.btn:hover{filter:brightness(1.12)}.btn.g{background:#fff;color:#374151;border:1.5px solid #cdd4ce}.btn.sm{min-height:32px;padding:4px 12px;font-size:12px}.btn[disabled]{opacity:.5;cursor:not-allowed}
.btn svg{width:16px;height:16px}.spin{animation:spin 1s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
:focus-visible{outline:3px solid #2f8f5b;outline-offset:2px}
.tabs{display:inline-flex;flex-wrap:wrap;border:2px solid #cdd4ce;border-radius:999px;overflow:hidden;background:#fff;margin:14px 0}
.tabs button{border:0;background:#fff;padding:9px 20px;font-weight:700;font-size:13px;letter-spacing:.4px;color:#6b7280;cursor:pointer}
.tabs button+button{border-left:2px solid #cdd4ce}
.tabs button[aria-selected="true"]{background:var(--green);color:#fff}
.st{display:inline-flex;align-items:center;gap:7px;padding:2px 10px;border-radius:999px;border:1px solid var(--neu-bd);background:var(--neu-bg);color:var(--neu);font-size:12px;font-weight:700;white-space:nowrap}
.st::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
.st.ok{background:var(--ok-bg);border-color:var(--ok-bd);color:var(--ok)}.st.warn{background:var(--warn-bg);border-color:var(--warn-bd);color:var(--warn)}.st.bad{background:var(--bad-bg);border-color:var(--bad-bd);color:var(--bad)}
.sum{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.sum div{border:1px solid var(--neu-bd);background:var(--neu-bg);color:var(--neu);border-radius:10px;padding:6px 12px;font-size:12px;font-weight:700;display:flex;align-items:baseline;gap:7px}
.sum b{font:700 20px/1 var(--fh);color:inherit}
.sum .ok{background:var(--ok-bg);border-color:var(--ok-bd);color:var(--ok)}.sum .warn{background:var(--warn-bg);border-color:var(--warn-bd);color:var(--warn)}.sum .bad{background:var(--bad-bg);border-color:var(--bad-bd);color:var(--bad)}
.sum .sep{width:1px;padding:0;border:0;background:var(--line);margin:0 4px}

/* WinCC-style graphic view */
.mimic{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 2px rgba(16,24,20,.05);padding:14px 16px 18px;color:#000;font-family:Arial,'Helvetica Neue',sans-serif}
.area{font:700 12px Arial,sans-serif;letter-spacing:.8px;color:#2d2d2d;border-bottom:1px solid #dde3df;padding-bottom:4px;margin:2px 0 12px}
.area+.row,.row+.area{margin-top:0}
.row{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:18px 12px;margin-bottom:22px}
@media (min-width:1000px){.row.n5{grid-template-columns:repeat(5,minmax(0,1fr))}.row.n4{grid-template-columns:repeat(4,minmax(0,1fr))}}
.unit{all:unset;box-sizing:border-box;display:flex;flex-direction:column;gap:6px;align-items:center;cursor:pointer;padding:6px;border-radius:8px;position:relative}
.unit:hover{background:#f1f6f2}.unit:focus-visible{outline:3px solid #0b57d0;outline-offset:0}
.unit svg{flex:none;width:148px;height:auto}
.vals{display:flex;flex-direction:column;gap:5px;padding-top:2px;min-width:0;align-items:flex-start}
.vals .lab{font:700 11px Arial,sans-serif;color:#000;display:block;margin-bottom:1px}
.vb{display:inline-block;min-width:92px;border:1px solid #444;background:#eef0ee;color:#1c2fd6;font:700 12.5px Arial,sans-serif;padding:1px 6px;font-variant-numeric:tabular-nums}
.vb.na{color:#555}.vb.stale{border-color:#b45f00;box-shadow:0 0 0 2px #ffcf70}.vb.fault{border-color:#a61b1b;box-shadow:0 0 0 2px #f08a8a}
.vals .st{margin-top:3px;font-size:11px;padding:1px 8px}
.vals .go{font-size:11px;color:#0b3f9e;font-weight:700;margin-top:2px}
.foot{margin-top:8px;font-size:12px;color:#2d2d2d}

/* table */
.fbar{display:flex;gap:10px 14px;flex-wrap:wrap;align-items:flex-end;padding:12px 16px}
.fld{display:flex;flex-direction:column;gap:4px;min-width:140px}
.fld label{font-size:10.5px;font-weight:700;letter-spacing:.6px;color:#4b5563;text-transform:uppercase}
input[type=search],select{min-height:38px;padding:7px 10px;border:1.5px solid #cdd4ce;border-radius:8px;background:#fff;font:600 14px var(--f);color:var(--ink)}
input:focus,select:focus{border-color:var(--green);outline:none;box-shadow:0 0 0 3px rgba(18,107,58,.16)}
.scroll{overflow-x:auto}
table{border-collapse:collapse;width:100%}
th,td{padding:9px 10px;text-align:left;border-bottom:1px solid #edf0ed;white-space:nowrap;font-size:13px;vertical-align:middle}
th{font-size:10.5px;letter-spacing:.5px;text-transform:uppercase;color:#6b7280;font-weight:700;background:#eef2ec}
th.r,td.r{text-align:right}
tbody tr:last-child td{border-bottom:0}tr.trow{cursor:pointer}tr.trow:hover td{background:#f4f8f5}
.pdot{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:7px;background:var(--c)}
.ubar{display:flex;align-items:center;gap:8px;min-width:110px}.bar{height:8px;border-radius:99px;background:#e6ece8;overflow:hidden;flex:1;min-width:50px}.bar i{display:block;height:100%;background:#1a8a4a;border-radius:99px}.bar i.dim{opacity:.4}
.vbtn{border:1px solid #cdd4ce;background:#fff;border-radius:8px;padding:4px 12px;font-weight:700;font-size:12px;cursor:pointer;color:var(--green)}.vbtn:hover{background:#f1f6f2}
.idl{font:600 13px var(--fm);color:var(--green)}
table .st{border-radius:6px;min-width:84px;justify-content:center;border-color:transparent}table .st::before{display:none}table .st.ok{background:#c9f1d4;color:#14532d}table .st.warn{background:#fde9b0}table .st.bad{background:#fcd0d0}
.bar i{background:#2563eb}.eye{border:0;background:none;cursor:pointer;color:#2563eb;padding:4px;border-radius:6px}.eye:hover{background:#eaf1ff}.eye svg{width:20px;height:20px;display:block}
.empty{padding:20px;text-align:center;color:var(--muted)}
.card-h{display:flex;align-items:center;gap:10px;padding:13px 16px 8px}
.card-h h2{font-size:15px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:#143d24;display:flex;gap:8px;align-items:center}
.card-h h2::before{content:"";width:4px;height:16px;border-radius:2px;background:#143d24}
.card-b{padding:8px 16px 16px}

/* integration */
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.tile{border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff;box-shadow:0 1px 2px rgba(16,24,20,.05)}
.tile .lab{font-size:10px;font-weight:700;letter-spacing:.6px;color:#6b7280;text-transform:uppercase;display:block}
.tile b{font:700 20px/1.15 var(--fh);display:block;margin-top:3px;overflow-wrap:anywhere}.tile .sub{font-size:12px;color:var(--muted);display:block;margin-top:2px}
.grid2{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:12px;margin-top:12px;align-items:start}
.seg{display:inline-flex;border:2px solid #cdd4ce;border-radius:999px;overflow:hidden}.seg button{border:0;background:#fff;padding:6px 14px;font-weight:700;font-size:12px;color:#6b7280;cursor:pointer}.seg button+button{border-left:2px solid #cdd4ce}.seg button[aria-pressed="true"]{background:var(--ink);color:#fff}
.stack{display:flex;flex-direction:column;gap:12px}
.toast{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(20px + env(safe-area-inset-bottom,0px));background:#143d24;color:#fff;padding:10px 18px;border-radius:8px;font-weight:600;z-index:200;max-width:calc(100% - 32px)}

/* tank details popup */
.ov{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:12px;z-index:100}
.win{width:100%;max-width:880px;max-height:96vh;overflow:auto;background:#f3f6f4;border:1px solid #6d6d6d;border-radius:10px;box-shadow:0 24px 60px -10px rgba(0,0,0,.55)}
.wt{display:flex;align-items:center;gap:10px;background:linear-gradient(#f4f7fb,#d3dcea);border-bottom:1px solid #8a97ab;padding:6px 8px 6px 14px;position:sticky;top:0;z-index:2}
.wt b{font:700 14px var(--f);flex:1}
.wx{border:1px solid #7a2a2a;background:linear-gradient(#e98a7c,#c5402e);color:#fff;font-weight:700;width:44px;height:24px;border-radius:4px;cursor:pointer;line-height:1}
.wh{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;padding:14px 16px 4px}
.wh h2{font-size:24px;font-weight:700;color:#0d3a21}.wh .sub{color:var(--muted);font-size:13px}.wh .chips{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.wg{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px;padding:10px 16px 0}
.pn{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px 14px;min-width:0}
.pn h3{font:700 12px var(--fh);letter-spacing:.8px;text-transform:uppercase;color:#143d24;margin-bottom:8px;display:flex;gap:8px;align-items:center}
.pn h3::before{content:"";width:4px;height:14px;border-radius:2px;background:#143d24}
.pn.full{margin:12px 16px 0}
.kvr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 14px;align-items:center;padding:6px 0;border-bottom:1px solid #edf0ed;font-size:13.5px}
.kvr:last-child{border-bottom:0}.kvr>span:first-child{color:var(--muted);font-weight:600}
.kvr b{font-variant-numeric:tabular-nums;text-align:right;font-weight:700}
.kvr .vb{min-width:120px;text-align:right;background:#fff;color:#1c2fd6;border-radius:4px}.kvr .vb.na{color:#666}
.meas{display:grid;grid-template-columns:130px minmax(0,1fr);gap:14px;align-items:center}
.meas svg{width:130px;height:auto}
.alg{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px}
.alg h4{margin:0 0 6px;font:700 12px var(--f);color:#374151;letter-spacing:.4px}
.al{display:grid;grid-template-columns:16px minmax(0,1fr) auto;gap:4px 10px;align-items:center;padding:6px 8px;border:1px solid #edf0ed;border-radius:8px;margin-bottom:6px;font-size:13px}
.al i{width:13px;height:13px;border-radius:50%;background:#cfd6d1;border:1px solid #9aa59e}
.al b{font-weight:700}.al small{display:block;color:var(--muted);font-weight:500;font-size:11px}
.al em{font-style:normal;font-weight:700;font-size:11.5px;color:var(--muted)}
.al.on{background:var(--bad-bg);border-color:var(--bad-bd)}.al.on i{background:#dc2626;border-color:#a61b1b}.al.on em{color:var(--bad)}
.al.on.w{background:var(--warn-bg);border-color:var(--warn-bd)}.al.on.w i{background:#e0a100;border-color:#8a5a00}.al.on.w em{color:var(--warn)}
.wcal{margin:10px 16px 0;padding:8px 12px;border:1px solid #d9b45a;background:#fff4d6;border-radius:8px;font-size:13px}.wcal.bad{border-color:#e29a9a;background:#fde8e8}.wcal.neu{border-color:#bdbdbd;background:#f5f5f5}
.wnote{padding:10px 16px 14px;font-size:12px;color:var(--muted)}
@media (max-width:760px){.wg,.alg{grid-template-columns:minmax(0,1fr)}}
@media (max-width:860px){.grid2{grid-template-columns:minmax(0,1fr)}}
@media (max-width:520px){.row{grid-template-columns:minmax(0,1fr)}.head h1{font-size:21px}.tabs button{padding:8px 12px}}
@media (prefers-reduced-motion:reduce){.spin{animation:none}}
</style>
<div class="sc"><div class="wrap">
  <div class="demo" id="demoBanner"><b>Demo / Simulated</b><span>No API is connected yet. Every reading on this page is simulated. The numbers follow the WinCC screens you shared, but they are illustrative, not confirmed live measurements.</span></div>
  <section class="card head"><div><h1>SCADA Monitoring</h1><div class="meta" id="meta"></div></div><div class="right"><button class="btn sm" data-a="refresh" id="rbtn"></button></div></section>
  <div class="tabs" role="tablist" aria-label="Sections" id="tabs"></div>
  <div id="view"></div>
</div><div id="modal"></div><div id="toast" aria-live="polite"></div></div></template>
<script>
(function(){
const host=document.getElementById('scadaHost');const root=host.attachShadow({mode:'open'});root.appendChild(document.getElementById('scadaTpl').content.cloneNode(true));
const $=s=>root.querySelector(s);
const DEMO=host.dataset.demo==='1',FEED_URL=host.dataset.url;
if(!DEMO){const b=$('#demoBanner');if(b)b.remove()}
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const pad=n=>String(n).padStart(2,'0');
const fmtN=n=>Math.round(n).toLocaleString('en-US');
const fmtT=ts=>{if(!ts)return '-';const d=new Date(ts);return pad(d.getHours())+':'+pad(d.getMinutes())+':'+pad(d.getSeconds())};
const fmtDT=ts=>{if(!ts)return 'Never';return new Date(ts).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'})+', '+fmtT(ts)};
const ago=ts=>{if(!ts)return 'never';const s=Math.max(0,Math.round((Date.now()-ts)/1000));return s<60?s+' s ago':s<3600?Math.floor(s/60)+' min ago':Math.floor(s/3600)+' h '+Math.floor(s%3600/60)+' min ago'};
const SYNC=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M3 21v-5h5M21 3v5h-5"/></svg>`;
let toastT;const toast=m=>{const e=$('#toast');e.innerHTML=`<div class="toast">${esc(m)}</div>`;clearTimeout(toastT);toastT=setTimeout(()=>e.innerHTML='',3000)};

/* ---------- simulated SCADA data (swap for the WinCC API later) ---------- */
const T0=Date.now();let STALE_MS=10*60e3,SYNC_MS=DEMO?30e3:15e3;
const PCOL={Gasoline:'#16a34a',Diesel:'#ca8a04',Ethanol:'#2563eb',CME:'#92400e'};
const PRODUCTS=['Gasoline','Diesel','Ethanol','CME'];
const mk=(id,no,area,product,cap,maxH,level,temp,o={})=>({id,no,area,product,cap,maxH,level,temp,q:'valid',stale:false,upd:T0-(3+Math.random()*20)*1000,...o});
const DEMO_TANKS=[
 mk('GDT-1',20,1,'Gasoline',2e6,17.536,9.339,29.48),
 mk('GDT-2',21,1,'Gasoline',2e6,17.536,5.345,29.7),
 mk('GMT-1',19,1,'Gasoline',10e6,18,13.344,29.3),
 mk('DDT-1',18,1,'Diesel',1.5e6,16,9.186,29.4),
 mk('DMT-1',17,1,'Diesel',20e6,20,12.988,28.7),
 mk('CT-1',25,2,'CME',120000,9,5.364,30.2,{upd:T0-47*60e3}),
 mk('CT-2',24,2,'CME',120000,9,6.580,30.2,{q:'invalid'}),
 mk('EDT-1',23,2,'Ethanol',120000,9,5.264,28.7),
 mk('EMT-1',22,2,'Ethanol',1e6,14,9.947,27.7)
];
let TANKS=DEMO?DEMO_TANKS:[];
const capLab=c=>c>=1e6?(c/1e6)+'M':(c/1e3)+'KL';
const volOf=(t,l)=>Math.round(l*t.cap*1.25/t.maxH);
const INT={sim:true,conn:DEMO?'Connected':'Awaiting data',fail:false,lastOk:DEMO?T0-12e3:null,lastTry:T0-12e3,busy:false,err:'',log:DEMO?[{t:T0-12e3,ok:true,n:7,m:'Readings retrieved'},{t:T0-42e3,ok:true,n:7,m:'Readings retrieved'}]:[]};
let nextAt=T0+SYNC_MS-12e3;
const lim=t=>{const d={hh:t.maxH*.944,h:t.maxH*.8889,l:t.maxH*.0251,ll:t.maxH*.01734};return t.lim?{...d,...t.lim}:d};
const R=t=>INT.sim?t:{...t,level:null,temp:null,upd:null};
function dstat(t){if(!INT.sim||t.level==null)return 'nodata';if(t.q!=='valid')return 'fault';if(t.stale||!t.upd||Date.now()-t.upd>STALE_MS)return 'stale';return 'current'}
function cond(t){if(dstat(t)!=='current')return 'unknown';const L=lim(t);if(t.level>=L.hh||t.level<=L.ll)return 'critical';if(t.level>=L.h)return 'high';if(t.level<=L.l)return 'low';return 'normal'}
const CL={normal:['ok','Normal'],low:['warn','Low'],high:['warn','High'],critical:['bad','Critical'],unknown:['','Unknown']};
const DL={current:['ok','Current'],stale:['warn','Stale'],nodata:['','No Data'],fault:['bad','Fault']};
const chip=(k,x)=>`<span class="st ${k}">${esc(x)}</span>`;
const cChip=t=>chip(...CL[cond(t)]),dChip=t=>chip(...DL[dstat(t)]);
const vol=t=>t.level==null?null:(t.vol!=null?t.vol:volOf(t,t.level));
const util=t=>t.level==null?null:Math.min(100,vol(t)/t.cap*100);
const mA=t=>t.ma!=null?t.ma:4+16*t.level/t.maxH+0.016;
const tk=id=>TANKS.find(t=>t.id===id);
function sync(){
  const now=Date.now();INT.lastTry=now;nextAt=now+SYNC_MS;
  if(!INT.sim){INT.err='Demo mode. No SCADA data source is connected, so there are no readings to retrieve.';INT.log.unshift({t:now,ok:false,n:0,m:'No data source connected (demo)'})}
  else if(INT.fail){INT.conn='Disconnected';INT.err='The request to the SCADA data service timed out. The last received readings are kept and marked stale.';TANKS.forEach(t=>t.stale=true);INT.log.unshift({t:now,ok:false,n:0,m:'Timed out'})}
  else{let n=0;const was=INT.conn!=='Connected';TANKS.forEach(t=>{t.stale=false;if(t.id==='CT-1')return;t.level=+Math.max(.3,Math.min(t.maxH-.3,t.level+(Math.random()-.5)*.006)).toFixed(3);t.temp=+(t.temp+(Math.random()-.5)*.1).toFixed(2);t.upd=now;n++});INT.conn='Connected';INT.err='';INT.lastOk=now;INT.log.unshift({t:now,ok:true,n,m:was?'Communication restored':'Readings retrieved'})}
  INT.log=INT.log.slice(0,8);
}
const nReport=()=>TANKS.filter(t=>dstat(t)==='current').length;

/* ---------- live feed from this website (filled by WinCC through /api/scada/readings) ---------- */
function applyFeed(d){
  const now=Date.now();
  STALE_MS=(d.stale_minutes||10)*60e3;SYNC_MS=(d.poll_seconds||15)*1e3;
  TANKS=d.tanks.map(t=>({id:t.id,no:t.no,area:t.area,product:t.product,cap:t.cap,maxH:t.maxH,level:t.level,temp:t.temp,vol:t.vol,ma:t.ma,lim:t.lim,q:t.q||'valid',stale:false,upd:t.age_s==null?null:now-t.age_s*1000}));
  INT.conn=d.integration.state;INT.err=d.integration.error||'';INT.lastOk=d.integration.last_ok_age_s==null?null:now-d.integration.last_ok_age_s*1000;
  INT.log=(d.log||[]).map(l=>({t:now-l.age_s*1000,ok:l.ok,n:l.n,m:l.m}));
}
async function liveSync(){
  INT.lastTry=Date.now();nextAt=Date.now()+SYNC_MS;
  try{
    const r=await fetch(FEED_URL,{headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'});
    if(r.redirected||!(r.headers.get('content-type')||'').includes('json')){location.reload();return false}
    if(!r.ok)throw new Error('HTTP '+r.status);
    applyFeed(await r.json());return true;
  }catch(e){
    INT.conn='Disconnected';INT.err='Could not load the latest readings from this website ('+(e&&e.message?e.message:'network error')+'). The last readings are kept and will turn stale.';
    return false;
  }
}

/* ---------- graphic tank ---------- */
let gid=0;
function tankSvg(t,w){
  const r=R(t),ok=dstat(t)!=='nodata'&&r.level!=null,p=ok?r.level/t.maxH:0,id='g'+(gid++);
  const col=dstat(t)==='fault'?'#c0392b':dstat(t)==='stale'?'#e0a100':'#12c33a';
  const stripes='<stop offset="0" stop-color="#8a8a8a"/><stop offset=".12" stop-color="#d4d4d4"/><stop offset=".26" stop-color="#9a9a9a"/><stop offset=".4" stop-color="#e2e2e2"/><stop offset=".55" stop-color="#a8a8a8"/><stop offset=".7" stop-color="#dcdcdc"/><stop offset=".84" stop-color="#999"/><stop offset="1" stop-color="#bbb"/>';
  return `<svg viewBox="0 0 150 166" role="img" aria-label="${esc(t.id)} tank, level ${ok?r.level.toFixed(3)+' m':'not available'}"><defs><linearGradient id="${id}" x1="0" x2="1">${stripes}</linearGradient><linearGradient id="${id}r" x1="0" x2="1"><stop offset="0" stop-color="#e5e5e5"/><stop offset="1" stop-color="#8f8f8f"/></linearGradient><clipPath id="${id}c"><rect x="8" y="46" width="110" height="112"/></clipPath></defs>
  <polygon points="6,42 72,8 138,42" fill="url(#${id}r)" stroke="#555" stroke-width="1.2"/><line x1="6" y1="42" x2="138" y2="42" stroke="#444" stroke-width="2"/><line x1="10" y1="45" x2="134" y2="45" stroke="#444" stroke-dasharray="2 2"/>
  <rect x="8" y="46" width="110" height="112" fill="url(#${id})" stroke="#555"/>
  <line x1="8" y1="72" x2="66" y2="152" stroke="#111" stroke-width="5" clip-path="url(#${id}c)"/>
  <rect x="118" y="46" width="18" height="112" fill="#6b6b6b" stroke="#444"/><rect x="123" y="48" width="9" height="108" fill="#4a4a4a"/>
  ${ok?`<rect x="123" y="${(48+108*(1-p)).toFixed(1)}" width="9" height="${(108*p).toFixed(1)}" fill="${col}"/>`:''}
  <text x="58" y="${t.cap>=1e6?86:84}" text-anchor="middle" font-family="Arial" font-weight="700" font-size="17" fill="#000" stroke="#d8d8d8" stroke-width="3" paint-order="stroke">${t.id}</text>
  <text x="58" y="106" text-anchor="middle" font-family="Arial" font-weight="700" font-size="17" fill="#000" stroke="#d8d8d8" stroke-width="3" paint-order="stroke">#${t.no}</text>
  <text x="58" y="127" text-anchor="middle" font-family="Arial" font-weight="700" font-size="17" fill="#000" stroke="#d8d8d8" stroke-width="3" paint-order="stroke">${capLab(t.cap)}</text></svg>`;
}
function unit(t){
  const r=R(t),d=dstat(t),cls=d==='stale'?'stale':d==='fault'?'fault':r.level==null?'na':'';
  const vb=(v)=>`<span class="vb ${r.level==null?'na':cls}">${v}</span>`;
  return `<button class="unit" data-a="open" data-id="${t.id}" aria-label="Open details for ${t.id}">${tankSvg(t)}<div class="vals">
  <div><span class="lab">Level-m</span>${vb(r.level==null?'---':r.level.toFixed(3))}</div>
  <div><span class="lab">Volume-L</span>${vb(r.level==null?'---':fmtN(vol(r)))}</div>
  <div><span class="lab">Temp-°C</span>${vb(r.temp==null?'---':r.temp.toFixed(1))}</div>
  <div>${cChip(t)} ${d!=='current'?dChip(t):''}</div><div class="go">Click for details</div></div></button>`;
}
function vGraph(){
  if(!TANKS.length)return '<div class="mimic"><div class="empty">No tanks are set up yet. Run: php artisan db:seed --class=ScadaTankSeeder</div></div>';
  const cc=k=>TANKS.filter(t=>cond(t)===k).length,dc=k=>TANKS.filter(t=>dstat(t)===k).length;
  const area=n=>`<div class="area">TANK AREA ${n}</div><div class="row n${TANKS.filter(t=>t.area===n).length}">${TANKS.filter(t=>t.area===n).map(unit).join('')}</div>`;
  return `<div class="sum" aria-label="Summary">${['normal','low','high','critical','unknown'].map(k=>`<div class="${CL[k][0]}"><b>${cc(k)}</b>${CL[k][1]}</div>`).join('')}<div class="sep"></div>${['current','stale','nodata','fault'].map(k=>`<div class="${DL[k][0]}"><b>${dc(k)}</b>${DL[k][1]}</div>`).join('')}</div>
  <div class="mimic">${area(1)}${area(2)}<div class="foot">Level bar fills with the reading. It turns grey when there is no data, amber when stale and red on a sensor fault. Piping, pumps, valves and pressure indicators are not part of this view.</div></div>`;
}

/* ---------- table ---------- */
const S={tab:'graph',q:'',prod:'all',cond:'all',data:'all',sort:'id',sel:null};
function vTanks(){
  const q=S.q.trim().toLowerCase().replace('#','');
  let list=TANKS.filter(t=>(S.prod==='all'||t.product===S.prod)&&(S.cond==='all'||cond(t)===S.cond)&&(S.data==='all'||dstat(t)===S.data)&&(!q||t.id.toLowerCase().includes(q)||String(t.no)===q));
  if(S.sort==='level')list.sort((a,b)=>(R(b).level==null?-1:R(b).level/b.maxH)-(R(a).level==null?-1:R(a).level/a.maxH));
  if(S.sort==='upd')list.sort((a,b)=>(R(b).upd||0)-(R(a).upd||0));
  const sel=(id,lab,key,opts)=>`<div class="fld"><label for="${id}">${lab}</label><select id="${id}" data-b="${key}"><option value="all">All</option>${opts.map(([v,l])=>`<option value="${v}" ${S[key]===v?'selected':''}>${l}</option>`).join('')}</select></div>`;
  const act=S.q||S.prod!=='all'||S.cond!=='all'||S.data!=='all'||S.sort!=='id';
  const na='<span class="muted">N/A</span>';
  return `<section class="card"><div class="fbar"><div class="fld" style="flex:1;min-width:200px;max-width:320px"><label for="q">Search SCADA ID or tank number</label><input type="search" id="q" data-b="q" placeholder="For example CT-1 or 20" value="${esc(S.q)}"></div>
  ${sel('fp','Product','prod',PRODUCTS.map(p=>[p,p]))}${sel('fc','Tank condition','cond',Object.keys(CL).map(k=>[k,CL[k][1]]))}${sel('fd','Data status','data',Object.keys(DL).map(k=>[k,DL[k][1]]))}
  <div class="fld"><label for="fs">Sort by</label><select id="fs" data-b="sort"><option value="id" ${S.sort==='id'?'selected':''}>Tank ID</option><option value="level" ${S.sort==='level'?'selected':''}>Level (high to low)</option><option value="upd" ${S.sort==='upd'?'selected':''}>Last updated (newest)</option></select></div>${act?'<button class="btn g sm" data-a="clear">Clear filters</button>':''}</div>
  <div class="scroll"><table><thead><tr><th>#</th><th>SCADA ID</th><th>Tank No.</th><th>Product</th><th class="r">Capacity (L)</th><th class="r">Level (m)</th><th class="r">Current volume (L)</th><th class="r">Temperature (°C)</th><th>Utilization (%)</th><th>Tank condition</th><th>Data status</th><th>Last updated</th><th class="r">Actions</th></tr></thead><tbody>
  ${list.length?list.map((t,i)=>{const r=R(t),u=util(r);return `<tr class="trow" data-a="open" data-id="${t.id}"><td class="num muted">${i+1}</td><td class="idl">${t.id}</td><td class="num">#${t.no}</td><td><span class="pdot" style="--c:${PCOL[t.product]}"></span>${t.product}</td><td class="r num">${fmtN(t.cap)}</td><td class="r num">${r.level==null?na:r.level.toFixed(3)}</td><td class="r num">${r.level==null?na:fmtN(vol(r))}</td><td class="r num">${r.temp==null?na:r.temp.toFixed(1)}</td><td>${u==null?na:`<div class="ubar"><div class="bar"><i class="${dstat(t)!=='current'?'dim':''}" style="width:${u}%"></i></div><span class="num">${u.toFixed(1)}%</span></div>`}</td><td>${cChip(t)}</td><td>${dChip(t)}</td><td class="num">${r.upd?fmtT(r.upd)+' <span class="small muted">(<span data-since="'+r.upd+'">'+ago(r.upd)+'</span>)</span>':'<span class="muted">No reading</span>'}</td><td class="r"><button class="eye" data-a="open" data-id="${t.id}" aria-label="View details for ${t.id}" title="View details"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></td></tr>`}).join(''):'<tr><td colspan="13" class="empty">No tanks match your filters.</td></tr>'}
  </tbody></table></div><div class="card-b small muted" style="border-top:1px solid #edf0ed">Showing ${list.length} of ${TANKS.length} tanks. Utilization is worked out from a valid current volume and the capacity. It is blank when the reading is missing. A reading is stale after ${STALE_MS/60000} minutes.</div></section>`;
}

/* ---------- integration ---------- */
function vInt(){
  const rep=nReport(),bad=TANKS.length-rep;
  const dq=!INT.sim?['No data','No readings in demo mode']:INT.conn==='Awaiting data'?['No data','Waiting for the first readings']:INT.conn!=='Connected'?['Stale','Readings are out of date']:bad?['Partial',bad+' of '+TANKS.length+' not current']:['Good','All readings current'];
  const tile=(l,v,s)=>`<div class="tile"><span class="lab">${l}</span><b>${v}</b><span class="sub">${s}</span></div>`;
  const api=!INT.sim?'Unavailable':INT.conn;
  return `<div class="tiles">
  ${tile('Integration mode',DEMO?'Demo / Simulated':'Live (API push)',DEMO?'Laravel API not connected yet':'WinCC sends readings to this website')}
  ${tile('API connection',chip(!INT.sim?'warn':INT.conn==='Connected'?'ok':INT.conn==='Awaiting data'?'warn':'bad',api),!INT.sim?'No authorized API yet':INT.conn==='Connected'?(DEMO?'Simulated feed is responding':'Receiving readings from SCADA'):INT.conn==='Awaiting data'?'No readings received yet':'No readings received recently')}
  ${tile('Last successful sync',INT.sim?fmtDT(INT.lastOk):'Never',INT.sim?'<span data-since="'+INT.lastOk+'">'+ago(INT.lastOk)+'</span>':'No successful sync yet')}
  ${tile('Last reading timestamp',INT.sim?fmtT(Math.max(0,...TANKS.map(t=>t.upd||0))):'-','Newest tank reading')}
  ${tile('Tanks reporting',rep+' of '+TANKS.length,'Tanks with current, valid readings')}
  ${tile('Data quality',dq[0],dq[1])}
  ${tile('Refresh interval',SYNC_MS/1000+' seconds','Automatic, read-only')}
  ${tile('Last error',INT.err?'Sync failed':'None',INT.err?esc(INT.err):'No errors reported')}</div>
  <div class="grid2"><section class="card"><div class="card-h"><h2>Recent synchronization log</h2></div><div class="scroll"><table><thead><tr><th>Date and time</th><th>Status</th><th>Message</th></tr></thead><tbody>${INT.log.map(l=>`<tr><td class="num">${fmtDT(l.t)}</td><td>${chip(l.ok?'ok':'bad',l.ok?'Success':'Failed')}</td><td style="white-space:normal">${l.ok?(DEMO||l.m==='Readings received'||l.m.includes('restored')?'Retrieved '+l.n+' tank readings'+(l.m.includes('restored')?' (communication restored)':''):esc(l.m)):esc(l.m)+(DEMO?'. Last readings kept and marked stale.':'')}</td></tr>`).join('')}</tbody></table></div></section>
  <div class="stack"><section class="card"><div class="card-h"><h2>Actions</h2></div><div class="card-b stack"><button class="btn" data-a="refresh" ${INT.busy?'disabled':''}>${SYNC}${INT.busy?'Syncing...':'Refresh readings'}</button><div class="small muted">Requests the latest readings. It never sends a command to WinCC equipment.</div></div></section>
  ${!DEMO?'':`<section class="card"><div class="card-h"><h2>Demo scenarios</h2></div><div class="card-b stack"><div class="small muted">These act on the simulated feed so each state can be reviewed. They do not exist in Live mode.</div>
  <div class="seg" role="group" aria-label="Data source preview"><button data-a="setsim" data-v="1" aria-pressed="${INT.sim}">Simulated readings</button><button data-a="setsim" data-v="0" aria-pressed="${!INT.sim}">Not connected</button></div>
  <div><button class="btn g sm" data-a="fail" ${INT.sim?'':'disabled'}>${INT.fail?'Restore connection':'Simulate connection failure'}</button></div>
  <div><button class="btn g sm" data-a="lowgdt2" ${INT.sim?'':'disabled'}>${tk('GDT-2').level<1?'Restore GDT-2 level':'Simulate low level on GDT-2'}</button></div></div></section>`}</div></div>`;
}

/* ---------- WinCC-style popup ---------- */
function popup(t){
  const r=R(t),ok=r.level!=null,d=dstat(t),L=lim(t),u=util(r);
  const avg=ok?r.temp:null,TL={hh:50,h:40,l:0,ll:0};
  const vb=(v)=>`<span class="vb ${ok?'':'na'}">${ok?v:'Not available'}</span>`;
  const warn=!INT.sim?['neu','Demo, not connected. There is no SCADA data yet, so no readings are shown.']:d==='stale'?['','The last reading is from '+fmtT(t.upd)+' ('+ago(t.upd)+'). It is older than '+STALE_MS/60000+' minutes, so the tank condition and alarms cannot be confirmed.']:d==='fault'?['bad','SCADA reports a problem with this instrument. The values are for reference only.']:null;
  const g=ok?(t.level/t.maxH):0,top=14,H=120,y=top+H*(1-g),body=`M14,${top} L14,${top+H} A46,9 0 0 0 106,${top+H} L106,${top} Z`;
  const alarm=(lab,on,th,warnOnly)=>`<div class="al ${ok&&on?'on':''} ${warnOnly?'w':''}"><i></i><span><b>${lab}</b><small>${th}</small></span><em>${!ok?'N/A':on?'ACTIVE':'Normal'}</em></div>`;
  const lv=[['HH Level Alarm',ok&&r.level>=L.hh,'at or above '+L.hh.toFixed(3)+' m',0],['H Level Alarm',ok&&r.level>=L.h&&r.level<L.hh,'at or above '+L.h.toFixed(3)+' m',1],['L Level Alarm',ok&&r.level<=L.l&&r.level>L.ll,'at or below '+L.l.toFixed(3)+' m',1],['LL Level Alarm',ok&&r.level<=L.ll,'at or below '+L.ll.toFixed(3)+' m',0]];
  const tp=[['HH Temp Alarm',ok&&avg>=TL.hh,'at or above '+TL.hh.toFixed(1)+' °C',0],['H Temp Alarm',ok&&avg>=TL.h&&avg<TL.hh,'at or above '+TL.h.toFixed(1)+' °C',1],['L Temp Alarm',ok&&avg<=TL.l&&avg>TL.ll,'at or below '+TL.l.toFixed(1)+' °C',1],['LL Temp Alarm',ok&&avg<=TL.ll,'at or below '+TL.ll.toFixed(1)+' °C',0]];
  return `<div class="ov" data-a="bg"><div class="win" role="dialog" aria-modal="true" aria-labelledby="wt"><div class="wt"><b id="wt">${t.id}</b>${DEMO?chip('warn','Demo / Simulated'):''}<button class="wx" data-a="close" aria-label="Close" id="wx">×</button></div>
  <div class="wh"><h2>${t.id}</h2><span class="sub">Tank #${t.no} · ${t.product}</span><div class="chips">${cChip(t)}${dChip(t)}</div></div>
  ${warn?`<div class="wcal ${warn[0]}">${esc(warn[1])}</div>`:''}
  <div class="wg">
   <section class="pn"><h3>Current SCADA measurements</h3><div class="meas"><svg viewBox="0 0 120 150" role="img" aria-label="${t.id} tank${ok?', level '+r.level.toFixed(3)+' m':''}"><defs><clipPath id="pc"><path d="${body}"/></clipPath><linearGradient id="ps" x1="0" x2="1"><stop offset="0" stop-color="#999" stop-opacity=".45"/><stop offset=".3" stop-color="#fff" stop-opacity=".7"/><stop offset="1" stop-color="#777" stop-opacity=".45"/></linearGradient></defs><path d="${body}" fill="#f2f2f2" stroke="#888" stroke-width="2"/>${ok?`<g clip-path="url(#pc)"><rect x="14" y="${y}" width="92" height="${top+H+10-y}" fill="${PCOL[t.product]}" opacity=".85"/></g>`:''}<path d="${body}" fill="url(#ps)"/><ellipse cx="60" cy="${top}" rx="46" ry="9" fill="#fafafa" stroke="#888" stroke-width="2"/>${ok?'':'<text x="60" y="84" text-anchor="middle" font-size="10" font-weight="700" fill="#777">Illustration only</text>'}</svg>
    <div><div class="kvr"><span>Level (m)</span>${vb(ok?r.level.toFixed(3):'')}</div><div class="kvr"><span>Current volume (L)</span>${vb(ok?fmtN(vol(r)):'')}</div><div class="kvr"><span>Average temp (°C)</span>${vb(ok?avg.toFixed(2):'')}</div><div class="kvr"><span>Utilization</span><b>${u==null?'<span class="muted">N/A</span>':u.toFixed(1)+' %'}</b></div><div class="kvr"><span>Last reading</span><b>${ok&&r.upd?fmtT(r.upd):'No reading'}</b></div></div></div></section>
   <div style="display:flex;flex-direction:column;gap:12px;min-width:0">
    <section class="pn"><h3>Tank identification</h3><div class="kvr"><span>SCADA ID</span><b class="mono">${t.id}</b></div><div class="kvr"><span>Tank number</span><b>#${t.no}</b></div><div class="kvr"><span>Product</span><b><span class="pdot" style="--c:${PCOL[t.product]}"></span>${t.product}</b></div><div class="kvr"><span>Maximum capacity</span><b>${fmtN(t.cap)} L</b></div></section>
    <section class="pn"><h3>Parameter</h3><div class="kvr"><span>Currentr (mA)</span><span class="vb ${ok&&(DEMO||r.ma!=null)?'':'na'}">${ok&&(DEMO||r.ma!=null)?mA(r).toFixed(3):'---'}</span></div><div class="kvr"><span>Current Corr (mA)</span><span class="vb ${ok&&DEMO?'':'na'}">${ok&&DEMO?'-0.016':'---'}</span></div><div class="kvr"><span>Level Max (m)</span><span class="vb">${t.maxH.toFixed(3)}</span></div></section>
   </div></div>
  <section class="pn full"><h3>Alarm information</h3><div class="alg"><div><h4>Level alarms</h4>${lv.map(x=>alarm(x[0],x[1],x[2],x[3])).join('')}</div><div><h4>Temperature alarms</h4>${tp.map(x=>alarm(x[0],x[1],x[2],x[3])).join('')}</div></div><div class="small muted">${DEMO?'Alarm limits are examples. The real limits come from WinCC and can differ between tanks.':'Alarm states are worked out by this website from the level and temperature readings. Level limits come from the tank height unless set for the tank. They are not read from WinCC alarm tags.'}</div></section>
  <section class="pn full"><h3>Data status</h3><div class="kvr"><span>Status</span>${dChip(t)}</div><div class="kvr"><span>Reading timestamp</span><b>${ok&&r.upd?fmtDT(r.upd):'No reading'}</b></div><div class="kvr"><span>Source</span><b>SCADA WinCC (${DEMO?'simulated':'live API'})</b></div></section>
  <div class="wnote">Read-only view of WinCC monitoring data. Nothing here can be edited, calibrated or overridden.</div></div></div>`;
}

/* ---------- render + events ---------- */
const TABS=[['graph','Tank Graphic View'],['tanks','Tank Monitoring'],['int','Integration Status']];
function render(){
  const a=root.activeElement,id=a&&a.id&&$('#view').contains(a)?a.id:null,ss=id?a.selectionStart:null;
  const k=!INT.sim?'':INT.conn==='Disconnected'?'bad':'ok';
  $('#meta').innerHTML=`<span>Data source: <b>SCADA WinCC</b></span><span>Connection: ${DEMO?chip(k,!INT.sim?'Demo, not connected':INT.conn==='Disconnected'?'Disconnected':'Demo'):chip(INT.conn==='Connected'?'ok':INT.conn==='Awaiting data'?'warn':'bad',INT.conn)}</span><span>Last successful update: <b><span data-since="${INT.sim?INT.lastOk:''}">${INT.sim?ago(INT.lastOk):'never'}</span></b></span>`;
  $('#rbtn').innerHTML=SYNC.replace('<svg','<svg class="'+(INT.busy?'spin':'')+'"')+(INT.busy?'Syncing...':'Refresh readings');$('#rbtn').disabled=INT.busy;
  $('#tabs').innerHTML=TABS.map(([k,l])=>`<button role="tab" data-a="tab" data-v="${k}" aria-selected="${S.tab===k}">${l}</button>`).join('');
  gid=0;$('#view').innerHTML=S.tab==='graph'?vGraph():S.tab==='tanks'?vTanks():vInt();
  const had=$('#modal').firstChild;if(S.sel&&!tk(S.sel))S.sel=null;$('#modal').innerHTML=S.sel?popup(tk(S.sel)):'';
  if(S.sel&&!had){const x=$('#wx');if(x)x.focus()}
  if(id){const e=root.getElementById(id);if(e){e.focus();try{if(ss!=null)e.setSelectionRange(ss,ss)}catch(x){}}}
}
function runSync(manual){
  if(INT.busy)return;INT.busy=true;render();
  if(!DEMO){liveSync().then(ok=>{INT.busy=false;render();if(manual)toast(ok?'Readings refreshed':'Could not refresh. Showing the last readings.')});return}
  setTimeout(()=>{sync();INT.busy=false;render();if(manual)toast(!INT.sim?'No data source connected (demo)':INT.fail?'Refresh failed. Showing last readings as stale.':'Readings refreshed')},800);
}
const ACT={
  open:el=>{S.sel=el.dataset.id;render()},close:()=>{S.sel=null;render()},
  tab:el=>{S.tab=el.dataset.v;render()},refresh:()=>runSync(true),
  clear:()=>{S.q='';S.prod='all';S.cond='all';S.data='all';S.sort='id';render()},
  setsim:el=>{INT.sim=el.dataset.v==='1';if(INT.sim){INT.fail=false;INT.conn='Connected';INT.err='';INT.lastOk=Date.now()}else sync();render();toast(INT.sim?'Showing simulated readings':'Showing the not-connected state')},
  fail:()=>{INT.fail=!INT.fail;render()},
  lowgdt2:()=>{const t=tk('GDT-2');t.level=t.level<1?5.345:.4;render()}
};
root.addEventListener('click',e=>{
  if(e.target.classList&&e.target.classList.contains('ov')){S.sel=null;render();return}
  const el=e.target.closest('[data-a]');if(!el||el.disabled||el.dataset.a==='bg')return;
  const f=ACT[el.dataset.a];if(f)f(el);
});
root.addEventListener('input',e=>{const el=e.target;if(el.dataset.b){S[el.dataset.b]=el.value;render()}});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&S.sel){S.sel=null;render()}});
setInterval(()=>{
  root.querySelectorAll('[data-since]').forEach(s=>{const v=+s.dataset.since;if(v)s.textContent=ago(v)});
  if(!INT.busy&&Date.now()>=nextAt){if(!DEMO){nextAt=Date.now()+SYNC_MS;liveSync().then(()=>{const a=root.activeElement;if(!(a&&/INPUT|SELECT/.test(a.tagName)))render()});return}if(!INT.sim){nextAt=Date.now()+SYNC_MS;return}sync();const a=root.activeElement;if(!(a&&/INPUT|SELECT/.test(a.tagName)))render()}
},1000);
render();
if(!DEMO)liveSync().then(()=>render());

})();
</script>
@endverbatim
@endsection