<?php
require_once __DIR__ . '/../db.php';
requireLogin(); // Redirect to login if no valid session

$db       = getDB();
$username = $_SESSION['admin_username'] ?? 'Admin';
$csrf     = csrfToken();

// Load settings for display
$settings = [];
foreach ($db->query("SELECT key_name, value FROM settings") as $r) {
    $settings[$r['key_name']] = $r['value'];
}
$orgName = $settings['org_name'] ?? 'Notice Board';
$slideDur = $settings['slide_duration'] ?? '8';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — <?= htmlspecialchars($orgName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Mono:wght@400&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0b0d14;--surface:#13151e;--surface2:#1a1d28;
  --border:rgba(255,255,255,0.07);--border2:rgba(255,255,255,0.12);
  --text:#eef0f6;--muted:#7a7f9a;
  --accent:#f5c842;--accent-dim:rgba(245,200,66,0.12);
  --danger:#f4978e;--danger-dim:rgba(244,151,142,0.12);
  --green:#90d78a;--green-dim:rgba(144,215,138,0.12);
  --sidebar:240px;--radius:12px;
}
html,body{height:100%;font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);}
button,input,textarea,select{font-family:inherit;}

/* ── LAYOUT ── */
#app{display:flex;height:100vh;}

/* ── SIDEBAR ── */
#sidebar{width:var(--sidebar);background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;flex-shrink:0;height:100vh;}
.sb-logo{padding:1.4rem 1.4rem 0.9rem;border-bottom:1px solid var(--border);}
.sb-logo .title{font-family:'DM Serif Display',serif;font-size:1.15rem;color:var(--accent);}
.sb-logo .sub{font-size:0.7rem;color:var(--muted);}
.sb-logo .badge{display:inline-block;background:var(--accent-dim);color:var(--accent);font-size:0.6rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;padding:2px 8px;border-radius:100px;margin-top:4px;}
nav{flex:1;padding:0.8rem 0.7rem;display:flex;flex-direction:column;gap:2px;overflow-y:auto;}
.nav-sec{font-size:0.6rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.12em;padding:0.75rem 0.75rem 0.3rem;margin-top:4px;}
.nav-btn{display:flex;align-items:center;gap:0.6rem;padding:0.6rem 0.75rem;border-radius:8px;font-size:0.83rem;font-weight:500;color:var(--muted);border:none;background:none;width:100%;text-align:left;cursor:pointer;transition:all 0.12s;}
.nav-btn:hover{background:var(--surface2);color:var(--text);}
.nav-btn.active{background:var(--accent-dim);color:var(--accent);}
.nav-btn .ni{width:20px;text-align:center;font-size:1rem;}
a.nav-btn{text-decoration:none;}
.sb-footer{padding:1rem;border-top:1px solid var(--border);}
.admin-row{display:flex;align-items:center;gap:0.6rem;margin-bottom:0.6rem;}
.av{width:32px;height:32px;border-radius:50%;background:var(--accent-dim);display:flex;align-items:center;justify-content:center;font-size:0.85rem;font-weight:700;color:var(--accent);flex-shrink:0;}
.an{font-size:0.8rem;font-weight:600;}
.ar{font-size:0.68rem;color:var(--muted);}
.btn-logout{width:100%;background:none;border:1px solid var(--border2);border-radius:7px;padding:0.45rem;font-size:0.78rem;color:var(--muted);cursor:pointer;transition:all 0.12s;}
.btn-logout:hover{border-color:var(--danger);color:var(--danger);}

/* ── MAIN ── */
#main{flex:1;height:100vh;overflow-y:auto;display:flex;flex-direction:column;}
#topbar{padding:1.1rem 2rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-shrink:0;background:var(--surface);position:sticky;top:0;z-index:20;}
#page-title{font-family:'DM Serif Display',serif;font-size:1.45rem;}
#tbar-actions{display:flex;gap:0.6rem;}
.btn-primary{background:var(--accent);color:#111;border:none;border-radius:8px;padding:0.5rem 1.1rem;font-size:0.82rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:0.35rem;transition:opacity 0.12s;}
.btn-primary:hover{opacity:0.85;}
.btn-sec{background:none;border:1px solid var(--border2);color:var(--muted);border-radius:8px;padding:0.5rem 1rem;font-size:0.82rem;cursor:pointer;transition:all 0.12s;}
.btn-sec:hover{border-color:rgba(255,255,255,0.25);color:var(--text);}

.page{display:none;flex-direction:column;gap:1.5rem;padding:1.8rem 2rem;flex:1;}
.page.active{display:flex;}

/* ── STATS ── */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;}
.stat{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.2rem;}
.stat-lbl{font-size:0.7rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:4px;}
.stat-val{font-size:2rem;font-weight:700;font-family:'DM Serif Display',serif;line-height:1;}
.stat-sub{font-size:0.7rem;color:var(--muted);margin-top:2px;}

/* ── FILTERS ── */
.filter-row{display:flex;gap:0.5rem;flex-wrap:wrap;}
.f-btn{background:none;border:1px solid var(--border);border-radius:100px;padding:4px 14px;font-size:0.73rem;font-weight:500;color:var(--muted);cursor:pointer;transition:all 0.12s;}
.f-btn:hover,.f-btn.active{background:var(--accent-dim);border-color:var(--accent);color:var(--accent);}

/* ── TABLE ── */
.ntable{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;}
.thead{display:grid;grid-template-columns:2fr 1fr 1fr 120px 130px;padding:0.6rem 1.2rem;border-bottom:1px solid var(--border);font-size:0.68rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:0.08em;}
.nrow{display:grid;grid-template-columns:2fr 1fr 1fr 120px 130px;padding:0.85rem 1.2rem;border-bottom:1px solid var(--border);align-items:center;transition:background 0.1s;}
.nrow:last-child{border-bottom:none;}
.nrow:hover{background:var(--surface2);}
.row-title{font-size:0.85rem;font-weight:500;}
.pub-dot{display:inline-block;width:7px;height:7px;border-radius:50%;margin-right:6px;}
.pub-dot.on{background:var(--green);}
.pub-dot.off{background:var(--muted);opacity:0.4;}
.cat-badge{display:inline-flex;align-items:center;gap:4px;font-size:0.7rem;font-weight:600;padding:3px 10px;border-radius:100px;}
.row-author{font-size:0.78rem;color:var(--muted);}
.row-date{font-family:'DM Mono',monospace;font-size:0.7rem;color:var(--muted);}
.row-acts{display:flex;gap:4px;justify-content:flex-end;}
.row-acts button{background:none;border:1px solid var(--border);border-radius:6px;padding:3px 9px;font-size:0.72rem;color:var(--muted);cursor:pointer;transition:all 0.1s;}
.row-acts .ae:hover{border-color:var(--accent);color:var(--accent);}
.row-acts .ad:hover{border-color:var(--danger);color:var(--danger);}
.row-acts .at{font-size:0.68rem;}
.row-acts .at.on{color:var(--green);}
.empty-row{padding:3rem;text-align:center;color:var(--muted);font-size:0.85rem;}

/* ── CATEGORY COLORS ── */
.c-announcement{background:rgba(168,218,220,0.12);color:#a8dadc;}
.c-event{background:rgba(144,215,138,0.12);color:#90d78a;}
.c-urgent{background:rgba(244,151,142,0.12);color:#f4978e;}
.c-general{background:rgba(195,174,232,0.12);color:#c3aee8;}
.c-reminder{background:rgba(255,200,122,0.12);color:#ffc87a;}
.c-info{background:rgba(126,206,244,0.12);color:#7ecef4;}

/* ── FORM / INLINE NEW ── */
.form-block{max-width:580px;display:flex;flex-direction:column;gap:1.1rem;}
.fr{display:flex;flex-direction:column;gap:5px;}
.fr label{font-size:0.7rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:0.08em;}
.fr input,.fr textarea,.fr select{background:var(--bg);border:1px solid var(--border2);border-radius:8px;padding:0.65rem 0.9rem;font-size:0.88rem;color:var(--text);outline:none;transition:border-color 0.12s;}
.fr input:focus,.fr textarea:focus,.fr select:focus{border-color:var(--accent);}
.fr textarea{min-height:110px;resize:vertical;}
.fr select option{background:#1a1d28;}
.fr-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
.toggle-row{display:flex;align-items:center;gap:0.75rem;}
.toggle{position:relative;width:38px;height:22px;}
.toggle input{opacity:0;width:0;height:0;position:absolute;}
.toggle-track{position:absolute;inset:0;border-radius:100px;background:var(--surface2);border:1px solid var(--border2);cursor:pointer;transition:background 0.2s;}
.toggle input:checked+.toggle-track{background:var(--accent);border-color:var(--accent);}
.toggle-thumb{position:absolute;left:3px;top:50%;transform:translateY(-50%);width:16px;height:16px;border-radius:50%;background:#fff;pointer-events:none;transition:left 0.2s;}
.toggle input:checked~.toggle-thumb{left:19px;}
.form-btns{display:flex;gap:0.7rem;margin-top:0.5rem;}

/* ── SETTINGS ── */
.scard{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.4rem;display:flex;flex-direction:column;gap:1rem;}
.scard h3{font-size:0.92rem;font-weight:600;border-bottom:1px solid var(--border);padding-bottom:0.7rem;}
.srow{display:flex;align-items:center;justify-content:space-between;gap:1rem;}
.srow .sl{font-size:0.83rem;font-weight:500;}
.srow .sd{font-size:0.72rem;color:var(--muted);}
.srow input[type=text],.srow input[type=number],.srow input[type=password]{background:var(--bg);border:1px solid var(--border2);border-radius:7px;padding:0.5rem 0.75rem;font-size:0.83rem;color:var(--text);outline:none;transition:border-color 0.12s;}
.srow input[type=text]:focus,.srow input[type=number]:focus,.srow input[type=password]:focus{border-color:var(--accent);}
.srow input[type=text]{max-width:200px;flex:1;}
.srow input[type=number]{width:80px;}
.srow input[type=password]{max-width:200px;flex:1;}
.btn-ssave{background:var(--accent);color:#111;border:none;border-radius:8px;padding:0.5rem 1.1rem;font-size:0.82rem;font-weight:700;cursor:pointer;align-self:flex-start;transition:opacity 0.12s;}
.btn-ssave:hover{opacity:0.85;}

/* ── MODAL ── */
.moverlay{position:fixed;inset:0;background:rgba(0,0,0,0.7);display:none;align-items:center;justify-content:center;z-index:100;backdrop-filter:blur(4px);}
.moverlay.open{display:flex;}
.modal{background:var(--surface2);border:1px solid var(--border2);border-radius:18px;padding:2rem;width:100%;max-width:520px;display:flex;flex-direction:column;gap:1.1rem;animation:mIn 0.22s cubic-bezier(0.34,1.56,0.64,1);max-height:90vh;overflow-y:auto;}
@keyframes mIn{from{transform:scale(0.9) translateY(16px);opacity:0}to{transform:scale(1);opacity:1}}
.modal-title{font-family:'DM Serif Display',serif;font-size:1.35rem;color:var(--accent);}
.modal-btns{display:flex;gap:0.7rem;justify-content:flex-end;margin-top:0.3rem;}
.modal-btns .bc{background:none;border:1px solid var(--border2);color:var(--muted);border-radius:8px;padding:0.5rem 1.1rem;font-size:0.82rem;cursor:pointer;transition:all 0.12s;}
.modal-btns .bc:hover{border-color:rgba(255,255,255,0.25);color:var(--text);}
.modal-btns .bs{background:var(--accent);color:#111;border:none;border-radius:8px;padding:0.5rem 1.3rem;font-size:0.82rem;font-weight:700;cursor:pointer;transition:opacity 0.12s;}
.modal-btns .bs:hover{opacity:0.85;}

/* ── TOAST ── */
#toast{position:fixed;bottom:2rem;right:2rem;background:var(--surface2);border:1px solid var(--border2);border-radius:10px;padding:0.7rem 1.2rem;font-size:0.82rem;font-weight:500;display:flex;align-items:center;gap:0.5rem;transform:translateY(20px);opacity:0;transition:all 0.3s cubic-bezier(0.34,1.56,0.64,1);pointer-events:none;z-index:300;}
#toast.show{transform:translateY(0);opacity:1;}
#toast.tok .ti{color:var(--green);}
#toast.terr .ti{color:var(--danger);}
</style>
</head>
<body>
<div id="app">

<!-- ── SIDEBAR ── -->
<div id="sidebar">
  <div class="sb-logo">
    <div class="title"><?= htmlspecialchars($orgName) ?></div>
    <div class="sub">Notice Board</div>
    <div class="badge">Admin Panel</div>
  </div>
  <nav>
    <div class="nav-sec">Management</div>
    <button class="nav-btn active" onclick="showPage('notices')" id="n-notices"><span class="ni">📋</span>All Notices</button>
    <button class="nav-btn" onclick="showPage('new')" id="n-new"><span class="ni">✏️</span>New Notice</button>
    <div class="nav-sec">System</div>
    <button class="nav-btn" onclick="showPage('settings')" id="n-settings"><span class="ni">⚙️</span>Settings</button>
    <a href="../display.php" target="_blank" class="nav-btn"><span class="ni">🖥</span>View Display</a>
  </nav>
  <div class="sb-footer">
    <div class="admin-row">
      <div class="av"><?= strtoupper($username[0]) ?></div>
      <div><div class="an"><?= htmlspecialchars(ucfirst($username)) ?></div><div class="ar">Administrator</div></div>
    </div>
    <form method="POST" action="logout.php"><button type="submit" class="btn-logout">Sign Out</button></form>
  </div>
</div>

<!-- ── MAIN ── -->
<div id="main">
  <div id="topbar">
    <div id="page-title">All Notices</div>
    <div id="tbar-actions">
      <a href="../display.php" target="_blank"><button class="btn-sec">🖥 Open Display</button></a>
      <button class="btn-primary" onclick="openModal()">+ Add Notice</button>
    </div>
  </div>

  <!-- PAGE: Notices -->
  <div class="page active" id="page-notices">
    <div class="stats">
      <div class="stat"><div class="stat-lbl">Total</div><div class="stat-val" id="s-total">—</div><div class="stat-sub">All notices</div></div>
      <div class="stat"><div class="stat-lbl">Published</div><div class="stat-val" id="s-pub" style="color:var(--green)">—</div><div class="stat-sub">On display</div></div>
      <div class="stat"><div class="stat-lbl">Drafts</div><div class="stat-val" id="s-draft" style="color:var(--muted)">—</div><div class="stat-sub">Hidden</div></div>
      <div class="stat"><div class="stat-lbl">Urgent</div><div class="stat-val" id="s-urgent" style="color:var(--danger)">—</div><div class="stat-sub">High priority</div></div>
    </div>
    <div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
        <div style="font-size:0.95rem;font-weight:600;">Notices</div>
        <div class="filter-row">
          <button class="f-btn active" onclick="setFilter('all',this)">All</button>
          <button class="f-btn" onclick="setFilter('announcement',this)">📢 Announcements</button>
          <button class="f-btn" onclick="setFilter('event',this)">📅 Events</button>
          <button class="f-btn" onclick="setFilter('urgent',this)">🚨 Urgent</button>
          <button class="f-btn" onclick="setFilter('general',this)">📌 General</button>
          <button class="f-btn" onclick="setFilter('reminder',this)">⏰ Reminders</button>
          <button class="f-btn" onclick="setFilter('info',this)">ℹ️ Info</button>
        </div>
      </div>
      <div class="ntable">
        <div class="thead"><div>Title</div><div>Category</div><div>Author</div><div>Date</div><div style="text-align:right">Actions</div></div>
        <div id="nrows"></div>
      </div>
    </div>
  </div>

  <!-- PAGE: New Notice -->
  <div class="page" id="page-new">
    <div class="form-block">
      <div class="fr"><label>Title *</label><input type="text" id="np-title" placeholder="Notice title..." maxlength="120"></div>
      <div class="fr"><label>Message Body</label><textarea id="np-body" placeholder="Write the full content here..."></textarea></div>
      <div class="fr-2">
        <div class="fr"><label>Category</label>
          <select id="np-cat">
            <option value="announcement">📢 Announcement</option>
            <option value="event">📅 Event</option>
            <option value="urgent">🚨 Urgent</option>
            <option value="general">📌 General</option>
            <option value="reminder">⏰ Reminder</option>
            <option value="info">ℹ️ Info</option>
          </select>
        </div>
        <div class="fr"><label>Posted By</label><input type="text" id="np-author" placeholder="Name or department..."></div>
      </div>
      <div class="toggle-row">
        <label class="toggle"><input type="checkbox" id="np-pub" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label>
        <div><div style="font-size:0.85rem;font-weight:500;">Publish immediately</div><div style="font-size:0.72rem;color:var(--muted)">Uncheck to save as draft</div></div>
      </div>
      <div class="form-btns">
        <button class="btn-primary" onclick="saveInline()">💾 Save Notice</button>
        <button class="btn-sec" onclick="showPage('notices')">Cancel</button>
      </div>
    </div>
  </div>

  <!-- PAGE: Settings -->
  <div class="page" id="page-settings">
    <div class="scard">
      <h3>Display Settings</h3>
      <div class="srow"><div><div class="sl">Organization Name</div><div class="sd">Shown on the display board header</div></div><input type="text" id="set-org" value="<?= htmlspecialchars($orgName) ?>"></div>
      <div class="srow"><div><div class="sl">Slide Duration (seconds)</div><div class="sd">How long each notice is shown</div></div><input type="number" id="set-dur" min="3" max="60" value="<?= htmlspecialchars($slideDur) ?>"></div>
      <button class="btn-ssave" onclick="saveSettings()">Save Settings</button>
    </div>
    <div class="scard">
      <h3>Change Password</h3>
      <div class="srow"><div><div class="sl">Current Password</div></div><input type="password" id="sp-cur" placeholder="Current password"></div>
      <div class="srow"><div><div class="sl">New Password</div><div class="sd">Minimum 6 characters</div></div><input type="password" id="sp-new" placeholder="New password"></div>
      <div class="srow"><div><div class="sl">Confirm New Password</div></div><input type="password" id="sp-cf" placeholder="Repeat new password"></div>
      <button class="btn-ssave" onclick="changePwd()">Update Password</button>
    </div>
    <div class="scard">
      <h3>Change Username</h3>
      <div class="srow"><div><div class="sl">New Username</div><div class="sd">Min 3 characters</div></div><input type="text" id="su-new" placeholder="New username"></div>
      <div class="srow"><div><div class="sl">Confirm with Password</div></div><input type="password" id="su-pwd" placeholder="Current password"></div>
      <button class="btn-ssave" onclick="changeUser()">Update Username</button>
    </div>
    <div class="scard">
      <h3>Data Management</h3>
      <div class="srow"><div><div class="sl">Export Notices</div><div class="sd">Download all notices as JSON backup</div></div><button class="btn-sec" onclick="exportData()">Export JSON</button></div>
      <div class="srow"><div><div class="sl">Clear All Notices</div><div class="sd" style="color:var(--danger)">Permanently deletes everything</div></div><button class="btn-sec" style="color:var(--danger);border-color:var(--danger-dim)" onclick="clearAll()">Clear All</button></div>
    </div>
  </div>
</div>
</div>

<!-- ── MODAL ── -->
<div class="moverlay" id="modal">
  <div class="modal">
    <div class="modal-title" id="modal-title">New Notice</div>
    <div class="fr"><label>Title *</label><input type="text" id="m-title" placeholder="Notice title..." maxlength="120"></div>
    <div class="fr"><label>Message</label><textarea id="m-body" placeholder="Write your message..."></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
      <div class="fr"><label>Category</label>
        <select id="m-cat">
          <option value="announcement">📢 Announcement</option>
          <option value="event">📅 Event</option>
          <option value="urgent">🚨 Urgent</option>
          <option value="general">📌 General</option>
          <option value="reminder">⏰ Reminder</option>
          <option value="info">ℹ️ Info</option>
        </select>
      </div>
      <div class="fr"><label>Posted By</label><input type="text" id="m-author" placeholder="Author / dept..."></div>
    </div>
    <div class="toggle-row">
      <label class="toggle"><input type="checkbox" id="m-pub" checked><div class="toggle-track"></div><div class="toggle-thumb"></div></label>
      <div style="font-size:0.83rem;font-weight:500;">Publish immediately</div>
    </div>
    <div class="modal-btns">
      <button class="bc" onclick="closeModal()">Cancel</button>
      <button class="bs" onclick="saveModal()">Post Notice</button>
    </div>
  </div>
</div>

<!-- ── TOAST ── -->
<div id="toast"><span class="ti">✓</span><span id="tmsg"></span></div>

<script>
const CSRF = <?= json_encode($csrf) ?>;
const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
let curFilter='all', editId=null, inlineEditId=null;

// ── API call ──────────────────────────────────────────────
async function api(action, data={}) {
  const fd = new FormData();
  fd.append('action', action);
  fd.append('csrf', CSRF);
  for (const [k,v] of Object.entries(data)) fd.append(k, v);
  const r = await fetch('../api.php', {method:'POST', body:fd});
  return r.json();
}
async function apiGet(action, params={}) {
  const q = new URLSearchParams({action, ...params});
  const r = await fetch('../api.php?' + q);
  return r.json();
}

// ── Pages ─────────────────────────────────────────────────
function showPage(p) {
  document.querySelectorAll('.page').forEach(x=>x.classList.remove('active'));
  document.querySelectorAll('.nav-btn').forEach(x=>x.classList.remove('active'));
  document.getElementById('page-'+p).classList.add('active');
  if(document.getElementById('n-'+p)) document.getElementById('n-'+p).classList.add('active');
  const titles={notices:'All Notices',new:'New Notice',settings:'Settings'};
  document.getElementById('page-title').textContent=titles[p]||'';
  document.getElementById('tbar-actions').style.display=(p==='notices')?'flex':'none';
  if(p==='new'){
    inlineEditId=null;
    document.getElementById('page-title').textContent='New Notice';
    document.getElementById('np-title').value='';
    document.getElementById('np-body').value='';
    document.getElementById('np-cat').value='announcement';
    document.getElementById('np-author').value='';
    document.getElementById('np-pub').checked=true;
  }
}

// ── Load notices ──────────────────────────────────────────
async function loadNotices() {
  const params = curFilter!=='all' ? {cat:curFilter} : {};
  const data = await apiGet('get_notices', params);
  const rows = document.getElementById('nrows');
  if(!data.length){rows.innerHTML='<div class="empty-row">No notices found.</div>';return;}
  rows.innerHTML = data.map(n=>{
    const pub=n.published==1;
    const d=new Date(n.created_at);
    const ds=`${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}`;
    return `<div class="nrow">
      <div class="row-title"><span class="pub-dot ${pub?'on':'off'}"></span>${esc(n.title)}</div>
      <div><span class="cat-badge c-${n.category}">${catIco(n.category)} ${cap(n.category)}</span></div>
      <div class="row-author">${esc(n.author||'—')}</div>
      <div class="row-date">${ds}</div>
      <div class="row-acts">
        <button class="at ${pub?'on':''}" onclick="togglePub(${n.id})" title="${pub?'Unpublish':'Publish'}">${pub?'◉ Live':'◎ Draft'}</button>
        <button class="ae" onclick="editN(${n.id})">Edit</button>
        <button class="ad" onclick="delN(${n.id})">Del</button>
      </div>
    </div>`;
  }).join('');
  loadStats();
}

async function loadStats() {
  const s = await apiGet('stats');
  document.getElementById('s-total').textContent = s.total||0;
  document.getElementById('s-pub').textContent   = s.pubC||0;
  document.getElementById('s-draft').textContent = s.draft||0;
  document.getElementById('s-urgent').textContent= s.urgent||0;
}

function setFilter(f,btn){
  curFilter=f;
  document.querySelectorAll('.f-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');
  loadNotices();
}

async function togglePub(id){
  await api('toggle_pub',{id});
  loadNotices();
}

async function delN(id){
  if(!confirm('Delete this notice?'))return;
  await api('delete_notice',{id});
  toast('Deleted','ok'); loadNotices();
}

async function editN(id){
  const data = await apiGet('get_notices');
  const n = data.find(x=>x.id==id);
  if(!n)return;
  inlineEditId=id;
  showPage('new');
  document.getElementById('page-title').textContent='Edit Notice';
  document.getElementById('np-title').value=n.title;
  document.getElementById('np-body').value=n.body||'';
  document.getElementById('np-cat').value=n.category;
  document.getElementById('np-author').value=n.author||'';
  document.getElementById('np-pub').checked=n.published==1;
}

async function saveInline(){
  const title=document.getElementById('np-title').value.trim();
  if(!title){document.getElementById('np-title').focus();return;}
  const action=inlineEditId?'edit_notice':'add_notice';
  const payload={
    title, body:document.getElementById('np-body').value.trim(),
    category:document.getElementById('np-cat').value,
    author:document.getElementById('np-author').value.trim(),
    published:document.getElementById('np-pub').checked?'1':'0',
  };
  if(inlineEditId) payload.id=inlineEditId;
  const r=await api(action,payload);
  if(r.error){toast(r.error,'err');return;}
  toast(inlineEditId?'Updated ✓':'Posted ✓','ok');
  inlineEditId=null; showPage('notices'); loadNotices();
}

// ── Modal ─────────────────────────────────────────────────
function openModal(id){
  editId=id||null;
  document.getElementById('modal-title').textContent=id?'Edit Notice':'New Notice';
  if(!id){
    document.getElementById('m-title').value='';
    document.getElementById('m-body').value='';
    document.getElementById('m-cat').value='announcement';
    document.getElementById('m-author').value='';
    document.getElementById('m-pub').checked=true;
  }
  document.getElementById('modal').classList.add('open');
  setTimeout(()=>document.getElementById('m-title').focus(),50);
}
function closeModal(){document.getElementById('modal').classList.remove('open');editId=null;}
document.getElementById('modal').addEventListener('click',function(e){if(e.target===this)closeModal();});

async function saveModal(){
  const title=document.getElementById('m-title').value.trim();
  if(!title){document.getElementById('m-title').focus();return;}
  const action=editId?'edit_notice':'add_notice';
  const payload={
    title, body:document.getElementById('m-body').value.trim(),
    category:document.getElementById('m-cat').value,
    author:document.getElementById('m-author').value.trim(),
    published:document.getElementById('m-pub').checked?'1':'0',
  };
  if(editId) payload.id=editId;
  const r=await api(action,payload);
  if(r.error){toast(r.error,'err');return;}
  toast(editId?'Updated ✓':'Posted ✓','ok');
  closeModal(); loadNotices();
}

// ── Settings ──────────────────────────────────────────────
async function saveSettings(){
  const r=await api('save_settings',{org_name:document.getElementById('set-org').value,slide_duration:document.getElementById('set-dur').value});
  if(r.ok) toast('Settings saved ✓','ok'); else toast(r.error,'err');
}
async function changePwd(){
  const r=await api('change_password',{current:document.getElementById('sp-cur').value,new:document.getElementById('sp-new').value,confirm:document.getElementById('sp-cf').value});
  if(r.ok){toast('Password changed ✓','ok');['sp-cur','sp-new','sp-cf'].forEach(id=>document.getElementById(id).value='');}
  else toast(r.error,'err');
}
async function changeUser(){
  const r=await api('change_username',{username:document.getElementById('su-new').value,password:document.getElementById('su-pwd').value});
  if(r.ok){toast('Username changed ✓','ok');['su-new','su-pwd'].forEach(id=>document.getElementById(id).value='');}
  else toast(r.error,'err');
}
async function clearAll(){
  if(!confirm('Delete ALL notices? Cannot be undone.'))return;
  const data=await apiGet('get_notices');
  for(const n of data) await api('delete_notice',{id:n.id});
  toast('All notices cleared','ok'); loadNotices();
}
async function exportData(){
  const data=await apiGet('get_notices');
  const a=document.createElement('a');
  a.href='data:application/json,'+encodeURIComponent(JSON.stringify(data,null,2));
  a.download='notices-backup.json'; a.click();
  toast('Exported ✓','ok');
}

// ── Helpers ───────────────────────────────────────────────
function esc(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
function cap(s){return s?s[0].toUpperCase()+s.slice(1):'';}
function catIco(c){return {announcement:'📢',event:'📅',urgent:'🚨',general:'📌',reminder:'⏰',info:'ℹ️'}[c]||'📌';}
let tTimer;
function toast(msg,type='ok'){
  clearTimeout(tTimer);
  const el=document.getElementById('toast');
  el.className='t'+type; el.querySelector('.ti').textContent=type==='ok'?'✓':'✕';
  document.getElementById('tmsg').textContent=msg;
  requestAnimationFrame(()=>el.classList.add('show'));
  tTimer=setTimeout(()=>el.classList.remove('show'),3000);
}

loadNotices();
</script>
</body>
</html>
