@extends('layouts.app')
@section('content')

<style>
@if ($plannerReadOnly)
/* Only roles without planner edit permission use this read-only UI. Fuel Operations Analyst has the same planner edit/save permission as Administrator. */
.ftp-edit,#p1-save,#p1-reset,#ftp-save{display:none!important}
.p1-role button,.p1-sec input,#ftp-dlg input,#ftp-dlg select{pointer-events:none!important;opacity:.65!important}
.p1-sec .ftp-act{display:none!important}
#ftp-dlg{display:none!important}
@endif
/* ===== Layout grids (same breakpoints as before) ===== */
.ftp-grid{display:grid;gap:10px;margin-bottom:10px;grid-template-columns:repeat(2,1fr)}
.ftp-grid.g3{grid-template-columns:repeat(3,1fr)}.ftp-grid.g4{grid-template-columns:repeat(4,1fr)}
@media(max-width:820px){.ftp-grid.g3,.ftp-grid.g4{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.ftp-grid.g3,.ftp-grid.g4{grid-template-columns:1fr}}
.ftp-grp{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:800;letter-spacing:1px;color:#143d24;margin:12px 0 6px}
.ftp-grp::before{content:"";width:4px;height:14px;border-radius:2px;background:#143d24}

/* ===== Tank cards ===== */
.ftp-box{position:relative;background:#fff;border:1px solid #dde2de;border-top:6px solid var(--c);border-left:4px solid var(--c);border-radius:10px;padding:9px 12px 10px;
  box-shadow:0 1px 2px rgba(16,24,20,.05),0 4px 14px -6px rgba(16,24,20,.14);transition:box-shadow .2s,transform .2s}
.ftp-box:hover{transform:translateY(-2px);box-shadow:0 2px 4px rgba(16,24,20,.06),0 12px 24px -10px rgba(16,24,20,.24)}
.ftp-no{display:inline-block;font-size:10.5px;font-weight:800;letter-spacing:.8px;color:#4b5563;background:#f1f3f1;border:1px solid #e1e5e1;border-radius:999px;padding:1px 9px}
.ftp-prod{font-size:16px;line-height:1.2;font-weight:800;letter-spacing:.2px;color:var(--c);margin:5px 36px 2px 0}
.ftp-l{font-size:10px;font-weight:800;letter-spacing:.6px;color:#6b7280;margin-top:5px;padding-top:5px;border-top:1px solid #edf0ed}
.ftp-v{font-size:16px;line-height:1.2;font-weight:800;color:#1f2937;font-variant-numeric:tabular-nums}
.ftp-v.rl{color:#b91c1c}
.ftp-v.ld{color:#166534;font-size:18px}
.ftp-st{display:flex;align-items:center;gap:8px;margin-top:8px;padding:5px 10px;border-radius:8px;border:1px solid #dfe3df;font-weight:800;font-size:11.5px;letter-spacing:.5px;background:#eef0ee;color:#555}
.ftp-st::before{content:"";flex:0 0 auto;width:9px;height:9px;border-radius:50%;background:currentColor;box-shadow:0 0 0 3px color-mix(in srgb,currentColor 20%,transparent)}
.ftp-st.ok{background:#e8f6ea;border-color:#b9e2c0;color:#166534}
.ftp-st.warn{background:#fff6d6;border-color:#f0dc8f;color:#8a6400}
.ftp-st.bad{background:#fdeaea;border-color:#f2b9b9;color:#b91c1c}
.ftp-edit{position:absolute;top:8px;right:8px;width:30px;height:30px;border:1px solid #e1e5e1;background:#f6f8f6;color:var(--c);font-size:14px;line-height:1;border-radius:50%;cursor:pointer;transition:background .15s,color .15s,transform .15s,box-shadow .15s}
.ftp-edit:hover,.ftp-edit:focus{background:var(--c);border-color:var(--c);color:#fff;outline:none;transform:scale(1.06);box-shadow:0 3px 8px -2px rgba(0,0,0,.3)}
.ftp-edit:focus-visible{outline:3px solid color-mix(in srgb,var(--c) 40%,transparent);outline-offset:2px}
.ftp-cfg{margin-top:2px;font-size:11.5px;font-weight:800;color:#374151;line-height:1.45}
.ftp-cfg small{display:block;font-weight:600;color:#6b7280}
.ftp-cfg .o-src{color:var(--sc);font-weight:800}
.ftp-badge{display:inline-block;margin:2px 0 1px;padding:2px 9px;border-radius:999px;background:var(--c);color:#fff;font-size:10.5px;font-weight:800;letter-spacing:.6px}
.ftp-ckh{display:inline-block;margin-top:6px;padding:2px 8px;border-radius:3px;background:var(--c);color:#fff;font-size:11px;font-weight:bold}

/* ===== Fuel colours (unchanged meanings) ===== */
  .ftp-prod.fuel-r91,.rl-tbl th.fuel-r91,.rl-tbl td.fuel-r91{color:#16a34a !important}
  .ftp-prod.fuel-r95,.rl-tbl th.fuel-r95,.rl-tbl td.fuel-r95{color:#dc2626 !important}
  .ftp-prod.fuel-ethanol,.rl-tbl th.fuel-ethanol,.rl-tbl td.fuel-ethanol{color:#2563eb !important}
  .ftp-prod.fuel-biodiesel,.rl-tbl th.fuel-biodiesel,.rl-tbl td.fuel-biodiesel{color:#eab308 !important}
  .ftp-prod.fuel-cme,.rl-tbl th.fuel-cme,.rl-tbl td.fuel-cme{color:#92400e !important}
  .rl-tbl th.fuel-mogas,.rl-tbl td.fuel-mogas{color:#143d24 !important}

/* ===== Edit Tank modal ===== */
.ftp-ov{position:fixed;inset:0;background:rgba(0,0,0,.5);display:none;align-items:center;justify-content:center;z-index:50;padding:12px}
.ftp-ov.on{display:flex}
.ftp-dlg{background:#fff;border-radius:14px;border-top:8px solid var(--c);width:100%;max-width:440px;padding:22px 22px 20px;position:relative;box-shadow:0 24px 60px -12px rgba(0,0,0,.5);max-height:94vh;overflow-y:auto}
.ftp-dlg h3{margin:0;font-size:12px;font-weight:800;letter-spacing:1px;color:#6b7280;padding-right:34px}
.ftp-dlg .p{font-size:22px;font-weight:800;line-height:1.2;color:var(--c);margin:2px 0 6px;padding-bottom:12px;border-bottom:1px solid #e8ebe8}
.ftp-x{position:absolute;top:12px;right:12px;width:32px;height:32px;border:0;border-radius:50%;background:#f3f5f3;font-size:16px;line-height:1;cursor:pointer;color:#555;transition:background .15s,color .15s}
.ftp-x:hover,.ftp-x:focus{background:#e5e9e5;color:#111;outline:none}
.ftp-dlg label{display:block;font-size:11px;font-weight:800;letter-spacing:.6px;color:#4b5563;margin-top:16px;margin-bottom:5px}
.ftp-in{display:flex;align-items:center;gap:8px;font-weight:800;color:#4b5563}
.ftp-in input{width:100%;padding:10px 12px;font-size:16px;font-weight:700;text-align:right;color:#111827;background:#fff;border:1.5px solid #cdd4ce;border-radius:8px;outline:none;transition:border-color .15s,box-shadow .15s}
.ftp-in input:hover{border-color:#a9b5ac}
.ftp-in input:focus{border-color:var(--c);box-shadow:0 0 0 3px color-mix(in srgb,var(--c) 22%,transparent)}
.ftp-in.pct input{max-width:120px}
.ftp-hint{font-size:11.5px;line-height:1.45;color:#6b7280;margin-top:6px}
.ftp-bl{margin-top:18px;padding-top:4px;border-top:1px solid #e3e7e3}
.ftp-bt{font-size:16px;font-weight:800;margin-top:12px}
.ftp-ck{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px}
.ftp-ck label{display:flex;align-items:center;gap:8px;font-size:15px;margin:0;color:#222;font-weight:800;letter-spacing:0}
.ftp-ck label.sc{border:2px solid color-mix(in srgb,var(--c) 45%,#fff);color:var(--c);border-radius:10px;padding:9px 14px;cursor:pointer;background:#fff;transition:background .15s,border-color .15s,box-shadow .15s}
.ftp-ck label.sc:hover{border-color:var(--c)}
.ftp-ck label.sc input{accent-color:var(--c);width:18px;height:18px;margin:0;cursor:pointer}
.ftp-ck label.sc:has(input:checked){border-color:var(--c);background:color-mix(in srgb,var(--c) 13%,#fff);box-shadow:0 0 0 3px color-mix(in srgb,var(--c) 22%,transparent)}
.ftp-ck label.sc:focus-within{border-color:var(--c)}
.ftp-sel{margin-top:10px;font-size:14px;font-weight:800;padding:8px 12px;border-radius:8px;background:#f5f7f5;border-left:4px solid currentColor}
.ftp-err{margin-top:12px;color:#b91c1c;font-size:13px;font-weight:700;line-height:1.4}
.ftp-err:not(:empty){background:#fdeaea;border:1px solid #f2b9b9;border-radius:8px;padding:9px 12px}
.ftp-act{display:flex;justify-content:flex-end;gap:10px;margin-top:16px;padding-top:14px;border-top:1px solid #e8ebe8}
/* ===== Professional save confirmation ===== */
.save-confirm-ov{position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(8,24,15,.58);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}
.save-confirm-ov.on{display:flex;animation:saveFadeIn .18s ease-out}
.save-confirm-card{width:min(100%,430px);background:#fff;border:1px solid #dce8de;border-radius:20px;box-shadow:0 28px 90px rgba(0,0,0,.32);padding:28px 26px 22px;text-align:center;animation:savePopIn .22s cubic-bezier(.2,.8,.2,1)}
.save-confirm-icon{width:58px;height:58px;border-radius:18px;margin:0 auto 16px;display:grid;place-items:center;background:#e9f7ed;color:#17683a;font-size:27px;font-weight:800;border:1px solid #c9e9d2}
.save-confirm-card h3{margin:0;color:#17382a;font-size:21px;letter-spacing:-.3px}
.save-confirm-card p{margin:10px 0 0;color:#5b6b60;font-size:13.5px;line-height:1.6}
.save-confirm-actions{display:flex;justify-content:center;gap:10px;margin-top:24px}
.save-confirm-actions button{min-height:43px;padding:0 18px;border-radius:10px;font-weight:800;font-size:12px;letter-spacing:.35px;cursor:pointer;transition:transform .15s,box-shadow .15s}
.save-confirm-actions button:hover{transform:translateY(-1px)}
.save-confirm-cancel{background:#f4f7f4;border:1px solid #dce5dd;color:#35473a}
.save-confirm-yes{background:linear-gradient(135deg,#17382a,#246342);border:1px solid #17382a;color:#fff;box-shadow:0 5px 14px rgba(23,56,42,.2)}
@keyframes saveFadeIn{from{opacity:0}to{opacity:1}}@keyframes savePopIn{from{opacity:0;transform:translateY(8px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
@media(prefers-reduced-motion:reduce){.save-confirm-ov.on,.save-confirm-card{animation:none}}

.ftp-act .btn{min-width:110px;padding:11px 20px;border-radius:8px;font-weight:800;letter-spacing:.6px;cursor:pointer;transition:transform .12s,box-shadow .15s,filter .15s}
.ftp-act .btn:hover{filter:brightness(1.06);box-shadow:0 4px 10px -4px rgba(0,0,0,.35)}
.ftp-act .btn:active{transform:translateY(1px);box-shadow:none}

/* ===== RECENT LOAD table (date-selectable history) ===== */
.rl-tbl th.rl-src{color:#fff;background:var(--c);border-bottom:2px solid var(--c)}
.rl-tbl td.rl-src.on{color:var(--c);font-weight:800;background:color-mix(in srgb,var(--c) 10%,#fff)}
.rl-tbl tfoot td.rl-src{color:var(--c)}
.rl-wrap{background:#fff;border:1px solid #dde2de;border-radius:12px;padding:16px;margin-top:10px;box-shadow:0 1px 2px rgba(16,24,20,.05),0 4px 14px -6px rgba(16,24,20,.12)}
.rl-title{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:800;margin:0 0 12px;letter-spacing:1px;color:#143d24}
.rl-title::before{content:"";width:4px;height:16px;border-radius:2px;background:#143d24}
.rl-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid #e3e7e3;border-radius:10px;scrollbar-width:thin}
.rl-tbl{width:100%;border-collapse:collapse;font-size:15px;min-width:1250px}
.rl-tbl th{background:#f1f3f1;color:#374151;font-size:11.5px;font-weight:800;letter-spacing:.6px;text-align:right;padding:12px 14px;border-bottom:2px solid #cdd4ce;white-space:nowrap}
.rl-tbl td{padding:11px 14px;border-bottom:1px solid #e9ece9;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.rl-tbl th:nth-child(-n+3),.rl-tbl td:nth-child(-n+3){text-align:left}
.rl-tbl tbody tr:nth-child(even){background:#fafbfa}
.rl-tbl tbody tr{transition:background .12s}
.rl-tbl tbody tr:hover{background:#eef4ef}
.rl-tbl td.rl-prod div{line-height:1.25}.rl-tbl td.rl-prod .q{font-weight:800}.rl-tbl td.rl-prod .n{font-size:11px;font-weight:800;letter-spacing:.3px;color:#333}
.rl-tbl td:first-child{font-weight:800}
.rl-tbl td.rl-load{font-weight:800;background:#f4f7f4}
.rl-tbl td.rl-none{color:#a3aba5}
.rl-tbl tbody tr:last-child td{border-bottom:0}
.rl-tbl tfoot td{font-weight:800;font-size:16px;background:#e9eee9;border-top:2px solid #143d24;padding-top:13px;padding-bottom:13px}
.rl-filter{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 12px}
.rl-sel,.rl-date{font:inherit;font-size:14px;font-weight:700;color:#143d24;background:#fff;border:1px solid #cdd4ce;border-radius:8px;padding:9px 12px;min-height:40px}
.rl-sel{min-width:230px;max-width:100%}
.rl-date{min-width:170px}
.rl-date:focus,.rl-all:focus,.rl-apply:focus{outline:2px solid #143d24;outline-offset:1px}
.rl-filter label{display:flex;align-items:center;gap:7px;font-size:11px;font-weight:800;letter-spacing:.5px;color:#526257}
.rl-apply{font:inherit;font-size:12px;font-weight:800;letter-spacing:.4px;color:#fff;background:#126b3a;border:1px solid #126b3a;border-radius:8px;padding:9px 16px;min-height:40px;cursor:pointer}
.rl-apply:hover{background:#0b4327}
.rl-filter-error{display:none;flex-basis:100%;color:#b42318;font-size:12px;font-weight:700;padding:2px 4px}
.rl-filter-error:not(:empty){display:block}
.rl-all{font:inherit;font-size:13px;font-weight:800;letter-spacing:.6px;color:#143d24;background:#fff;border:1px solid #cdd4ce;border-radius:8px;padding:9px 16px;min-height:40px;cursor:pointer}
.rl-all.on{background:#143d24;color:#fff;border-color:#143d24}
.rl-tbl td.rl-tk .d{font-size:11px;font-weight:600;letter-spacing:.2px;color:#6b7280;margin-top:2px}
.rl-empty{padding:22px 6px;text-align:center;color:#6b7280;font-size:15px}

/* ===== Phase switch / Phase 1 ===== */
.ph-sec{animation:phIn .3s ease}
@keyframes phIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){.ph-sec{animation:none}}
.ftp-flash{margin:0 0 10px;padding:8px 12px;border-radius:8px;background:#e8f6ea;border:1px solid #b9e2c0;color:#166534;font-weight:800;font-size:13px}
.ftp-tags{display:flex;flex-wrap:wrap;gap:5px;margin:3px 36px 2px 0}
.ftp-tag{padding:2px 9px;border-radius:999px;color:#fff;font-size:10.5px;font-weight:800;letter-spacing:.5px}
.ftp-box.mogas{border-top-color:transparent}
.ftp-box.mogas::before{content:"";position:absolute;left:-4px;right:-1px;top:-6px;height:6px;border-radius:10px 10px 0 0;background:linear-gradient(90deg,#16a34a 50%,#dc2626 50%)}
.ftp-box.off{opacity:.8}
.p1-warn{margin:0 0 10px;padding:10px 14px;border-radius:10px;background:#fff6d6;border:1px solid #f0dc8f;color:#8a6400;font-weight:800;font-size:13px;line-height:1.4}
.planner-viewonly{display:flex;align-items:flex-start;gap:10px;margin:0 0 14px;padding:12px 15px;border:1px solid #f0d58a;border-left:5px solid #c58b08;border-radius:10px;background:#fff9e8;color:#79540a;font-size:13px;line-height:1.5}.planner-viewonly strong{display:block;margin-bottom:2px;color:#674400}.planner-viewonly .viewonly-icon{font-size:18px;line-height:1.2}
.p1-success{display:flex;align-items:center;gap:10px;margin:0 0 12px;padding:12px 15px;border:1px solid #a7dfb5;border-radius:10px;background:#e9f9ed;color:#166534;font-size:13px;font-weight:800;box-shadow:0 3px 10px rgba(22,101,52,.07)}.p1-success[hidden]{display:none!important}.p1-success .p1-success-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 24px;width:24px;height:24px;border-radius:50%;background:#16803d;color:#fff;font-size:15px}
.p1-cfg{background:#fff;border:1px solid #dde2de;border-radius:12px;padding:14px 16px 12px;margin:0 0 12px;box-shadow:0 1px 2px rgba(16,24,20,.05),0 4px 14px -6px rgba(16,24,20,.12)}
.p1-title{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:800;letter-spacing:1px;color:#143d24}
.p1-title::before{content:"";width:4px;height:16px;border-radius:2px;background:#143d24}
.p1-note{margin-top:6px;font-size:12.5px;line-height:1.45;color:#4b5563}
.p1-sec{margin-top:14px;padding-top:12px;border-top:1px solid #edf0ed}
.p1-h{font-size:12px;font-weight:800;letter-spacing:.8px;color:#374151}
.p1-h small{margin-left:8px;font-size:10.5px;color:#6b7280;font-weight:800}
.p1-s{font-size:13px;font-weight:800;margin-top:8px}
.p1-lbls{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.p1-lb{padding:3px 12px;border-radius:999px;color:#fff;font-size:12px;font-weight:800;letter-spacing:.4px}
.p1-role{display:inline-flex;border:2px solid #cdd4ce;border-radius:999px;overflow:hidden;margin-top:8px}
.p1-role button{border:0;background:#fff;padding:9px 22px;font-weight:800;font-size:13px;letter-spacing:.6px;color:#6b7280;cursor:pointer;transition:background .2s,color .2s}
.p1-role button+button{border-left:2px solid #cdd4ce}
.p1-role{max-width:100%;flex-wrap:wrap}
.p1-role button.on{background:var(--rc);color:#fff}                    /* --rc = the product's existing colour (set inline from $tksCol) */
.p1-role button[data-r="DIESEL"].on{color:#111}
.p1-pct{width:100%;border-collapse:collapse;margin-top:8px;font-size:14px}
.p1-pct th{font-size:11px;letter-spacing:.6px;color:#6b7280;text-align:left;padding:6px 10px;border-bottom:2px solid #cdd4ce}
.p1-pct td{padding:8px 10px;border-bottom:1px solid #edf0ed;font-weight:800;white-space:nowrap}
.p1-pct input{width:96px;padding:8px 10px;text-align:right;font-weight:700;font-size:15px;color:#111827;border:1.5px solid #cdd4ce;border-radius:8px;outline:none}
.p1-pct input:focus{border-color:#143d24;box-shadow:0 0 0 3px rgba(20,61,36,.18)}
.rl-tbl.rl1{min-width:900px}

/* ===== Phones / small tablets ===== */
@media(max-width:600px){
  .ftp-box{padding:9px 12px 10px}
  .ftp-prod{font-size:16px}
  .ftp-v{font-size:16px}.ftp-v.ld{font-size:18px}
  .ftp-dlg{padding:18px 16px 16px;max-width:none}
  .ftp-dlg .p{font-size:20px}
  .ftp-ck label.sc{flex:1 1 40%;justify-content:center;padding:12px 10px}
  .ftp-act .btn{flex:1;padding:13px 12px}
  .rl-wrap{padding:10px}
  .rl-tbl{font-size:14px}
  .rl-tbl th,.rl-tbl td{padding:10px 10px}
}
/* ===== Professional planner finish: visual-only overrides ===== */
:root{--ftp-ink:#14231b;--ftp-muted:#647368;--ftp-green:#126b3a;--ftp-green-dark:#0b4327;--ftp-line:#dce7df;--ftp-panel:#ffffff;--ftp-soft:#f4f8f5}
body{background:#f3f6f4}
.ftp-hero{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:18px;margin:0 0 18px;padding:24px 26px;border:1px solid rgba(255,255,255,.22);border-radius:18px;background:linear-gradient(120deg,#092f1d 0%,#105b34 58%,#16834b 100%);color:#fff;box-shadow:0 14px 34px rgba(13,67,39,.18)}
.ftp-hero:before,.ftp-hero:after{content:"";position:absolute;z-index:-1;border-radius:50%;pointer-events:none}
.ftp-hero:before{width:260px;height:260px;right:-48px;top:-130px;background:rgba(255,255,255,.09)}
.ftp-hero:after{width:180px;height:180px;right:120px;bottom:-130px;border:28px solid rgba(255,255,255,.07)}
.ftp-hero-copy{min-width:0}.ftp-eyebrow{display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:10px;font-weight:900;letter-spacing:2px;text-transform:uppercase;color:#c9f6d8}
.ftp-eyebrow:before{content:"";width:22px;height:2px;border-radius:2px;background:#75e6a0}
.ftp-hero h2{margin:0;font-size:clamp(23px,3vw,32px);line-height:1.15;font-weight:900;letter-spacing:-.7px;color:#fff}
.ftp-hero p{max-width:650px;margin:8px 0 0;color:#d8eee0;font-size:13px;line-height:1.6}
.ftp-hero-mark{display:flex;align-items:center;justify-content:center;flex:0 0 66px;width:66px;height:66px;border:1px solid rgba(255,255,255,.25);border-radius:18px;background:rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.15);font-size:30px;backdrop-filter:blur(8px)}
#ftp-flash:empty{display:none}#ftp-flash{margin-bottom:12px}
#ftp-last{display:flex;align-items:center;gap:8px;min-height:34px;padding:8px 12px;border:1px solid #dce7df;border-radius:9px;background:#fff;color:#526257!important;font-weight:700}
.ftp-grp{margin:22px 0 10px;font-size:11px;letter-spacing:1.4px;color:#214d32}
.ftp-grp:before{height:18px;width:4px;background:linear-gradient(180deg,#1b9a55,#0b4327)}
.ftp-grid{gap:13px;margin-bottom:16px}
.ftp-box{padding:14px 15px 13px;border:1px solid #dce6de;border-top:4px solid var(--c);border-left:1px solid #dce6de;border-radius:14px;background:linear-gradient(155deg,#fff 0%,#fbfdfb 100%);box-shadow:0 3px 9px rgba(20,50,31,.035),0 8px 22px rgba(20,50,31,.045);transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease}
.ftp-box:hover{transform:translateY(-3px);border-color:#c6d8ca;box-shadow:0 12px 26px rgba(20,50,31,.11)}
.ftp-no{padding:4px 10px;background:#f1f6f2;border-color:#e1ebe3;color:#47604e;font-size:10px;letter-spacing:1px}
.ftp-prod{font-size:17px;margin-top:9px;letter-spacing:-.2px}
.ftp-l{margin-top:9px;padding-top:8px;color:#758178;font-size:9.5px;letter-spacing:1px}
.ftp-v{font-size:17px;letter-spacing:-.3px}.ftp-v.ld{font-size:20px;color:#08743c}
.ftp-st{padding:8px 10px;border-radius:9px;font-size:10px;letter-spacing:.7px}
.ftp-edit{top:12px;right:12px;width:34px;height:34px;border-radius:11px;background:#f2f7f3;border-color:#dbe7dd;box-shadow:0 2px 4px rgba(0,0,0,.04)}
.ftp-edit:hover,.ftp-edit:focus{transform:translateY(-1px) scale(1.03)}
.rl-wrap,.p1-cfg{border:1px solid #dce6de;border-radius:16px;padding:18px;background:#fff;box-shadow:0 4px 16px rgba(20,50,31,.045),0 10px 28px rgba(20,50,31,.035)}
.rl-title,.p1-title{font-size:13px;letter-spacing:1.2px;color:#163e27}
.rl-filter{padding:10px;background:#f6f9f6;border:1px solid #e5ede6;border-radius:11px}
.rl-date,.rl-sel,.rl-all{border-color:#d1ddd3;border-radius:9px;transition:border-color .15s,box-shadow .15s,background .15s}
.rl-date:focus,.rl-sel:focus,.rl-all:focus{outline:none;box-shadow:0 0 0 3px rgba(18,107,58,.13);border-color:#21834c}
.rl-all{font-size:11px}.rl-all.on{background:#126b3a;border-color:#126b3a;box-shadow:0 3px 8px rgba(18,107,58,.18)}
.rl-scroll{border-color:#e0e9e2;border-radius:11px}
.rl-tbl{font-size:13px}.rl-tbl th{padding:13px 14px;background:#f1f6f2;color:#45574a;font-size:10px;letter-spacing:.8px;border-bottom:1px solid #dbe6dd}
.rl-tbl td{padding:13px 14px;border-bottom-color:#edf2ee}.rl-tbl tbody tr:nth-child(even){background:#fbfdfb}.rl-tbl tbody tr:hover{background:#eff8f1}
.rl-tbl td.rl-load{background:#f0f7f1;color:#126b3a}.rl-tbl tfoot td{background:#e8f2ea;border-top-color:#126b3a}
.rl-empty{padding:30px 12px;border:1px dashed #d4e1d6;border-radius:11px;background:#fafcfb;color:#657469;font-size:13px}
.p1-warn{border-radius:12px;padding:13px 15px;box-shadow:0 3px 10px rgba(138,100,0,.05)}
.p1-sec{margin-top:16px;padding-top:15px;border-top-color:#e7eee8}.p1-h{font-size:11px;letter-spacing:1px}.p1-role{border-color:#d4e0d6;background:#f5f8f5;padding:4px;gap:4px;border-radius:12px}.p1-role button{border-radius:8px;padding:10px 16px;font-size:11px}.p1-role button+button{border-left:0}.p1-role button.on{box-shadow:0 3px 8px rgba(0,0,0,.12)}
.p1-pct{border:1px solid #e1eae3;border-radius:10px;overflow:hidden}.p1-pct th{background:#f4f8f5;padding:10px}.p1-pct td{padding:10px;border-bottom-color:#eaf0eb}.p1-pct input{border-color:#d3dfd5;border-radius:9px;transition:border-color .15s,box-shadow .15s}.p1-pct input:focus{border-color:#126b3a;box-shadow:0 0 0 3px rgba(18,107,58,.12)}
.ftp-dlg{border:1px solid #dce6de;border-top:5px solid var(--c);border-radius:18px;padding:24px;box-shadow:0 28px 80px rgba(8,30,16,.3)}
.ftp-dlg .p{font-size:24px;letter-spacing:-.4px}.ftp-dlg label{font-size:10px;letter-spacing:1px}.ftp-in input{border-color:#d1ddd3;border-radius:10px;padding:12px 13px}.ftp-in input:focus{box-shadow:0 0 0 4px color-mix(in srgb,var(--c) 15%,transparent)}
.ftp-act{gap:8px}.ftp-act .btn{min-height:42px;border-radius:10px;font-size:11px;letter-spacing:.7px}.ftp-act .btn:not(.g){background:linear-gradient(135deg,#147c43,#0c542e);border:1px solid #0c542e;color:#fff;box-shadow:0 4px 10px rgba(18,107,58,.16)}.ftp-act .btn.g{background:#f5f8f5;border:1px solid #d7e2d9;color:#425347}
@media(max-width:600px){.ftp-hero{padding:19px 17px;border-radius:14px}.ftp-hero-mark{flex-basis:48px;width:48px;height:48px;border-radius:13px;font-size:23px}.ftp-hero p{font-size:12px}.ftp-grid{gap:9px}.ftp-box{padding:12px 11px}.ftp-prod{font-size:15px}.ftp-v{font-size:15px}.rl-wrap,.p1-cfg{padding:12px;border-radius:13px}.rl-filter{padding:8px}.rl-date{min-width:0;flex:1}.ftp-dlg{padding:19px 16px}.ftp-act .btn{min-width:0}}
@media(prefers-reduced-motion:reduce){.ftp-box,.ftp-edit,.rl-all,.ftp-in input{transition:none!important}}

/* ===== Professional compact tank dashboard refresh ===== */
.ftp-hero{margin-bottom:14px;padding:20px 24px;border-radius:14px;box-shadow:0 5px 18px rgba(20,61,36,.07)}
.ftp-hero h2{font-size:clamp(22px,2.2vw,30px);letter-spacing:-.6px;margin:2px 0 0}
.ftp-grp{font-size:11px;letter-spacing:1.1px;margin:18px 0 8px;color:#243f30}
.ftp-grid{gap:12px}
.ftp-grid.g3{grid-template-columns:repeat(3,minmax(0,1fr))}
.ftp-grid.g4{grid-template-columns:repeat(4,minmax(0,1fr))}
.ftp-box{padding:12px 14px 11px;border-top-width:3px;border-left-width:3px;border-radius:12px;box-shadow:0 2px 8px rgba(20,40,25,.045);min-width:0}
.ftp-box:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(20,40,25,.09)}
.ftp-no{font-size:10px;letter-spacing:.65px;padding:3px 8px}
.ftp-edit{top:10px;right:10px;width:28px;height:28px}
.ftp-prod{font-size:15px;line-height:1.25;margin:7px 30px 7px 0;min-height:19px}
.ftp-badge{font-size:9px;letter-spacing:.35px;padding:4px 8px;margin:0 0 7px}
.ftp-cfg{margin:0 0 6px;font-size:11px;line-height:1.35}
.ftp-cfg small{font-size:10px}
.ftp-l{display:inline-block;vertical-align:middle;width:57%;box-sizing:border-box;font-size:9px;letter-spacing:.35px;line-height:1.25;margin:0;padding:7px 3px 6px 0;border-top:1px solid #edf0ed}
.ftp-v{display:inline-block;vertical-align:middle;width:43%;box-sizing:border-box;text-align:right;font-size:14px;line-height:1.25;white-space:nowrap;margin:0;padding:6px 0;border-top:1px solid #edf0ed}
.ftp-v.ld{font-size:15px;color:#167044}
.ftp-v.rl{font-size:13px;color:#b42318}
.ftp-st{margin-top:9px;padding:6px 9px;font-size:10px;letter-spacing:.25px;border-radius:7px}
.ftp-st::before{width:7px;height:7px}
.rl-wrap{margin-top:20px;border:1px solid #e1e8e2;border-radius:14px;box-shadow:0 2px 10px rgba(20,40,25,.035)}
.rl-title{font-size:14px;letter-spacing:.6px}
.rl-scroll{border-radius:9px}
.rl-tbl th{font-size:10px;letter-spacing:.35px;padding:11px 12px}
.rl-tbl td{font-size:12px;padding:10px 12px}
#ftp-last{font-size:12px!important;color:#66756a!important;margin:4px 0 12px!important}
#ftp-flash{border-radius:9px}
@media(max-width:1100px){.ftp-grid.g3{grid-template-columns:repeat(2,minmax(0,1fr))}.ftp-grid.g4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){
 .ftp-hero{padding:17px 16px}.ftp-grid,.ftp-grid.g3,.ftp-grid.g4{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
 .ftp-box{padding:10px 10px 9px}.ftp-prod{font-size:13px;margin-right:24px}
 .ftp-l{width:55%;font-size:8px;letter-spacing:0;padding:7px 2px 6px 0}
 .ftp-v{width:45%;font-size:12px}.ftp-v.ld{font-size:13px}.ftp-v.rl{font-size:12px}
 .ftp-st{font-size:9px;padding:5px 7px;gap:6px}.ftp-edit{width:25px;height:25px;top:8px;right:8px}
}
@media(max-width:360px){.ftp-grid,.ftp-grid.g3,.ftp-grid.g4{grid-template-columns:1fr}}
</style>
@if ($plannerReadOnly)
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.ftp-edit, #p1-role button, .p1-sec input, #p1-save, #p1-reset, #ftp-save, #ftp-dlg input, #ftp-dlg select').forEach(function (el) {
    el.disabled = true;
    el.setAttribute('aria-disabled', 'true');
  });
});
</script>
@endif

<section class="ftp-hero" aria-labelledby="ftp-main-title">
  <div class="ftp-hero-copy">
    <div class="ftp-eyebrow">PA FUEL 118 </div>
    <h2 id="ftp-main-title">Fuel Tank Loading Planner</h2>
  </div>
</section>
{!! tks_phase_switch_css() !!}
{!! tks_phase_switch_html($tksPhase) !!}
@if (app_is_monitoring_officer())
<div class="planner-viewonly" role="status"><span class="viewonly-icon" aria-hidden="true">&#128274;</span><div><strong>VIEW-ONLY ACCESS</strong>You can view tank information and switch between Phase 1 and Phase 2. Editing and saving configuration are restricted. Please contact an Administrator if changes are needed.</div></div>
@endif
<div id="ftp-flash"></div>
<p id="ftp-last" style="font-size:13px;color:#555;margin:0 0 12px"></p>

<div id="ph2" class="ph-sec" style="{!! $tksPhase === 2 ? '' : 'display:none' !!}"><!-- PHASE 2: the original planner, unchanged -->

@foreach (['product', 'source'] as $ftpGrp)
<div class="ftp-grp">{!! $ftpGrp === 'product' ? 'PRODUCT TANKS' : 'SOURCE TANKS (ETHANOL / CME)' !!}</div>
<div class="ftp-grid {!! $ftpGrp === 'product' ? 'g3' : 'g4' !!}">
@foreach ($tanks as $k => $t)<?php if ($t['kind'] !== $ftpGrp) { continue; } ?>
  <div class="ftp-box" style="--c:{{ $t['color'] }};--sc:{{ $t['kind'] === 'product' ? $tanks[$t['blend']['allowed'][0]]['color'] : $t['color'] }}" data-p="{{ $k }}">
    <button type="button" class="ftp-edit" title="Edit Tank Values" aria-label="Edit Tank Values">&#9998;</button>
    <div class="ftp-no">TANK {!! (int)$t['tank'] !!}</div>
    <div class="ftp-prod <?php $lbl = strtoupper((string)$t['label']);
        if (strpos($lbl, 'R95') !== false) echo 'fuel-r95';
        elseif (strpos($lbl, 'R91') !== false) echo 'fuel-r91';
        elseif (strpos($lbl, 'ETHANOL') !== false) echo 'fuel-ethanol';
        elseif (strpos($lbl, 'BIODIESEL') !== false) echo 'fuel-biodiesel';
        elseif (strpos($lbl, 'CME') !== false) echo 'fuel-cme'; ?>">{{ $t['label'] }}</div>
@if ($t['kind'] === 'source')
    <div class="ftp-badge">{{ $t['src'] === 'CME' ? 'CME SOURCE TANK' : 'ETHANOL SOURCE TANK' }}</div>
@else
    <div class="ftp-cfg"><span class="o-cfg"></span><small class="o-src"></small></div>
@endif
    <div class="ftp-l">CURRENT VOLUME</div><div class="ftp-v"><span class="o-cur">0</span> L</div>
    <div class="ftp-l">UNPUMPABLE LOAD</div><div class="ftp-v"><span class="o-unp">0</span> L</div>
    <div class="ftp-l">LOADABLE VOLUME</div><div class="ftp-v ld"><span class="o-lod">0</span> L</div>
    <div class="ftp-l">RECENT LOAD</div><div class="ftp-v rl"><span class="o-rec">0</span> L</div>
    <div class="ftp-l">ULLAGE</div><div class="ftp-v"><span class="o-ull">0</span> L</div>
    <div class="ftp-st"></div>
  </div>
@endforeach
</div>
@endforeach

<div class="rl-wrap">
  <h3 class="rl-title" id="rl-title">RECENT LOAD &mdash; OVERALL</h3>
  <div class="rl-filter" role="group" aria-label="Recent Loads date filter">
    <button type="button" class="rl-all rl-mode on" data-mode="specific" data-prefix="rl">SPECIFIC DATE</button>
    <button type="button" class="rl-all rl-mode" data-mode="range" data-prefix="rl">DATE RANGE</button>
    <label id="rl-from-label">Specific Date <input type="date" class="rl-date" id="rl-from" aria-label="Specific Date"></label>
    <label id="rl-to-label" style="display:none">To Date <input type="date" class="rl-date" id="rl-to" aria-label="To Date"></label>
    <button type="button" class="rl-apply" id="rl-apply">Apply Filter</button>
    <button type="button" class="rl-all" id="rl-all">OVERALL</button>
    <div class="rl-filter-error" id="rl-filter-error" role="alert"></div>
  </div>
  <div class="rl-scroll">
    <table class="rl-tbl" id="rl-tbl" aria-label="Recent load">
      <thead><tr>
        <th>LOADING TICKET</th><th>PLATE NUMBER</th><th>HAULER</th><th class="fuel-biodiesel">DIESEL</th><th class="fuel-r95">R95 PREMIUM</th><th class="fuel-r91">R91 UNLEADED</th><th class="rl-src fuel-ethanol">ETHANOL 22</th><th class="rl-src fuel-ethanol">ETHANOL 23</th><th class="rl-src fuel-cme">CME 24</th><th class="rl-src fuel-cme">CME 25</th><th>LOAD</th>
      </tr></thead>
      <tbody id="rl-body"></tbody>
      <tfoot id="rl-foot"></tfoot>
    </table>
  </div>
  
  <div class="rl-empty" id="rl-empty" style="display:none">No loads recorded yet.</div>
</div>
</div><!-- /ph2 -->

<div id="ph1" class="ph-sec" style="{!! $tksPhase === 1 ? '' : 'display:none' !!}"><!-- PHASE 1 -->
  <div class="p1-warn" id="p1-warn" style="display:none"></div>
  <div class="p1-success" id="p1-success" role="status" aria-live="polite" hidden><span class="p1-success-icon" aria-hidden="true">&#10003;</span><span>Phase 1 configuration saved successfully.</span></div>
  <div class="p1-cfg">
    <div class="p1-title">PHASE 1 TANK CONFIGURATION</div>

    <div class="p1-sec"><div class="p1-h">MOGAS TANK <small>SELECT ONE SOURCE TANK</small></div>
      <div class="ftp-ck" id="p1-o-MOGAS"></div><div class="p1-s" id="p1-s-MOGAS"></div>
      <div class="p1-lbls"><span class="p1-lb" id="p1-lb91" style="background:{{ $tksCol['R91'] }}"></span><span class="p1-lb" id="p1-lb95" style="background:{{ $tksCol['R95'] }}"></span></div></div>

    <div class="p1-sec"><div class="p1-h">ETHANOL TANK <small>SELECT ONE SOURCE TANK</small></div>
      <div class="ftp-ck" id="p1-o-ETHANOL"></div><div class="p1-s" id="p1-s-ETHANOL"></div>
     </div>

    <div class="p1-sec"><div class="p1-h">DIESEL TANK <small>SELECT ONE SOURCE TANK</small></div>
      <div class="ftp-ck" id="p1-o-DIESEL"></div><div class="p1-s" id="p1-s-DIESEL"></div>
      </div>

    <div class="p1-sec"><div class="p1-h">CME TANK <small>TANK 16 OR TANK 9</small></div>
      <div class="ftp-ck" id="p1-o-CME"></div><div class="p1-s" id="p1-s-CME"></div></div>

    <div class="p1-sec"><div class="p1-h">TANK 9 ROLE <small>ONE ROLE AT A TIME</small></div>
      <div class="p1-role" id="p1-role"><button type="button" data-r="MOGAS" style="--rc:{{ $tksCol['R91'] }}">MOGAS</button><button type="button" data-r="ETHANOL" style="--rc:{{ $tksCol['ETH'] }}">ETHANOL</button><button type="button" data-r="DIESEL" style="--rc:{{ $tksCol['DSL'] }}">DIESEL</button><button type="button" data-r="CME" style="--rc:{{ $tksCol['CME'] }}">CME</button></div>
    </div>

    <div class="p1-sec"><div class="p1-h">BLEND PERCENTAGES </div>
      <div style="overflow-x:auto"><table class="p1-pct"><thead><tr><th>PRODUCT</th><th>PRODUCT %</th><th>SOURCE %</th><th>TOTAL</th></tr></thead><tbody>
        <tr><td style="color:{{ $tksCol['R95'] }}">R95 <span style="color:#6b7280;font-weight:600">(MOGAS + <span style="color:{{ $tksCol['ETH'] }}">ETHANOL</span>)</span></td><td><input type="text" inputmode="decimal" id="p1-pp-R95" autocomplete="off"> %</td><td><input type="text" inputmode="decimal" id="p1-sp-R95" autocomplete="off"> %</td><td id="p1-t-R95"></td></tr>
        <tr><td style="color:{{ $tksCol['R91'] }}">R91 <span style="color:#6b7280;font-weight:600">(MOGAS + <span style="color:{{ $tksCol['ETH'] }}">ETHANOL</span>)</span></td><td><input type="text" inputmode="decimal" id="p1-pp-R91" autocomplete="off"> %</td><td><input type="text" inputmode="decimal" id="p1-sp-R91" autocomplete="off"> %</td><td id="p1-t-R91"></td></tr>
        <tr><td style="color:{{ $tksCol['DSL'] }}">DIESEL <span style="color:#6b7280;font-weight:600">(DIESEL + <span style="color:{{ $tksCol['CME'] }}">CME</span>)</span></td><td><input type="text" inputmode="decimal" id="p1-pp-ADO" autocomplete="off"> %</td><td><input type="text" inputmode="decimal" id="p1-sp-ADO" autocomplete="off"> %</td><td id="p1-t-ADO"></td></tr>
      </tbody></table></div>
  </div>

    <div class="ftp-err" id="p1-err"></div>
    <div class="ftp-act"><button type="button" class="btn g" id="p1-reset">DISCARD CHANGES</button><button type="button" class="btn" id="p1-save">SAVE PHASE 1 CONFIGURATION</button></div>
  </div>

  <div class="ftp-grp">PHASE 1 ACTIVE TANKS</div>
  <div class="ftp-grid g4" id="p1-active"></div>
  <div class="ftp-grp">OTHER PHASE 1 TANKS (NOT SELECTED)</div>
  <div class="ftp-grid g4" id="p1-other">
@foreach ($tanks as $k => $t)<?php if ($t['kind'] !== 'p1') { continue; } ?>
    <div class="ftp-box" style="--c:{{ $t['color'] }}" data-p="{{ $k }}">
      <button type="button" class="ftp-edit" title="Edit Tank Values" aria-label="Edit Tank Values">&#9998;</button>
      <div class="ftp-no">TANK {!! (int)$t['tank'] !!}</div>
      <div class="ftp-prod o-role">{{ $t['label'] }}</div>
      <div class="ftp-tags o-tags"></div>
      <div class="ftp-cfg"><span class="o-cfg"></span><small class="o-src"></small></div>
      <div class="ftp-l">CURRENT VOLUME</div><div class="ftp-v"><span class="o-cur">0</span> L</div>
      <div class="ftp-l">UNPUMPABLE LOAD</div><div class="ftp-v"><span class="o-unp">0</span> L</div>
      <div class="ftp-l">LOADABLE VOLUME</div><div class="ftp-v ld"><span class="o-lod">0</span> L</div>
      <div class="ftp-l">RECENT LOAD</div><div class="ftp-v rl"><span class="o-rec">0</span> L</div>
      <div class="ftp-l">ULLAGE</div><div class="ftp-v"><span class="o-ull">0</span> L</div>
      <div class="ftp-st"></div>
    </div>
@endforeach
  </div>

  <div class="rl-wrap">
    <h3 class="rl-title" id="rl1-title">RECENT LOAD &mdash; PHASE 1 &mdash; OVERALL</h3>
    <div class="rl-filter" role="group" aria-label="Phase 1 Recent Loads date filter">
      <button type="button" class="rl-all rl-mode on" data-mode="specific" data-prefix="rl1">SPECIFIC DATE</button>
      <button type="button" class="rl-all rl-mode" data-mode="range" data-prefix="rl1">DATE RANGE</button>
      <label id="rl1-from-label">Specific Date <input type="date" class="rl-date" id="rl1-from" aria-label="Specific Date - Phase 1"></label>
      <label id="rl1-to-label" style="display:none">To Date <input type="date" class="rl-date" id="rl1-to" aria-label="To Date - Phase 1"></label>
      <button type="button" class="rl-apply" id="rl1-apply">Apply Filter</button>
      <button type="button" class="rl-all" id="rl1-all">OVERALL</button>
      <div class="rl-filter-error" id="rl1-filter-error" role="alert"></div>
    </div>
    <div class="rl-scroll">
      <table class="rl-tbl rl1" id="rl1-tbl" aria-label="Recent load - phase 1">
        <thead><tr>
          <th>LOADING TICKET</th><th>PLATE NUMBER</th><th>HAULER</th><th class="fuel-mogas">MOGAS</th><th class="fuel-ethanol">ETHANOL</th><th class="fuel-biodiesel">DIESEL</th><th class="fuel-cme">CME</th><th>LOAD</th>
        </tr></thead>
        <tbody id="rl1-body"></tbody>
        <tfoot id="rl1-foot"></tfoot>
      </table>
    </div>
    <div class="rl-empty" id="rl1-empty" style="display:none">No Phase 1 loads recorded yet.</div>
  </div>
</div><!-- /ph1 -->

<div class="ftp-ov" id="ftp-ov">
  <div class="ftp-dlg" id="ftp-dlg" role="dialog" aria-modal="true">
    <button type="button" class="ftp-x" id="ftp-x" aria-label="Close">&#10005;</button>
    <h3 id="ftp-title">EDIT TANK</h3><div class="p" id="ftp-prodname"></div>
    <label for="ftp-safe">SET SAFE FILL VOLUME</label>
    <div class="ftp-in"><input type="text" inputmode="numeric" id="ftp-safe" autocomplete="off"> L</div>
    <label for="ftp-cur">CURRENT VOLUME</label>
    <div class="ftp-in"><input type="text" inputmode="numeric" id="ftp-cur" autocomplete="off"> L</div>
    <label for="ftp-unp">UNPUMPABLE LOAD (PROTECTED MINIMUM)</label>
    <div class="ftp-in"><input type="text" inputmode="numeric" id="ftp-unp" autocomplete="off"> L</div>
    <div class="ftp-hint">Loadable volume = current volume &minus; unpumpable load (never below 0). Nothing can be loaded below this level.</div>
    <div class="ftp-bl" id="ftp-bl" style="display:none">
      <div class="ftp-bt" id="ftp-bt"></div>
      <label for="ftp-pp" id="ftp-l-pp">PRODUCT %</label>
      <div class="ftp-in pct"><input type="text" inputmode="decimal" id="ftp-pp" autocomplete="off"> %</div>
      <label for="ftp-sp" id="ftp-l-sp">SOURCE %</label>
      <div class="ftp-in pct"><input type="text" inputmode="decimal" id="ftp-sp" autocomplete="off"> %</div>
      <label id="ftp-l-st">SOURCE TANK</label>
      <div class="ftp-ck" id="ftp-ck"></div>
      <div class="ftp-sel" id="ftp-sel"></div>
      <div class="ftp-hint">Select ONE source tank. The source % is deducted from that tank only. A source tank is not needed when the source % is 0.</div>
    </div>
    <div class="ftp-err" id="ftp-err"></div>
    <div class="ftp-act"><button type="button" class="btn g" id="ftp-cancel">CANCEL</button><button type="button" class="btn" id="ftp-save">SAVE</button></div>
  </div>
</div>

<div class="save-confirm-ov" id="save-confirm-ov" aria-hidden="true">
  <section class="save-confirm-card" role="dialog" aria-modal="true" aria-labelledby="save-confirm-title" aria-describedby="save-confirm-desc">
    <div class="save-confirm-icon" aria-hidden="true">✓</div>
    <h3 id="save-confirm-title">Confirm Configuration Save</h3>
    <p id="save-confirm-desc">Are you sure you want to save these configuration changes? The updated values will be applied to the Fuel Tank Loading Planner.</p>
    <div class="save-confirm-actions">
      <button type="button" class="save-confirm-cancel" id="save-confirm-cancel">CANCEL</button>
      <button type="button" class="save-confirm-yes" id="save-confirm-yes">YES, SAVE CONFIGURATION</button>
    </div>
  </section>
</div>

<script>
(function(){
  var CFG={!! json_encode($cfg) !!}, CSRF={!! json_encode(app_csrf()) !!}, STATE={!! json_encode($tksInit) !!}, LOADS={!! json_encode(rls_all()) !!}, COL={!! json_encode($tksCol) !!};
  var editing=null, busy=false, D=null, p1Dirty=false, swBusy=false, flashT=null;
  var p1ConfirmApproved=false, tankConfirmApproved=false, pendingSaveConfirm=null;
  function askSaveConfirmation(title, message, actionLabel, callback){
    var ov=document.getElementById('save-confirm-ov');
    document.getElementById('save-confirm-title').textContent=title;
    document.getElementById('save-confirm-desc').textContent=message;
    document.getElementById('save-confirm-yes').textContent=actionLabel;
    pendingSaveConfirm=callback; ov.classList.add('on'); ov.setAttribute('aria-hidden','false');
    document.getElementById('save-confirm-cancel').focus();
  }
  function closeSaveConfirmation(confirmed){
    var ov=document.getElementById('save-confirm-ov'), cb=pendingSaveConfirm;
    ov.classList.remove('on'); ov.setAttribute('aria-hidden','true'); pendingSaveConfirm=null;
    if(confirmed&&typeof cb==='function') cb();
  }
  document.getElementById('save-confirm-cancel').addEventListener('click',function(){closeSaveConfirmation(false);});
  document.getElementById('save-confirm-yes').addEventListener('click',function(){closeSaveConfirmation(true);});
  document.getElementById('save-confirm-ov').addEventListener('mousedown',function(e){if(e.target===this) closeSaveConfirmation(false);});

  /* The planner switch changes only which configuration panel is shown. It must never change the shared active ticket phase. */
  var viewPhase=(STATE.phase===1)?1:2;
  var P1_ORDER=['MOGAS','ETHANOL','DIESEL','CME'], P1_PRODS=['R95','R91','ADO'];
  function fmt(n){ return Number(n).toLocaleString('en-US'); }
  function num(v){ var d=String(v||'').replace(/\D/g,''); return d?parseInt(d,10):0; }   /* "-" is stripped: no negatives */
  function qty(n){ n=Number(n)||0; return n>0?fmt(n)+' L':'\u2014'; }                  /* 0 -> em dash */

  function render(){
    Object.keys(CFG).forEach(function(k){
      var b=document.querySelector('.ftp-box[data-p="'+k+'"]'), t=STATE.tanks[k];
      b.querySelector('.o-cur').textContent=fmt(t.current);
      b.querySelector('.o-unp').textContent=fmt(t.unpumpable);
      b.querySelector('.o-lod').textContent=fmt(t.loadable);
      b.querySelector('.o-rec').textContent=(t.recent>0?'-':'')+fmt(t.recent);
      b.querySelector('.o-ull').textContent=fmt(t.ullage);
      var st=b.querySelector('.ftp-st'); st.className='ftp-st '+t.cls; st.textContent=t.status;
      var c=STATE.cfg&&STATE.cfg[k], o=b.querySelector('.o-cfg');
      if(c&&o){ o.textContent=c.text; b.querySelector('.o-src').textContent='Source: '+c.source_text; }
    });
    document.getElementById('ftp-last').textContent=STATE.last>0?('Last ticket applied to tanks: #'+STATE.last):'';
    renderPhase(); renderP1(); renderFilters(); renderLoads(); renderLoads1();
  }

  /* ===== PHASE SWITCH + PHASE 1 (all data comes from the server state; nothing is stored in the browser) ===== */
  function $(id){ return document.getElementById(id); }
  function flash(m){ var f=$('ftp-flash'); f.textContent=m; f.className='ftp-flash'; clearTimeout(flashT); flashT=setTimeout(function(){ f.textContent=''; f.className=''; },3500); }
  function renderPhase(){
    var ph=(viewPhase===1)?1:2;
    var entering=($('ph'+ph).style.display==='none');   /* the panel that is about to appear plays the enter animation */
    PhSwitch.set(ph);
    $('ph1').style.display=(ph===1)?'':'none'; $('ph2').style.display=(ph===2)?'':'none';
    if(entering) PhSwitch.enter($('ph'+ph));
  }
  function tankBox(k){ return document.querySelector('.ftp-box[data-p="'+k+'"]'); }
  function renderP1(){
    var p=STATE.p1; if(!p) return;
    var act=$('p1-active'), oth=$('p1-other'), keys=Object.keys(p.meta), actKeys=p.active_tanks.map(function(a){ return a.key; });
    actKeys.forEach(function(k){ act.appendChild(tankBox(k)); });
    keys.filter(function(k){ return actKeys.indexOf(k)<0; }).sort(function(a,b){ return p.meta[a].tank-p.meta[b].tank; }).forEach(function(k){ oth.appendChild(tankBox(k)); });
    keys.forEach(function(k){
      var m=p.meta[k], b=tankBox(k), on=actKeys.indexOf(k)>=0, tg=b.querySelector('.o-tags'), oc=b.querySelector('.o-cfg'), os=b.querySelector('.o-src');
      function tag(t,c){ var s=document.createElement('span'); s.className='ftp-tag'; s.style.background=c; s.textContent=t; tg.appendChild(s); }
      b.style.setProperty('--c',m.color);
      b.classList.toggle('mogas',m.role==='MOGAS'); b.classList.toggle('off',!on);
      b.querySelector('.o-role').textContent=m.label;
      tg.textContent='';
      if(on&&m.role==='MOGAS'){ tag('R91 \u2192 Tank '+m.tank,COL.R91); tag('R95 \u2192 Tank '+m.tank,COL.R95); }
      else if(on){ tag('SELECTED',m.color); }
      else { tag('NOT SELECTED','#9ca3af'); }
      if(m.flex) tag('FLEX TANK \u00b7 '+m.role,m.color);
      oc.textContent=''; os.textContent='';
      if(on&&m.role==='MOGAS'){ oc.textContent='R95: '+p.cfg.R95.text; os.textContent='R91: '+p.cfg.R91.text+' \u00b7 Source: '+p.cfg.R95.source_text; }
      else if(on&&m.role==='DIESEL'){ oc.textContent=p.cfg.ADO.text; os.textContent='Source: '+p.cfg.ADO.source_text; }
      else if(on&&m.role==='ETHANOL'){ oc.textContent='Source for R91 and R95'; }
      else if(on&&m.role==='CME'){ oc.textContent='Source for DIESEL'; }
    });
    var w=$('p1-warn'), msg='';
    if(!p.set) msg={!! json_encode($plannerReadOnly ? 'PHASE 1 tank configuration has not been saved yet. This account is view-only. Please contact an Administrator to configure Phase 1.' : 'PHASE 1 tank configuration has not been saved yet. Review the selections below and press SAVE PHASE 1 CONFIGURATION. Tickets cannot be created in Phase 1 until it is saved.') !!};
    else if(p.problem) msg={!! json_encode($plannerReadOnly ? 'PHASE 1 tank configuration is invalid: ' : 'PHASE 1 tank configuration is invalid: ') !!}+p.problem+{!! json_encode($plannerReadOnly ? '. Please contact an Administrator to correct it.' : ' Save it again.') !!};
    w.textContent=msg; w.style.display=msg?'':'none';
    syncDraft(); renderPanel();
  }
  function syncDraft(){
    if(p1Dirty&&D) return;                     /* never overwrite what the admin is typing (polling) */
    var p=STATE.p1; D={MOGAS:p.sel.MOGAS,ETHANOL:p.sel.ETHANOL,DIESEL:p.sel.DIESEL,CME:p.sel.CME,t9:p.t9,pct:{}};
    P1_PRODS.forEach(function(k){ D.pct[k]={prod:pct(p.pct[k].prod),src:pct(p.pct[k].src)}; });
    P1_PRODS.forEach(function(k){ $('p1-pp-'+k).value=D.pct[k].prod; $('p1-sp-'+k).value=D.pct[k].src; totalTxt(k); });
  }
  function gcol(g){ return g==='MOGAS'?COL.R91:(g==='ETHANOL'?COL.ETH:(g==='DIESEL'?COL.DSL:COL.CME)); }
  function renderPanel(){
    var G=STATE.p1.groups;
    P1_ORDER.forEach(function(g){
      var box=$('p1-o-'+g), list=G[g].filter(function(n){ return n!==9||D.t9===g; });   /* Tank 9 only under its CURRENT role */
      box.textContent='';
      if(D[g]!==null&&list.indexOf(D[g])<0) D[g]=null;
      list.forEach(function(n){
        var l=document.createElement('label'), i=document.createElement('input');
        l.className='sc'; l.style.setProperty('--c',gcol(g));
        i.type='radio'; i.name='p1-'+g; i.value=n; i.checked=(D[g]===n);
        i.addEventListener('change',function(){ D[g]=n; p1Dirty=true; updateSel(); });
        l.appendChild(i); l.appendChild(document.createTextNode('Tank '+n+(n===9?' (FLEX)':''))); box.appendChild(l);
      });
    });
    document.querySelectorAll('#p1-role button').forEach(function(b){ b.classList.toggle('on',b.getAttribute('data-r')===D.t9); });
    updateSel();
  }
  function updateSel(){
    P1_ORDER.forEach(function(g){
      var st=$('p1-s-'+g), ok=(D[g]!==null);
      st.textContent=ok?('Selected: Tank '+D[g]):'SELECT ONE SOURCE TANK'; st.style.color=ok?gcol(g):'#b91c1c';
    });
    $('p1-lb91').textContent='R91 \u2192 '+(D.MOGAS!==null?'Tank '+D.MOGAS:'\u2014');
    $('p1-lb95').textContent='R95 \u2192 '+(D.MOGAS!==null?'Tank '+D.MOGAS:'\u2014');   /* the SAME tank */
    $('p1-reset').style.visibility=p1Dirty?'visible':'hidden';
  }
  var PCT_RE=/^\d{1,3}(\.\d{1,2})?$/;
  function totalTxt(k){
    var a=D.pct[k].prod, b=D.pct[k].src, el=$('p1-t-'+k);
    if(!PCT_RE.test(a)||!PCT_RE.test(b)){ el.textContent='\u2014'; el.style.color='#b91c1c'; return; }
    var t=Math.round(parseFloat(a)*100)+Math.round(parseFloat(b)*100);
    el.textContent=pct(t/100)+'%'; el.style.color=(t===10000)?'#166534':'#b91c1c';
  }
  document.querySelectorAll('#p1-role button').forEach(function(b){ b.addEventListener('click',function(){
    var r=b.getAttribute('data-r'); if(!D||D.t9===r) return; $('p1-success').hidden=true;
    var lost=[]; D.t9=r; p1Dirty=true;
    P1_ORDER.forEach(function(g){ if(g!==r&&D[g]===9){ D[g]=null; lost.push(g); } });   /* Tank 9 keeps ONE role: drop it from every other group */
    renderPanel();
    $('p1-err').textContent=lost.length?('Tank 9 is now '+r+' and is no longer available for '+lost.join(' / ')+'. Select another tank.'):'';
  }); });
  P1_PRODS.forEach(function(k){ ['prod','src'].forEach(function(f){
    var el=$('p1-'+(f==='prod'?'pp':'sp')+'-'+k);
    el.addEventListener('input',function(){
      if(!D) return;
      var value=el.value.trim(), other=(f==='prod'?'src':'prod'); $('p1-success').hidden=true;
      D.pct[k][f]=value;
      /* Keep product + source at exactly 100%. Example: 91.4 automatically gives 8.6. */
      if(value!=='' && /^\d{1,3}(\.\d{1,2})?$/.test(value) && parseFloat(value)<=100){
        var complement=Math.round((100-parseFloat(value))*100)/100;
        D.pct[k][other]=complement.toFixed(2).replace(/\.?0+$/,'');
        $('p1-'+(other==='prod'?'pp':'sp')+'-'+k).value=D.pct[k][other];
      }
      p1Dirty=true; totalTxt(k); updateSel();
    });
  }); });
  $('p1-reset').addEventListener('click',function(){ $('p1-success').hidden=true; p1Dirty=false; D=null; $('p1-err').textContent=''; syncDraft(); renderPanel(); });
  $('p1-save').addEventListener('click',saveP1);
  function saveP1(){
    if(busy||!D) return;
    var err=$('p1-err'), i, k;
    for(i=0;i<P1_ORDER.length;i++){ if(D[P1_ORDER[i]]===null){ err.textContent='Select one '+P1_ORDER[i]+' tank.'; return; } }
    for(i=0;i<P1_PRODS.length;i++){
      k=P1_PRODS[i]; var a=D.pct[k].prod, b=D.pct[k].src;
      if(!PCT_RE.test(a)||!PCT_RE.test(b)){ err.textContent='Percentages must be numeric and cannot be negative.'; return; }
      var t=Math.round(parseFloat(a)*100)+Math.round(parseFloat(b)*100);
      if(parseFloat(a)>100||parseFloat(b)>100){ err.textContent='Each percentage must be between 0% and 100%.'; return; }
      if(t!==10000){ err.textContent='Product % + Source % must equal exactly 100% for '+(k==='ADO'?'DIESEL':k)+'.'; return; }
    }
    if(!p1ConfirmApproved){
      askSaveConfirmation('Save Phase 1 Configuration?','Please confirm that the tank selections and blend percentages are correct. Saving will apply these settings to Phase 1.','YES, SAVE PHASE 1',function(){p1ConfirmApproved=true;saveP1();});
      return;
    }
    p1ConfirmApproved=false;
    var fd=new FormData(); fd.append('csrf',CSRF); fd.append('action','save_phase1');
    fd.append('mogas',D.MOGAS); fd.append('ethanol',D.ETHANOL); fd.append('diesel',D.DIESEL); fd.append('cme',D.CME); fd.append('t9',D.t9);
    P1_PRODS.forEach(function(x){ fd.append('pct['+x+'][prod]',D.pct[x].prod); fd.append('pct['+x+'][src]',D.pct[x].src); });
    busy=true; err.textContent='';
    fetch(location.pathname,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
      busy=false;
      if(j.ok){ STATE=j.state; if(j.loads) LOADS=j.loads; p1Dirty=false; D=null; render(); $('p1-success').hidden=false; $('p1-success').scrollIntoView({behavior:'smooth',block:'nearest'}); flash('Phase 1 configuration saved.'); } else { err.textContent=j.error||'Could not save.'; }
    }).catch(function(){ busy=false; err.textContent='Could not save. Check the connection to the server.'; });
  }
  /* Configuration-only swap: no request is sent and the shared active phase / Loading Ticket state is untouched. */
  var phCap=document.querySelector('#ph-sw .ph-cap');
  if(phCap) phCap.textContent='CONFIGURATION VIEW:';
  $('ph-btn').addEventListener('click',function(){
    if(swBusy||busy) return;
    if(p1Dirty&&viewPhase===1&&!confirm('You have unsaved Phase 1 configuration changes. Switch configuration view anyway? The unsaved edits will remain unsaved.')) return;
    swBusy=true;
    var btn=this, msg=$('ph-msg'), next=(viewPhase===1)?2:1;
    btn.disabled=true; msg.textContent='';
    PhSwitch.busy(true); PhSwitch.set(next);
    viewPhase=next;
    renderPhase();
    flash('Showing PHASE '+viewPhase+' configuration only. The active loading phase and Loading Ticket are unchanged.');
    msg.textContent='Configuration view only; active phase unchanged.';
    setTimeout(function(){ swBusy=false; btn.disabled=false; PhSwitch.busy(false); },450);
  });

  /* ===== RECENT LOAD DATE FILTER (shared by both phases; display-only, stored records are never changed) =====
     OVERALL is opt-in. Otherwise the inclusive From/To range is applied to both tables.
     Initial dates come from PHP date() using the server's configured timezone. */
  var SEL_FROM={!! json_encode($plannerToday) !!}, SEL_TO={!! json_encode($plannerToday) !!}, SEL_OVERALL=false, SEL_MODE='specific';
  var MONTHS=['January','February','March','April','May','June','July','August','September','October','November','December'];
  function dLabel(d){ var m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(d||''); return m?(MONTHS[+m[2]-1]+' '+(+m[3])+', '+m[1]):''; }   /* no Date object: no time-zone shifting */
  function tLabel(t){ var m=/^(\d{2}):(\d{2})/.exec(t||''); if(!m) return ''; var h=+m[1]; return ((h%12)||12)+':'+m[2]+' '+(h<12?'AM':'PM'); }
  function allDates(){ var s={}; (Array.isArray(LOADS)?LOADS:[]).forEach(function(r){ if(r.date) s[r.date]=1; }); return Object.keys(s).sort().reverse(); }
  function inSel(r){
    if(SEL_OVERALL) return true;
    if(!r.date) return false;
    return (!SEL_FROM||r.date>=SEL_FROM)&&(!SEL_TO||r.date<=SEL_TO);
  }
  function selName(){
    if(SEL_OVERALL) return 'OVERALL';
    if(SEL_FROM&&SEL_TO) return SEL_FROM===SEL_TO?dLabel(SEL_FROM).toUpperCase():(dLabel(SEL_FROM)+' – '+dLabel(SEL_TO)).toUpperCase();
    if(SEL_FROM) return 'FROM '+dLabel(SEL_FROM).toUpperCase();
    if(SEL_TO) return 'THROUGH '+dLabel(SEL_TO).toUpperCase();
    return 'NO DATE FILTER';
  }
  function addWhen(td,r){   /* include dates in overall/range views; selected single-day view stays compact */
    var showDate=SEL_OVERALL||(!SEL_FROM||!SEL_TO||SEL_FROM!==SEL_TO);
    var s=(showDate&&r.date?dLabel(r.date)+' · ':'')+tLabel(r.time); if(!s) return;
    td.classList.add('rl-tk'); var d=document.createElement('div'); d.className='d'; d.textContent=s; td.appendChild(d);
  }
  function renderFilters(){
    [['rl-from','rl-to','rl-all','rl'],['rl1-from','rl1-to','rl1-all','rl1']].forEach(function(p){
      $(p[0]).value=SEL_FROM;
      $(p[1]).value=SEL_TO;
      $(p[2]).classList.toggle('on',SEL_OVERALL);
      $(p[3]+'-from-label').firstChild.textContent=SEL_MODE==='specific'?'Specific Date ':'From Date ';
      $(p[3]+'-to-label').style.display=SEL_MODE==='range'&&!SEL_OVERALL?'':'none';
      $(p[3]+'-from-label').style.display=SEL_OVERALL?'none':'';
      document.querySelectorAll('.rl-mode[data-prefix="'+p[3]+'"]').forEach(function(b){ b.classList.toggle('on',!SEL_OVERALL&&b.getAttribute('data-mode')===SEL_MODE); });
    });
  }
  function applySel(from,to,errorId){
    from=String(from||'').trim(); to=String(to||'').trim();
    var validDate=function(v){ return v===''||/^\d{4}-\d{2}-\d{2}$/.test(v); };
    if(!validDate(from)||!validDate(to)){ $(errorId).textContent='Please enter valid dates.'; return; }
    if(SEL_MODE==='specific'){ to=from; }
    if(!from&&!to){ $(errorId).textContent='Choose a date, select a date range, or choose OVERALL to view all records.'; return; }
    if(from&&to&&from>to){ $(errorId).textContent='From Date cannot be later than To Date.'; return; }
    SEL_FROM=from; SEL_TO=to; SEL_OVERALL=false;
    $('rl-filter-error').textContent=''; $('rl1-filter-error').textContent='';
    renderFilters(); renderLoads(); renderLoads1();
  }
  function chooseMode(mode){
    SEL_MODE=mode; SEL_OVERALL=false;
    if(mode==='specific'){
      var chosen=SEL_FROM||SEL_TO||{!! json_encode($plannerToday) !!};
      SEL_FROM=chosen; SEL_TO=chosen;
    } else if(!SEL_FROM&&!SEL_TO){ SEL_FROM={!! json_encode($plannerToday) !!}; SEL_TO={!! json_encode($plannerToday) !!}; }
    $('rl-filter-error').textContent=''; $('rl1-filter-error').textContent='';
    renderFilters(); renderLoads(); renderLoads1();
  }
  function setOverall(){ SEL_OVERALL=true; $('rl-filter-error').textContent=''; $('rl1-filter-error').textContent=''; renderFilters(); renderLoads(); renderLoads1(); }
  [['rl-apply','rl-from','rl-to','rl-filter-error'],['rl1-apply','rl1-from','rl1-to','rl1-filter-error']].forEach(function(p){
    $(p[0]).addEventListener('click',function(){ applySel($(p[1]).value,$(p[2]).value,p[3]); });
    [p[1],p[2]].forEach(function(id){ $(id).addEventListener('keydown',function(e){ if(e.key==='Enter'){ e.preventDefault(); applySel($(p[1]).value,$(p[2]).value,p[3]); } }); });
  });
  document.querySelectorAll('.rl-mode').forEach(function(b){ b.addEventListener('click',function(){ chooseMode(b.getAttribute('data-mode')); }); });
  ['rl-all','rl1-all'].forEach(function(id){ $(id).addEventListener('click',setOverall); });

  /* PHASE 1 RECENT LOAD: quantities as stored + the physical tank that was used at the time of the load (never taken from today's configuration) */
  function renderLoads1(){
    var body=$('rl1-body'), foot=$('rl1-foot'), tbl=$('rl1-tbl'), empty=$('rl1-empty');
    var rows=(Array.isArray(LOADS)?LOADS:[]).filter(function(r){ return r.phase===1&&inSel(r); }), tot={mogas:0,xe:0,bio:0,xc:0}, all=0;   /* only records matching the shared date filter */
    $('rl1-title').textContent='RECENT LOAD \u2014 PHASE 1 \u2014 '+selName();
    empty.textContent=SEL_OVERALL?'No Phase 1 loads recorded yet.':'No Phase 1 loads found for the selected date or range ('+selName()+').';   /* Phase 1 display categories: MOGAS (= R91 + R95), ETHANOL, DIESEL, CME */
    body.textContent=''; foot.textContent='';
    tbl.style.display=rows.length?'':'none'; empty.style.display=rows.length?'none':'';
    function td(tr,main,sub,cls,color){
      var c=document.createElement('td'); if(cls) c.className=cls; if(color) c.style.setProperty('--c',color);
      if(sub){ c.className+=' rl-prod'; var q=document.createElement('div'); q.className='q'; q.textContent=main; c.appendChild(q); var n=document.createElement('div'); n.className='n'; n.textContent=sub; c.appendChild(n); }
      else c.textContent=main;
      tr.appendChild(c); return c;
    }
    function tk(n){ return n?('Tank '+n):''; }
    rows.forEach(function(r){
      var cf=r.cfg||{}, us=cf.used||{}, tr=document.createElement('tr'), sum=0;
      var mogas=(Number(r.r91)||0)+(Number(r.r95)||0);   /* Phase 1: one physical MOGAS tank serves R91 and R95; stored r91 / r95 stay untouched */
      var v={mogas:mogas,xe:Number(r.xe)||0,bio:Number(r.bio)||0,xc:Number(r.xc)||0};
      ['mogas','xe','bio','xc'].forEach(function(f){ tot[f]+=v[f]; sum+=v[f]; });
      all+=sum;
      addWhen(td(tr,r.ticket?('#'+r.ticket):'',''),r);
      td(tr,r.plate,''); td(tr,r.hauler,'');
      td(tr,qty(v.mogas),(v.mogas>0?tk(us.mogas||cf.mogas):''),'fuel-mogas'+(v.mogas>0?'':' rl-none'));
      td(tr,qty(v.xe),(v.xe>0?tk(us.ethanol||cf.ethanol):''),'fuel-ethanol'+(v.xe>0?'':' rl-none'));
      td(tr,qty(v.bio),(v.bio>0?tk(us.diesel||cf.diesel):''),'fuel-biodiesel'+(v.bio>0?'':' rl-none'));
      td(tr,qty(v.xc),(v.xc>0?tk(us.cme||cf.cme):''),'fuel-cme'+(v.xc>0?'':' rl-none'));
      td(tr,qty(sum),'','rl-load');
      body.appendChild(tr);
    });
    if(rows.length){
      var f=document.createElement('tr');
      ['TOTAL','','',qty(tot.mogas),qty(tot.xe),qty(tot.bio),qty(tot.xc),qty(all)].forEach(function(x){ var c=document.createElement('td'); c.textContent=x; f.appendChild(c); });
      foot.appendChild(f);
    }
  }

  /* RECENT LOAD table: built with textContent only (safe against HTML in plate/hauler names).
     LOAD = Biodiesel + R95 + R91 + Ethanol 22/23 + CME 24/25 = the physical loaded volume
     (source litres are already inside the blend, so they are never added on top of the ticket total). */
  var RL_KEYS=['bio','r95','r91','e22','e23','c24','c25'];
  var RL_COL={e22:CFG.E22.color,e23:CFG.E23.color,c24:CFG.C24.color,c25:CFG.C25.color};   /* ethanol = dark blue, CME = brown */
  /* Product names that used a source tank on this ticket, from the stored product->source split (r.uses).
     Order is fixed R95, R91, DIESEL; returns '' for rows saved before the split was stored. */
  var PN={R95:'R95',R91:'R91',ADO:'ADO'}, PORDER=['R95','R91','ADO'];
  function srcProducts(r,key){
    if(!Array.isArray(r.uses)) return '';
    var seen={}; r.uses.forEach(function(u){ if(String(u.s).toLowerCase()===key&&Number(u.q)>0&&PN[u.p]) seen[u.p]=1; });
    return PORDER.filter(function(p){ return seen[p]; }).map(function(p){ return PN[p]; }).join(' & ');
  }
  function renderLoads(){
    var body=document.getElementById('rl-body'), foot=document.getElementById('rl-foot'), tbl=document.getElementById('rl-tbl'), empty=document.getElementById('rl-empty');
    var rows=(Array.isArray(LOADS)?LOADS:[]).filter(function(r){ return r.phase!==1&&inSel(r); }), tot={}, all=0;   /* Phase 2 table: Phase 2 rows + rows saved before phases existed; shared date filter applies */
    document.getElementById('rl-title').textContent='RECENT LOAD \u2014 '+selName();
    empty.textContent=SEL_OVERALL?'No loads recorded yet.':'No loads found for the selected date or range ('+selName()+').';
    RL_KEYS.forEach(function(k){ tot[k]=0; });
    body.textContent=''; foot.textContent='';
    tbl.style.display=rows.length?'':'none';
    empty.style.display=rows.length?'none':'';
    rows.forEach(function(r){
      var v=RL_KEYS.map(function(k){ var n=Number(r[k])||0; tot[k]+=n; return n; }), sum=v.reduce(function(a,b){return a+b;},0), tr=document.createElement('tr');
      all+=sum;
      var cells=[[r.ticket?('#'+r.ticket):'',''],[r.plate,''],[r.hauler,'']];
      v.forEach(function(n,i){ var key=RL_KEYS[i]; var cls=(n>0?'':'rl-none'); if(key==='r95') cls+=' fuel-r95'; if(key==='r91') cls+=' fuel-r91'; if(key==='bio') cls+=' fuel-biodiesel'; if(key==='e22'||key==='e23') cls+=' fuel-ethanol'; if(key==='c24'||key==='c25') cls+=' fuel-cme'; cells.push([qty(n),RL_COL[key]?('rl-src'+(n>0?' on':' rl-none'))+' '+cls:cls,RL_COL[key],key]); });
      cells.push([qty(sum),'rl-load']);
      cells.forEach(function(c,ci){
        var td=document.createElement('td'), key=c[3], n=key?(Number(r[key])||0):0;
        if(c[1]) td.className=c[1]; if(c[2]) td.style.setProperty('--c',c[2]);
        if(key&&RL_COL[key]&&n>0){           /* Ethanol / CME: quantity on top, product(s) that used it underneath (fits the column) */
          td.className+=' rl-prod';
          var q=document.createElement('div'); q.className='q'; q.textContent=qty(n); td.appendChild(q);
          var pr=srcProducts(r,key);
          if(pr){ var nm=document.createElement('div'); nm.className='n'; nm.textContent=pr; td.appendChild(nm); }
        } else { td.textContent=c[0]; if(ci===0) addWhen(td,r); }   /* R91 / R95 / DIESEL: quantity only, the column header already names the product */
        tr.appendChild(td);
      });
      body.appendChild(tr);
    });
    if(rows.length){
      var f=document.createElement('tr'), cs=['TOTAL','',''].concat(RL_KEYS.map(function(k){ return qty(tot[k]); }),[qty(all)]);
      cs.forEach(function(x,i){ var td=document.createElement('td'); td.textContent=x; var key=RL_KEYS[i-3]; if(i>=3&&RL_COL[key]){ td.className='rl-src'; td.style.setProperty('--c',RL_COL[key]); } f.appendChild(td); });
      foot.appendChild(f);
    }
  }

  function open(k){
    editing=k; var t=STATE.tanks[k], dlg=document.getElementById('ftp-dlg');
    var pm=STATE.p1&&STATE.p1.meta&&STATE.p1.meta[k];
    dlg.style.setProperty('--c',pm?pm.color:CFG[k].color);
    document.getElementById('ftp-title').textContent='EDIT TANK '+CFG[k].tank;
    document.getElementById('ftp-prodname').textContent=pm?(pm.label+(pm.flex?' \u00b7 TANK 9 (FLEX)':'')):CFG[k].label;
    document.getElementById('ftp-safe').value=t.safe>0?fmt(t.safe):'';
    document.getElementById('ftp-cur').value=t.current>0?fmt(t.current):'';
    document.getElementById('ftp-unp').value=t.unpumpable>0?fmt(t.unpumpable):'';
    document.getElementById('ftp-err').textContent='';
    var c=STATE.cfg&&STATE.cfg[k], bl=document.getElementById('ftp-bl');
    bl.style.display=c?'':'none';
    if(c){
      var bt=document.getElementById('ftp-bt'); bt.textContent='';
      [[c.name.toUpperCase(),CFG[k].color],[' / ','#555'],[c.src_name.toUpperCase(),c.src_color]].forEach(function(x){ var sp=document.createElement('span'); sp.textContent=x[0]; sp.style.color=x[1]; bt.appendChild(sp); });
      var lpp=document.getElementById('ftp-l-pp'), lsp=document.getElementById('ftp-l-sp'), lst=document.getElementById('ftp-l-st');
      lpp.textContent=c.name.toUpperCase()+' %'; lpp.style.color=CFG[k].color;
      lsp.textContent=c.src_name.toUpperCase()+' %'; lsp.style.color=c.src_color;
      lst.textContent=c.src_name.toUpperCase()+' SOURCE TANK'; lst.style.color=c.src_color;
      document.getElementById('ftp-pp').value=pct(c.prod); document.getElementById('ftp-sp').value=pct(c.src);
      var ck=document.getElementById('ftp-ck'); ck.textContent='';
      c.allowed.forEach(function(a){
        var l=document.createElement('label'), i=document.createElement('input');
        l.className='sc'; l.style.setProperty('--c',a.color);
        i.type='radio'; i.name='ftp-src'; i.value=a.key; i.checked=(c.source===a.key);
        i.addEventListener('change',showSel);
        l.appendChild(i); l.appendChild(document.createTextNode('Tank '+a.tank)); ck.appendChild(l);
      });
      showSel();
    }
    document.getElementById('ftp-ov').classList.add('on');
    document.getElementById('ftp-safe').focus();
  }
  function showSel(){
    var c=STATE.cfg&&STATE.cfg[editing], el=document.getElementById('ftp-sel'), r=document.querySelector('#ftp-ck input:checked');
    if(!c||!el) return;
    var a=c.allowed.filter(function(x){ return r&&x.key===r.value; })[0];
    el.textContent=a?('Source Tank: Tank '+a.tank):'Source Tank: none selected'; el.style.color=c.src_color;
  }
  function pct(n){ return String(Math.round(Number(n)*100)/100); }
  function close(){ editing=null; document.getElementById('ftp-ov').classList.remove('on'); }
  function save(){
    if(busy||!editing) return;
    var safe=document.getElementById('ftp-safe').value, cur=document.getElementById('ftp-cur').value, err=document.getElementById('ftp-err');
    if(/-/.test(safe)||/-/.test(cur)){ err.textContent='Negative values are not allowed.'; return; }
    var unpRaw=document.getElementById('ftp-unp').value;
    if(/-/.test(unpRaw)){ err.textContent='Negative values are not allowed.'; return; }
    var s=num(safe), c=num(cur), u=num(unpRaw), cap=CFG[editing].cap;
    if(u>cap){ err.textContent='Unpumpable Load cannot exceed tank capacity ('+fmt(cap)+' L).'; return; }
    if(s>cap){ err.textContent='Safe Fill Volume cannot exceed tank capacity ('+fmt(cap)+' L).'; return; }
    if(c>cap){ err.textContent='Current Volume cannot exceed tank capacity ('+fmt(cap)+' L).'; return; }
    var fd=new FormData(); fd.append('csrf',CSRF); fd.append('action','save_tank'); fd.append('tank',editing); fd.append('safe',s); fd.append('current',c); fd.append('unp',u);
    if(STATE.cfg&&STATE.cfg[editing]){
      var pp=document.getElementById('ftp-pp').value.trim(), sp=document.getElementById('ftp-sp').value.trim(), r=document.querySelector('#ftp-ck input:checked');
      if(!/^\d{1,3}(\.\d{1,2})?$/.test(pp)||!/^\d{1,3}(\.\d{1,2})?$/.test(sp)){ err.textContent='Percentages must be numeric and cannot be negative.'; return; }
      if(Math.round(parseFloat(pp)*100)+Math.round(parseFloat(sp)*100)!==10000){ err.textContent='Total percentage must equal 100%.'; return; }
      if(!r&&parseFloat(sp)>0){ err.textContent='Select one source tank.'; return; }
      fd.append('prod_pct',pp); fd.append('src_pct',sp); if(r) fd.append('sources[]',r.value);
    }
    if(!tankConfirmApproved){
      var tankLabel=CFG[editing]&&CFG[editing].label?CFG[editing].label:('Tank '+editing);
      askSaveConfirmation('Save Tank Configuration?', 'Confirm saving the updated volumes and any blend settings for '+tankLabel+'. These values will be applied to the planner.', 'YES, SAVE TANK', function(){tankConfirmApproved=true;save();});
      return;
    }
    tankConfirmApproved=false;
    busy=true; err.textContent='';
    fetch(location.pathname,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
      busy=false;
      if(j.ok){ STATE=j.state; if(j.loads) LOADS=j.loads; render(); close(); } else { err.textContent=j.error||'Could not save.'; }
    }).catch(function(){ busy=false; err.textContent='Could not save. Check the connection to the server.'; });
  }
  /* Delegated: one listener on the document, so Edit keeps working after a phase switch or after Phase 1 cards are moved. The tank key is the clicked card's own data-p. */
  document.addEventListener('click',function(e){
    var b=e.target.closest&&e.target.closest('.ftp-edit'); if(!b) return;
    var box=b.closest('.ftp-box'), k=box&&box.getAttribute('data-p');
    if(k&&CFG[k]&&STATE.tanks[k]) open(k);
  });
  document.getElementById('ftp-x').addEventListener('click',close);
  document.getElementById('ftp-cancel').addEventListener('click',close);
  document.getElementById('ftp-save').addEventListener('click',save);
  document.getElementById('ftp-ov').addEventListener('mousedown',function(e){ if(e.target===this) close(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') close(); if(e.key==='Enter'&&editing) save(); });
  function link(a,b){ var A=document.getElementById(a), B=document.getElementById(b);
    A.addEventListener('input',function(){
      var raw=A.value.trim();
      if(raw!=='' && /^\d{1,3}(\.\d{1,2})?$/.test(raw) && parseFloat(raw)<=100){
        var remainder=Math.round((100-parseFloat(raw))*100)/100;
        B.value=pct(remainder);
      }
    }); }
  link('ftp-pp','ftp-sp'); link('ftp-sp','ftp-pp');
  ['ftp-safe','ftp-cur','ftp-unp'].forEach(function(id){ var i=document.getElementById(id); i.addEventListener('blur',function(){ if(/-/.test(i.value)) return; var n=num(i.value); i.value=n>0?fmt(n):''; }); });

  /* Poll: picks up tickets completed elsewhere (new dates appear in the selector by themselves; the selected date is kept).
     Read-only request - it never creates a record. Skipped while the edit box is open. */
  var polling=false;
  function poll(){
    if(editing||busy||polling||document.hidden) return;
    polling=true;
    var ac=('AbortController' in window)?new AbortController():null, to=ac?setTimeout(function(){ac.abort();},5000):0;
    fetch(location.pathname+'?json=1',{credentials:'same-origin',cache:'no-store',signal:ac?ac.signal:undefined}).then(function(r){return r.json();}).then(function(j){
      if(j.ok&&!editing){ STATE=j.state; LOADS=j.loads||[]; render(); }
    }).catch(function(){}).then(function(){ clearTimeout(to); polling=false; });
  }
  setInterval(poll,15000);
  document.addEventListener('visibilitychange',function(){ if(!document.hidden) poll(); });
  render();
})();
</script>
@endsection
