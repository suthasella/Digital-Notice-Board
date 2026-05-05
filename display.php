<?php
// ── Public display page — students open this ─────────────
// No credentials, no admin logic, nothing sensitive here.
require_once __DIR__ . '/db.php';

$db  = getDB();
$org = $db->query("SELECT value FROM settings WHERE key_name='org_name'")->fetchColumn() ?: 'Notice Board';
$dur = (int)($db->query("SELECT value FROM settings WHERE key_name='slide_duration'")->fetchColumn() ?: 8);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($org) ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#070a10;--text:#f0f1f5;--muted:rgba(240,241,245,0.45);
  --accent:#f5c842;--ticker-h:54px;--header-h:72px;
  --trans:0.9s cubic-bezier(0.77,0,0.175,1);
}
html,body{width:100%;height:100%;overflow:hidden;background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;}

#header{
  position:fixed;top:0;left:0;right:0;height:var(--header-h);
  display:flex;align-items:center;justify-content:space-between;
  padding:0 2.5rem;z-index:50;
  background:linear-gradient(to bottom,rgba(7,10,16,0.97) 60%,transparent);
}
#org-name{font-family:'DM Serif Display',serif;font-size:1.35rem;color:var(--accent);letter-spacing:-0.01em;}
#clock{font-family:'DM Mono',monospace;font-size:2rem;font-weight:500;line-height:1;letter-spacing:0.06em;}
#date-str{font-size:0.72rem;color:var(--muted);margin-top:3px;letter-spacing:0.08em;text-transform:uppercase;text-align:right;}

#stage{position:fixed;top:0;left:0;right:0;bottom:var(--ticker-h);overflow:hidden;}

.slide-bg{
  position:absolute;inset:0;background-size:cover;background-position:center;
  filter:blur(80px) brightness(0.22) saturate(1.4);transform:scale(1.15);
  transition:opacity var(--trans);opacity:0;
}
.slide-bg.active{opacity:1;}

.slide{
  position:absolute;inset:0;
  display:flex;align-items:center;justify-content:center;
  padding:calc(var(--header-h) + 2rem) 6vw 2rem;
  transition:opacity var(--trans),transform var(--trans);
  opacity:0;transform:translateX(80px) scale(0.96);pointer-events:none;
}
.slide.active{opacity:1;transform:translateX(0) scale(1);pointer-events:auto;}
.slide.exit{opacity:0;transform:translateX(-80px) scale(0.96);}

.slide-inner{max-width:960px;width:100%;display:flex;flex-direction:column;align-items:flex-start;gap:1.6rem;}

.cat-pill{
  display:inline-flex;align-items:center;gap:0.5rem;
  font-size:0.75rem;font-weight:600;text-transform:uppercase;letter-spacing:0.12em;
  padding:6px 18px;border-radius:100px;
  border:1px solid rgba(255,255,255,0.15);background:rgba(255,255,255,0.07);backdrop-filter:blur(8px);
}
.cat-pill .dot{width:8px;height:8px;border-radius:50%;background:var(--cat-color,#fff);flex-shrink:0;}
.accent-line{width:60px;height:4px;border-radius:2px;background:var(--cat-color,var(--accent));flex-shrink:0;}
.slide-title{font-family:'DM Serif Display',serif;font-size:clamp(2.4rem,5vw,4.2rem);line-height:1.12;letter-spacing:-0.02em;}
.slide-body{font-size:clamp(1rem,2vw,1.35rem);line-height:1.75;color:rgba(240,241,245,0.75);max-width:72ch;}
.slide-meta{display:flex;align-items:center;gap:1.5rem;margin-top:0.5rem;}
.meta-author{font-size:0.82rem;font-weight:500;color:var(--muted);}
.meta-author strong{color:var(--text);}
.meta-date{font-family:'DM Mono',monospace;font-size:0.72rem;color:var(--muted);}

#dots{
  position:fixed;bottom:calc(var(--ticker-h)+18px);left:50%;transform:translateX(-50%);
  display:flex;gap:8px;z-index:40;
}
.dot-btn{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,0.2);border:none;cursor:pointer;padding:0;transition:all 0.3s;}
.dot-btn.active{background:var(--accent);width:24px;border-radius:4px;}

#progress-bar{position:fixed;bottom:var(--ticker-h);left:0;height:3px;background:var(--accent);z-index:40;transition:width 0.1s linear;}

#ticker{
  position:fixed;left:0;right:0;bottom:0;height:var(--ticker-h);
  background:rgba(10,12,18,0.97);border-top:1px solid rgba(255,255,255,0.07);
  display:flex;align-items:center;overflow:hidden;z-index:50;
}
.ticker-badge{background:var(--accent);color:#111;font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.14em;padding:0 1.2rem;height:100%;display:flex;align-items:center;flex-shrink:0;}
.ticker-track{flex:1;overflow:hidden;}
#ticker-inner{display:inline-flex;align-items:center;gap:3rem;white-space:nowrap;animation:scroll 40s linear infinite;font-size:0.82rem;color:rgba(240,241,245,0.55);}
#ticker-inner .t-sep{color:var(--accent);}
#ticker-inner .t-title{color:rgba(240,241,245,0.85);font-weight:500;}
@keyframes scroll{0%{transform:translateX(0)}100%{transform:translateX(-50%)}}

#empty{position:fixed;inset:0;display:none;flex-direction:column;align-items:center;justify-content:center;gap:1rem;}
#empty p{color:var(--muted);}

/* category accent colors */
.c-announcement{--cat-color:#a8dadc;}
.c-event{--cat-color:#90d78a;}
.c-urgent{--cat-color:#f4978e;}
.c-general{--cat-color:#c3aee8;}
.c-reminder{--cat-color:#ffc87a;}
.c-info{--cat-color:#7ecef4;}
</style>
</head>
<body>

<div id="header">
  <div id="org-name"><?= htmlspecialchars($org) ?></div>
  <div style="text-align:right">
    <div id="clock">00:00:00</div>
    <div id="date-str"></div>
  </div>
</div>

<div id="stage"></div>

<div id="empty" style="display:none">
  <div style="font-size:3rem;opacity:0.15">📋</div>
  <p>No notices published yet.</p>
</div>

<div id="progress-bar" style="width:0%"></div>
<div id="dots"></div>

<div id="ticker">
  <div class="ticker-badge">● LIVE</div>
  <div class="ticker-track"><div id="ticker-inner"></div></div>
</div>

<script>
// ── All data comes from the server API, nothing hardcoded ──
const SLIDE_DURATION = <?= $dur * 1000 ?>;
const DAYS    = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
const MONTHS  = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const CAT_ICO = {announcement:'📢',event:'📅',urgent:'🚨',general:'📌',reminder:'⏰',info:'ℹ️'};
const CAT_GRD = {
  announcement:'radial-gradient(ellipse at 30% 40%,#1a4a6e,#070a10)',
  event:        'radial-gradient(ellipse at 30% 40%,#1a4a2a,#070a10)',
  urgent:       'radial-gradient(ellipse at 30% 40%,#6e1a1a,#070a10)',
  general:      'radial-gradient(ellipse at 30% 40%,#3a1a6e,#070a10)',
  reminder:     'radial-gradient(ellipse at 30% 40%,#6e3a00,#070a10)',
  info:         'radial-gradient(ellipse at 30% 40%,#0d3a6e,#070a10)',
};

let notices=[], current=0, slideTimer=null, bgs=[];

// Clock
function tick(){
  const n=new Date();
  document.getElementById('clock').textContent=
    [n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');
  document.getElementById('date-str').textContent=
    `${DAYS[n.getDay()]} · ${MONTHS[n.getMonth()]} ${n.getDate()}, ${n.getFullYear()}`;
}
tick(); setInterval(tick,1000);

// Fetch notices from server (only published, zero credentials)
async function fetchNotices(){
  try {
    const r = await fetch('api.php?action=public_notices&t='+Date.now());
    const data = await r.json();
    if(JSON.stringify(data)!==JSON.stringify(notices)){
      notices=data; current=0; build();
    }
  } catch(e){}
}

function build(){
  const stage=document.getElementById('stage');
  stage.innerHTML=''; bgs=[];
  if(notices.length===0){document.getElementById('empty').style.display='flex';buildTicker();return;}
  document.getElementById('empty').style.display='none';
  notices.forEach((n,i)=>{
    const bg=document.createElement('div');
    bg.className=`slide-bg c-${n.category}`;
    bg.style.background=CAT_GRD[n.category]||CAT_GRD.general;
    stage.appendChild(bg); bgs.push(bg);
    const sl=document.createElement('div');
    sl.className=`slide c-${n.category}`; sl.dataset.i=i;
    const d=new Date(n.created_at);
    const ds=`${d.getDate()} ${MONTHS[d.getMonth()].slice(0,3)} ${d.getFullYear()}`;
    sl.innerHTML=`<div class="slide-inner">
      <div class="cat-pill"><span class="dot"></span>${CAT_ICO[n.category]||''} ${cap(n.category)}</div>
      <div class="accent-line"></div>
      <h1 class="slide-title">${esc(n.title)}</h1>
      ${n.body?`<p class="slide-body">${esc(n.body).replace(/\n/g,'<br>')}</p>`:''}
      <div class="slide-meta">
        ${n.author?`<span class="meta-author">Posted by <strong>${esc(n.author)}</strong></span>`:''}
        <span class="meta-date">${ds}</span>
      </div>
    </div>`;
    stage.appendChild(sl);
  });
  buildDots(); buildTicker();
  show(0,false);
}

function buildDots(){
  const w=document.getElementById('dots'); w.innerHTML='';
  notices.forEach((_,i)=>{const b=document.createElement('button');b.className='dot-btn';b.onclick=()=>go(i);w.appendChild(b);});
}
function buildTicker(){
  const el=document.getElementById('ticker-inner');
  if(!notices.length){el.innerHTML='<span class="t-sep">●</span> No notices yet';return;}
  const items=notices.map(n=>`<span class="t-sep">●</span> <span class="t-title">${esc(n.title)}</span>`).join('&nbsp;&nbsp;');
  el.innerHTML=items+'&nbsp;&nbsp;&nbsp;&nbsp;'+items;
}

function show(idx,anim=true){
  clearTimeout(slideTimer);
  const slides=document.querySelectorAll('.slide');
  const dots=document.querySelectorAll('.dot-btn');
  if(anim&&slides[current]) slides[current].classList.add('exit');
  bgs.forEach((b,i)=>b.classList.toggle('active',i===idx));
  setTimeout(()=>{
    slides.forEach(s=>s.classList.remove('active','exit'));
    if(slides[idx]) slides[idx].classList.add('active');
    current=idx;
    dots.forEach((d,i)=>d.classList.toggle('active',i===idx));
    const bar=document.getElementById('progress-bar');
    bar.style.transition='none'; bar.style.width='0%';
    requestAnimationFrame(()=>requestAnimationFrame(()=>{
      bar.style.transition=`width ${SLIDE_DURATION}ms linear`; bar.style.width='100%';
    }));
    slideTimer=setTimeout(()=>go((idx+1)%Math.max(notices.length,1)),SLIDE_DURATION);
  },anim?60:0);
}
function go(i){if(notices.length>0)show(i,true);}

document.addEventListener('keydown',e=>{
  if(e.key==='ArrowRight'||e.key===' ')go((current+1)%Math.max(notices.length,1));
  if(e.key==='ArrowLeft')go((current-1+notices.length)%Math.max(notices.length,1));
});

function esc(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
function cap(s){return s?s[0].toUpperCase()+s.slice(1):'';}

fetchNotices();
// Refresh from server every 15 seconds (picks up new notices from admin)
setInterval(fetchNotices, 15000);
</script>
</body>
</html>
