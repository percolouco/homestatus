'use strict';

const API_URL      = 'api.php';
const REFRESH_SEC  = 5;
const HISTORY_LEN  = 30; // 30 points = 2.5 minutes d'historique

// Chart history
const loadHistory = { labels: [], data1: [], data5: [], data15: [] };
const ramHistory  = { labels: [], data: [] };

let chartLoad = null;
let chartRam  = null;
let countdown = REFRESH_SEC;

// ─── Helpers ───────────────────────────────────────────────────────────────

function mb2human(mb) {
  if (mb >= 1024) return (mb / 1024).toFixed(1) + ' GB';
  return mb.toFixed(0) + ' MB';
}

function pushHistory(hist, label, ...values) {
  hist.labels.push(label);
  if (values.length === 1) {
    hist.data.push(values[0]);
    if (hist.data.length > HISTORY_LEN) hist.data.shift();
  } else {
    hist.data1.push(values[0]);
    hist.data5.push(values[1]);
    hist.data15.push(values[2]);
    if (hist.data1.length > HISTORY_LEN) { hist.data1.shift(); hist.data5.shift(); hist.data15.shift(); }
  }
  if (hist.labels.length > HISTORY_LEN) hist.labels.shift();
}

function setEl(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value;
}

function chartDefaults() {
  return {
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 300 },
    plugins: { legend: { labels: { color: '#8b949e', font: { size: 11 } } }, tooltip: { mode: 'index', intersect: false } },
    scales: {
      x: { ticks: { color: '#8b949e', maxTicksLimit: 8, font: { size: 10 } }, grid: { color: '#21262d' } },
      y: { ticks: { color: '#8b949e', font: { size: 10 } }, grid: { color: '#21262d' }, beginAtZero: true }
    }
  };
}

// ─── Charts Init ───────────────────────────────────────────────────────────

function initCharts() {
  const ctxLoad = document.getElementById('chart-load').getContext('2d');
  chartLoad = new Chart(ctxLoad, {
    type: 'line',
    data: {
      labels: loadHistory.labels,
      datasets: [
        { label: '1 min',  data: loadHistory.data1,  borderColor: '#3fb950', backgroundColor: 'rgba(63,185,80,0.08)',  tension: 0.3, fill: true, pointRadius: 2, borderWidth: 2 },
        { label: '5 min',  data: loadHistory.data5,  borderColor: '#d29922', backgroundColor: 'rgba(210,153,34,0.08)', tension: 0.3, fill: false, pointRadius: 2, borderWidth: 1.5 },
        { label: '15 min', data: loadHistory.data15, borderColor: '#58a6ff', backgroundColor: 'rgba(88,166,255,0.08)', tension: 0.3, fill: false, pointRadius: 2, borderWidth: 1.5 },
      ]
    },
    options: chartDefaults()
  });

  const ctxRam = document.getElementById('chart-ram').getContext('2d');
  chartRam = new Chart(ctxRam, {
    type: 'line',
    data: {
      labels: ramHistory.labels,
      datasets: [
        { label: 'RAM %', data: ramHistory.data, borderColor: '#1f6feb', backgroundColor: 'rgba(31,111,235,0.12)', tension: 0.3, fill: true, pointRadius: 2, borderWidth: 2 }
      ]
    },
    options: { ...chartDefaults(), scales: { ...chartDefaults().scales, y: { ...chartDefaults().scales.y, max: 100, ticks: { callback: v => v + '%', color: '#8b949e', font: { size: 10 } }, grid: { color: '#21262d' } } } }
  });
}

// ─── Render Disks ──────────────────────────────────────────────────────────

function renderDisks(disks) {
  const container = document.getElementById('disks-container');
  if (!disks || disks.length === 0) {
    container.innerHTML = '<div class="text-muted">Aucune partition détectée.</div>';
    return;
  }
  container.innerHTML = disks.map(d => {
    const cls = d.percent >= 90 ? 'disk-crit' : d.percent >= 75 ? 'disk-warn' : 'disk-ok';
    const badgeCls = d.percent >= 90 ? 'bg-danger' : d.percent >= 75 ? 'bg-warning text-dark' : 'bg-primary';
    return `
      <div class="col-12 col-md-6 col-lg-4">
        <div class="p-3 rounded" style="background:#0d1117; border:1px solid #30363d;">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <div>
              <i class="bi bi-hdd-fill text-warning me-1"></i>
              <strong class="text-white">${d.mount}</strong>
            </div>
            <span class="badge ${badgeCls}">${d.percent}%</span>
          </div>
          <div class="progress mb-1 ${cls}" style="height:12px; border-radius:4px;">
            <div class="progress-bar" role="progressbar" style="width:${d.percent}%"></div>
          </div>
          <div class="d-flex justify-content-between text-muted" style="font-size:0.72rem;">
            <span>${d.used_gb} GB utilisés</span>
            <span>${d.size_gb} GB total</span>
            <span>${d.avail_gb} GB libres</span>
          </div>
        </div>
      </div>`;
  }).join('');
}

// ─── Update UI from data ────────────────────────────────────────────────────

function updateUI(data) {
  // Status
  const dot = document.getElementById('status-dot');
  dot.textContent = '⬤ En ligne';
  dot.className = 'badge status-ok';

  // Hostname
  setEl('hostname-badge', data.hostname || '—');
  setEl('last-update', data.timestamp || '—');

  // Uptime
  setEl('uptime-human', data.uptime.human);
  setEl('uptime-detail', `${data.uptime.days}j ${data.uptime.hours}h ${data.uptime.minutes}m`);

  // CPU Temp
  const tempEl = document.getElementById('cpu-temp');
  if (data.cpu_temp !== null && data.cpu_temp !== undefined) {
    const t = data.cpu_temp;
    tempEl.textContent = t + ' °C';
    tempEl.className = 'fs-2 fw-bold ' + (t >= 80 ? 'temp-hot' : t >= 65 ? 'temp-warm' : 'temp-ok');
  } else {
    tempEl.textContent = 'N/A';
    tempEl.className = 'fs-2 fw-bold text-muted';
  }
  setEl('cpu-model', data.cpu.model ? `${data.cpu.model} (${data.cpu.cores} cœurs)` : `${data.cpu.cores} cœurs`);

  // Load
  setEl('load-1', data.load['1min'].toFixed(2));
  setEl('load-5', data.load['5min'].toFixed(2));
  setEl('load-15', data.load['15min'].toFixed(2));

  // Color load-1 based on value vs cores
  const cores = data.cpu.cores || 1;
  const l1 = data.load['1min'];
  const loadEl = document.getElementById('load-1');
  loadEl.className = 'fs-4 fw-bold ' + (l1 >= cores ? 'text-danger' : l1 >= cores * 0.75 ? 'text-warning' : 'text-success');

  // RAM
  const ram = data.memory;
  const ramPct = ram.percent;
  document.getElementById('ram-bar').style.width = ramPct + '%';
  document.getElementById('ram-badge').textContent = ramPct + '%';
  const ramBarEl = document.getElementById('ram-bar');
  ramBarEl.className = 'progress-bar progress-bar-striped progress-bar-animated ' +
    (ramPct >= 90 ? 'bg-danger' : ramPct >= 70 ? 'bg-warning' : 'bg-primary');
  setEl('ram-used',  mb2human(ram.used_mb));
  setEl('ram-total', mb2human(ram.total_mb));
  setEl('ram-avail', mb2human(ram.available_mb));

  // Swap
  const swapPct = ram.swap_percent || 0;
  document.getElementById('swap-bar').style.width = swapPct + '%';
  document.getElementById('swap-badge').textContent = swapPct + '%';
  setEl('swap-used',  mb2human(ram.swap_used_mb || 0));
  setEl('swap-total', mb2human(ram.swap_total_mb || 0));

  // Disks
  renderDisks(data.disks);

  // Charts history
  const timeLabel = data.timestamp.substring(11, 19); // HH:MM:SS
  pushHistory(loadHistory, timeLabel, data.load['1min'], data.load['5min'], data.load['15min']);
  pushHistory(ramHistory,  timeLabel, ramPct);

  if (chartLoad) chartLoad.update();
  if (chartRam)  chartRam.update();
}

// ─── Fetch API ─────────────────────────────────────────────────────────────

async function fetchStats() {
  try {
    const res = await fetch(API_URL + '?t=' + Date.now());
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    updateUI(data);
  } catch (err) {
    const dot = document.getElementById('status-dot');
    dot.textContent = '⬤ Erreur';
    dot.className = 'badge status-err';
    console.error('HomeStatus fetch error:', err);
  }
}

// ─── Countdown ─────────────────────────────────────────────────────────────

function startCountdown() {
  countdown = REFRESH_SEC;
  setEl('refresh-countdown', countdown);
  const timer = setInterval(() => {
    countdown--;
    setEl('refresh-countdown', countdown);
    if (countdown <= 0) {
      clearInterval(timer);
      fetchStats().then(startCountdown);
    }
  }, 1000);
}

// ─── Boot ──────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
  initCharts();
  fetchStats().then(startCountdown);
});
