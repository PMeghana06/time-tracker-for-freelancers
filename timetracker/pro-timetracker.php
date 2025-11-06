<?php
session_start();

// Support both possible session keys used earlier
$user_id = $_SESSION['user_id'] ?? $_SESSION['userid'] ?? null;
$fullname = $_SESSION['fullname'] ?? $_SESSION['name'] ?? ($_SESSION['email'] ?? 'User');

// If not logged in → redirect
if (!$user_id) {
    header("Location: pro-signin.html");
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Pro Time Tracker — Dashboard (Invoices)</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    :root{--bg:#f7fafc;--card:#fff;--muted:#6b7280;--accent:#10b981;--radius:12px;font-family:Inter,system-ui,Arial;}
    *{box-sizing:border-box}
    body{margin:0;background:var(--bg);color:#111827}
    header{display:flex;justify-content:space-between;align-items:center;padding:18px;background:var(--card);box-shadow:0 4px 12px rgba(0,0,0,0.06)}
    .container{max-width:980px;margin:28px auto;padding:18px;background:var(--card);border-radius:var(--radius)}
    .row{display:flex;gap:12px;flex-wrap:wrap}
    .field{flex:1;min-width:180px}
    label{display:block;color:var(--muted);font-size:13px;margin-bottom:6px}
    input,select,textarea{padding:10px;border-radius:8px;border:1px solid #e6e9ef;width:100%}
    .controls{display:flex;gap:8px;margin-top:8px;flex-wrap:wrap}
    .btn{padding:10px 14px;border-radius:8px;border:none;font-weight:700;color:#fff;cursor:pointer}
    .btn.primary{background:linear-gradient(90deg,#16a34a,#22c55e)}
    .btn.warn{background:linear-gradient(90deg,#ef4444,#fb923c)}
    .btn.blue{background:linear-gradient(90deg,#3b82f6,#60a5fa)}
    .timer{font-size:28px;font-weight:700;text-align:center;padding:12px;border-radius:10px;background:#f1f5f9;margin-top:12px}
    .sessions{margin-top:14px;max-height:260px;overflow:auto;padding:8px;border-radius:8px;background:#fafafa}
    .session{display:flex;justify-content:space-between;padding:8px;border-bottom:1px solid #f2f4f7}
    footer{text-align:center;padding:18px;color:var(--muted)}
    .footer-actions{display:flex;gap:10px;justify-content:center}
  </style>
</head>
<body>
  <header>
    <div>
      <strong>Time Tracker Pro</strong><br>
      <small style="color:var(--muted)">Welcome, <?php echo htmlspecialchars($fullname); ?></small>
    </div>
    <div>
      <form method="POST" action="logout.php" style="margin:0">
        <button type="submit" style="padding:8px 12px;background:#ef4444;color:#fff;border:none;border-radius:8px;cursor:pointer">Logout</button>
      </form>
    </div>
  </header>

  <main class="container">
    <h2>Timer & Cloud Sync</h2>

    <div class="row" style="align-items:end">
      <div class="field">
        <label>Project</label>
        <input id="project" placeholder="Project name (optional)">
      </div>
      <div class="field">
        <label>Task</label>
        <input id="task" placeholder="Task description">
      </div>
      <div style="min-width:160px">
        <label>Hourly Rate (₹)</label>
        <input id="rate" type="number" value="500" min="0">
      </div>
    </div>

    <div class="controls">
      <button id="startBtn" class="btn primary">Start</button>
      <button id="stopBtn" class="btn warn">Stop</button>
      <button id="saveBtn" class="btn blue">Save Session</button>
      <button id="reloadBtn" class="btn" style="background:#6b7280">Refresh Sessions</button>
    </div>

    <div class="timer" id="display">00:00:00</div>

    <h3 style="margin-top:18px">Sessions (cloud)</h3>
    <div class="sessions" id="sessions"></div>

    <hr style="margin:18px 0">

    <h3>Invoice — filter & download</h3>

    <div class="row">
      <div class="field">
        <label>From (date)</label>
        <input id="fromDate" type="date">
      </div>
      <div class="field">
        <label>To (date)</label>
        <input id="toDate" type="date">
      </div>
      <div class="field">
        <label>Project</label>
        <select id="projectSelect"><option value="">All Projects</option></select>
      </div>
    </div>

    <div class="controls" style="margin-top:10px">
      <button id="downloadPdfBtn" class="btn blue">Download PDF Invoice</button>
      <button id="downloadCsvBtn" class="btn" style="background:#444">Download CSV Invoice</button>
    </div>

  </main>

  <footer>
    <div class="footer-actions">
      <button id="exportTasks" class="btn" style="background:#6b7280">Export All Tasks CSV</button>
      <form method="POST" action="logout.php" style="margin:0">
        <button type="submit" class="btn" style="background:#ef4444">Logout</button>
      </form>
    </div>
    <div style="margin-top:8px;color:var(--muted)">© Time Tracker Pro — Invoice</div>
  </footer>

<script>
let startTime=null, timerInterval=null, elapsed=0;
const display = document.getElementById('display');
const startBtn = document.getElementById('startBtn');
const stopBtn = document.getElementById('stopBtn');
const saveBtn = document.getElementById('saveBtn');
const reloadBtn = document.getElementById('reloadBtn');
const sessionsEl = document.getElementById('sessions');

function formatTime(ms){
  const s = Math.floor(ms/1000);
  const hh = String(Math.floor(s/3600)).padStart(2,'0');
  const mm = String(Math.floor((s%3600)/60)).padStart(2,'0');
  const ss = String(s%60).padStart(2,'0');
  return `${hh}:${mm}:${ss}`;
}
function tick(){
  elapsed = Date.now() - startTime;
  display.textContent = formatTime(elapsed);
}

startBtn.onclick = () => {
  if (timerInterval) return;
  startTime = Date.now() - elapsed;
  timerInterval = setInterval(tick, 200);
  startBtn.disabled = true;
};
stopBtn.onclick = () => {
  if (!timerInterval) return;
  clearInterval(timerInterval);
  timerInterval = null;
  elapsed = Date.now() - startTime;
  startBtn.disabled = false;
  tick();
};

saveBtn.onclick = async () => {
  if (elapsed <= 0) return alert('No time to save');
  const fd = new FormData();
  fd.append('project', document.getElementById('project').value || '');
  fd.append('task_name', document.getElementById('task').value || 'Work');
  fd.append('hourly_rate', document.getElementById('rate').value || 0);
  fd.append('total_seconds', Math.round(elapsed/1000));
  fd.append('start_time', new Date(Date.now()-elapsed).toISOString().slice(0,19).replace('T',' '));
  fd.append('end_time', new Date().toISOString().slice(0,19).replace('T',' '));

  const res = await fetch('save_task.php', { method:'POST', body: fd });
  const txt = await res.text();
  if (txt.trim() === 'success') {
    alert('Saved to cloud');
    clearInterval(timerInterval); timerInterval=null;
    elapsed=0; display.textContent='00:00:00';
    loadSessions(); loadProjects();
  } else if (txt.trim() === 'noauth') {
    alert('Login required'); location.href='pro-signin.html';
  } else {
    alert('Error: ' + txt);
  }
};

async function loadSessions(){
  sessionsEl.innerHTML = '<div style="color:#666">Loading…</div>';
  const res = await fetch('get_tasks.php');
  if (!res.ok) return sessionsEl.innerHTML = '<div style="color:red">Failed to load</div>';
  const data = await res.json();
  sessionsEl.innerHTML='';
  if (!data.length) return sessionsEl.innerHTML='<div style="color:#666">No sessions yet</div>';
  data.forEach(s=>{
    const hrs = (s.total_seconds||0)/3600;
    const amt = (parseFloat(s.hourly_rate)||0) * hrs;
    const div = document.createElement('div');
    div.className = 'session';
    div.innerHTML = `<div><strong>${s.task_name}</strong><div style="color:#777">${s.project||''} • ${s.start_time}</div></div>
                     <div style="text-align:right"><strong>₹${amt.toFixed(2)}</strong><div style="color:#777">${hrs.toFixed(2)} hrs</div></div>`;
    sessionsEl.appendChild(div);
  });
}

async function loadProjects(){
  const sel = document.getElementById('projectSelect');
  sel.innerHTML='<option value="">All Projects</option>';
  const res = await fetch('get_projects.php');
  if (!res.ok) return;
  const data = await res.json();
  data.forEach(p=>{
    const o=document.createElement('option');
    o.value=p; o.textContent=p;
    sel.appendChild(o);
  });
}

document.getElementById('downloadPdfBtn').onclick = async () => {
  const q = new FormData();
  q.append('from', document.getElementById('fromDate').value);
  q.append('to', document.getElementById('toDate').value);
  q.append('project', document.getElementById('projectSelect').value);
  const res = await fetch('generate_invoice_pdf.php',{method:'POST',body:q});
  const json = await res.json();
  if (json.status==='ok') window.open(json.file,'_blank');
  else alert(json.msg || 'Failed');
};

document.getElementById('downloadCsvBtn').onclick = () => {
  const qs = new URLSearchParams({
    from: document.getElementById('fromDate').value,
    to: document.getElementById('toDate').value,
    project: document.getElementById('projectSelect').value
  }).toString();
  window.location.href = 'generate_invoice_csv.php?' + qs;
};

document.getElementById('exportTasks').onclick = () => {
  window.location.href = 'export_tasks.php';
};

reloadBtn.onclick = loadSessions;
loadSessions();
loadProjects();
</script>

</body>
</html>
