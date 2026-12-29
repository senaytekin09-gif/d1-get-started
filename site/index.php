<?php header('Cache-Control: no-store'); ?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Takipçim · Merkez</title>
<link rel="icon" href="icon-merkez.svg" type="image/svg+xml">
<link rel="manifest" href="manifest-merkez.json">
<meta name="theme-color" content="#0f1b3d">
<link rel="apple-touch-icon" href="icons/merkez-192.png">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<style>
:root{
  --bg:#f3f5f9;--card:#fff;--ink:#101828;--mute:#667085;--line:#e4e7ec;--soft:#f9fafb;
  --nav:#0f1b3d;--nav2:#1a2a55;--brand:#1d4ed8;--brand-soft:#eff4ff;
  --live:#12a150;--warn:#e08a00;--off:#98a2b3;--err:#d92d20;
  --r:12px;--sh:0 1px 2px rgba(16,24,40,.06),0 1px 3px rgba(16,24,40,.08)
}
*{box-sizing:border-box;min-width:0}
html,body{height:100%;margin:0}
body{background:var(--bg);color:var(--ink);font:14px/1.45 Inter,system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
button,input,select{font:inherit;color:inherit}
.hidden{display:none!important}
a{color:var(--brand)}

/* ---- üst çubuk ---- */
.top{display:flex;align-items:center;gap:20px;height:60px;padding:0 max(20px,env(safe-area-inset-left));background:var(--nav);color:#fff}
.brand{display:flex;align-items:center;gap:12px;flex:none;max-width:320px}
.brand .logo{height:36px;max-width:150px;object-fit:contain;background:#fff;border-radius:6px;padding:3px 6px}
.brand .mark{width:34px;height:34px;border-radius:9px;background:var(--brand);display:grid;place-items:center;flex:none}
.brand .t{display:flex;flex-direction:column;line-height:1.15;overflow:hidden}
.brand .t b{font-size:15px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.brand .t small{font-size:11.5px;color:#a9b4d0;letter-spacing:.02em}
nav.tabs{display:flex;gap:4px;flex:1;overflow-x:auto;scrollbar-width:none}
nav.tabs::-webkit-scrollbar{display:none}
nav.tabs button{flex:none;background:none;border:0;color:#c3cbe0;padding:8px 14px;border-radius:8px;cursor:pointer;font-weight:500;white-space:nowrap}
nav.tabs button:hover{background:var(--nav2);color:#fff}
nav.tabs button.on{background:var(--nav2);color:#fff;box-shadow:inset 0 -2px 0 #6c8cff}
.who{position:relative;flex:none}
.who>button{display:flex;align-items:center;gap:10px;background:var(--nav2);border:0;border-radius:999px;padding:4px 12px 4px 4px;cursor:pointer;color:#fff}
.av{width:30px;height:30px;border-radius:50%;background:#6c8cff;display:grid;place-items:center;font-weight:700;font-size:13px;color:#fff;flex:none}
.who .wn{display:flex;flex-direction:column;align-items:flex-start;line-height:1.1;text-align:left}
.who .wn b{font-size:13px;font-weight:600}
.who .wn small{font-size:11px;color:#a9b4d0}
.menu{position:absolute;right:0;top:calc(100% + 8px);background:#fff;color:var(--ink);border:1px solid var(--line);border-radius:10px;box-shadow:0 12px 32px rgba(16,24,40,.18);min-width:210px;padding:6px;z-index:1200}
.menu button{display:block;width:100%;text-align:left;background:none;border:0;padding:9px 12px;border-radius:6px;cursor:pointer}
.menu button:hover{background:var(--soft)}
.banner{background:#fffaeb;border-bottom:1px solid #fedf89;color:#93370d;padding:8px 20px;display:flex;gap:12px;align-items:center;font-size:13px}

/* ---- düzen ---- */
.shell{display:flex;flex-direction:column;height:100%}
.view{flex:1;display:flex;flex-direction:column;overflow:hidden}
.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;padding:16px 20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);box-shadow:var(--sh)}
.stat{display:flex;align-items:center;gap:14px;padding:14px 16px;cursor:pointer;text-align:left;border:1px solid var(--line);transition:border-color .15s,box-shadow .15s}
.stat:hover{border-color:#c7d2fe}
.stat.on{border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-soft)}
.stat .ic{width:42px;height:42px;border-radius:10px;display:grid;place-items:center;flex:none}
.stat .n{font-size:26px;font-weight:700;line-height:1;letter-spacing:-.02em}
.stat .l{font-weight:600;margin-top:4px}
.stat .s{font-size:12px;color:var(--mute)}
.app{flex:1;display:grid;grid-template-columns:400px 1fr;gap:14px;padding:0 20px 16px;overflow:hidden}
.side{display:flex;flex-direction:column;overflow:hidden}
.side .head{display:flex;gap:8px;padding:12px;border-bottom:1px solid var(--line)}
.mapbox{overflow:hidden;position:relative}
#map{position:absolute;top:0;right:0;bottom:0;left:0;background:#e9edf3}
.legend{display:flex;gap:12px;flex-wrap:wrap;padding:8px 14px;font-size:12px;color:var(--mute);border-bottom:1px solid var(--line)}
.legend span{display:flex;align-items:center;gap:5px}
.list{list-style:none;margin:0;padding:0;overflow:auto;flex:1}
.drv{padding:12px 14px;border-bottom:1px solid var(--line);cursor:pointer}
.drv:hover{background:var(--soft)}
.drv.sel{background:var(--brand-soft)}
.row1{display:flex;align-items:center;gap:10px}
.dot{width:10px;height:10px;border-radius:50%;flex:none;display:inline-block}
.name{font-weight:600;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.plate{font:700 12px/1 Inter,sans-serif;border:1.5px solid var(--ink);border-radius:4px;padding:3px 6px;white-space:nowrap;background:#fff;letter-spacing:.03em}
.meta{color:var(--mute);font-size:12.5px;margin-top:4px;display:flex;gap:10px;flex-wrap:wrap}
.invite{margin-top:8px;background:#fffaeb;border:1px solid #fedf89;border-radius:8px;padding:8px 10px;font-size:12.5px}
.invite b{font-size:18px;letter-spacing:.15em}
.acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.empty{padding:28px 16px;color:var(--mute);text-align:center}
.side .foot{padding:10px 12px;border-top:1px solid var(--line);display:flex;gap:6px;flex-wrap:wrap;font-size:12px;color:var(--mute);align-items:center}

/* ---- düğmeler ve alanlar ---- */
input,select{width:100%;padding:9px 12px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;font-size:14px}
input:focus,select:focus{outline:2px solid #84a3ff;outline-offset:-1px;border-color:transparent}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--brand);color:#fff;border:1px solid var(--brand);border-radius:8px;padding:9px 14px;font-weight:600;cursor:pointer;white-space:nowrap;text-decoration:none}
.btn:hover{filter:brightness(1.07)}
.btn.ghost{background:#fff;color:#344054;border-color:#d0d5dd;font-weight:500}
.btn.ghost:hover{background:var(--soft);filter:none}
.btn.sm{padding:5px 10px;font-size:12.5px}
.btn.danger{color:var(--err)}
.btn.red{background:var(--err);border-color:var(--err);color:#fff}
.msg{font-size:13px;color:var(--err);min-height:1em}
.ok{color:var(--live)}

/* ---- sayfa görünümleri ---- */
.page{flex:1;overflow:auto;padding:20px}
.page .inner{max-width:1100px;margin:0 auto;display:grid;gap:16px}
.ph{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ph h2{margin:0;font-size:20px;letter-spacing:-.01em;flex:1}
.ph p{margin:2px 0 0;color:var(--mute);font-size:13px}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;color:var(--mute);font-weight:600;padding:10px 14px;background:var(--soft);border-bottom:1px solid var(--line)}
td{padding:11px 14px;border-bottom:1px solid var(--line);vertical-align:middle}
tr:last-child td{border-bottom:0}
.tag{display:inline-block;font-size:12px;font-weight:600;padding:2px 8px;border-radius:999px;background:#f2f4f7;color:#344054;white-space:nowrap}
.tag.admin{background:#eef4ff;color:#3538cd}.tag.operator{background:#ecfdf3;color:#027a48}.tag.viewer{background:#f2f4f7;color:#475467}
.tag.off{background:#fef3f2;color:#b42318}.tag.super{background:#fdf2fa;color:#c11574}
.tbl-wrap{overflow:auto}
.form-card{padding:20px;display:grid;gap:14px;max-width:560px}
.field{display:grid;gap:6px}
.field label{font-weight:600;font-size:13px}
.field small{color:var(--mute);font-size:12px}
.logo-prev{height:80px;border:1px dashed #d0d5dd;border-radius:10px;display:grid;place-items:center;background:var(--soft);padding:8px}
.logo-prev img{max-height:64px;max-width:100%;object-fit:contain}
.roles{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.roles .card{padding:14px}
.roles b{display:block;margin-bottom:4px}
.roles p{margin:0;font-size:12.5px;color:var(--mute)}
.audit td:first-child{white-space:nowrap;color:var(--mute);font-size:12.5px}

/* ---- belge tarihleri ve uyarılar ---- */
.due{display:inline-flex;gap:4px;align-items:baseline;font-size:12.5px;white-space:nowrap;padding:2px 8px;border-radius:999px;background:#f2f4f7;color:#344054}
.due small{font-size:11.5px;opacity:.8}
.due.soon{background:#fffaeb;color:#b54708;font-weight:600}
.due.past{background:#fef3f2;color:#b42318;font-weight:600}
.due.none{background:none;color:var(--off);padding:0}
.alerts{margin:0 20px 14px;padding:10px 14px;border-radius:10px;background:#fffaeb;border:1px solid #fedf89;color:#93370d;display:flex;gap:10px;align-items:center;cursor:pointer;font-size:13.5px}
.alerts.red{background:#fef3f2;border-color:#fecdca;color:#b42318}
.alerts b{font-weight:700}
.alist{list-style:none;margin:0;padding:0;max-height:55vh;overflow:auto;border:1px solid var(--line);border-radius:10px}
.alist li{display:flex;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--line);cursor:pointer}
.alist li:last-child{border-bottom:0}
.alist li:hover{background:var(--soft)}
.vline{font-size:12.5px;color:var(--mute);margin-top:3px}
.vline b{color:var(--ink);font-weight:600}
.toolbar{display:flex;gap:8px;align-items:center;flex-wrap:nowrap}
.toolbar input[type=search]{width:230px}
.chk{display:flex;gap:6px;align-items:center;font-size:13px;color:#344054;white-space:nowrap;cursor:pointer}
.chk input{width:auto}
.hist{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:10px;max-height:50vh;overflow:auto}
.hist li{padding:9px 12px;border-bottom:1px solid var(--line);font-size:13px}
.hist li:last-child{border-bottom:0}
.hist small{color:var(--mute)}
td.note{max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--mute)}

/* ---- açılır pencere ---- */
dialog{border:0;border-radius:14px;padding:0;width:min(440px,calc(100% - 32px));box-shadow:0 24px 48px rgba(16,24,40,.25)}
dialog.wide{width:min(620px,calc(100% - 32px))}
dialog .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 14px;align-items:start}
dialog .grid .full{grid-column:1/-1}
dialog form{max-height:calc(100vh - 40px);overflow:auto}
textarea{width:100%;padding:9px 12px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;font:inherit;font-size:14px;resize:vertical;min-height:70px}
textarea:focus{outline:2px solid #84a3ff;outline-offset:-1px;border-color:transparent}
dialog::backdrop{background:rgba(16,24,40,.45)}
dialog form{padding:22px;display:grid;gap:14px}
dialog h3{margin:0;font-size:17px}
dialog .row{display:flex;gap:8px;justify-content:flex-end}

/* ---- giriş ---- */
.auth{display:grid;grid-template-columns:1fr 1fr;height:100%}
.auth .art{background:linear-gradient(150deg,var(--nav) 0%,#1d3a8a 100%);color:#fff;padding:48px;display:flex;flex-direction:column;justify-content:space-between}
.auth .art h2{font-size:34px;line-height:1.15;margin:0 0 12px;letter-spacing:-.02em}
.auth .art p{color:#c3cbe0;margin:0;max-width:420px}
.auth .art ul{list-style:none;padding:0;margin:28px 0 0;display:grid;gap:10px;color:#dfe5f5}
.auth .art li::before{content:"✓";color:#86efac;font-weight:700;margin-right:10px}
.auth .fm{display:grid;place-items:center;padding:24px;background:#fff}
.auth form{width:min(360px,100%);display:grid;gap:14px}
.auth form h1{margin:0;font-size:24px;letter-spacing:-.02em}
.auth form p{margin:0;color:var(--mute)}
.auth .btn{padding:11px}

/* ---- harita işaretleri ---- */
.pin{display:flex;flex-direction:column;align-items:center}
.pin .tg{background:var(--ink);color:#fff;font:700 11.5px Inter,sans-serif;padding:2px 6px;border-radius:4px;white-space:nowrap;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.pin .ball{width:16px;height:16px;border-radius:50%;border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);margin-top:2px}


/* ---- uyarılar, canlı detay, bölgeler ---- */
.badge{display:inline-grid;place-items:center;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#f04438;color:#fff;font-size:11px;font-weight:700;margin-left:6px;line-height:1}
.detail{position:absolute;top:12px;right:12px;width:350px;max-height:calc(100% - 24px);z-index:1000;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 12px 32px rgba(16,24,40,.18);overflow:auto;padding:14px;display:flex;flex-direction:column;gap:12px}
.detail .dh{display:flex;gap:8px;align-items:flex-start}
.detail .x{border:0;background:var(--soft);width:30px;height:30px;border-radius:8px;font-size:20px;line-height:1;cursor:pointer;color:var(--mute);flex:none}
.detail .x:hover{background:#eaecf0;color:var(--ink)}
.dnow{display:flex;align-items:center;gap:8px;font-size:13px;color:#344054;background:var(--soft);border-radius:10px;padding:8px 10px;min-height:44px}
.dnow .spd{margin-left:auto;font-size:22px;white-space:nowrap}
.dnow .spd small{font-size:12px;font-weight:500;color:var(--mute)}
.over{color:var(--err)!important}
.dday{display:flex;gap:6px;align-items:center}
.dday input{flex:1;padding:6px 10px}
.dday .btn{padding:6px 11px;font-size:15px}
.dday .btn:disabled{opacity:.4;cursor:default}
.dstats{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.dstats div{border:1px solid var(--line);border-radius:10px;padding:8px 10px}
.dstats b{display:block;font-size:17px;letter-spacing:-.01em}
.dstats small{color:var(--mute);font-size:12px}
.dtime{font-size:12px;color:var(--mute);margin-bottom:-6px}
.replay{display:flex;gap:8px;align-items:center}
.replay input{flex:1;padding:0;border:0;accent-color:var(--brand)}
.replay span{font-size:12px;color:#344054;white-space:nowrap;min-width:96px;text-align:right}
.detail h4{margin:2px 0 -6px;font-size:13px}
.dlist{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:10px;flex:none}
.dlist li{display:flex;gap:8px;align-items:center;padding:8px 10px;border-bottom:1px solid var(--line);font-size:12.5px;cursor:pointer}
.dlist li:last-child{border-bottom:0}
.dlist li:hover{background:var(--soft)}
.evdot{width:9px;height:9px;border-radius:50%;flex:none;display:inline-block}
.stopn{width:20px;height:20px;border-radius:50%;background:#344054;color:#fff;font:700 11px/20px Inter,sans-serif;text-align:center;flex:none;font-style:normal}
.stopmk{width:22px;height:22px;border-radius:50%;background:#344054;color:#fff;font:700 11px/18px Inter,sans-serif;text-align:center;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.4)}
.replaymk{width:20px;height:20px;border-radius:50%;background:#f79009;border:3px solid #fff;box-shadow:0 0 0 4px rgba(247,144,9,.35)}
.startmk{display:inline-block;background:#12a150;color:#fff;font:700 11px Inter,sans-serif;padding:2px 6px;border-radius:4px;white-space:nowrap;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.etag{display:inline-block;font-size:12px;font-weight:600;padding:2px 8px;border-radius:999px;white-space:nowrap}
tr.new td{background:#f5f8ff}
tr.new td:first-child{box-shadow:inset 3px 0 0 var(--brand)}
.evcfg{padding:12px 16px;display:flex;gap:10px 18px;flex-wrap:wrap;align-items:center;font-size:13px;color:#344054}
.evcfg .sep{flex:1}
.toasts{position:fixed;right:16px;bottom:16px;z-index:2000;display:grid;gap:8px;width:min(340px,calc(100% - 32px))}
.toast{background:#fff;border:1px solid var(--line);border-left:5px solid;border-radius:10px;box-shadow:0 12px 32px rgba(16,24,40,.2);padding:10px 12px;display:grid;gap:1px;cursor:pointer;animation:tin .25s;font-size:13px}
.toast small{color:var(--mute)}
@keyframes tin{from{transform:translateY(10px);opacity:0}}
#zpick{height:280px;border-radius:10px;border:1px solid var(--line);margin-top:6px}
.zsearch{display:flex;gap:6px}
#zmap{position:absolute;top:0;right:0;bottom:0;left:0;background:#e9edf3}
.zc{width:12px;height:12px;border-radius:50%;flex:none;display:inline-block;border:2px solid}
.zhead{display:flex;gap:10px;align-items:center;padding:12px 14px;border-bottom:1px solid var(--line)}
.zhead small{display:block;color:var(--mute);font-size:12px}
.leaflet-tooltip.zlabel{padding:1px 6px;font:600 11px Inter,sans-serif;border-radius:4px;box-shadow:0 1px 2px rgba(0,0,0,.2);opacity:.92}

/* ---- raporlar ---- */
.seg{display:flex;gap:4px;background:#e6eaf2;padding:4px;border-radius:10px;width:max-content;max-width:100%;overflow-x:auto;scrollbar-width:none}
.seg button{flex:none;border:0;background:none;padding:7px 14px;border-radius:7px;cursor:pointer;font-weight:500;color:#475467;white-space:nowrap}
.seg button.on{background:#fff;color:var(--ink);box-shadow:var(--sh);font-weight:600}
.rpf{padding:12px 14px;display:grid;gap:10px}
.chips{display:flex;gap:6px;flex-wrap:wrap}
.chip{border:1px solid #d0d5dd;background:#fff;border-radius:999px;padding:5px 12px;font-size:13px;cursor:pointer;color:#344054}
.chip:hover{background:var(--soft)}
.chip.on{background:var(--brand-soft);border-color:#a4bcfd;color:#1d3fae;font-weight:600}
.rpf .toolbar{flex-wrap:wrap}
.rpf input[type=date]{width:160px}.rpf select{width:auto;min-width:170px;max-width:240px}
.rpf .sep{color:var(--mute)}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.kpi{padding:14px 16px}
.kpi .l{font-size:12.5px;color:var(--mute);font-weight:600}
.kpi .n{font-size:26px;font-weight:700;letter-spacing:-.02em;line-height:1.2;margin-top:2px}
.kpi .n small{font-size:14px;font-weight:600;color:var(--mute);margin-left:3px}
.kpi .s{font-size:12px;color:var(--mute);margin-top:2px}
.kpi.red .n{color:var(--err)}
.chart{padding:14px 16px 10px}
.chart h3,.rp-h{margin:0 0 10px;font-size:14px}
.cbox{position:relative;height:200px;margin:0 0 22px 44px}
.cbox .gl{position:absolute;left:0;right:0;border-top:1px dashed #e4e7ec}
.cbox .gl span{position:absolute;right:calc(100% + 6px);top:-8px;font-size:11px;color:var(--mute);white-space:nowrap}
.cbox .gl.z{border-top:1px solid #d0d5dd}
.bars{position:absolute;top:0;right:0;bottom:0;left:0;display:flex;align-items:flex-end;gap:2px}
.bar{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;position:relative;cursor:default}
.bar i{display:block;width:72%;max-width:38px;background:var(--brand);border-radius:3px 3px 0 0}
.bar:hover i{background:#3b6cf0}
.bar.we i{background:#9db4f5}
.bar b{font-size:10.5px;font-weight:600;color:#344054;margin-bottom:2px;white-space:nowrap}
.bar span{position:absolute;top:calc(100% + 4px);font-size:11px;color:var(--mute);white-space:nowrap}
td.num,th.num{text-align:right;white-space:nowrap}
tr.tot td{font-weight:700;background:var(--soft)}
tr.click{cursor:pointer}tr.click:hover td{background:var(--soft)}
.cnt{display:inline-block;min-width:22px;text-align:center;font-size:12px;font-weight:700;padding:1px 7px;border-radius:999px;background:#f2f4f7;color:#98a2b3}
.cnt.sp{background:#fef3f2;color:#b42318}.cnt.st{background:#fffaeb;color:#b54708}.cnt.ns{background:#f4f3ff;color:#5925dc}
.hot{color:var(--err);font-weight:700}
.note{font-size:12.5px;color:var(--mute);padding:0 2px}
.note b{color:var(--ink)}
.in-now{background:#ecfdf3;color:#027a48}
.print-head{display:none}
#v-reports .inner,#rpOut{grid-template-columns:minmax(0,1fr)}
@media(max-width:1100px){.kpis{grid-template-columns:repeat(2,1fr)}.cards{grid-template-columns:repeat(2,1fr)}}
@media(max-width:900px){
  .top{flex-wrap:wrap;height:auto;padding:10px 14px;gap:10px}
  .brand{flex:1;max-width:none}
  nav.tabs{order:3;flex-basis:100%}
  .who .wn{display:none}
  .who>button{padding:3px}
  .cards{padding:12px 14px;gap:10px}
  .stat{padding:12px;gap:10px}.stat .ic{width:36px;height:36px}.stat .n{font-size:22px}.stat .s{display:none}
  .shell,.view{height:auto;overflow:visible}
  .app{grid-template-columns:1fr;padding:0 14px 14px;overflow:visible}
  .mapbox{height:auto;order:-1;overflow:visible}
  #map,#zmap{position:relative;height:52vh;border-radius:12px}
  .detail{position:static;width:auto;max-height:none;box-shadow:none;border:0;border-top:1px solid var(--line);border-radius:0}
  .toasts{right:8px;bottom:8px}
  .side{overflow:visible}.list{overflow:visible}
  .page{padding:14px;overflow:visible}
  .roles{grid-template-columns:1fr}
  .auth{grid-template-columns:1fr}.auth .art{display:none}
  .hide-m{display:none}
  .alerts{margin:0 14px 12px}
  dialog .grid{grid-template-columns:1fr}
  .spacer{display:none}
  .toolbar{flex-wrap:wrap}.toolbar input[type=search]{width:100%}
  .rpf input[type=date]{width:calc(50% - 14px)}.rpf select{flex:1 1 45%;max-width:none;min-width:0}
  .kpi .n{font-size:21px}.cbox{height:160px;margin-left:38px}
}
@media print{*{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  @page{size:A4 landscape;margin:12mm}
  body{background:#fff;font-size:11.5px}
  .top,.banner,.no-print,.toasts,dialog,#v-reports .ph{display:none!important}
  .shell,.view,.page{height:auto!important;overflow:visible!important;display:block!important;padding:0!important}
  .view.hidden{display:none!important}
  .card{box-shadow:none;border-color:#d0d5dd;break-inside:avoid}
  .tbl-wrap{overflow:visible}
  td,th{padding:5px 8px}
  .print-head{display:flex!important;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #101828;padding-bottom:8px;margin-bottom:4px}
  .print-head b{font-size:17px}.print-head small{color:#475467}
  .print-head img{max-height:40px;max-width:160px}
  .kpis{grid-template-columns:repeat(4,1fr)}
  .bar b{font-size:9px}
  tr{break-inside:avoid}
  a{color:inherit;text-decoration:none}
}
</style>
</head>
<body>

<!-- ============ GİRİŞ ============ -->
<div id="auth" class="auth hidden">
  <div class="art">
    <div class="brand"><img src="/marka/takipcim-logo-beyaz.png" alt="Takipçim.co Araç Takip Sistemi" style="height:170px;width:auto;max-width:100%"></div>
    <div>
      <h2>Araçlarınız her an<br>gözünüzün önünde.</h2>
      <p>Canlı harita, güzergâh geçmişi ve ekibiniz için ayrı kullanıcılar.</p>
      <ul><li>Araçların anlık konumu ve durumu</li><li>Yönetici, Operatör ve İzleyici yetkileri</li><li>Kim, ne zaman, ne yaptı kaydı</li></ul>
      <a href="/fiyatlar/" style="display:inline-block;margin-top:18px;color:#fff;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:600">Fiyatlar ve planlar &rarr;</a>
    </div>
    <small style="color:#8b97b8">© Takipçim</small>
  </div>
  <div class="fm">
    <form id="authForm" autocomplete="on">
      <div style="text-align:center;margin:0 0 22px"><img src="/marka/takipcim-ikon-buyuk.png" alt="" style="height:76px;width:auto;display:block;margin:0 auto 10px"><img src="/marka/takipcim-kelime.png" alt="TAKİPCİM.CO" style="height:26px;width:auto;display:block;margin:0 auto"></div>
      <h1 id="authTitle">Merkez paneline giriş</h1>
      <p id="authText">Kullanıcı adınız ve şifrenizle giriş yapın.</p>
      <div class="field"><label for="un">Kullanıcı adı</label><input id="un" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="ör. yonetici"></div>
      <div class="field"><label for="pw">Şifre</label><input id="pw" type="password" autocomplete="current-password" required></div>
      <div class="field hidden" id="pw2f"><label for="pw2">Şifre tekrar</label><input id="pw2" type="password" autocomplete="new-password"></div>
      <button class="btn" id="authBtn">Giriş yap</button>
      <div class="msg" id="authMsg"></div>
      <p style="margin:18px 0 0;text-align:center;font-size:14px;color:var(--mute)">Henüz müşterimiz değil misiniz? <a href="/fiyatlar/" style="font-weight:700">Fiyatları ve planları görün</a></p>
    </form>
  </div>
</div>

<!-- ============ PANEL ============ -->
<div id="dash" class="shell hidden">
  <header class="top">
    <div class="brand" id="brand"></div>
    <nav class="tabs" id="tabs"></nav>
    <div class="who">
      <button id="whoBtn" type="button"><span class="av" id="av"></span><span class="wn"><b id="whoName"></b><small id="whoRole"></small></span></button>
      <div class="menu hidden" id="whoMenu">
        <button type="button" data-m="pw">Şifremi değiştir</button>
        <button type="button" data-m="apps">Android uygulamaları</button>
        <button type="button" data-m="out" style="color:var(--err)">Çıkış yap</button>
      </div>
    </div>
  </header>
  <div class="banner hidden" id="banner"></div>

  <!-- Canlı harita -->
  <section class="view" id="v-map">
    <div class="cards" id="cards"></div>
    <div class="alerts hidden" id="alerts"></div>
    <div class="app">
      <div class="card side">
        <div class="head">
          <input id="q" placeholder="Ara: ad, plaka, telefon" type="search">
          <button class="btn" id="addBtn" type="button" title="Şoför ekle">+ Şoför</button>
        </div>
        <div class="legend">
          <span><i class="dot" style="background:var(--live)"></i>Seferde</span>
          <span><i class="dot" style="background:var(--warn)"></i>Sinyal yok</span>
          <span><i class="dot" style="background:var(--off)"></i>Sefer bitti</span>
          <span><i class="dot" style="background:#fff;border:2px dashed var(--off)"></i>Kayıt bekliyor</span>
        </div>
        <ul class="list" id="list"></ul>
        <div class="foot"><span id="filterInfo" style="flex:1"></span><button class="btn ghost sm" id="zToggle" type="button">Bölgeleri gizle</button><button class="btn ghost sm" id="fitAll" type="button">Tümünü haritada göster</button></div>
      </div>
      <div class="card mapbox"><div id="map"></div><div class="detail hidden" id="detail"></div></div>
    </div>
  </section>

  <!-- Araçlar -->
  <section class="view hidden" id="v-events"><div class="page"><div class="inner" style="max-width:1280px">
    <div class="ph"><div style="flex:1"><h2>Uyarılar</h2><p>Hız aşımı, uzun duraklama, sinyal kesilmesi ve bölgeye giriş-çıkışlar. Yeni uyarı gelince ekranın köşesinde de görünür.</p></div>
      <button class="btn ghost" id="evSet" type="button">Uyarı ayarları</button></div>
    <div class="card evcfg" id="evCfg"></div>
    <div class="toolbar">
      <select id="evType" style="width:200px"><option value="">Bütün uyarılar</option><option value="speed">Hız aşımı</option><option value="stop">Uzun duraklama</option><option value="nosignal">Sinyal kesilmesi</option><option value="zone">Bölgeye giriş / çıkış</option></select>
      <select id="evDrv" style="width:220px"></select>
      <input type="date" id="evDay" style="width:170px" title="Gün">
      <button class="btn ghost sm" id="evClear" type="button">Filtreyi temizle</button></div>
    <div class="card tbl-wrap"><table><thead><tr><th>Zaman</th><th>Şoför / araç</th><th>Uyarı</th><th class="hide-m">Ayrıntı</th><th></th></tr></thead><tbody id="evBody"></tbody></table></div>
    <div style="text-align:center"><button class="btn ghost hidden" id="evMore" type="button">Daha eski uyarılar</button></div>
  </div></div></section>

  <section class="view hidden" id="v-zones"><div class="app" style="padding-top:16px">
    <div class="card side">
      <div class="zhead"><div style="flex:1"><b>Bölgeler</b><small>Depo, şantiye, müşteri gibi yerler. Araç girince ya da çıkınca uyarı verilir.</small></div><button class="btn" id="zAdd" type="button">+ Bölge ekle</button></div>
      <ul class="list" id="zList"></ul>
    </div>
    <div class="card mapbox"><div id="zmap"></div></div>
  </div></section>

  <section class="view hidden" id="v-vehicles"><div class="page"><div class="inner" style="max-width:1280px">
    <div class="ph"><div style="flex:1"><h2>Araçlar</h2><p>Plaka, marka/model ve muayene, sigorta, kasko bitiş tarihleri. Tarihi yaklaşanlar sarı, geçenler kırmızı görünür.</p></div>
      <div class="toolbar"><input id="vQ" type="search" placeholder="Ara: plaka, marka, şoför"><label class="chk"><input type="checkbox" id="vWarn"> Sadece uyarılı</label><button class="btn" id="vehAdd" type="button">+ Araç ekle</button></div></div>
    <div class="card tbl-wrap"><table><thead><tr><th>Plaka</th><th>Marka / model</th><th>Şoför</th><th>Muayene</th><th>Trafik sigortası</th><th>Kasko</th><th></th></tr></thead><tbody id="vehBody"></tbody></table></div>
  </div></div></section>

  <!-- Şoförler -->
  <section class="view hidden" id="v-drivers"><div class="page"><div class="inner" style="max-width:1280px">
    <div class="ph"><div style="flex:1"><h2>Şoförler</h2><p>Telefon, ehliyet sınıfı ve bitiş tarihi, kullandığı araç ve notlar.</p></div>
      <div class="toolbar"><input id="dQ" type="search" placeholder="Ara: ad, telefon, plaka"><label class="chk"><input type="checkbox" id="dWarn"> Sadece uyarılı</label><button class="btn" id="drvAdd" type="button">+ Şoför ekle</button></div></div>
    <div class="card tbl-wrap"><table><thead><tr><th>Ad soyad</th><th>Telefon</th><th>Araç</th><th>Ehliyet</th><th class="hide-m">Uygulama</th><th class="hide-m">Notlar</th><th></th></tr></thead><tbody id="drvBody"></tbody></table></div>
  </div></div></section>

  <!-- Raporlar -->
  <section class="view hidden" id="v-reports"><div class="page"><div class="inner" style="max-width:1280px">
    <div class="ph"><div style="flex:1"><h2>Raporlar</h2><p>Seçtiğiniz günlerde araçların ne kadar yol yaptığı, ne kadar sürüldüğü, uyarılar, bölge ziyaretleri ve belge tarihleri.</p></div>
      <div class="toolbar"><button class="btn ghost" id="rpCsv" type="button">Excel'e aktar</button><button class="btn ghost" id="rpPrint" type="button">Yazdır / PDF</button></div></div>
    <div class="seg no-print" id="rpTabs"><button type="button" data-r="sum" class="on">Özet</button><button type="button" data-r="days">Günlük döküm</button><button type="button" data-r="zones">Bölge ziyaretleri</button><button type="button" data-r="docs">Belge tarihleri</button></div>
    <div class="card rpf no-print" id="rpFilter">
      <div class="chips" id="rpQuick">
        <button type="button" class="chip" data-q="today">Bugün</button><button type="button" class="chip" data-q="yest">Dün</button>
        <button type="button" class="chip" data-q="week">Bu hafta</button><button type="button" class="chip" data-q="lweek">Geçen hafta</button>
        <button type="button" class="chip" data-q="month">Bu ay</button><button type="button" class="chip" data-q="lmonth">Geçen ay</button>
        <button type="button" class="chip" data-q="d30">Son 30 gün</button></div>
      <div class="toolbar">
        <input type="date" id="rpFrom" title="Başlangıç"><span class="sep">–</span><input type="date" id="rpTo" title="Bitiş">
        <select id="rpBy"><option value="driver">Şoföre göre</option><option value="vehicle">Araca göre</option></select>
        <select id="rpDrv"><option value="">Bütün şoförler</option></select>
        <select id="rpVeh"><option value="">Bütün araçlar</option></select>
        <select id="rpZone"><option value="">Bütün bölgeler</option></select>
        <label class="chk" id="rpShortL"><input type="checkbox" id="rpShort" checked> 2 dakikadan kısa geçişleri gizle</label>
        <label class="chk" id="rpWarnL"><input type="checkbox" id="rpWarn"> Sadece tarihi geçen ve yaklaşanlar</label>
      </div>
    </div>
    <div class="print-head" id="rpHead"></div>
    <div id="rpOut" style="display:grid;gap:16px"></div>
  </div></div></section>

  <!-- Kullanıcılar -->
  <section class="view hidden" id="v-users"><div class="page"><div class="inner">
    <div class="ph"><div style="flex:1"><h2>Kullanıcılar</h2><p>Merkez paneline girebilecek kişiler ve yetkileri.</p></div><button class="btn" id="userAdd" type="button">+ Kullanıcı ekle</button></div>
    <div class="roles">
      <div class="card"><b><span class="tag admin">Yönetici</span></b><p>Her şeyi yapabilir: araç, şoför ve bölge ekler ve siler, uyarı ayarlarını değiştirir, kullanıcıları yönetir, firma logosunu değiştirir, işlem kaydını görür.</p></div>
      <div class="card"><b><span class="tag operator">Operatör</span></b><p>Haritayı ve uyarıları izler; araç, şoför ve bölge ekler, kartlarını düzenler, şoföre araç verir, yeni kayıt kodu verir. Silme yapamaz.</p></div>
      <div class="card"><b><span class="tag viewer">İzleyici</span></b><p>Sadece haritayı, araçları, uyarıları ve raporları görür. Hiçbir şeyi değiştiremez.</p></div>
    </div>
    <div class="card tbl-wrap"><table><thead><tr><th>Ad soyad</th><th>Kullanıcı adı</th><th>Yetki</th><th class="hide-m">Son giriş</th><th></th></tr></thead><tbody id="usersBody"></tbody></table></div>
  </div></div></section>

  <!-- İşlem kaydı -->
  <section class="view hidden" id="v-audit"><div class="page"><div class="inner">
    <div class="ph"><div style="flex:1"><h2>İşlem kaydı</h2><p>Panelde kim, ne zaman, ne yaptı.</p></div><input id="auditQ" type="search" placeholder="Ara: kişi, işlem" style="max-width:260px"></div>
    <div class="card tbl-wrap"><table class="audit"><thead><tr><th>Zaman</th><th>Kim</th><th>Ne yaptı</th><th class="hide-m">Ayrıntı</th></tr></thead><tbody id="auditBody"></tbody></table></div>
    <div style="text-align:center"><button class="btn ghost hidden" id="auditMore" type="button">Daha eski kayıtlar</button></div>
  </div></div></section>

  <!-- Firma ayarları -->
  <section class="view hidden" id="v-company"><div class="page"><div class="inner">
    <div class="ph"><div><h2>Firma ayarları</h2><p>Firma adınız ve logonuz panelin üst kısmında görünür.</p></div></div>
    <form class="card form-card" id="companyForm">
      <div class="field"><label for="cName">Firma adı</label><input id="cName" maxlength="80" required></div>
      <div class="field"><label>Logo</label>
        <div class="logo-prev" id="logoPrev"></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <label class="btn ghost" for="logoFile" style="cursor:pointer">Logo seç…</label>
          <input id="logoFile" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
          <button class="btn ghost danger" type="button" id="logoDel">Logoyu kaldır</button>
        </div>
        <small>PNG, JPG veya WEBP. Yatay logolar en iyi görünür. Resim otomatik küçültülür.</small>
      </div>
      <div style="display:flex;gap:10px;align-items:center"><button class="btn">Kaydet</button><span class="msg" id="companyMsg"></span></div>
    </form>
  </div></div></section>

  <!-- Firmalar (sistem sahibi) -->
  <section class="view hidden" id="v-firms"><div class="page"><div class="inner">
    <div class="ph"><div style="flex:1"><h2>Firmalar</h2><p>Sistemi kullanan firmalar. Her firmanın şoförleri, kullanıcıları ve kayıtları birbirinden ayrıdır.</p></div><button class="btn" id="firmAdd" type="button">+ Firma ekle</button></div>
    <div class="card tbl-wrap"><table><thead><tr><th>Firma</th><th>Şoför</th><th>Kullanıcı</th><th>Durum</th><th></th></tr></thead><tbody id="firmsBody"></tbody></table></div>
  </div></div></section>
</div>

<div class="toasts" id="toasts"></div>
<dialog id="dlg"><form method="dialog" id="dlgForm"></form></dialog>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
{
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const COLORS = {canli:'var(--live)', sinyal_yok:'var(--warn)', durdu:'var(--off)', bekliyor:'transparent'};
const LABEL = {canli:'Seferde', sinyal_yok:'Sinyal yok', durdu:'Sefer bitti', bekliyor:'Kayıt bekliyor'};
const base = location.pathname.replace(/[^/]*$/, '');
const nowS = () => Math.floor(Date.now() / 1000);
let alerts = [], warnDays = 30, vehicles = [];
let ME = null, drivers = [], selected = null, map = null, markers = {}, trackLine = null, firstFit = true, timer = null, filter = null, view = 'map';
const can = p => ME && ME.perms.includes(p);

async function api(a, body, extra = '') {
  const opt = body ? {method:'POST', headers:{'Content-Type':'application/json','X-Takipcim':'1'}, body:JSON.stringify(body)} : {};
  let r;
  try { r = await fetch('api.php?a=' + a + extra, opt); } catch { return {ok:false, error:'Bağlantı kurulamadı. İnternetinizi kontrol edin.'}; }
  const j = await r.json().catch(() => ({ok:false, error:'Sunucu hatası'}));
  if (r.status === 401 && !['login','setup','my_password'].includes(a)) showAuth(false);
  return j;
}

function ago(ts, now) {
  if (!ts) return 'konum yok';
  const s = Math.max(0, now - ts);
  if (s < 60) return s + ' sn önce';
  if (s < 3600) return Math.floor(s / 60) + ' dk önce';
  if (s < 86400) return Math.floor(s / 3600) + ' sa önce';
  return fmtDate(ts);
}
const fmtDate = ts => new Date(ts * 1000).toLocaleString('tr-TR', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'});
const fmtPhone = p => '0' + p.replace(/(\d{3})(\d{3})(\d{2})(\d{2})/, '$1 $2 $3 $4');
const initials = n => (n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toLocaleUpperCase('tr')).join('');

/* ---------- açılır form penceresi ---------- */
function dialogForm({title, text = '', fields = [], submit = 'Kaydet', danger = false, wide = false, after = '', onSubmit}) {
  const f = $('dlgForm');
  const fieldHtml = x => x.type === 'hidden' ? '<div class="spacer"></div>' : `<div class="field ${x.full ? 'full' : ''}"><label for="df_${x.id}">${esc(x.label)}</label>${
      x.type === 'select' ? `<select id="df_${x.id}">${x.options.map(([v, l]) => `<option value="${esc(v)}" ${String(v) === String(x.value ?? '') ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`
      : x.type === 'textarea' ? `<textarea id="df_${x.id}" ${x.placeholder ? `placeholder="${esc(x.placeholder)}"` : ''} maxlength="1000">${esc(x.value ?? '')}</textarea>`
      : `<input id="df_${x.id}" type="${x.type || 'text'}" value="${esc(x.value ?? '')}" ${x.placeholder ? `placeholder="${esc(x.placeholder)}"` : ''} ${x.required !== false ? 'required' : ''} ${x.attrs || ''}>`
    }${x.help ? `<small>${esc(x.help)}</small>` : ''}</div>`;
  $('dlg').classList.toggle('wide', wide);
  f.innerHTML = `<h3>${esc(title)}</h3>${text ? `<div style="color:var(--mute)">${text}</div>` : ''}` +
    (wide ? `<div class="grid">${fields.map(fieldHtml).join('')}</div>` : fields.map(fieldHtml).join('')) + after +
    `<div class="msg" id="dlgMsg"></div><div class="row"><button class="btn ghost" value="cancel" formnovalidate type="submit">Vazgeç</button><button class="btn ${danger ? 'red' : ''}" value="ok" id="dlgOk">${esc(submit)}</button></div>`;
  const d = $('dlg');
  f.onsubmit = async e => {
    if (e.submitter?.value === 'cancel') return;
    e.preventDefault();
    const vals = Object.fromEntries(fields.filter(x => x.type !== 'hidden').map(x => [x.id, $('df_' + x.id).value]));
    $('dlgOk').disabled = true;
    const err = await onSubmit(vals);
    $('dlgOk').disabled = false;
    if (err) $('dlgMsg').textContent = err; else d.close();
  };
  d.showModal();
  f.querySelector('input,select')?.focus();
}

/* ---------- giriş ---------- */
let setupMode = false;
function showAuth(setup) {
  setupMode = setup;
  clearInterval(timer);
  view = 'map'; filter = null; selected = null; firstFit = true; drivers = [];
  closeDetail(true); evLast = -1; evUnread = 0; zones = [];
  $('list').innerHTML = ''; $('dlg').open && $('dlg').close();
  $('dash').classList.add('hidden'); $('auth').classList.remove('hidden');
  $('authTitle').textContent = setup ? 'İlk kurulum' : 'Merkez paneline giriş';
  $('authText').textContent = setup ? 'Yönetici hesabınız için bir kullanıcı adı ve şifre belirleyin.' : 'Kullanıcı adınız ve şifrenizle giriş yapın.';
  $('pw2f').classList.toggle('hidden', !setup); $('pw2').required = setup; $('un').required = setup;
  $('pw').autocomplete = setup ? 'new-password' : 'current-password';
  $('authBtn').textContent = setup ? 'Kaydet ve başla' : 'Giriş yap';
  ($('un').value ? $('pw') : $('un')).focus();
}
$('authForm').addEventListener('submit', async e => {
  e.preventDefault();
  $('authMsg').textContent = '';
  if (setupMode && $('pw').value !== $('pw2').value) { $('authMsg').textContent = 'Şifreler aynı değil.'; return; }
  $('authBtn').disabled = true;
  const j = await api(setupMode ? 'setup' : 'login', {username: $('un').value, password: $('pw').value});
  $('authBtn').disabled = false;
  if (!j.ok) { $('authMsg').textContent = j.error; return; }
  $('pw').value = $('pw2').value = '';
  boot();
});

async function boot() {
  const j = await api('me');
  if (!j.ok) { $('auth').classList.remove('hidden'); $('authMsg').textContent = j.error || 'Sunucuya ulaşılamadı.'; return; }
  if (!j.logged_in) return showAuth(j.setup_needed);
  ME = j;
  showDash();
}

/* ---------- panel iskeleti ---------- */
const VIEWS = [
  ['map', 'Canlı harita', 'view'],
  ['vehicles', 'Araçlar', 'view'],
  ['drivers', 'Şoförler', 'view'],
  ['events', 'Uyarılar', 'view'],
  ['zones', 'Bölgeler', 'view'],
  ['reports', 'Raporlar', 'view'],
  ['users', 'Kullanıcılar', 'users'],
  ['audit', 'İşlem kaydı', 'audit'],
  ['company', 'Firma ayarları', 'company'],
  ['firms', 'Firmalar', 'companies'],
];
const PIN = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>';

function showDash() {
  $('auth').classList.add('hidden'); $('dash').classList.remove('hidden');
  const c = ME.company;
  $('brand').innerHTML = (c.logo ? `<img class="logo" src="${esc(c.logo)}" alt="">` : `<div class="mark">${PIN}</div>`) +
    `<div class="t"><b>${esc(c.name)}</b><small>Takipçim · Filo yönetimi</small></div>`;
  $('av').textContent = initials(ME.user.name);
  $('whoName').textContent = ME.user.name;
  $('whoRole').textContent = ME.user.role_label;
  $('tabs').innerHTML = VIEWS.filter(v => can(v[2])).map(v => `<button type="button" data-v="${v[0]}">${v[1]}</button>`).join('');
  $('addBtn').classList.toggle('hidden', !can('drivers.edit'));
  if (ME.user.super && !c.own) {
    $('banner').innerHTML = `<span style="flex:1">Şu an <b>${esc(c.name)}</b> firmasının ekranındasınız. Yaptığınız işlemler bu firmaya kaydedilir.</span><button class="btn ghost sm" id="backOwn" type="button">Kendi firmama dön</button>`;
    $('banner').classList.remove('hidden');
    $('backOwn').onclick = async () => { const own = await api('companies'); const o = own.companies?.find(x => x.own); if (o) { await api('company_switch', {id: o.id}); location.reload(); } };
  } else $('banner').classList.add('hidden');
  if (!VIEWS.some(v => v[0] === view && can(v[2]))) view = 'map';
  go(view);
  if (!map && window.L) {
    map = L.map('map', {zoomControl:true}).setView([37.03, 35.81], 9);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'© OpenStreetMap'}).addTo(map);
  } else if (!window.L) {
    $('map').innerHTML = '<div class="empty">Harita yüklenemedi (internet bağlantısını kontrol edin).</div>';
  }
  load(); fetchZones(); updateBadge();
  clearInterval(timer);
  timer = setInterval(() => { if (view === 'map' && !document.hidden) load(); else pollEvents(); }, 10000);
}

function go(v) {
  view = v;
  document.querySelectorAll('#tabs button').forEach(b => b.classList.toggle('on', b.dataset.v === v));
  document.querySelectorAll('.view').forEach(s => s.classList.toggle('hidden', s.id !== 'v-' + v));
  if (v === 'map') { setTimeout(() => map && map.invalidateSize(), 30); load(); }
  if (v === 'users') loadUsers();
  if (v === 'vehicles') loadVehicles();
  if (v === 'drivers') loadDrivers();
  if (v === 'audit') loadAudit(true);
  if (v === 'company') loadCompany();
  if (v === 'firms') loadFirms();
  if (v === 'events') loadEvents(true);
  if (v === 'zones') loadZones();
  if (v === 'reports') openReports();
}
$('tabs').addEventListener('click', e => { const b = e.target.closest('button'); if (b) go(b.dataset.v); });

$('whoBtn').onclick = e => { e.stopPropagation(); $('whoMenu').classList.toggle('hidden'); };
document.addEventListener('click', () => $('whoMenu').classList.add('hidden'));
$('whoMenu').addEventListener('click', async e => {
  const m = e.target.closest('[data-m]')?.dataset.m;
  if (m === 'out') { await api('logout', {}); ME = null; showAuth(false); }
  if (m === 'pw') dialogForm({title:'Şifremi değiştir', submit:'Değiştir', fields:[
      {id:'old', label:'Mevcut şifre', type:'password', attrs:'autocomplete="current-password"'},
      {id:'n1', label:'Yeni şifre', type:'password', help:'En az 8 karakter.', attrs:'autocomplete="new-password" minlength="8"'},
      {id:'n2', label:'Yeni şifre tekrar', type:'password', attrs:'autocomplete="new-password"'}],
    onSubmit: async v => { if (v.n1 !== v.n2) return 'Yeni şifreler aynı değil.'; const j = await api('my_password', {old:v.old, new:v.n1}); return j.ok ? null : j.error; }});
  if (m === 'apps') dialogForm({title:'Android uygulamaları', submit:'Tamam',
    text:`<p style="margin:0 0 10px;color:var(--mute)">Güncel sürümler: Merkez 2.0, Şoför 2.1. Eski sürümün üzerine kurabilirsiniz, kayıtlar silinmez.</p><div class="acts" style="margin:0"><a class="btn ghost" href="indir/takipcim-merkez.apk">Merkez uygulaması (sizin için)</a><a class="btn ghost" href="indir/takipcim-sofor.apk">Şoför uygulaması</a></div>`,
    onSubmit: async () => null});
});

/* ---------- canlı harita ---------- */
async function load() {
  const j = await api('drivers', null, '&ev_after=' + evLast);
  if (!j.ok) return;
  drivers = j.drivers; alerts = j.alerts || []; warnDays = j.warn_days || 30;
  render(j.now); renderAlerts();
  drawMarkers(j.now);
  handleEv(j.ev);
  if (det) { renderDetailNow(); if (det.day === dayStr() && !playT && ++det.tick % 3 === 0) loadDetail(false); }
}

const CARDS = [
  {k:'aktif', l:'Aktif araç', bg:'#eff4ff', fg:'#1d4ed8', ic:'<path d="M3 13l2-5a2 2 0 0 1 1.9-1.3h10.2A2 2 0 0 1 19 8l2 5v4a1 1 0 0 1-1 1h-1a2 2 0 0 1-4 0H9a2 2 0 0 1-4 0H4a1 1 0 0 1-1-1z"/><path d="M3 13h18"/>',
   f:d => d.registered, s:(n, all) => { const w = all.filter(d => !d.registered).length; return w ? w + ' şoför kayıt bekliyor' : 'Kayıtlı tüm araçlar'; }},
  {k:'canli', l:'Seferde', bg:'#ecfdf3', fg:'#12a150', ic:'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
   f:d => d.status === 'canli', s:(n, all) => { const m = all.filter(d => d.status === 'canli' && d.speed_kmh >= 5).length; return n ? m + ' tanesi hareket halinde' : 'Şu an seferde araç yok'; }},
  {k:'durdu', l:'Duran', bg:'#f2f4f7', fg:'#667085', ic:'<rect x="6" y="6" width="12" height="12" rx="2"/>',
   f:d => d.status === 'durdu', s:() => 'Seferi bitmiş araçlar'},
  {k:'sinyal_yok', l:'Sinyali kesilen', bg:'#fffaeb', fg:'#e08a00', ic:'<path d="M2 8.8a15 15 0 0 1 4.2-2.6M9.6 5.2A15 15 0 0 1 22 8.8M5 12.5a10 10 0 0 1 4-2.1M15 10.6a10 10 0 0 1 4 1.9M8.5 16a5 5 0 0 1 7 0M12 20h.01M3 3l18 18"/>',
   f:d => d.status === 'sinyal_yok', s:() => '2 dakikadır konum gelmiyor'},
];

function render(now) {
  $('cards').innerHTML = CARDS.map(c => { const n = drivers.filter(c.f).length; return `<button type="button" class="card stat ${filter === c.k ? 'on' : ''}" data-k="${c.k}">
    <span class="ic" style="background:${c.bg};color:${c.fg}"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${c.ic}</svg></span>
    <span><div class="n">${n}</div><div class="l">${c.l}</div><div class="s">${c.s(n, drivers)}</div></span></button>`; }).join('');
  const q = $('q').value.trim().toLocaleLowerCase('tr');
  const cf = CARDS.find(c => c.k === filter);
  const list = drivers.filter(d => (!cf || cf.f(d)) && (!q || (d.name + ' ' + d.plate + ' 0' + d.phone).toLocaleLowerCase('tr').includes(q)));
  $('filterInfo').innerHTML = cf ? `Filtre: <b>${cf.l}</b> · <a href="#" id="clearF">kaldır</a>` : `${drivers.length} şoför`;
  if ($('clearF')) $('clearF').onclick = e => { e.preventDefault(); filter = null; render(nowS()); };
  if (!drivers.length) { $('list').innerHTML = `<li class="empty">Henüz şoför yok.${can('drivers.edit') ? ' “+ Şoför” düğmesiyle ilk şoförü ekleyin; size bir kayıt kodu verilecek.' : ''}</li>`; return; }
  const editor = can('drivers.edit'), deleter = can('drivers.delete');
  $('list').innerHTML = list.map(d => {
    const dot = d.status === 'bekliyor' ? 'background:#fff;border:2px dashed var(--off)' : 'background:' + COLORS[d.status];
    const link = location.origin + base + 'surucu.php';
    const apk = location.origin + base + 'indir/takipcim-sofor.apk';
    let invite = '';
    if (!d.registered && d.code) {
      const text = `Takipçim araç takip kaydı:\n1) Takipçim Şoför uygulamasını indir ve kur: ${apk}\n2) Numaran: ${fmtPhone(d.phone)}\n3) Kayıt kodun: ${d.code}\n(Uygulama kurulamazsa bu adresten de kayıt olabilirsin: ${link})`;
      const wa = 'https://wa.me/90' + d.phone + '?text=' + encodeURIComponent(text);
      invite = `<div class="invite">Kayıt kodu: <b>${esc(d.code)}</b><br>Şoför uygulamayı kurup numarası ve bu kodla kayıt olacak.
        <div class="acts"><a class="btn ghost sm" href="${wa}" target="_blank" rel="noopener">WhatsApp ile gönder</a></div></div>`;
    }
    return `<li class="drv ${selected === d.id ? 'sel' : ''}" data-id="${d.id}">
      <div class="row1"><i class="dot" style="${dot}"></i><span class="name">${esc(d.name)}</span>${d.plate ? `<span class="plate">${esc(d.plate)}</span>` : ''}</div>
      ${d.vehicle ? `<div class="vline">${esc(d.vehicle)}</div>` : ''}
      <div class="meta"><span>${LABEL[d.status]}</span><span>${fmtPhone(d.phone)}</span>
        ${d.registered ? `<span>${ago(d.last_ts, now)}</span>` : ''}
        ${d.speed_kmh !== null && d.status === 'canli' ? `<span>${d.speed_kmh} km/sa</span>` : ''}</div>
      ${invite}
      <div class="acts">
        ${editor && d.registered && (d.status === 'canli' || d.status === 'sinyal_yok') ? `<button class="btn ghost sm" data-act="stopcmd">Seferi bitir</button>` : ''}
        ${editor && d.registered && d.status === 'durdu' ? (d.cmd === 'start' ? `<span class="btn ghost sm" style="opacity:.6;cursor:default">Başlatma bekleniyor…</span>` : `<button class="btn ghost sm" data-act="startcmd">Sefer başlat</button>`) : ''}
        ${d.registered ? `<button class="btn ghost sm" data-act="track">Günlük detay</button>` : ''}
        ${editor ? `<button class="btn ghost sm" data-act="edit">Düzenle</button>` : ''}
        ${editor && d.registered ? `<button class="btn ghost sm" data-act="reset">Yeni kod ver</button>` : ''}
        ${deleter ? `<button class="btn ghost sm danger" data-act="del">Sil</button>` : ''}
      </div></li>`;
  }).join('') || '<li class="empty">Bu filtreye uyan şoför yok.</li>';
}

$('cards').addEventListener('click', e => {
  const b = e.target.closest('[data-k]'); if (!b) return;
  filter = filter === b.dataset.k ? null : b.dataset.k;
  render(nowS());
});

function drawMarkers(now) {
  if (!map) return;
  const seen = new Set();
  for (const d of drivers) {
    if (d.lat === null) continue;
    seen.add(d.id);
    const color = COLORS[d.status] === 'transparent' ? 'var(--off)' : COLORS[d.status];
    const html = `<div class="pin"><div class="tg">${esc(d.plate || d.name)}</div><div class="ball" style="background:${color}"></div></div>`;
    const icon = L.divIcon({html, className:'', iconSize:[90, 40], iconAnchor:[45, 38]});
    const pop = `<b>${esc(d.name)}</b>${d.plate ? ' · ' + esc(d.plate) : ''}<br>${LABEL[d.status]} · ${ago(d.last_ts, now)}${d.speed_kmh !== null ? '<br>' + d.speed_kmh + ' km/sa' : ''}<br>${fmtPhone(d.phone)}`;
    if (markers[d.id]) { markers[d.id].setLatLng([d.lat, d.lng]).setIcon(icon).setPopupContent(pop); }
    else { const id = d.id; markers[d.id] = L.marker([d.lat, d.lng], {icon}).addTo(map).bindPopup(pop).on('click', () => { if (!det || det.id !== id) openDetail(id); }); }
  }
  for (const id in markers) if (!seen.has(+id)) { map.removeLayer(markers[id]); delete markers[id]; }
  if (firstFit && seen.size) { fitAll(); firstFit = false; }
}

function fitAll() {
  const pts = drivers.filter(d => d.lat !== null).map(d => [d.lat, d.lng]);
  if (map && pts.length) map.fitBounds(pts, {padding:[50, 50], maxZoom:14});
}
$('fitAll').onclick = () => { closeDetail(); fitAll(); };
$('q').addEventListener('input', () => render(nowS()));

$('addBtn').onclick = () => driverDialog(null);

$('list').addEventListener('click', async e => {
  const li = e.target.closest('.drv'); if (!li) return;
  if (e.target.closest('a')) return;
  const d = drivers.find(x => x.id === +li.dataset.id); if (!d) return;
  const act = e.target.closest('[data-act]')?.dataset.act;
  if (act === 'del') return dialogForm({title:'Şoförü sil', danger:true, submit:'Evet, sil',
    text:`<b>${esc(d.name)}</b> ve bütün konum geçmişi silinecek. Bu işlem geri alınamaz.`,
    onSubmit: async () => { const j = await api('driver_delete', {id:d.id}); if (!j.ok) return j.error; load(); return null; }});
  if (act === 'reset') return dialogForm({title:'Yeni kayıt kodu', submit:'Yeni kod ver',
    text:`<b>${esc(d.name)}</b> için yeni kod oluşturulacak. Şoförün telefonundaki kayıt iptal olur; yeni kodla tekrar kayıt olması gerekir.`,
    onSubmit: async () => { const j = await api('driver_reset', {id:d.id}); if (!j.ok) return j.error; selected = d.id; load(); return null; }});
  if (act === 'startcmd') return dialogForm({title:'Sefer başlat', submit:'İstek gönder',
    text:`<b>${esc(d.name)}</b> şoförünün telefonuna sefer başlatma isteği gönderilecek. Şoför onayladığında konum gönderimi başlar.`,
    onSubmit: async () => { const j = await api('c_driver_cmd', {id:d.id, cmd:'start'}); if (!j.ok) return j.error; load(); return null; }});
  if (act === 'stopcmd') return dialogForm({title:'Seferi bitir', danger:true, submit:'Seferi bitir',
    text:`<b>${esc(d.name)}</b> şoförünün seferi merkezden bitirilecek; konum gönderimi duracak.`,
    onSubmit: async () => { const j = await api('c_driver_cmd', {id:d.id, cmd:'stop'}); if (!j.ok) return j.error; load(); return null; }});
  if (act === 'edit') return driverDialog(d);
  if (act === 'track') return openDetail(d.id);
  if (d.registered) return openDetail(d.id);
  selected = d.id; render(nowS());
  if (map && d.lat !== null) { map.setView([d.lat, d.lng], Math.max(map.getZoom(), 14)); markers[d.id]?.openPopup(); }
});

/* ---------- belge tarihleri ---------- */
const fmtDay = s => s ? s.split('-').reverse().join('.') : '';
function due(st) {
  if (!st) return '<span class="due none">girilmedi</span>';
  const t = st.days < 0 ? `${-st.days} gün geçti` : st.days === 0 ? 'bugün' : `${st.days} gün`;
  return `<span class="due ${st.state}">${fmtDay(st.date)}${st.state !== 'ok' ? ` <small>· ${t}</small>` : ''}</span>`;
}
const isWarn = st => st && st.state !== 'ok';

function renderAlerts() {
  const el = $('alerts');
  if (!alerts.length) { el.classList.add('hidden'); return; }
  const past = alerts.filter(a => a.state === 'past').length, soon = alerts.length - past;
  el.className = 'alerts' + (past ? ' red' : '');
  el.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>
    <span style="flex:1">${past ? `<b>${past} belgenin süresi geçti</b>` : ''}${past && soon ? ', ' : ''}${soon ? `<b>${soon} belgenin bitişi yaklaşıyor</b> (${warnDays} gün içinde)` : ''}</span><u>Listeyi gör</u>`;
}
$('alerts').onclick = () => {
  dialogForm({title:'Tarihi yaklaşan belgeler', submit:'Kapat', wide:true,
    text:`Muayene, sigorta, kasko ve ehliyet bitiş tarihleri. ${warnDays} gün kala sarı, süresi geçince kırmızı görünür. Satıra tıklayıp tarihi güncelleyebilirsiniz.`,
    after:`<ul class="alist">${alerts.map((a, i) => `<li data-i="${i}"><span style="flex:1"><b>${esc(a.who)}</b> · ${esc(a.what)}</span>${due(a)}</li>`).join('')}</ul>`,
    onSubmit: async () => null});
  $('dlgForm').querySelector('.alist').onclick = async e => {
    const li = e.target.closest('li'); if (!li) return;
    const a = alerts[+li.dataset.i]; $('dlg').close();
    if (a.type === 'vehicle') { await fetchVehicles(); const v = vehicles.find(x => x.id === a.id); if (v) vehicleDialog(v); }
    else { const d = drivers.find(x => x.id === a.id); if (d) driverDialog(d); }
  };
};

async function fetchVehicles() { const j = await api('vehicles'); if (j.ok) { vehicles = j.vehicles; warnDays = j.warn_days; } return vehicles; }
async function fetchDrivers() { const j = await api('drivers'); if (j.ok) { drivers = j.drivers; alerts = j.alerts || []; } return drivers; }
function refreshAll() { if (view === 'map') load(); if (view === 'vehicles') loadVehicles(); if (view === 'drivers') loadDrivers(); }

/* ---------- şoför kartı ---------- */
async function driverDialog(d) {
  await fetchVehicles();
  const vopts = [['', '— Araç verilmedi —'], ...vehicles.filter(v => v.active || v.id === d?.vehicle_id).map(v => [v.id,
    v.plate + (v.brand || v.model ? ' · ' + (v.brand + ' ' + v.model).trim() : '') + (v.driver && v.driver_id !== d?.id ? ` (şu an: ${v.driver})` : '')])];
  const lopts = [['', '— Seçilmedi —'], ...ME.license_classes.map(c => [c, c])];
  dialogForm({title: d ? 'Şoför kartı' : 'Şoför ekle', submit: d ? 'Kaydet' : 'Ekle ve kayıt kodu oluştur', wide:true,
    text: !d ? 'Kaydedince şoföre WhatsApp ile gönderebileceğiniz 4 haneli kayıt kodu oluşur.' : '',
    fields:[
      {id:'name', label:'Ad soyad', value:d?.name},
      {id:'phone', label:'Telefon', value:d ? fmtPhone(d.phone) : '', placeholder:'05XX XXX XX XX', attrs:'inputmode="tel"', help: d?.registered ? 'Şoför bu numarayla kayıtlı; değiştirirseniz uygulaması çalışmaya devam eder.' : ''},
      {id:'vehicle_id', label:'Kullandığı araç', type:'select', value:d?.vehicle_id ?? '', options:vopts, help:'Başka şoförde olan bir aracı seçerseniz araç o şoförden alınır.'},
      {id:'license_class', label:'Ehliyet sınıfı', type:'select', value:d?.license_class ?? '', options:lopts},
      {id:'license_date', label:'Ehliyet bitiş tarihi', type:'date', value:d?.license?.date ?? '', required:false},
      {id:'_', label:'', type:'hidden', required:false},
      {id:'notes', label:'Notlar', type:'textarea', value:d?.notes ?? '', full:true, placeholder:'Örn. gece vardiyası, yedek araç kullanabilir…'}],
    after: d ? `<div><button class="btn ghost sm" type="button" id="dHist">Araç geçmişini göster</button><ul class="hist hidden" id="dHistList" style="margin-top:8px"></ul></div>` : '',
    onSubmit: async v => {
      delete v._;
      const j = await api(d ? 'driver_update' : 'driver_add', d ? {id:d.id, ...v} : v);
      if (!j.ok) return j.error;
      if (!d) { selected = j.id; filter = null; }
      refreshAll(); return null;
    }});
  if (!can('drivers.edit')) $('dlgForm').querySelectorAll('input,select,textarea').forEach(x => x.disabled = true), $('dlgOk').classList.add('hidden');
  if (d) $('dHist').onclick = () => showHistory('driver', d.id, $('dHistList'));
}

async function showHistory(type, id, el) {
  const j = await api('history', null, `&type=${type}&id=${id}`);
  el.classList.remove('hidden');
  if (!j.ok) { el.innerHTML = `<li>${esc(j.error)}</li>`; return; }
  el.innerHTML = j.rows.length ? j.rows.map(r => `<li><b>${esc(type === 'driver' ? r.plate : r.driver)}</b><br><small>${fmtDate(r.start)} → ${r.end ? fmtDate(r.end) : 'hâlâ kullanıyor'}</small></li>`).join('')
    : '<li><small>Henüz kayıt yok.</small></li>';
}

/* ---------- araç kartı ---------- */
async function vehicleDialog(v) {
  if (!drivers.length) await fetchDrivers();
  const dopts = [['', '— Şoför yok —'], ...drivers.map(d => [d.id, d.name + (d.vehicle_id && d.vehicle_id !== v?.id ? ` (şu an ${d.plate})` : '')])];
  dialogForm({title: v ? 'Araç kartı' : 'Araç ekle', submit: v ? 'Kaydet' : 'Ekle', wide:true,
    fields:[
      {id:'plate', label:'Plaka', value:v?.plate, placeholder:'01 ABC 123', attrs:'style="text-transform:uppercase"'},
      {id:'driver_id', label:'Şoför', type:'select', value:v?.driver_id ?? '', options:dopts},
      {id:'brand', label:'Marka', value:v?.brand, required:false, placeholder:'Ford'},
      {id:'model', label:'Model', value:v?.model, required:false, placeholder:'Transit'},
      {id:'year', label:'Model yılı', value:v?.year ?? '', required:false, attrs:'inputmode="numeric" maxlength="4"'},
      {id:'active', label:'Durum', type:'select', value: v && !v.active ? '0' : '1', options:[['1', 'Kullanımda'], ['0', 'Kullanım dışı (satıldı, serviste…)']]},
      {id:'inspection_date', label:'Muayene bitiş tarihi', type:'date', value:v?.inspection?.date ?? '', required:false},
      {id:'insurance_date', label:'Trafik sigortası bitiş tarihi', type:'date', value:v?.insurance?.date ?? '', required:false},
      {id:'casco_date', label:'Kasko bitiş tarihi', type:'date', value:v?.casco?.date ?? '', required:false},
      {id:'_', label:'', type:'hidden', required:false},
      {id:'notes', label:'Notlar', type:'textarea', value:v?.notes ?? '', full:true, placeholder:'Örn. lastik değişimi, servis bilgisi…'}],
    after: v ? `<div><button class="btn ghost sm" type="button" id="vHist">Bu aracı kullanan şoförler</button><ul class="hist hidden" id="vHistList" style="margin-top:8px"></ul></div>` : '',
    onSubmit: async x => {
      const did = x.driver_id; delete x.driver_id; delete x._;
      x.active = x.active === '1';
      const j = await api(v ? 'vehicle_update' : 'vehicle_add', v ? {id:v.id, ...x} : x);
      if (!j.ok) return j.error;
      const vid = v ? v.id : j.id;
      if (String(did || '') !== String(v?.driver_id ?? '')) {
        const a = await api('assign', {vehicle_id:vid, driver_id: did ? +did : 0});
        if (!a.ok) return a.error;
      }
      refreshAll(); return null;
    }});
  if (!can('drivers.edit')) $('dlgForm').querySelectorAll('input,select,textarea').forEach(x => x.disabled = true), $('dlgOk').classList.add('hidden');
  if (v) $('vHist').onclick = () => showHistory('vehicle', v.id, $('vHistList'));
}

/* ---------- araçlar sayfası ---------- */
async function loadVehicles() {
  await Promise.all([fetchVehicles(), fetchDrivers()]);
  renderAlerts();
  const q = $('vQ').value.trim().toLocaleLowerCase('tr'), w = $('vWarn').checked;
  const list = vehicles.filter(v => (!q || [v.plate, v.brand, v.model, v.driver].join(' ').toLocaleLowerCase('tr').includes(q))
    && (!w || isWarn(v.inspection) || isWarn(v.insurance) || isWarn(v.casco)));
  $('vehAdd').classList.toggle('hidden', !can('drivers.edit'));
  $('vehBody').innerHTML = list.map(v => `<tr data-id="${v.id}" style="${v.active ? '' : 'opacity:.55'}">
    <td><span class="plate">${esc(v.plate)}</span>${v.active ? '' : ' <span class="tag off">Kullanım dışı</span>'}</td>
    <td>${esc((v.brand + ' ' + v.model).trim()) || '<span style="color:var(--off)">—</span>'}${v.year ? ` <small style="color:var(--mute)">${v.year}</small>` : ''}</td>
    <td>${v.driver ? esc(v.driver) : '<span style="color:var(--off)">—</span>'}</td>
    <td>${due(v.inspection)}</td><td>${due(v.insurance)}</td><td>${due(v.casco)}</td>
    <td style="text-align:right;white-space:nowrap"><button class="btn ghost sm" data-v="edit">${can('drivers.edit') ? 'Düzenle' : 'Aç'}</button>${can('drivers.delete') ? ' <button class="btn ghost sm danger" data-v="del">Sil</button>' : ''}</td></tr>`).join('')
    || `<tr><td colspan="7" class="empty">${vehicles.length ? 'Bu aramaya uyan araç yok.' : 'Henüz araç yok. “+ Araç ekle” ile ilk aracınızı ekleyin.'}</td></tr>`;
}
$('vehAdd').onclick = () => vehicleDialog(null);
$('vQ').addEventListener('input', loadVehicles);
$('vWarn').addEventListener('change', loadVehicles);
$('vehBody').addEventListener('click', e => {
  const b = e.target.closest('[data-v]'); const tr = e.target.closest('tr[data-id]'); if (!tr) return;
  const v = vehicles.find(x => x.id === +tr.dataset.id); if (!v) return;
  if (b?.dataset.v === 'del') return dialogForm({title:'Aracı sil', danger:true, submit:'Evet, sil',
    text:`<b>${esc(v.plate)}</b> araç listesinden silinecek. ${v.driver ? esc(v.driver) + ' adlı şoförün aracı boşa çıkar. ' : ''}Konum geçmişi silinmez. Satıldıysa silmek yerine “Kullanım dışı” yapmanız önerilir.`,
    onSubmit: async () => { const j = await api('vehicle_delete', {id:v.id}); if (!j.ok) return j.error; loadVehicles(); return null; }});
  vehicleDialog(v);
});

/* ---------- şoförler sayfası ---------- */
async function loadDrivers() {
  await fetchDrivers();
  renderAlerts();
  const q = $('dQ').value.trim().toLocaleLowerCase('tr'), w = $('dWarn').checked;
  const list = drivers.filter(d => (!q || [d.name, '0' + d.phone, d.plate, d.vehicle].join(' ').toLocaleLowerCase('tr').includes(q)) && (!w || isWarn(d.license)));
  $('drvAdd').classList.toggle('hidden', !can('drivers.edit'));
  $('drvBody').innerHTML = list.map(d => `<tr data-id="${d.id}">
    <td><b>${esc(d.name)}</b></td>
    <td style="white-space:nowrap">${fmtPhone(d.phone)}</td>
    <td>${d.plate ? `<span class="plate">${esc(d.plate)}</span>${d.vehicle ? `<div class="vline">${esc(d.vehicle)}</div>` : ''}` : '<span style="color:var(--off)">—</span>'}</td>
    <td style="white-space:nowrap">${d.license_class ? `<span class="tag">${esc(d.license_class)}</span> ` : ''}${due(d.license)}</td>
    <td class="hide-m">${d.registered ? '<span class="tag operator">Kayıtlı</span>' : `<span class="tag">Kod: ${esc(d.code || '••••')}</span>`}</td>
    <td class="hide-m note" title="${esc(d.notes)}">${esc(d.notes) || ''}</td>
    <td style="text-align:right;white-space:nowrap"><button class="btn ghost sm" data-d="edit">${can('drivers.edit') ? 'Düzenle' : 'Aç'}</button>${can('drivers.delete') ? ' <button class="btn ghost sm danger" data-d="del">Sil</button>' : ''}</td></tr>`).join('')
    || `<tr><td colspan="7" class="empty">${drivers.length ? 'Bu aramaya uyan şoför yok.' : 'Henüz şoför yok.'}</td></tr>`;
}
$('drvAdd').onclick = () => driverDialog(null);
$('dQ').addEventListener('input', loadDrivers);
$('dWarn').addEventListener('change', loadDrivers);
$('drvBody').addEventListener('click', e => {
  const b = e.target.closest('[data-d]'); const tr = e.target.closest('tr[data-id]'); if (!tr) return;
  const d = drivers.find(x => x.id === +tr.dataset.id); if (!d) return;
  if (b?.dataset.d === 'del') return dialogForm({title:'Şoförü sil', danger:true, submit:'Evet, sil',
    text:`<b>${esc(d.name)}</b> ve bütün konum geçmişi silinecek. Bu işlem geri alınamaz.`,
    onSubmit: async () => { const j = await api('driver_delete', {id:d.id}); if (!j.ok) return j.error; loadDrivers(); return null; }});
  driverDialog(d);
});

/* ---------- kullanıcılar ---------- */
let users = [];
const roleOpts = () => Object.entries(ME.roles);
async function loadUsers() {
  const j = await api('users'); if (!j.ok) return;
  users = j.users;
  $('usersBody').innerHTML = users.map(u => `<tr data-id="${u.id}">
    <td><div style="display:flex;align-items:center;gap:10px"><span class="av" style="background:${u.active ? '#6c8cff' : '#d0d5dd'}">${esc(initials(u.name))}</span><b>${esc(u.name)}</b>${u.me ? ' <span class="tag">siz</span>' : ''}</div></td>
    <td>${esc(u.username)}</td>
    <td>${u.super ? '<span class="tag super">Sistem sahibi</span> ' : ''}<span class="tag ${u.role}">${esc(ME.roles[u.role] || u.role)}</span>${u.active ? '' : ' <span class="tag off">Kapalı</span>'}</td>
    <td class="hide-m" style="color:var(--mute)">${u.last_login ? fmtDate(u.last_login) : 'hiç girmedi'}</td>
    <td style="text-align:right;white-space:nowrap">${(u.super && !ME.user.super) ? '' : `<button class="btn ghost sm" data-u="edit">Düzenle</button> <button class="btn ghost sm" data-u="pw">Şifre</button>${u.me || u.super ? '' : ' <button class="btn ghost sm danger" data-u="del">Sil</button>'}`}</td></tr>`).join('');
}
$('userAdd').onclick = () => dialogForm({title:'Kullanıcı ekle', submit:'Ekle', fields:[
    {id:'name', label:'Ad soyad'},
    {id:'username', label:'Kullanıcı adı', help:'Girişte kullanılır. Türkçe karakter ve boşluk olmadan, ör. ahmet.yilmaz', attrs:'autocapitalize="none" spellcheck="false"'},
    {id:'role', label:'Yetki', type:'select', value:'operator', options:roleOpts()},
    {id:'password', label:'Şifre', type:'password', help:'En az 8 karakter. Bu şifreyi kişiye siz iletin; kendisi sonra değiştirebilir.', attrs:'autocomplete="new-password" minlength="8"'}],
  onSubmit: async v => { const j = await api('user_add', v); if (!j.ok) return j.error; loadUsers(); return null; }});
$('usersBody').addEventListener('click', e => {
  const b = e.target.closest('[data-u]'); if (!b) return;
  const u = users.find(x => x.id === +b.closest('tr').dataset.id); if (!u) return;
  if (b.dataset.u === 'edit') dialogForm({title:'Kullanıcıyı düzenle', fields:[
      {id:'name', label:'Ad soyad', value:u.name},
      {id:'role', label:'Yetki', type:'select', value:u.role, options:roleOpts()},
      {id:'active', label:'Hesap durumu', type:'select', value:u.active ? '1' : '0', options:[['1','Açık: giriş yapabilir'],['0','Kapalı: giriş yapamaz']]}],
    onSubmit: async v => { const j = await api('user_update', {id:u.id, name:v.name, role:v.role, active:v.active === '1'}); if (!j.ok) return j.error; loadUsers(); return null; }});
  if (b.dataset.u === 'pw') dialogForm({title:'Şifre belirle', text:`<b>${esc(u.name)}</b> (${esc(u.username)}) için yeni şifre.`, submit:'Kaydet', fields:[
      {id:'password', label:'Yeni şifre', type:'password', help:'En az 8 karakter.', attrs:'autocomplete="new-password" minlength="8"'}],
    onSubmit: async v => { const j = await api('user_password', {id:u.id, password:v.password}); return j.ok ? null : j.error; }});
  if (b.dataset.u === 'del') dialogForm({title:'Kullanıcıyı sil', danger:true, submit:'Evet, sil',
    text:`<b>${esc(u.name)}</b> artık panele giremeyecek. Geçmiş işlem kayıtları silinmez.`,
    onSubmit: async () => { const j = await api('user_delete', {id:u.id}); if (!j.ok) return j.error; loadUsers(); return null; }});
});

/* ---------- işlem kaydı ---------- */
let auditLast = 0, auditT = null;
async function loadAudit(reset) {
  if (reset) { auditLast = 0; $('auditBody').innerHTML = ''; }
  const q = $('auditQ').value.trim();
  const j = await api('audit', null, (auditLast ? '&before=' + auditLast : '') + (q ? '&q=' + encodeURIComponent(q) : ''));
  if (!j.ok) return;
  if (j.rows.length) auditLast = j.rows[j.rows.length - 1].id;
  $('auditBody').insertAdjacentHTML('beforeend', j.rows.map(r => `<tr><td>${fmtDate(r.ts)}</td>
    <td>${r.name ? `<b>${esc(r.name)}</b>` : '<span style="color:var(--mute)">Şoför / sistem</span>'}</td>
    <td>${esc(r.action)}<div class="meta" style="margin:2px 0 0" ></div></td>
    <td class="hide-m" style="color:var(--mute)">${esc(r.detail || '')}</td></tr>`).join(''));
  if (reset && !j.rows.length) $('auditBody').innerHTML = '<tr><td colspan="4" class="empty">Kayıt yok.</td></tr>';
  $('auditMore').classList.toggle('hidden', !j.more);
}
$('auditMore').onclick = () => loadAudit(false);
$('auditQ').addEventListener('input', () => { clearTimeout(auditT); auditT = setTimeout(() => loadAudit(true), 300); });

/* ---------- firma ayarları ---------- */
let logoData;
function showLogo(src) { $('logoPrev').innerHTML = src ? `<img src="${esc(src)}" alt="Logo">` : '<span style="color:var(--mute)">Logo yok</span>'; }
function loadCompany() { $('cName').value = ME.company.name; logoData = undefined; showLogo(ME.company.logo); $('companyMsg').textContent = ''; }
$('logoFile').onchange = () => {
  const f = $('logoFile').files[0]; if (!f) return;
  const img = new Image();
  img.onload = () => {
    const k = Math.min(1, 480 / img.width, 160 / img.height);
    const c = document.createElement('canvas');
    c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    let data = c.toDataURL('image/png');
    if (data.length > 380000) data = c.toDataURL('image/webp', .9);
    logoData = data; showLogo(data); URL.revokeObjectURL(img.src);
    $('companyMsg').className = 'msg'; $('companyMsg').textContent = 'Kaydet düğmesine basınca logo kaydedilecek.';
  };
  img.onerror = () => { $('companyMsg').className = 'msg'; $('companyMsg').textContent = 'Bu resim açılamadı.'; };
  img.src = URL.createObjectURL(f);
  $('logoFile').value = '';
};
$('logoDel').onclick = () => { logoData = null; showLogo(null); $('companyMsg').className = 'msg'; $('companyMsg').textContent = 'Kaydet düğmesine basınca logo kaldırılacak.'; };
$('companyForm').addEventListener('submit', async e => {
  e.preventDefault();
  const body = {name: $('cName').value};
  if (logoData !== undefined) body.logo = logoData;
  const j = await api('company_update', body);
  $('companyMsg').className = j.ok ? 'msg ok' : 'msg';
  $('companyMsg').textContent = j.ok ? 'Kaydedildi.' : j.error;
  if (j.ok) { const m = await api('me'); if (m.ok && m.logged_in) { ME = m; const keep = view; showDash(); go(keep); $('companyMsg').className = 'msg ok'; $('companyMsg').textContent = 'Kaydedildi.'; } }
});

/* ---------- firmalar ---------- */
let firms = [];
async function loadFirms() {
  const j = await api('companies'); if (!j.ok) return;
  firms = j.companies;
  $('firmsBody').innerHTML = firms.map(c => `<tr data-id="${c.id}">
    <td><b>${esc(c.name)}</b>${c.own ? ' <span class="tag">sizin firmanız</span>' : ''}${c.current && !c.own ? ' <span class="tag admin">şu an açık</span>' : ''}</td>
    <td>${c.drivers}</td><td>${c.users}</td>
    <td>${c.active ? '<span class="tag operator">Açık</span>' : '<span class="tag off">Kapalı</span>'}</td>
    <td style="text-align:right;white-space:nowrap">${c.current ? '' : '<button class="btn ghost sm" data-f="open">Ekranını aç</button> '}${c.own ? '' : `<button class="btn ghost sm ${c.active ? 'danger' : ''}" data-f="toggle">${c.active ? 'Kapat' : 'Aç'}</button>`}</td></tr>`).join('');
}
$('firmAdd').onclick = () => dialogForm({title:'Firma ekle', submit:'Firmayı aç', text:'Firmanın ilk Yönetici kullanıcısını da burada oluşturun. Bu kişi kendi ekibini kendisi ekleyebilir.', fields:[
    {id:'name', label:'Firma adı'},
    {id:'full_name', label:'Yöneticinin adı soyadı'},
    {id:'username', label:'Yöneticinin kullanıcı adı', attrs:'autocapitalize="none" spellcheck="false"'},
    {id:'password', label:'Yöneticinin şifresi', type:'password', help:'En az 8 karakter.', attrs:'autocomplete="new-password" minlength="8"'}],
  onSubmit: async v => { const j = await api('company_add', v); if (!j.ok) return j.error; loadFirms(); return null; }});
$('firmsBody').addEventListener('click', async e => {
  const b = e.target.closest('[data-f]'); if (!b) return;
  const c = firms.find(x => x.id === +b.closest('tr').dataset.id); if (!c) return;
  if (b.dataset.f === 'open') { await api('company_switch', {id:c.id}); view = 'map'; location.reload(); }
  if (b.dataset.f === 'toggle') dialogForm({title: c.active ? 'Firmayı kapat' : 'Firmayı aç', danger:c.active, submit: c.active ? 'Kapat' : 'Aç',
    text: c.active ? `<b>${esc(c.name)}</b> kullanıcıları panele giremeyecek. Şoförlerin konumları gelmeye devam eder, hiçbir kayıt silinmez.` : `<b>${esc(c.name)}</b> kullanıcıları yeniden giriş yapabilecek.`,
    onSubmit: async () => { const j = await api('company_active', {id:c.id, active:!c.active}); if (!j.ok) return j.error; loadFirms(); return null; }});
});

/* ---------- uyarılar ---------- */
const EV = {
  speed:{l:'Hız aşımı', c:'#d92d20', bg:'#fef3f2'}, stop:{l:'Uzun duraklama', c:'#b54708', bg:'#fffaeb'},
  nosignal:{l:'Sinyal kesildi', c:'#475467', bg:'#f2f4f7'}, zone_in:{l:'Bölgeye girdi', c:'#027a48', bg:'#ecfdf3'},
  zone_out:{l:'Bölgeden çıktı', c:'#3538cd', bg:'#eef4ff'}};
function evText(e) {
  if (e.type === 'speed') return `${e.value} km/sa hızla gitti (sınır ${e.info} km/sa)`;
  if (e.type === 'stop') return `Aynı yerde ${e.value} dakikadan uzun durdu`;
  if (e.type === 'nosignal') return `${e.value} dakikadır konum gelmiyor`;
  if (e.type === 'zone_in') return `“${e.zone}” bölgesine girdi`;
  if (e.type === 'zone_out') return `“${e.zone}” bölgesinden çıktı`;
  return '';
}
const evWho = e => (e.driver || '') + (e.plate ? ' · ' + e.plate : '');
const evTag = e => `<span class="etag" style="background:${EV[e.type].bg};color:${EV[e.type].c}">${EV[e.type].l}</span>`;
const hm = ts => new Date(ts * 1000).toLocaleTimeString('tr-TR', {hour:'2-digit', minute:'2-digit'});
const dayStr = ts => { const d = ts ? new Date(ts * 1000) : new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
const fmtDur = s => { const h = Math.floor(s / 3600), m = Math.round((s % 3600) / 60); return h ? `${h} sa ${m} dk` : `${m} dk`; };
const fmtKm = km => km.toLocaleString('tr-TR', {maximumFractionDigits:1}) + ' km';
let evLast = -1, evUnread = 0, evRows = [], evSeenAt = 0;

async function pollEvents() {
  const j = await api('events_poll', null, '&after=' + evLast);
  if (j.ok) handleEv(j.ev);
}
function handleEv(ev) {
  if (!ev) return;
  const fresh = evLast >= 0 ? ev.new.filter(e => e.id > evLast) : [];
  evLast = Math.max(evLast, ev.last); evUnread = ev.unread;
  if (fresh.length) {
    fresh.slice(0, 3).reverse().forEach(toast);
    if (fresh.length > 3) toast({more: fresh.length - 3});
    beep(); notify(fresh);
    if (view === 'events') loadEvents(true);
  }
  updateBadge();
}
function updateBadge() {
  const b = document.querySelector('#tabs [data-v="events"]');
  if (b) b.innerHTML = 'Uyarılar' + (evUnread ? `<span class="badge">${evUnread > 99 ? '99+' : evUnread}</span>` : '');
}
function toast(e) {
  const el = document.createElement('div');
  el.className = 'toast';
  if (e.more) { el.style.borderLeftColor = 'var(--brand)'; el.innerHTML = `<b>+${e.more} uyarı daha</b><small>Hepsini görmek için tıklayın</small>`; el.onclick = () => { go('events'); el.remove(); }; }
  else {
    el.style.borderLeftColor = EV[e.type].c;
    el.innerHTML = `<b style="color:${EV[e.type].c}">${EV[e.type].l}</b><span>${esc(evWho(e))}</span><small>${esc(evText(e))} · ${hm(e.ts)}</small>`;
    el.onclick = () => { showEventOnMap(e); el.remove(); };
  }
  $('toasts').prepend(el);
  while ($('toasts').children.length > 5) $('toasts').lastChild.remove();
  setTimeout(() => el.remove(), 15000);
}
function beep() {
  if (localStorage.getItem('tkSound') === '0') return;
  try {
    const a = beep.ctx || (beep.ctx = new (window.AudioContext || window.webkitAudioContext)());
    [0, .22].forEach(t => {
      const o = a.createOscillator(), g = a.createGain();
      o.frequency.value = 880; g.gain.setValueAtTime(.0001, a.currentTime + t);
      g.gain.exponentialRampToValueAtTime(.25, a.currentTime + t + .02);
      g.gain.exponentialRampToValueAtTime(.0001, a.currentTime + t + .18);
      o.connect(g).connect(a.destination); o.start(a.currentTime + t); o.stop(a.currentTime + t + .2);
    });
  } catch {}
}
function notify(list) {
  if (!('Notification' in window) || Notification.permission !== 'granted' || !document.hidden) return;
  const e = list[0];
  try { new Notification('Takipçim · ' + EV[e.type].l, {body: evWho(e) + '\n' + evText(e) + (list.length > 1 ? `\n(+${list.length - 1} uyarı daha)` : ''), tag:'takipcim'}); } catch {}
}

function renderEvCfg() {
  const a = ME.alert, f = (v, u) => v ? `<b>${v} ${u}</b>` : '<b>kapalı</b>';
  const nOk = 'Notification' in window;
  $('evCfg').innerHTML = `<span>Hız sınırı: ${f(a.speed_limit, 'km/sa')}</span><span>Uzun duraklama: ${f(a.stop_minutes, 'dk')}</span><span>Sinyal kesilmesi: ${f(a.nosignal_minutes, 'dk')}</span><span class="sep"></span>
    <label class="chk"><input type="checkbox" id="evSound" ${localStorage.getItem('tkSound') === '0' ? '' : 'checked'}> Bu cihazda sesli uyarı</label>
    ${nOk && Notification.permission === 'default' ? '<button class="btn ghost sm" id="evNotif" type="button">Bilgisayar bildirimlerini aç</button>' : ''}
    ${nOk && Notification.permission === 'granted' ? '<span class="ok">✓ Bilgisayar bildirimleri açık</span>' : ''}`;
  $('evSound').onchange = e => { localStorage.setItem('tkSound', e.target.checked ? '1' : '0'); if (e.target.checked) beep(); };
  if ($('evNotif')) $('evNotif').onclick = async () => { await Notification.requestPermission(); renderEvCfg(); };
  $('evSet').classList.toggle('hidden', !can('company'));
}
$('evSet').onclick = () => dialogForm({title:'Uyarı ayarları', submit:'Kaydet',
  text:'Bir uyarıyı kapatmak için 0 yazın. Ayarlar firmanızın bütün araçları için geçerlidir.',
  fields:[
    {id:'speed_limit', label:'Hız sınırı (km/sa)', type:'number', value:ME.alert.speed_limit, attrs:'min="0" max="250"', help:'Araç bu hızı geçince uyarı verilir. Aynı araç için en fazla 10 dakikada bir.'},
    {id:'stop_minutes', label:'Uzun duraklama (dakika)', type:'number', value:ME.alert.stop_minutes, attrs:'min="0" max="720"', help:'Seferdeki araç aynı yerde bu kadar durursa uyarı verilir.'},
    {id:'nosignal_minutes', label:'Sinyal kesilmesi (dakika)', type:'number', value:ME.alert.nosignal_minutes, attrs:'min="0" max="720"', help:'Seferdeki araçtan bu kadar süre konum gelmezse uyarı verilir.'}],
  onSubmit: async v => {
    const b = {speed_limit:+v.speed_limit || 0, stop_minutes:+v.stop_minutes || 0, nosignal_minutes:+v.nosignal_minutes || 0};
    const j = await api('alert_settings', b); if (!j.ok) return j.error;
    ME.alert = b; renderEvCfg(); return null;
  }});

async function loadEvents(reset) {
  renderEvCfg();
  if (!drivers.length) await fetchDrivers();
  const sel = $('evDrv').value;
  $('evDrv').innerHTML = '<option value="">Bütün şoförler</option>' + drivers.map(d => `<option value="${d.id}" ${String(d.id) === sel ? 'selected' : ''}>${esc(d.name)}${d.plate ? ' · ' + esc(d.plate) : ''}</option>`).join('');
  $('evDay').max = dayStr();
  const p = new URLSearchParams();
  if ($('evType').value) p.set('type', $('evType').value);
  if ($('evDrv').value) p.set('driver', $('evDrv').value);
  if ($('evDay').value) p.set('day', $('evDay').value);
  if (!reset && evRows.length) p.set('before', evRows[evRows.length - 1].id);
  const j = await api('events', null, '&' + p);
  if (!j.ok) return;
  if (reset) evSeenAt = j.seen;
  evRows = reset ? j.rows : evRows.concat(j.rows);
  const filtered = $('evType').value || $('evDrv').value || $('evDay').value;
  $('evBody').innerHTML = evRows.map((e, i) => `<tr data-i="${i}" class="${e.id > evSeenAt ? 'new' : ''}">
    <td style="white-space:nowrap">${fmtDate(e.ts)}</td>
    <td><b>${esc(e.driver || '-')}</b>${e.plate ? ` <span class="plate">${esc(e.plate)}</span>` : ''}</td>
    <td>${evTag(e)}</td>
    <td class="hide-m">${esc(evText(e))}</td>
    <td style="text-align:right">${e.lat !== null ? '<button class="btn ghost sm" data-e="map" type="button">Haritada göster</button>' : ''}</td></tr>`).join('')
    || `<tr><td colspan="5" class="empty">${filtered ? 'Bu filtreye uyan uyarı yok.' : 'Henüz uyarı yok. Araçlar hız sınırını aşınca, uzun duraklayınca, sinyali kesilince ya da bölgelere girip çıkınca burada görünecek.'}</td></tr>`;
  $('evMore').classList.toggle('hidden', !j.more);
  const top = Math.max(evLast, evRows[0]?.id || 0);
  if (reset && top > evSeenAt && !filtered) { api('events_seen', {id:top}); evUnread = 0; updateBadge(); }
}
['evType', 'evDrv', 'evDay'].forEach(id => $(id).addEventListener('change', () => loadEvents(true)));
$('evClear').onclick = () => { $('evType').value = $('evDrv').value = $('evDay').value = ''; loadEvents(true); };
$('evMore').onclick = () => loadEvents(false);
$('evBody').addEventListener('click', e => {
  const tr = e.target.closest('tr[data-i]'); if (!tr || !e.target.closest('[data-e]')) return;
  showEventOnMap(evRows[+tr.dataset.i]);
});

/* ---------- raporlar ---------- */
const rp = {tab:'sum', key:'', data:null, zkey:'', zdata:null, csv:null, init:false};
const RPT = {sum:'Özet rapor', days:'Günlük döküm', zones:'Bölge ziyaretleri', docs:'Belge tarihleri'};
const WD = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
const AYLAR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const dOf = s => new Date(s + 'T12:00:00');
const tm = ts => ts ? hm(ts) : '–';
const rpDur = s => { s = Math.max(0, Math.round(s / 60)); const h = Math.floor(s / 60), m = s % 60; return h ? `${h} sa ${m} dk` : `${m} dk`; };
const rpKm = km => Math.round(km).toLocaleString('tr-TR');
const num1 = n => (Math.round(n * 10) / 10).toLocaleString('tr-TR');
const rpDrvN = (j, id) => j.drivers[id]?.name || '(silinmiş şoför)';
const rpVehN = (j, id) => id ? (j.vehicles[id]?.plate || '(silinmiş araç)') : '';
const cnt = (n, c) => `<span class="cnt ${n ? c : ''}">${n}</span>`;
const dayLbl = s => { const d = dOf(s); return `${fmtDay(s)} <small style="color:var(--mute)">${WD[d.getDay()]}</small>`; };

function rpRange(k) {
  const t = new Date(); t.setHours(12, 0, 0, 0);
  const d = new Date(t), dow = (t.getDay() + 6) % 7;   // 0 = Pazartesi
  if (k === 'today') return [ymd(t), ymd(t)];
  if (k === 'yest') { d.setDate(d.getDate() - 1); return [ymd(d), ymd(d)]; }
  if (k === 'week') { d.setDate(d.getDate() - dow); return [ymd(d), ymd(t)]; }
  if (k === 'lweek') { d.setDate(d.getDate() - dow - 7); const e = new Date(d); e.setDate(e.getDate() + 6); return [ymd(d), ymd(e)]; }
  if (k === 'month') return [ymd(new Date(t.getFullYear(), t.getMonth(), 1, 12)), ymd(t)];
  if (k === 'lmonth') return [ymd(new Date(t.getFullYear(), t.getMonth() - 1, 1, 12)), ymd(new Date(t.getFullYear(), t.getMonth(), 0, 12))];
  d.setDate(d.getDate() - 29); return [ymd(d), ymd(t)];
}

function openReports() {
  if (!rp.init) {
    rp.init = true;
    [$('rpFrom').value, $('rpTo').value] = rpRange('d30');
  }
  $('rpFrom').max = $('rpTo').max = dayStr();
  rp.key = rp.zkey = '';            // her açılışta taze veri
  if (!zones.length) fetchZones().then(fillZoneSel); else fillZoneSel();
  loadReport();
}

function fillZoneSel() {
  const v = $('rpZone').value;
  $('rpZone').innerHTML = '<option value="">Bütün bölgeler</option>' + zones.map(z => `<option value="${z.id}" ${String(z.id) === v ? 'selected' : ''}>${esc(z.name)}</option>`).join('');
}

function fillRpSelects(j) {
  const dv = $('rpDrv').value, vv = $('rpVeh').value;
  const ds = Object.entries(j.drivers).sort((a, b) => a[1].name.localeCompare(b[1].name, 'tr'));
  const vs = Object.entries(j.vehicles).sort((a, b) => a[1].plate.localeCompare(b[1].plate, 'tr'));
  $('rpDrv').innerHTML = '<option value="">Bütün şoförler</option>' + ds.map(([id, d]) => `<option value="${id}" ${id === dv ? 'selected' : ''}>${esc(d.name)}</option>`).join('');
  $('rpVeh').innerHTML = '<option value="">Bütün araçlar</option>' + vs.map(([id, v]) => `<option value="${id}" ${id === vv ? 'selected' : ''}>${esc(v.plate)}${v.model ? ' · ' + esc(v.model) : ''}</option>`).join('');
}

function rpUi() {
  const t = rp.tab;
  document.querySelectorAll('#rpTabs button').forEach(b => b.classList.toggle('on', b.dataset.r === t));
  const show = (id, on) => $(id).classList.toggle('hidden', !on);
  show('rpQuick', t !== 'docs'); show('rpFrom', t !== 'docs'); show('rpTo', t !== 'docs'); $('rpFilter').querySelector('.sep').classList.toggle('hidden', t === 'docs');
  show('rpBy', t === 'sum'); show('rpDrv', t !== 'docs'); show('rpVeh', t !== 'docs');
  show('rpZone', t === 'zones'); show('rpShortL', t === 'zones'); show('rpWarnL', t === 'docs');
  const f = $('rpFrom').value, to = $('rpTo').value;
  document.querySelectorAll('#rpQuick .chip').forEach(c => { const r = rpRange(c.dataset.q); c.classList.toggle('on', r[0] === f && r[1] === to); });
}

function rpHead(sub) {
  const c = ME.company;
  $('rpHead').innerHTML = `<div>${c.logo ? `<img src="${esc(c.logo)}" alt=""><br>` : ''}<b>${esc(c.name)}</b><br><small>${RPT[rp.tab]}${sub ? ' · ' + esc(sub) : ''}</small></div>
    <small>Hazırlanma: ${fmtDate(nowS())}<br>Takipçim filo yönetimi</small>`;
}

async function loadReport() {
  const tab = rp.tab;
  rpUi();
  if (tab === 'docs') return renderDocs();
  const from = $('rpFrom').value, to = $('rpTo').value;
  if (!from || !to) { $('rpOut').innerHTML = '<div class="card empty">Başlangıç ve bitiş tarihini seçin.</div>'; return; }
  const p = new URLSearchParams({from, to});
  if ($('rpDrv').value) p.set('driver', $('rpDrv').value);
  if ($('rpVeh').value) p.set('vehicle', $('rpVeh').value);
  const isZ = tab === 'zones';
  if (isZ && $('rpZone').value) p.set('zone', $('rpZone').value);
  const key = p.toString();
  if ((isZ ? rp.zkey : rp.key) !== key) {
    $('rpOut').innerHTML = '<div class="card empty">Rapor hazırlanıyor…</div>';
    const j = await api(isZ ? 'report_zones' : 'report', null, '&' + key);
    if (rp.tab !== tab) return;
    if (!j.ok) { rp.csv = null; $('rpOut').innerHTML = `<div class="card empty">${esc(j.error)}</div>`; return; }
    if (isZ) { rp.zkey = key; rp.zdata = j; } else { rp.key = key; rp.data = j; }
    fillRpSelects(j);
  }
  ({sum:renderSum, days:renderDays, zones:renderZones})[tab]();
}

function rangeText(j) { return j.from === j.to ? fmtDay(j.from) : `${fmtDay(j.from)} – ${fmtDay(j.to)}`; }
function filterText() {
  const a = [];
  if ($('rpDrv').value) a.push($('rpDrv').selectedOptions[0].text);
  if ($('rpVeh').value) a.push($('rpVeh').selectedOptions[0].text);
  if (rp.tab === 'zones' && $('rpZone').value) a.push($('rpZone').selectedOptions[0].text);
  return a.join(', ');
}
function sinceNote(j) {
  return j.from < j.since ? `<div class="note">Kayıtlar <b>${fmtDay(j.since)}</b> tarihinden itibaren tutuluyor; daha önceki günler için bilgi yok.</div>` : '';
}

function rpGroups(j, by) {
  const g = {};
  for (const r of j.rows) {
    const k = by === 'vehicle' ? (r.vehicle_id || 0) : r.driver_id;
    const x = g[k] || (g[k] = {k, km:0, mov:0, max:0, days:new Set(), sp:0, st:0, ns:0, other:new Set()});
    x.km += r.km; x.mov += r.moving_s; x.max = Math.max(x.max, r.max_kmh);
    if (r.km >= 1) x.days.add(r.day);
    x.sp += r.speed_n; x.st += r.stop_n; x.ns += r.nosig_n;
    const o = by === 'vehicle' ? rpDrvN(j, r.driver_id) : rpVehN(j, r.vehicle_id);
    if (o && r.km >= 1) x.other.add(o);
  }
  return Object.values(g).sort((a, b) => b.km - a.km);
}

function rpChart(j) {
  const from = dOf(j.from), to = dOf(j.to);
  const nd = Math.round((to - from) / 864e5) + 1, monthly = nd > 62;
  const bk = [], idx = {};
  for (const d = new Date(from); d <= to; d.setDate(d.getDate() + 1)) {
    const k = monthly ? ymd(d).slice(0, 7) : ymd(d);
    if (!(k in idx)) { idx[k] = bk.length; bk.push({k, km:0, we:!monthly && d.getDay() % 6 === 0, d:new Date(d)}); }
  }
  for (const r of j.rows) { const k = monthly ? r.day.slice(0, 7) : r.day; if (k in idx) bk[idx[k]].km += r.km; }
  const mx = Math.max(10, ...bk.map(b => b.km));
  const raw = mx / 4, mag = 10 ** Math.floor(Math.log10(raw)), step = [1, 2, 2.5, 5, 10].map(m => m * mag).find(s => s >= raw);
  const top = Math.ceil(mx / step) * step;
  const every = Math.ceil(bk.length / (innerWidth < 700 ? 7 : 16));
  const lines = [];
  for (let v = 0; v <= top + 1e-9; v += step) lines.push(`<div class="gl ${v === 0 ? 'z' : ''}" style="bottom:${v / top * 100}%"><span>${rpKm(v)}</span></div>`);
  const bars = bk.map((b, i) => {
    const lbl = monthly ? `${AYLAR[b.d.getMonth()]} ${String(b.d.getFullYear()).slice(2)}` : `${b.d.getDate()}.${b.d.getMonth() + 1}`;
    const tip = monthly ? `${AYLAR[b.d.getMonth()]} ${b.d.getFullYear()}` : `${fmtDay(b.k)} ${WD[b.d.getDay()]}`;
    return `<div class="bar ${b.we ? 'we' : ''}" title="${tip}: ${rpKm(b.km)} km">${bk.length <= 16 && b.km >= 1 ? `<b>${rpKm(b.km)}</b>` : ''}<i style="height:${b.km / top * 100}%"></i>${i % every === 0 ? `<span>${lbl}</span>` : ''}</div>`;
  }).join('');
  return `<div class="card chart"><h3>${monthly ? 'Aylara göre toplam yol (km)' : 'Günlere göre toplam yol (km)'}</h3><div class="cbox">${lines.join('')}<div class="bars">${bars}</div></div></div>`;
}

function renderSum() {
  const j = rp.data, by = $('rpBy').value, lim = ME.alert?.speed_limit || 0;
  rpHead(rangeText(j) + (filterText() ? ' · ' + filterText() : ''));
  const gs = rpGroups(j, by);
  const T = {km:0, mov:0, max:0, sp:0, st:0, ns:0, dd:0};
  gs.forEach(g => { T.km += g.km; T.mov += g.mov; T.max = Math.max(T.max, g.max); T.sp += g.sp; T.st += g.st; T.ns += g.ns; T.dd += g.days.size; });
  if (!j.rows.length) {
    rp.csv = null;
    $('rpOut').innerHTML = sinceNote(j) + `<div class="card empty">Bu tarihlerde kayıt yok. Şoförler uygulamada seferi başlatıp yol yaptıkça burada görünecek.</div>`;
    return;
  }
  const first = by === 'vehicle' ? 'Araç' : 'Şoför', second = by === 'vehicle' ? 'Şoför' : 'Araç';
  const nameOf = g => by === 'vehicle' ? (g.k ? `<span class="plate">${esc(rpVehN(j, g.k))}</span> <small style="color:var(--mute)">${esc(j.vehicles[g.k]?.model || '')}</small>` : '<i style="color:var(--mute)">Araç atanmamış</i>') : `<b>${esc(rpDrvN(j, g.k))}</b>`;
  const plainName = g => by === 'vehicle' ? (g.k ? rpVehN(j, g.k) : 'Araç atanmamış') : rpDrvN(j, g.k);
  const avgSpd = g => g.mov > 300 ? Math.round(g.km / (g.mov / 3600)) : null;
  const rows = gs.map(g => `<tr class="click" data-k="${g.k}">
      <td style="white-space:nowrap">${nameOf(g)}</td><td style="white-space:nowrap">${esc([...g.other].join(', ')) || '–'}</td>
      <td class="num">${g.days.size}</td><td class="num"><b>${rpKm(g.km)} km</b></td><td class="num">${rpDur(g.mov)}</td>
      <td class="num">${g.days.size ? rpKm(g.km / g.days.size) + ' km' : '–'}</td><td class="num">${avgSpd(g) ?? '–'}${avgSpd(g) ? ' km/sa' : ''}</td>
      <td class="num ${lim && g.max > lim ? 'hot' : ''}">${g.max ? g.max + ' km/sa' : '–'}</td>
      <td class="num">${cnt(g.sp, 'sp')}</td><td class="num">${cnt(g.st, 'st')}</td><td class="num">${cnt(g.ns, 'ns')}</td></tr>`).join('');
  $('rpOut').innerHTML = sinceNote(j) + `
    <div class="kpis">
      <div class="card kpi"><div class="l">Toplam yol</div><div class="n">${rpKm(T.km)}<small>km</small></div><div class="s">${T.dd ? `Araç başına günde ortalama ${rpKm(T.km / T.dd)} km` : '&nbsp;'}</div></div>
      <div class="card kpi"><div class="l">Toplam sürüş süresi</div><div class="n">${Math.floor(T.mov / 3600)}<small>saat</small> ${Math.round(T.mov % 3600 / 60)}<small>dk</small></div><div class="s">${T.dd} araç-gün çalışıldı</div></div>
      <div class="card kpi ${T.sp ? 'red' : ''}"><div class="l">Hız aşımı</div><div class="n">${T.sp}<small>kez</small></div><div class="s">${T.max ? `En yüksek hız ${T.max} km/sa` : '&nbsp;'}</div></div>
      <div class="card kpi"><div class="l">Uzun duraklama</div><div class="n">${T.st}<small>kez</small></div><div class="s">Sinyal kesilmesi: ${T.ns} kez</div></div>
    </div>
    ${rpChart(j)}
    <div class="card tbl-wrap"><table><thead><tr><th>${first}</th><th>${second}</th><th class="num">Çalıştığı gün</th><th class="num">Toplam yol</th><th class="num">Sürüş süresi</th>
      <th class="num">Günlük ortalama</th><th class="num">Ortalama hız</th><th class="num">En yüksek hız</th><th class="num">Hız aşımı</th><th class="num">Uzun duraklama</th><th class="num">Sinyal kesilmesi</th></tr></thead>
      <tbody>${rows}<tr class="tot"><td>Toplam</td><td></td><td class="num">${T.dd}</td><td class="num">${rpKm(T.km)} km</td><td class="num">${rpDur(T.mov)}</td><td></td><td></td>
      <td class="num">${T.max ? T.max + ' km/sa' : '–'}</td><td class="num">${T.sp}</td><td class="num">${T.st}</td><td class="num">${T.ns}</td></tr></tbody></table></div>
    <div class="note no-print">Bir satıra tıklayınca o ${by === 'vehicle' ? 'aracın' : 'şoförün'} gün gün dökümü açılır. Sürüş süresi: aracın hareket halinde geçirdiği süre.</div>`;
  rp.csv = {name:'ozet', head:[first, second, 'Çalıştığı gün', 'Toplam yol (km)', 'Sürüş süresi (saat)', 'Günlük ortalama (km)', 'Ortalama hız (km/sa)', 'En yüksek hız (km/sa)', 'Hız aşımı', 'Uzun duraklama', 'Sinyal kesilmesi'],
    rows: gs.map(g => [plainName(g), [...g.other].join(', '), g.days.size, num1(g.km), num1(g.mov / 3600), g.days.size ? num1(g.km / g.days.size) : '', avgSpd(g) ?? '', g.max || '', g.sp, g.st, g.ns])
      .concat([['Toplam', '', T.dd, num1(T.km), num1(T.mov / 3600), '', '', T.max || '', T.sp, T.st, T.ns]])};
}

function renderDays() {
  const j = rp.data, lim = ME.alert?.speed_limit || 0, today = dayStr();
  rpHead(rangeText(j) + (filterText() ? ' · ' + filterText() : ''));
  const keepFrom = dayStr(nowS() - (j.keep_days - 1) * 86400);
  const rows = j.rows.slice().sort((a, b) => b.day.localeCompare(a.day) || rpDrvN(j, a.driver_id).localeCompare(rpDrvN(j, b.driver_id), 'tr'));
  if (!rows.length) { rp.csv = null; $('rpOut').innerHTML = sinceNote(j) + '<div class="card empty">Bu tarihlerde kayıt yok.</div>'; return; }
  const T = {km:0, mov:0, sp:0, st:0, ns:0};
  rows.forEach(r => { T.km += r.km; T.mov += r.moving_s; T.sp += r.speed_n; T.st += r.stop_n; T.ns += r.nosig_n; });
  const can = r => r.day >= keepFrom && drivers.some(d => d.id === r.driver_id);
  $('rpOut').innerHTML = sinceNote(j) + `<div class="card tbl-wrap"><table><thead><tr><th>Tarih</th><th>Şoför</th><th>Araç</th><th class="num">İlk konum</th><th class="num">Son konum</th>
    <th class="num">Yol</th><th class="num">Sürüş süresi</th><th class="num">Duraklama</th><th class="num">En yüksek hız</th><th class="num" title="Hız aşımı / uzun duraklama / sinyal kesilmesi">Uyarılar</th><th class="no-print"></th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td style="white-space:nowrap">${dayLbl(r.day)}${r.day === today ? ' <span class="tag in-now">bugün</span>' : ''}</td>
      <td><b>${esc(rpDrvN(j, r.driver_id))}</b></td><td>${r.vehicle_id ? `<span class="plate">${esc(rpVehN(j, r.vehicle_id))}</span>` : '–'}</td>
      <td class="num">${tm(r.first_ts)}</td><td class="num">${tm(r.last_ts)}</td>
      <td class="num"><b>${r.km >= 0.1 ? num1(r.km) + ' km' : '–'}</b></td><td class="num">${r.moving_s ? rpDur(r.moving_s) : '–'}</td>
      <td class="num">${r.stops ? `${r.stops} kez · ${rpDur(r.stop_s)}` : '–'}</td>
      <td class="num ${lim && r.max_kmh > lim ? 'hot' : ''}">${r.max_kmh ? r.max_kmh + ' km/sa' : '–'}</td>
      <td class="num" style="white-space:nowrap">${cnt(r.speed_n, 'sp')} ${cnt(r.stop_n, 'st')} ${cnt(r.nosig_n, 'ns')}</td>
      <td class="no-print" style="text-align:right">${can(r) && r.km > 0 ? `<button class="btn ghost sm" type="button" data-i="${i}">Güzergâh</button>` : ''}</td></tr>`).join('')}
    <tr class="tot"><td>Toplam</td><td>${rows.length} gün kaydı</td><td></td><td></td><td></td><td class="num">${rpKm(T.km)} km</td><td class="num">${rpDur(T.mov)}</td><td></td><td></td>
      <td class="num" style="white-space:nowrap">${cnt(T.sp, 'sp')} ${cnt(T.st, 'st')} ${cnt(T.ns, 'ns')}</td><td class="no-print"></td></tr></tbody></table></div>
    <div class="note no-print">Uyarılar sütunu sırasıyla: <span class="cnt sp">hız aşımı</span> <span class="cnt st">uzun duraklama</span> <span class="cnt ns">sinyal kesilmesi</span>. Duraklama: 5 dakikadan uzun durulan yerler.
      Haritadaki güzergâh son ${j.keep_days} gün için görülebilir; özet bilgiler ise kalıcı saklanır.</div>`;
  $('rpOut').querySelectorAll('button[data-i]').forEach(b => b.onclick = () => { const r = rows[+b.dataset.i]; go('map'); openDetail(r.driver_id, r.day); });
  rp.csv = {name:'gunluk', head:['Tarih', 'Gün', 'Şoför', 'Araç', 'İlk konum', 'Son konum', 'Yol (km)', 'Sürüş süresi (saat)', 'Duraklama (adet)', 'Duraklama süresi (saat)', 'En yüksek hız (km/sa)', 'Hız aşımı', 'Uzun duraklama', 'Sinyal kesilmesi'],
    rows: rows.map(r => [fmtDay(r.day), WD[dOf(r.day).getDay()], rpDrvN(j, r.driver_id), rpVehN(j, r.vehicle_id), r.first_ts ? tm(r.first_ts) : '', r.last_ts ? tm(r.last_ts) : '',
      num1(r.km), num1(r.moving_s / 3600), r.stops, num1(r.stop_s / 3600), r.max_kmh || '', r.speed_n, r.stop_n, r.nosig_n])};
}

function renderZones() {
  const j = rp.zdata;
  rpHead(rangeText(j) + (filterText() ? ' · ' + filterText() : ''));
  if (!zones.length && !j.rows.length) {
    rp.csv = null;
    $('rpOut').innerHTML = `<div class="card empty">Henüz bölge eklenmemiş. <b>Bölgeler</b> sekmesinden depo, şantiye, müşteri gibi yerleri ekleyin; araçların bu yerlere ne zaman girip çıktığı burada listelenir.</div>`;
    return;
  }
  const dur = v => (v.out_ts ?? j.now) - v.in_ts;
  const rows = j.rows.filter(v => !$('rpShort').checked || dur(v) >= 120).sort((a, b) => b.in_ts - a.in_ts);
  const Z = {};
  rows.forEach(v => { const z = Z[v.zone_id] || (Z[v.zone_id] = {name:v.zone, deleted:v.deleted, n:0, t:0, who:new Set(), open:0}); z.n++; z.t += dur(v); z.who.add(v.vehicle_id ? 'v' + v.vehicle_id : 'd' + v.driver_id); if (v.out_ts === null) z.open++; });
  const zs = Object.values(Z).sort((a, b) => b.n - a.n);
  const who = v => `<b>${esc(rpDrvN(j, v.driver_id))}</b>${v.vehicle_id ? ` <span class="plate">${esc(rpVehN(j, v.vehicle_id))}</span>` : ''}`;
  const zn = (n, del) => `${esc(n)}${del ? ' <small style="color:var(--mute)">(silinmiş)</small>' : ''}`;
  $('rpOut').innerHTML = !rows.length ? `<div class="card empty">Bu tarihlerde bölgelere giriş-çıkış yok.</div>` : `
    <div class="card tbl-wrap"><table><thead><tr><th>Bölge</th><th class="num">Ziyaret</th><th class="num">Farklı araç</th><th class="num">Toplam kalış</th><th class="num">Ortalama kalış</th><th class="num">Şu an içeride</th></tr></thead><tbody>
      ${zs.map(z => `<tr><td><b>${zn(z.name, z.deleted)}</b></td><td class="num">${z.n}</td><td class="num">${z.who.size}</td><td class="num">${rpDur(z.t)}</td><td class="num">${rpDur(z.t / z.n)}</td><td class="num">${z.open || '–'}</td></tr>`).join('')}
    </tbody></table></div>
    <div class="card tbl-wrap"><table><thead><tr><th>Bölge</th><th>Şoför / araç</th><th>Giriş</th><th>Çıkış</th><th class="num">Kalış süresi</th></tr></thead><tbody>
      ${rows.map(v => `<tr><td>${zn(v.zone, v.deleted)}</td><td>${who(v)}</td><td style="white-space:nowrap">${fmtDate(v.in_ts)}</td>
        <td style="white-space:nowrap">${v.out_ts ? fmtDate(v.out_ts) : '<span class="tag in-now">Hâlâ içeride</span>'}</td><td class="num">${rpDur(dur(v))}</td></tr>`).join('')}
    </tbody></table></div>${j.more ? '<div class="note">Çok fazla kayıt var; ilk 5000 ziyaret gösteriliyor. Tarih aralığını daraltın.</div>' : ''}`;
  rp.csv = {name:'bolge-ziyaretleri', head:['Bölge', 'Şoför', 'Araç', 'Giriş', 'Çıkış', 'Kalış süresi (dakika)'],
    rows: rows.map(v => [v.zone, rpDrvN(j, v.driver_id), rpVehN(j, v.vehicle_id), fmtDate(v.in_ts), v.out_ts ? fmtDate(v.out_ts) : 'Hâlâ içeride', Math.round(dur(v) / 60)])};
}

async function renderDocs() {
  rpHead('');
  $('rpOut').innerHTML = '<div class="card empty">Hazırlanıyor…</div>';
  const [vj] = await Promise.all([api('vehicles'), fetchDrivers()]);
  if (rp.tab !== 'docs') return;
  if (!vj.ok) { $('rpOut').innerHTML = `<div class="card empty">${esc(vj.error)}</div>`; return; }
  const items = [], missing = [];
  for (const v of vj.vehicles) {
    const who = `<span class="plate">${esc(v.plate)}</span> ${esc([v.brand, v.model].filter(Boolean).join(' '))}`, plain = v.plate + (v.brand || v.model ? ' ' + [v.brand, v.model].filter(Boolean).join(' ') : '');
    for (const [k, l] of [['inspection', 'Muayene'], ['insurance', 'Trafik sigortası'], ['casco', 'Kasko']]) (v[k] ? items : missing).push({what:l, who, plain, st:v[k], kind:'Araç'});
  }
  for (const d of drivers) (d.license ? items : missing).push({what:'Ehliyet' + (d.license_class ? ' (' + d.license_class + ')' : ''), who:`<b>${esc(d.name)}</b>`, plain:d.name, st:d.license, kind:'Şoför'});
  items.sort((a, b) => a.st.days - b.st.days);
  const shown = $('rpWarn').checked ? items.filter(i => i.st.state !== 'ok') : items;
  const past = items.filter(i => i.st.state === 'past').length, soon = items.filter(i => i.st.state === 'soon').length;
  const left = st => st.days < 0 ? `${-st.days} gün geçti` : st.days === 0 ? 'Bugün bitiyor' : `${st.days} gün kaldı`;
  $('rpOut').innerHTML = `
    <div class="kpis">
      <div class="card kpi ${past ? 'red' : ''}"><div class="l">Tarihi geçmiş</div><div class="n">${past}</div><div class="s">Hemen yenilenmeli</div></div>
      <div class="card kpi"><div class="l">${warnDays} gün içinde bitecek</div><div class="n" style="${soon ? 'color:var(--warn)' : ''}">${soon}</div><div class="s">Yenileme zamanı yaklaşıyor</div></div>
      <div class="card kpi"><div class="l">Tarihi girilmiş belge</div><div class="n">${items.length}</div><div class="s">${vj.vehicles.length} araç, ${drivers.length} şoför</div></div>
      <div class="card kpi"><div class="l">Tarihi girilmemiş</div><div class="n">${missing.length}</div><div class="s">Araçlar ve Şoförler sekmesinden girilebilir</div></div>
    </div>
    <div class="card tbl-wrap"><table><thead><tr><th>Belge</th><th>Araç / şoför</th><th>Bitiş tarihi</th><th>Durum</th></tr></thead><tbody>
      ${shown.map(i => `<tr><td><b>${esc(i.what)}</b></td><td>${i.who}</td><td style="white-space:nowrap">${fmtDay(i.st.date)}</td><td><span class="due ${i.st.state}">${left(i.st)}</span></td></tr>`).join('')
        + ($('rpWarn').checked ? '' : missing.map(i => `<tr><td><b>${esc(i.what)}</b></td><td>${i.who}</td><td>–</td><td><span class="due none">Tarih girilmemiş</span></td></tr>`).join(''))
        || `<tr><td colspan="4" class="empty">${items.length ? 'Tarihi geçen ya da yaklaşan belge yok.' : 'Henüz hiçbir belge tarihi girilmemiş. Araçlar ve Şoförler sekmesinden muayene, sigorta, kasko ve ehliyet bitiş tarihlerini girebilirsiniz.'}</td></tr>`}
    </tbody></table></div>`;
  rp.csv = {name:'belge-tarihleri', head:['Belge', 'Araç / şoför', 'Bitiş tarihi', 'Durum'],
    rows: shown.map(i => [i.what, i.plain, fmtDay(i.st.date), left(i.st)]).concat(missing.map(i => [i.what, i.plain, '', 'Tarih girilmemiş']))};
}

function downloadCsv() {
  if (!rp.csv) return;
  const q = v => { v = String(v ?? ''); return /[";\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
  const txt = '﻿' + [rp.csv.head, ...rp.csv.rows].map(r => r.map(q).join(';')).join('\r\n');
  const fname = `takipcim-${rp.csv.name}${rp.tab === 'docs' ? '-' + dayStr() : '-' + $('rpFrom').value + '_' + $('rpTo').value}.csv`;
  // Merkez Android uygulaması: dosyayı telefonun İndirilenler klasörüne kaydeder
  if (window.TakipcimApp && TakipcimApp.saveFile) { TakipcimApp.saveFile(fname, 'text/csv', txt); return; }
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([txt], {type:'text/csv;charset=utf-8'}));
  a.download = fname;
  document.body.appendChild(a); a.click(); a.remove();
  setTimeout(() => URL.revokeObjectURL(a.href), 5000);
}

$('rpTabs').addEventListener('click', e => { const b = e.target.closest('button'); if (b) { rp.tab = b.dataset.r; loadReport(); } });
$('rpQuick').addEventListener('click', e => { const c = e.target.closest('.chip'); if (!c) return; [$('rpFrom').value, $('rpTo').value] = rpRange(c.dataset.q); loadReport(); });
['rpFrom', 'rpTo', 'rpDrv', 'rpVeh', 'rpZone'].forEach(id => $(id).addEventListener('change', loadReport));
$('rpBy').addEventListener('change', () => rp.data && renderSum());
$('rpShort').addEventListener('change', () => rp.zdata && renderZones());
$('rpWarn').addEventListener('change', renderDocs);
$('rpCsv').onclick = downloadCsv;
$('rpPrint').onclick = () => (window.TakipcimApp && TakipcimApp.print) ? TakipcimApp.print(document.title || 'Takipçim rapor') : window.print();
$('rpOut').addEventListener('click', e => {
  const tr = e.target.closest('tr.click[data-k]'); if (!tr || rp.tab !== 'sum') return;
  const by = $('rpBy').value, k = tr.dataset.k;
  if (by === 'vehicle') { $('rpVeh').value = k === '0' ? '' : k; $('rpDrv').value = ''; } else { $('rpDrv').value = k; $('rpVeh').value = ''; }
  rp.tab = 'days'; loadReport();
});

async function showEventOnMap(e) {
  if (view !== 'map') go('map');
  if (e.driver_id && drivers.some(d => d.id === e.driver_id)) await openDetail(e.driver_id, dayStr(e.ts), false);
  if (map && e.lat !== null) {
    map.setView([e.lat, e.lng], 16);
    L.popup({offset:[0, -4]}).setLatLng([e.lat, e.lng]).setContent(`<b style="color:${EV[e.type].c}">${EV[e.type].l}</b><br>${esc(evWho(e))}<br>${esc(evText(e))}<br><small>${fmtDate(e.ts)}</small>`).openOn(map);
  }
}

/* ---------- canlı detay paneli ---------- */
let det = null, detLayer = null, replayMk = null, playT = null;

async function openDetail(id, day, fit = true) {
  stopReplay();
  det = {id, day: day || dayStr(), tick: 0};
  selected = id; render(nowS());
  $('detail').classList.remove('hidden');
  $('detail').innerHTML = '<div class="empty">Yükleniyor…</div>';
  if (window.innerWidth <= 900) $('detail').scrollIntoView({behavior:'smooth', block:'start'});
  await loadDetail(fit);
}
async function loadDetail(fit) {
  if (!det) return;
  const want = det.id + det.day;
  const j = await api('detail', null, `&id=${det.id}&day=${det.day}`);
  if (!det || det.id + det.day !== want) return;
  if (!j.ok) { $('detail').innerHTML = `<div class="dh"><div style="flex:1" class="msg">${esc(j.error)}</div><button class="x" data-dx="close" type="button">×</button></div>`; return; }
  const keep = det.data && !fit && $('detRange') && +$('detRange').value !== +$('detRange').max;
  det.data = j;
  if (keep) return renderDetailNow();   // kullanıcı güzergâhı geziyorsa yerini bozma
  renderDetail(); drawDetail(fit);
}
function closeDetail(silent) {
  stopReplay();
  det = null;
  if (detLayer && map) { map.removeLayer(detLayer); }
  detLayer = null; replayMk = null;
  $('detail').classList.add('hidden'); $('detail').innerHTML = '';
  if (!silent) { selected = null; render(nowS()); }
}
function nowLine() {
  const d = drivers.find(x => x.id === det.id);
  if (!d || det.day !== dayStr()) return '';
  const lim = ME.alert.speed_limit;
  const dot = d.status === 'bekliyor' ? 'background:#fff;border:2px dashed var(--off)' : 'background:' + COLORS[d.status];
  return `<i class="dot" style="${dot}"></i><span>${LABEL[d.status]}${d.registered ? ' · ' + ago(d.last_ts, nowS()) : ''}</span>` +
    (d.status === 'canli' && d.speed_kmh !== null ? `<b class="spd ${lim && d.speed_kmh > lim ? 'over' : ''}">${d.speed_kmh}<small> km/sa</small></b>` : '');
}
function renderDetailNow() { const el = $('detNow'); if (el) { const h = nowLine(); el.innerHTML = h; el.classList.toggle('hidden', !h); } }
function renderDetail() {
  const d = drivers.find(x => x.id === det.id) || {name:'', plate:''};
  const j = det.data, today = det.day === dayStr(), lim = ME.alert.speed_limit;
  const minDay = dayStr(nowS() - (j.keep_days - 1) * 86400);
  $('detail').innerHTML = `
    <div class="dh"><div style="flex:1;min-width:0"><div class="row1"><span class="name">${esc(d.name)}</span>${d.plate ? `<span class="plate">${esc(d.plate)}</span>` : ''}</div>${d.vehicle ? `<div class="vline">${esc(d.vehicle)}</div>` : ''}</div>
      <button class="x" data-dx="close" type="button" title="Kapat">×</button></div>
    <div class="dnow" id="detNow"></div>
    <div class="dday"><button class="btn ghost" data-dx="prev" type="button" title="Önceki gün" ${det.day <= minDay ? 'disabled' : ''}>‹</button>
      <input type="date" id="detDay" value="${det.day}" max="${dayStr()}" min="${minDay}">
      <button class="btn ghost" data-dx="next" type="button" title="Sonraki gün" ${today ? 'disabled' : ''}>›</button></div>
    <div class="dstats">
      <div><b>${fmtKm(j.km)}</b><small>Gidilen yol</small></div>
      <div><b>${fmtDur(j.moving_s)}</b><small>Hareket süresi</small></div>
      <div><b>${j.stops.length}</b><small>Durak (5 dk ve üstü)</small></div>
      <div><b class="${lim && j.max_kmh > lim ? 'over' : ''}">${j.max_kmh} km/sa</b><small>En yüksek hız</small></div>
    </div>
    ${j.points.length ? `<div class="dtime">${hm(j.first_ts)} ile ${hm(j.last_ts)} arası güzergâh${lim ? ` · <span style="color:var(--err)">kırmızı</span> yerlerde hız ${lim} km/sa üstünde` : ''}</div>
      <div class="replay"><button class="btn ghost sm" data-dx="play" id="detPlay" type="button">▶ Oynat</button><input type="range" id="detRange" min="0" max="${j.points.length - 1}" value="${j.points.length - 1}" aria-label="Güzergâhta zaman"><span id="detAt"></span></div>`
      : `<div class="empty" style="padding:10px">Bu gün için konum kaydı yok.</div>`}
    ${j.events.length ? `<h4>Uyarılar (${j.events.length})</h4><ul class="dlist">${j.events.map((e, i) => `<li data-ev="${i}"><i class="evdot" style="background:${EV[e.type].c}"></i><span><b>${hm(e.ts)}</b> · ${esc(evText(e))}</span></li>`).join('')}</ul>` : ''}
    ${j.stops.length ? `<h4>Duraklar</h4><ul class="dlist">${j.stops.map((s, i) => `<li data-st="${i}"><i class="stopn">${i + 1}</i><span><b>${hm(s.start)} – ${s.open && today ? 'şu an' : hm(s.end)}</b> · ${fmtDur(s.end - s.start)} durdu</span></li>`).join('')}</ul>` : ''}`;
  renderDetailNow();
  showAt(j.points.length - 1, false);
}
function drawDetail(fit) {
  if (!map || !det) return;
  if (detLayer) map.removeLayer(detLayer);
  detLayer = L.layerGroup().addTo(map); replayMk = null;
  const j = det.data, pts = j.points, lim = ME.alert.speed_limit;
  if (pts.length) {
    const ll = pts.map(p => [p[0], p[1]]);
    L.polyline(ll, {color:'#fff', weight:8, opacity:.9}).addTo(detLayer);
    L.polyline(ll, {color:'#1d4ed8', weight:5, opacity:.9}).addTo(detLayer);
    if (lim) {
      let run = [];
      for (let i = 1; i < pts.length; i++) {
        if (pts[i][3] !== null && pts[i][3] > lim) { if (!run.length) run.push(ll[i - 1]); run.push(ll[i]); }
        else if (run.length) { L.polyline(run, {color:'#d92d20', weight:6}).addTo(detLayer); run = []; }
      }
      if (run.length) L.polyline(run, {color:'#d92d20', weight:6}).addTo(detLayer);
    }
    L.marker(ll[0], {icon:L.divIcon({html:`<div class="startmk">Başlangıç ${hm(pts[0][2])}</div>`, className:'', iconSize:[110, 20], iconAnchor:[0, 24]})}).addTo(detLayer);
    L.circleMarker(ll[0], {radius:6, color:'#fff', weight:2, fillColor:'#12a150', fillOpacity:1}).addTo(detLayer);
    j.stops.forEach((s, i) => L.marker([s.lat, s.lng], {icon:L.divIcon({html:`<div class="stopmk">${i + 1}</div>`, className:'', iconSize:[22, 22], iconAnchor:[11, 11]})})
      .bindPopup(`<b>${i + 1}. durak</b><br>${hm(s.start)} – ${s.open ? 'şu an' : hm(s.end)}<br>${fmtDur(s.end - s.start)} durdu`).addTo(detLayer));
  }
  j.events.forEach(e => { if (e.lat !== null) L.circleMarker([e.lat, e.lng], {radius:7, color:'#fff', weight:2, fillColor:EV[e.type].c, fillOpacity:1})
    .bindPopup(`<b style="color:${EV[e.type].c}">${EV[e.type].l}</b><br>${hm(e.ts)} · ${esc(evText(e))}`).addTo(detLayer); });
  if (fit) {
    map.invalidateSize();
    const wide = window.innerWidth > 900;
    const pad = {paddingTopLeft:[40, 40], paddingBottomRight:[wide ? 390 : 40, 40], maxZoom:16, animate:false};
    if (pts.length > 1) map.fitBounds(L.latLngBounds(pts.map(p => [p[0], p[1]])), pad);
    else { const d = drivers.find(x => x.id === det.id); if (d && d.lat !== null) map.setView([d.lat, d.lng], 15, {animate:false}); }
  }
}
function showAt(i, pan) {
  const j = det && det.data; if (!j || !j.points.length) return;
  const p = j.points[i]; if (!p) return;
  const at = $('detAt');
  if (at) at.textContent = hm(p[2]) + (p[3] !== null ? ` · ${p[3]} km/sa` : '');
  if (!map || !detLayer) return;
  if (i === j.points.length - 1 && !playT && det.day === dayStr()) { if (replayMk) { detLayer.removeLayer(replayMk); replayMk = null; } return; }
  if (!replayMk) replayMk = L.marker([p[0], p[1]], {icon:L.divIcon({html:'<div class="replaymk"></div>', className:'', iconSize:[20, 20], iconAnchor:[10, 10]}), zIndexOffset:1000}).addTo(detLayer);
  else replayMk.setLatLng([p[0], p[1]]);
  if (pan && !map.getBounds().pad(-.15).contains([p[0], p[1]])) map.panTo([p[0], p[1]]);
}
function stopReplay() { clearInterval(playT); playT = null; if ($('detPlay')) $('detPlay').textContent = '▶ Oynat'; }
$('detail').addEventListener('input', e => { if (e.target.id === 'detRange') { stopReplay(); showAt(+e.target.value, true); } });
$('detail').addEventListener('change', e => { if (e.target.id === 'detDay' && e.target.value && det) { det.day = e.target.value; stopReplay(); loadDetail(true); } });
$('detail').addEventListener('click', e => {
  if (!det) return;
  const a = e.target.closest('[data-dx]')?.dataset.dx;
  const shift = n => { const t = new Date(det.day + 'T12:00:00'); t.setDate(t.getDate() + n); det.day = dayStr(t.getTime() / 1000); stopReplay(); loadDetail(true); };
  if (a === 'close') return closeDetail();
  if (a === 'prev') return shift(-1);
  if (a === 'next') return shift(1);
  if (a === 'play') {
    if (playT) return stopReplay();
    const r = $('detRange'), n = +r.max;
    if (+r.value >= n) r.value = 0;
    const step = Math.max(1, Math.ceil(n / 500));
    $('detPlay').textContent = '❚❚ Durdur';
    playT = setInterval(() => {
      const v = Math.min(n, +r.value + step); r.value = v; showAt(v, true);
      if (v >= n) stopReplay();
    }, 60);
    return;
  }
  const li = e.target.closest('li'); if (!li || !map) return;
  if (li.dataset.ev !== undefined) { const ev = det.data.events[+li.dataset.ev]; if (ev.lat !== null) { map.setView([ev.lat, ev.lng], 16); L.popup().setLatLng([ev.lat, ev.lng]).setContent(`<b style="color:${EV[ev.type].c}">${EV[ev.type].l}</b><br>${hm(ev.ts)} · ${esc(evText(ev))}`).openOn(map); } }
  if (li.dataset.st !== undefined) { const s = det.data.stops[+li.dataset.st]; map.setView([s.lat, s.lng], 16); }
  if (window.innerWidth <= 900) $('map').scrollIntoView({behavior:'smooth'});
});

/* ---------- bölgeler ---------- */
let zones = [], zoneLayer = null, zmap = null, zmapLayer = null, showZones = localStorage.getItem('tkZones') !== '0';
const ZCOLORS = [['#1d4ed8', 'Mavi'], ['#12a150', 'Yeşil'], ['#e08a00', 'Turuncu'], ['#d92d20', 'Kırmızı'], ['#7a5af8', 'Mor'], ['#475467', 'Gri']];
const ZALERT = {both:'Girince ve çıkınca uyar', in:'Sadece girince uyar', out:'Sadece çıkınca uyar', none:'Uyarma, sadece haritada göster'};
const zAlertKey = z => z.alert_in && z.alert_out ? 'both' : z.alert_in ? 'in' : z.alert_out ? 'out' : 'none';
const fmtR = r => r >= 1000 ? (r / 1000).toLocaleString('tr-TR') + ' km' : r + ' m';

async function fetchZones() { const j = await api('zones'); if (j.ok) { zones = j.zones; drawZones(); } return zones; }
function zoneCircles(layer, interactive) {
  zones.forEach(z => {
    L.circle([z.lat, z.lng], {radius:z.radius, color:z.color, weight:2, fillOpacity:.12, interactive:false}).addTo(layer);
    L.circleMarker([z.lat, z.lng], {radius:4, color:'#fff', weight:1.5, fillColor:z.color, fillOpacity:1, interactive})
      .bindTooltip(esc(z.name), {permanent:true, direction:'top', offset:[0, -4], className:'zlabel'}).addTo(layer);
  });
}
function drawZones() {
  if (!map) return;
  if (zoneLayer) map.removeLayer(zoneLayer);
  zoneLayer = L.layerGroup();
  zoneCircles(zoneLayer, true);
  if (showZones) zoneLayer.addTo(map);
  $('zToggle').textContent = showZones ? 'Bölgeleri gizle' : 'Bölgeleri göster';
  $('zToggle').classList.toggle('hidden', !zones.length);
}
$('zToggle').onclick = () => { showZones = !showZones; localStorage.setItem('tkZones', showZones ? '1' : '0'); drawZones(); };

async function loadZones() {
  await fetchZones();
  if (!drivers.length) await fetchDrivers();
  const ed = can('zones.edit'), del = can('drivers.delete');
  $('zAdd').classList.toggle('hidden', !ed);
  $('zList').innerHTML = zones.map(z => `<li class="drv" data-id="${z.id}">
      <div class="row1"><i class="zc" style="border-color:${z.color};background:${z.color}33"></i><span class="name">${esc(z.name)}</span><span class="tag">${fmtR(z.radius)}</span></div>
      <div class="meta"><span>${ZALERT[zAlertKey(z)]}</span></div>
      <div class="vline">${z.inside.length ? `Şu an içinde: <b>${z.inside.map(esc).join(', ')}</b>` : 'Şu an içinde araç yok'}</div>
      ${z.notes ? `<div class="vline">${esc(z.notes)}</div>` : ''}
      ${ed || del ? `<div class="acts">${ed ? '<button class="btn ghost sm" data-z="edit" type="button">Düzenle</button>' : ''}${del ? '<button class="btn ghost sm danger" data-z="del" type="button">Sil</button>' : ''}</div>` : ''}
    </li>`).join('') || `<li class="empty">Henüz bölge yok.${ed ? ' “+ Bölge ekle” ile deponuzu, şantiyenizi ya da müşterinizin yerini ekleyin.' : ''}</li>`;
  if (!window.L) return;
  if (!zmap) {
    zmap = L.map('zmap').setView([37.03, 35.81], 9);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'© OpenStreetMap'}).addTo(zmap);
  }
  setTimeout(() => zmap.invalidateSize(), 30);
  if (zmapLayer) zmap.removeLayer(zmapLayer);
  zmapLayer = L.layerGroup().addTo(zmap);
  zoneCircles(zmapLayer, true);
  drivers.filter(d => d.lat !== null).forEach(d => L.marker([d.lat, d.lng], {icon:L.divIcon({html:`<div class="pin"><div class="tg">${esc(d.plate || d.name)}</div><div class="ball" style="background:${COLORS[d.status] === 'transparent' ? 'var(--off)' : COLORS[d.status]}"></div></div>`, className:'', iconSize:[90, 40], iconAnchor:[45, 38]})}).addTo(zmapLayer));
  const pts = zones.flatMap(z => { const b = L.latLng(z.lat, z.lng).toBounds(z.radius * 2); return [b.getSouthWest(), b.getNorthEast()]; })
    .concat(drivers.filter(d => d.lat !== null).map(d => L.latLng(d.lat, d.lng)));
  if (pts.length) zmap.fitBounds(L.latLngBounds(pts), {padding:[40, 40], maxZoom:15});
}
$('zList').addEventListener('click', e => {
  const li = e.target.closest('li[data-id]'); if (!li) return;
  const z = zones.find(x => x.id === +li.dataset.id); if (!z) return;
  const a = e.target.closest('[data-z]')?.dataset.z;
  if (a === 'edit') return zoneDialog(z);
  if (a === 'del') return dialogForm({title:'Bölgeyi sil', danger:true, submit:'Evet, sil',
    text:`<b>${esc(z.name)}</b> bölgesi silinecek. Geçmiş uyarılar listede kalır.`,
    onSubmit: async () => { const j = await api('zone_delete', {id:z.id}); if (!j.ok) return j.error; loadZones(); return null; }});
  if (zmap) { zmap.fitBounds(L.latLng(z.lat, z.lng).toBounds(z.radius * 2.6)); if (window.innerWidth <= 900) $('zmap').scrollIntoView({behavior:'smooth'}); }
});
$('zAdd').onclick = () => zoneDialog(null);

function zoneDialog(z) {
  let c = z ? [z.lat, z.lng] : null, circ = null, pm = null;
  const radii = [100, 200, 300, 500, 750, 1000, 2000, 5000, 10000];
  if (z && !radii.includes(z.radius)) radii.push(z.radius), radii.sort((a, b) => a - b);
  dialogForm({title: z ? 'Bölgeyi düzenle' : 'Yeni bölge', wide:true, submit: z ? 'Kaydet' : 'Bölgeyi ekle',
    fields:[
      {id:'name', label:'Bölge adı', value:z?.name, placeholder:'ör. Merkez depo', attrs:'maxlength="60"'},
      {id:'radius', label:'Büyüklük (merkezden uzaklık)', type:'select', value:z?.radius ?? 300, options:radii.map(r => [r, fmtR(r)])},
      {id:'alert', label:'Uyarı', type:'select', value:z ? zAlertKey(z) : 'both', options:Object.entries(ZALERT)},
      {id:'color', label:'Renk', type:'select', value:z?.color ?? '#1d4ed8', options:ZCOLORS},
      {id:'notes', label:'Not', type:'textarea', value:z?.notes, full:true, placeholder:'İsteğe bağlı'}],
    after:`<div class="field"><label>Yeri</label>
      <div class="zsearch"><input id="zq" placeholder="Adres ya da yer adı ara (ör. Adana Hacı Sabancı OSB)" type="search"><button type="button" class="btn ghost" id="zqb">Ara</button></div>
      <div id="zpick"></div><small id="zhint">Haritada bölgenin ortasına tıklayın. Daire, uyarının çalışacağı alanı gösterir.</small></div>`,
    onSubmit: async v => {
      if (!c) return 'Haritada bölgenin yerine tıklayın.';
      const b = {id:z?.id, name:v.name, radius:+v.radius, color:v.color, notes:v.notes, lat:c[0], lng:c[1],
        alert_in:['both', 'in'].includes(v.alert), alert_out:['both', 'out'].includes(v.alert)};
      const j = await api('zone_save', b); if (!j.ok) return j.error;
      loadZones(); return null;
    }});
  if (!window.L) { $('zpick').innerHTML = '<div class="empty">Harita yüklenemedi.</div>'; return; }
  pm = L.map('zpick');
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'© OpenStreetMap'}).addTo(pm);
  drivers.filter(d => d.lat !== null).forEach(d => L.circleMarker([d.lat, d.lng], {radius:5, color:'#fff', weight:2, fillColor:'#101828', fillOpacity:1}).bindTooltip(esc(d.plate || d.name)).addTo(pm));
  zones.filter(x => !z || x.id !== z.id).forEach(x => L.circle([x.lat, x.lng], {radius:x.radius, color:x.color, weight:1, fillOpacity:.05, interactive:false}).addTo(pm));
  const upd = () => {
    if (!c) return;
    const r = +$('df_radius').value, col = $('df_color').value;
    if (!circ) circ = L.circle(c, {radius:r, color:col, weight:2, fillOpacity:.15}).addTo(pm); else circ.setLatLng(c).setRadius(r).setStyle({color:col});
  };
  if (c) { upd(); pm.fitBounds(circ.getBounds(), {padding:[20, 20]}); }
  else if (zmap) pm.setView(zmap.getCenter(), Math.max(zmap.getZoom(), 12));
  else if (map) pm.setView(map.getCenter(), Math.max(map.getZoom(), 12));
  else pm.setView([37.0, 35.32], 12);
  pm.on('click', e => { c = [e.latlng.lat, e.latlng.lng]; upd(); $('dlgMsg').textContent = ''; });
  $('df_radius').onchange = () => { upd(); if (circ) pm.fitBounds(circ.getBounds(), {padding:[20, 20]}); };
  $('df_color').onchange = upd;
  const search = async () => {
    const q = $('zq').value.trim(); if (!q) return;
    $('zhint').textContent = 'Aranıyor…';
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=tr&accept-language=tr&q=' + encodeURIComponent(q));
      const a = await r.json();
      if (!a.length) { $('zhint').textContent = 'Bu adres bulunamadı. Başka bir şekilde yazın ya da haritada kendiniz bulun.'; return; }
      c = [+a[0].lat, +a[0].lon]; upd(); pm.fitBounds(circ.getBounds(), {padding:[20, 20]});
      $('zhint').textContent = 'Bulundu: ' + a[0].display_name.split(',').slice(0, 3).join(',') + '. Gerekirse haritaya tıklayıp yerini düzeltin.';
    } catch { $('zhint').textContent = 'Adres araması şu an çalışmıyor. Haritada yeri kendiniz bulup tıklayın.'; }
  };
  $('zqb').onclick = search;
  $('zq').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(); } });
  setTimeout(() => { pm.invalidateSize(); if (circ) pm.fitBounds(circ.getBounds(), {padding:[20, 20]}); }, 60);
  $('dlg').addEventListener('close', () => pm.remove(), {once:true});
  $('df_name').focus();
}

boot();
if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(() => {});
}
</script>
</body>
</html>
