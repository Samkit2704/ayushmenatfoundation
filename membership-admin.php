<?php
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Admin Control Center — Ayush Menat Foundation</title>
<style>
:root{color-scheme:light;--green:#0b5d43;--forest:#06281f;--forest2:#0a3a2c;--gold:#d9a93b;--gold2:#f0cf7a;--ivory:#fbf7ee;--cream:#f3ecda;--ink:#10231c;--muted:#6b7b73;--line:#e6e3d8;--white:#fff}
*{box-sizing:border-box}body{margin:0;background:#f6f7f3;color:var(--ink);font:15px/1.5 Manrope,Inter,system-ui,-apple-system,Segoe UI,sans-serif}
button,input,select{font:inherit}button{cursor:pointer}
.off{display:none!important}.login-screen{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(900px 500px at 85% 0%,#0f5a421a,transparent 65%),var(--ivory)}
.login-card{width:min(440px,100%);background:#fff;border:1px solid #e8dfcb;border-radius:22px;padding:32px;box-shadow:0 20px 60px #06281f20}
.login-brand{display:flex;align-items:center;gap:14px;margin-bottom:26px}.login-brand img{width:56px;height:56px;object-fit:contain}.login-brand strong{display:block;font:700 1.15rem Georgia,serif;color:var(--forest)}.login-brand small{color:var(--muted)}
.login-card h1{font:700 1.8rem Georgia,serif;margin:0 0 8px}.login-card p{color:var(--muted)}
.field{display:grid;gap:6px;margin:14px 0}.field label{font-weight:700;font-size:.88rem}.field input,.toolbar input,.toolbar select{width:100%;padding:11px 12px;border:1px solid #d5dbd3;border-radius:10px;background:#fff;color:var(--ink)}
.btn{border:0;border-radius:10px;padding:11px 15px;background:var(--green);color:white;font-weight:800;transition:transform .18s,background .18s}.btn:hover{transform:translateY(-1px);background:#094b37}.btn.secondary{background:white;color:var(--green);border:1px solid #b9c9bf}.btn.danger{background:#a63027}.btn:disabled{opacity:.55;cursor:wait;transform:none}
.login-card .btn{width:100%;margin-top:8px}.notice{padding:12px 14px;border-radius:11px;background:#edf5ef;margin:14px 0;color:#194934}.notice.error{background:#fff0ed;color:#8b2118}
.shell{min-height:100vh;display:grid;grid-template-columns:258px minmax(0,1fr)}
.sidebar{background:var(--forest);color:#eaf3ee;padding:20px 14px;display:flex;flex-direction:column;gap:22px}
.brand{display:flex;align-items:center;gap:11px;padding:6px 9px}.brand img{width:42px;height:42px;object-fit:contain;background:var(--ivory);border-radius:50%;padding:5px}.brand b{font:700 1rem Georgia,serif;display:block}.brand small{font-size:.68rem;color:var(--gold2);letter-spacing:.08em;text-transform:uppercase}
.nav-label{padding:0 11px;color:#8fb1a0;font-size:.67rem;font-weight:800;text-transform:uppercase;letter-spacing:.14em}.nav{display:grid;gap:4px}.nav button{display:flex;align-items:center;gap:11px;width:100%;padding:10px 11px;border:0;border-radius:10px;background:transparent;color:#d4e4db;text-align:left;font-weight:650}.nav button .ico{width:20px;text-align:center;color:var(--gold2)}.nav button:hover,.nav button.active{background:#ffffff17;color:#fff}.nav button.disabled{opacity:.43;cursor:not-allowed}.nav button small{margin-left:auto;font-size:.59rem;letter-spacing:.02em;color:#d7c58e}
.side-footer{margin-top:auto;padding:12px 10px;border-top:1px solid #ffffff20;color:#a8c0b4;font-size:.75rem}
.main{min-width:0}.topbar{height:74px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 clamp(16px,3vw,34px);gap:14px;position:sticky;top:0;z-index:5}
.top-title{font:700 1.16rem Georgia,serif;color:var(--forest)}.top-actions{display:flex;align-items:center;gap:10px}.profile{display:flex;align-items:center;gap:9px;padding-left:13px;border-left:1px solid var(--line)}.avatar{width:36px;height:36px;border-radius:50%;background:#e8f2eb;color:var(--green);display:grid;place-items:center;font-weight:900}
.hamb{display:none;border:0;background:transparent;font-size:1.35rem;color:var(--forest)}
.content{max-width:1500px;margin:auto;padding:clamp(18px,3vw,34px)}
.welcome{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:23px}.welcome h1{font:700 clamp(1.7rem,3vw,2.4rem) Georgia,serif;color:var(--forest);margin:0 0 5px}.welcome p{color:var(--muted);margin:0}
.kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.kpi,.card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 5px 20px #132a1c08}
.kpi{padding:17px 18px;position:relative;overflow:hidden}.kpi::after{content:"";position:absolute;inset:auto -12px -30px auto;width:95px;height:95px;border-radius:50%;background:#d9a93b12}.kpi .label{font-size:.78rem;color:var(--muted);font-weight:750}.kpi .value{font:700 2rem Georgia,serif;color:var(--forest);margin:7px 0 3px}.kpi .hint{font-size:.7rem;color:var(--muted)}.kpi .accent{position:absolute;right:17px;top:17px;color:var(--gold);font-size:1.1rem}
.grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(260px,.8fr);gap:16px;margin-top:17px}.card{padding:19px;min-width:0}.card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:13px}.card-head h2{font:700 1.08rem Georgia,serif;color:var(--forest);margin:0}.subtle{font-size:.78rem;color:var(--muted)}
.chart{height:202px;display:flex;align-items:end;gap:clamp(7px,2vw,18px);padding:16px 8px 0;border-bottom:1px solid var(--line)}.bar-col{height:100%;flex:1;display:flex;flex-direction:column;justify-content:end;align-items:center;gap:6px;min-width:0}.bar{width:min(40px,72%);min-height:4px;border-radius:7px 7px 2px 2px;background:linear-gradient(180deg,var(--gold2),var(--green));transition:height .5s ease}.bar-count{font-size:.68rem;color:var(--muted)}.bar-label{font-size:.67rem;color:var(--muted);white-space:nowrap}
.module-list{display:grid;gap:9px}.module-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 11px;border:1px solid var(--line);border-radius:11px}.module-name{font-weight:750;font-size:.84rem}.pill{font-size:.66rem;font-weight:850;padding:4px 8px;border-radius:99px;background:#edf5ef;color:#1c613f}.pill.offline{background:#f3f1e9;color:#766a4a}
.toolbar{display:grid;grid-template-columns:minmax(190px,1fr) 210px auto auto;gap:9px;margin:14px 0}.toolbar button{white-space:nowrap}
.table-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px}table{width:100%;border-collapse:collapse;min-width:980px;background:#fff}th,td{text-align:left;vertical-align:top;padding:11px 12px;border-bottom:1px solid #efeee8;font-size:.8rem}th{background:#fafaf7;color:#718078;font-size:.66rem;text-transform:uppercase;letter-spacing:.1em;position:sticky;top:0}tbody tr:hover{background:#fbfcf9}td small{display:block;color:var(--muted);margin-top:3px}.status{display:inline-block;border-radius:99px;padding:4px 8px;background:#f6f0dc;color:#69551e;font-size:.67rem;font-weight:850;white-space:nowrap}.status.approved,.status.certificate_issued{background:#e9f4ed;color:#17633e}.status.rejected,.status.suspended{background:#fff0ed;color:#8b2118}
.actions{display:flex;gap:6px;flex-wrap:wrap}.actions button{font-size:.68rem;padding:6px 9px;border-radius:8px}.empty{text-align:center;padding:30px;color:var(--muted)}
.audit-list{display:grid;gap:10px}.audit{border-left:2px solid var(--gold);padding:1px 0 2px 11px}.audit b{display:block;font-size:.79rem}.audit small{color:var(--muted);font-size:.69rem}
.footnote{margin:15px 2px;color:var(--muted);font-size:.73rem}
@media(max-width:1120px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}}
@media(max-width:760px){.shell{grid-template-columns:1fr}.sidebar{position:fixed;z-index:15;inset:0 auto 0 0;width:278px;transform:translateX(-105%);transition:transform .25s ease;box-shadow:14px 0 44px #0003}.sidebar.open{transform:none}.hamb{display:block}.topbar{height:64px}.profile span{display:none}.welcome{align-items:start;flex-direction:column}.toolbar{grid-template-columns:1fr 1fr}.toolbar input{grid-column:1/-1}.content{padding:17px 12px}.card{padding:14px}.kpi{padding:14px}.kpi .value{font-size:1.7rem}}
@media(max-width:420px){.kpis{gap:9px}.kpi .label{font-size:.7rem}.kpi .value{font-size:1.45rem}.toolbar{grid-template-columns:1fr}.toolbar input{grid-column:auto}.top-title{font-size:1rem}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important}}
</style>
</head>
<body>
<section class="login-screen" id="loginScreen">
  <div class="login-card">
    <div class="login-brand"><img src="assets/logo-emblem.png" alt=""><div><strong>Ayush Menat Foundation</strong><small>Admin control center</small></div></div>
    <h1>Welcome back</h1><p>Sign in to securely manage membership applications and certificates.</p>
    <form id="loginForm">
      <div class="field"><label for="email">Administrator email</label><input id="email" type="email" autocomplete="username" required maxlength="190"></div>
      <div class="field"><label for="password">Password</label><input id="password" type="password" autocomplete="current-password" required></div>
      <button class="btn" type="submit">Sign in securely</button>
    </form>
    <div id="loginNotice" class="notice error off" role="alert"></div>
    <p class="subtle">Administrator credentials must be configured privately on the PHP host. This page does not include a built-in password.</p>
  </div>
</section>

<div class="shell off" id="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><img src="assets/logo-emblem.png" alt=""><div><b>Ayush Menat</b><small>Admin control center</small></div></div>
    <div>
      <div class="nav-label">Workspace</div>
      <nav class="nav" aria-label="Admin navigation">
        <button class="active" data-section="dashboard"><span class="ico">◈</span>Dashboard</button>
        <button data-section="memberships"><span class="ico">♙</span>Membership applications</button>
        <button class="disabled" type="button" title="Donation data is not connected to a database"><span class="ico">₹</span>Donations <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="Volunteer data is not connected to a database"><span class="ico">✦</span>Volunteers <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="CMS data is not connected to a database"><span class="ico">▤</span>Website content <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="No donation/payment records are stored"><span class="ico">⇄</span>Payments <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="Contact form data is not stored"><span class="ico">✉</span>Contact messages <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="Reports will be available when those modules are connected"><span class="ico">▥</span>Reports &amp; analytics <small>PARTIAL</small></button>
        <button class="disabled" type="button" title="Notification records are not configured"><span class="ico">♧</span>Notifications <small>NOT CONNECTED</small></button>
        <button class="disabled" type="button" title="Multi-user roles are not configured"><span class="ico">⚿</span>Admin users &amp; roles <small>NOT CONNECTED</small></button>
        <button data-section="activity"><span class="ico">◷</span>Membership audit log</button>
      </nav>
    </div>
    <div class="side-footer">₹10 donation minimum · ₹1,001 membership minimum<br>Payment records are never inferred from WhatsApp inquiries.</div>
  </aside>
  <main class="main">
    <header class="topbar">
      <div class="top-actions"><button class="hamb" id="menuToggle" aria-label="Open navigation">☰</button><div class="top-title">Admin Control Center</div></div>
      <div class="top-actions"><div class="profile"><div class="avatar">A</div><span id="profileEmail">Administrator</span></div><button class="btn secondary" id="logout">Sign out</button></div>
    </header>
    <div class="content">
      <section id="dashboardSection">
        <div class="welcome"><div><h1>Good day, Administrator</h1><p>Live operational overview from connected membership records.</p></div><button class="btn secondary" id="refresh">Refresh data</button></div>
        <div id="appNotice" class="notice off" role="status"></div>
        <div class="kpis">
          <article class="kpi"><span class="accent">♙</span><div class="label">Total applications</div><div class="value" data-stat="applications">—</div><div class="hint">All saved membership applications</div></article>
          <article class="kpi"><span class="accent">◷</span><div class="label">Awaiting action</div><div class="value" data-stat="pending">—</div><div class="hint">Submitted, payment pending or verification pending</div></article>
          <article class="kpi"><span class="accent">✓</span><div class="label">Approved members</div><div class="value" data-stat="approved">—</div><div class="hint">Payment verified and membership approved</div></article>
          <article class="kpi"><span class="accent">▧</span><div class="label">Certificates issued</div><div class="value" data-stat="certificates">—</div><div class="hint">Official certificates issued by administration</div></article>
        </div>
        <div class="grid">
          <article class="card"><div class="card-head"><div><h2>Membership applications</h2><div class="subtle">New applications per month · database totals</div></div></div><div class="chart" id="membershipChart" aria-label="Monthly membership applications chart"></div></article>
          <article class="card"><div class="card-head"><h2>Connected modules</h2><span class="subtle">Live integration status</span></div><div class="module-list" id="moduleList"></div></article>
          <article class="card"><div class="card-head"><div><h2>Recent membership activity</h2><div class="subtle">Audit entries from administrator actions</div></div></div><div class="audit-list" id="recentActivity"></div></article>
          <article class="card"><div class="card-head"><h2>Operational safeguards</h2></div><div class="subtle">• Payment must be checked independently before admin verification.<br><br>• Membership IDs are assigned server-side after payment verification and approval.<br><br>• Only issued, active certificates can be publicly verified.<br><br>• Donation inquiries, volunteers and website forms are not counted as saved records.</div></article>
        </div>
      </section>

      <section class="card off" id="membershipsSection">
        <div class="card-head"><div><h2>Membership applications &amp; members</h2><div class="subtle">Search saved records and process their verified membership workflow.</div></div><button class="btn secondary" id="exportCsv">Export filtered CSV</button></div>
        <div class="toolbar">
          <input id="search" type="search" placeholder="Search name, mobile, member ID, village or district" aria-label="Search membership applications">
          <select id="statusFilter" aria-label="Filter by membership status">
            <option value="">All statuses</option><option value="application_submitted">Application Submitted</option><option value="payment_pending">Payment Pending</option><option value="verification_pending">Verification Pending</option><option value="membership_approved">Membership Approved</option><option value="certificate_issued">Certificate Issued</option><option value="rejected">Rejected</option><option value="suspended">Suspended</option>
          </select>
          <button class="btn" id="applyFilters">Search</button><button class="btn secondary" id="clearFilters">Clear</button>
        </div>
        <div class="table-wrap"><table><thead><tr><th>Applicant / member</th><th>Location</th><th>Category</th><th>Contribution</th><th>Registration</th><th>Status / ID</th><th>Admin action</th></tr></thead><tbody id="applications"></tbody></table></div>
        <p class="footnote">Showing up to 500 records. Contact, address and payment details are visible only to signed-in administrators.</p>
      </section>

      <section class="card off" id="activitySection">
        <div class="card-head"><div><h2>Membership audit log</h2><div class="subtle">Administrative transitions recorded by the backend.</div></div></div>
        <div class="audit-list" id="allActivity"></div>
      </section>
    </div>
  </main>
</div>
<script>
'use strict';
const api='membership-api.php',loginScreen=document.querySelector('#loginScreen'),app=document.querySelector('#app');
let csrf='',cachedApplications=[];
const $=selector=>document.querySelector(selector);
function showNotice(message,isError=false,target='#appNotice'){
  const element=$(target);element.textContent=message;element.classList.toggle('error',isError);element.classList.remove('off');
}
function loginNotice(message){showNotice(message,true,'#loginNotice');}
async function request(action,data,method='POST',headers={}){
  const requestHeaders={...headers},query=requestHeaders['X-Admin-Query']||'';
  delete requestHeaders['X-Admin-Query'];
  const response=await fetch(`${api}?action=${encodeURIComponent(action)}${query?'&'+query:''}`,{
    method,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,...requestHeaders},
    body:method==='GET'?undefined:JSON.stringify(data||{})
  });
  let result;
  try{result=await response.json();}catch{throw new Error('Membership service returned an invalid response.');}
  if(!response.ok)throw new Error(result.error||'The request could not be completed.');
  return result;
}
function setSection(section){
  $('#dashboardSection').classList.toggle('off',section!=='dashboard');
  $('#membershipsSection').classList.toggle('off',section!=='memberships');
  $('#activitySection').classList.toggle('off',section!=='activity');
  document.querySelectorAll('.nav button[data-section]').forEach(button=>button.classList.toggle('active',button.dataset.section===section));
  $('#sidebar').classList.remove('open');
  if(section==='memberships')loadApplications();
  if(section==='activity')loadActivity(true);
}
document.querySelectorAll('.nav button[data-section]').forEach(button=>button.addEventListener('click',()=>setSection(button.dataset.section)));
$('#menuToggle').addEventListener('click',()=>$('#sidebar').classList.toggle('open'));
function animateStat(element,target){
  const start=performance.now(),duration=520;
  (function step(now){const progress=Math.min(1,(now-start)/duration);element.textContent=Math.round(target*(1-Math.pow(1-progress,3))).toLocaleString('en-IN');if(progress<1)requestAnimationFrame(step);})(start);
}
async function loadDashboard(){
  const result=await request('admin_dashboard',null,'GET');
  Object.entries(result.memberships).forEach(([key,value])=>{const element=document.querySelector(`[data-stat="${key}"]`);if(element)animateStat(element,value);});
  const moduleNames={memberships:'Membership applications',donations:'Donations',volunteers:'Volunteers',content:'Website content & CMS'};
  $('#moduleList').replaceChildren();
  Object.entries(moduleNames).forEach(([key,label])=>{
    const row=document.createElement('div');row.className='module-row';
    const name=document.createElement('span');name.className='module-name';name.textContent=label;
    const pill=document.createElement('span');pill.className='pill'+(result.connected_modules[key]?'':' offline');pill.textContent=result.connected_modules[key]?'LIVE':'NOT CONNECTED';
    row.append(name,pill);$('#moduleList').append(row);
  });
  const chart=$('#membershipChart');chart.replaceChildren();
  const months=result.monthly_memberships||[],counts=months.map(row=>Number(row.applications)),max=Math.max(1,...counts);
  if(!months.length){const empty=document.createElement('div');empty.className='empty';empty.textContent='No membership applications have been saved yet.';chart.append(empty);}
  months.forEach(row=>{
    const col=document.createElement('div');col.className='bar-col';
    const count=document.createElement('span');count.className='bar-count';count.textContent=Number(row.applications).toLocaleString('en-IN');
    const bar=document.createElement('div');bar.className='bar';bar.style.height=`${Math.max(3,Number(row.applications)/max*145)}px`;bar.title=`${row.month}: ${row.applications} applications`;
    const label=document.createElement('span');label.className='bar-label';label.textContent=new Date(`${row.month}-01T12:00:00`).toLocaleDateString('en-IN',{month:'short'});
    col.append(count,bar,label);chart.append(col);
  });
  await loadActivity(false);
}
function renderActivity(rows,target){
  const list=$(target);list.replaceChildren();
  if(!rows.length){const empty=document.createElement('div');empty.className='empty';empty.textContent='No administrator activity recorded yet.';list.append(empty);return;}
  rows.forEach(item=>{
    const entry=document.createElement('div');entry.className='audit';
    const title=document.createElement('b');title.textContent=item.summary;
    const meta=document.createElement('small');meta.textContent=`${item.action.replaceAll('_',' ')} · ${new Date(item.created_at.replace(' ','T')+'Z').toLocaleString('en-IN')}`;
    entry.append(title,meta);list.append(entry);
  });
}
async function loadActivity(all){
  const result=await request('admin_dashboard',null,'GET');
  renderActivity(result.recent_activity||[],all?'#allActivity':'#recentActivity');
}
const statusLabels={application_submitted:'Application Submitted',payment_pending:'Payment Pending',verification_pending:'Verification Pending',membership_approved:'Membership Approved',certificate_issued:'Certificate Issued',rejected:'Rejected',suspended:'Suspended'};
function addAction(container,item,label,transition){
  const button=document.createElement('button');button.type='button';button.className='btn'+(['reject','suspend'].includes(transition)?' danger':' secondary');button.textContent=label;
  button.addEventListener('click',async()=>{
    let payment_reference='';
    if(transition==='verify_payment'){
      payment_reference=window.prompt('Only proceed after checking your payment records. Enter a payment reference if available:','')||'';
      if(!window.confirm('Have you independently confirmed that this membership payment was received?'))return;
    }else if(!window.confirm(`${label} for ${item.full_name}?`))return;
    button.disabled=true;
    try{
      await request('admin_transition',{id:item.id,transition,payment_reference});
      showNotice(`${label} completed.`);
      await Promise.all([loadApplications(),loadDashboard()]);
    }catch(error){showNotice(error.message,true);button.disabled=false;}
  });
  container.append(button);
}
async function loadApplications(){
  const query=new URLSearchParams();
  if($('#search').value.trim())query.set('q',$('#search').value.trim());
  if($('#statusFilter').value)query.set('status',$('#statusFilter').value);
  const result=await request('admin_list',null,'GET',{'X-Admin-Query':query.toString()});
  cachedApplications=result.applications;
  const body=$('#applications');body.replaceChildren();
  if(!cachedApplications.length){const row=document.createElement('tr'),cell=document.createElement('td');cell.colSpan=7;cell.className='empty';cell.textContent='No saved membership applications match these filters.';row.append(cell);body.append(row);return;}
  cachedApplications.forEach(item=>{
    const row=document.createElement('tr');
    const person=document.createElement('td');person.textContent=item.full_name;
    const contact=document.createElement('small');contact.textContent=`${item.mobile}${item.email?' · '+item.email:''}`;person.append(contact);
    const location=document.createElement('td');location.textContent=`${item.city}, ${item.district}, ${item.state}`;
    const category=document.createElement('td');category.textContent=item.category;
    const amount=document.createElement('td');amount.textContent=`₹${Number(item.contribution_amount).toLocaleString('en-IN')}`;
    const date=document.createElement('td');date.textContent=new Date(`${item.registration_date}T12:00:00`).toLocaleDateString('en-IN');
    const state=document.createElement('td'),badge=document.createElement('span');badge.className=`status ${item.status}`;badge.textContent=statusLabels[item.status]||item.status;state.append(badge);
    if(item.member_id){const id=document.createElement('small');id.textContent=item.member_id;state.append(id);}
    if(item.certificate_number){const certificate=document.createElement('small');certificate.textContent=item.certificate_number;state.append(certificate);}
    const actions=document.createElement('td'),buttons=document.createElement('div');buttons.className='actions';
    if(item.status==='application_submitted')addAction(buttons,item,'Payment pending','payment_pending');
    if(item.status==='payment_pending')addAction(buttons,item,'Verify payment','verify_payment');
    if(item.status==='verification_pending')addAction(buttons,item,'Approve','approve');
    if(item.status==='membership_approved')addAction(buttons,item,'Issue certificate','issue_certificate');
    if(['application_submitted','payment_pending','verification_pending'].includes(item.status))addAction(buttons,item,'Reject','reject');
    if(item.status==='membership_approved')addAction(buttons,item,'Suspend','suspend');
    if(item.status==='certificate_issued')addAction(buttons,item,'Revoke certificate','revoke_certificate');
    if(!buttons.childElementCount)buttons.textContent='No available action';
    actions.append(buttons);row.append(person,location,category,amount,date,state,actions);body.append(row);
  });
}
function exportCsv(){
  if(!cachedApplications.length){showNotice('There are no filtered membership records to export.',true);return;}
  const columns=['member_id','certificate_number','full_name','mobile','email','city','district','state','category','contribution_amount','registration_date','status','payment_reference'];
  const quote=value=>`"${String(value??'').replaceAll('"','""')}"`;
  const csv=[columns.join(','),...cachedApplications.map(row=>columns.map(key=>quote(row[key])).join(','))].join('\r\n');
  const link=document.createElement('a');link.href=URL.createObjectURL(new Blob(['\ufeff'+csv],{type:'text/csv;charset=utf-8'}));link.download='membership-records.csv';link.click();URL.revokeObjectURL(link.href);
}
$('#applyFilters').addEventListener('click',()=>loadApplications().catch(error=>showNotice(error.message,true)));
$('#statusFilter').addEventListener('change',()=>loadApplications().catch(error=>showNotice(error.message,true)));
$('#search').addEventListener('keydown',event=>{if(event.key==='Enter')loadApplications().catch(error=>showNotice(error.message,true));});
$('#clearFilters').addEventListener('click',()=>{$('#search').value='';$('#statusFilter').value='';loadApplications().catch(error=>showNotice(error.message,true));});
$('#exportCsv').addEventListener('click',exportCsv);
$('#refresh').addEventListener('click',()=>Promise.all([loadDashboard(),loadApplications()]).catch(error=>showNotice(error.message,true)));
$('#loginForm').addEventListener('submit',async event=>{
  event.preventDefault();const button=event.currentTarget.querySelector('button');button.disabled=true;
  try{
    const result=await request('admin_login',{email:$('#email').value,password:$('#password').value});
    csrf=result.csrf;$('#password').value='';$('#profileEmail').textContent=$('#email').value;
    loginScreen.classList.add('off');app.classList.remove('off');await loadDashboard();
  }catch(error){loginNotice(error.message);button.disabled=false;}
});
$('#logout').addEventListener('click',async()=>{
  try{await request('admin_logout',{});location.reload();}catch(error){showNotice(error.message,true);}
});
(async()=>{
  try{
    csrf=(await request('csrf',null,'GET')).csrf;
    const result=await request('admin_list',null,'GET');
    cachedApplications=result.applications;
    loginScreen.classList.add('off');app.classList.remove('off');await loadDashboard();
  }catch(error){
    if(error.message!=='Administrator sign-in required.')loginNotice(error.message);
  }
})();
</script>
</body>
</html>
