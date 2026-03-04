<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HomeStatus — Homelab Dashboard</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark border-bottom border-secondary px-3 py-2">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-server text-success fs-4"></i>
    <span class="fw-bold fs-5">HomeStatus</span>
    <span id="hostname-badge" class="badge bg-secondary ms-2">—</span>
  </div>
  <div class="d-flex align-items-center gap-3">
    <span class="text-muted small">Dernière MàJ : <span id="last-update">—</span></span>
    <span id="status-dot" class="badge bg-secondary">⬤ Connexion…</span>
  </div>
</nav>

<div class="container-fluid px-4 py-3">

  <!-- Row 1: Uptime + CPU Load -->
  <div class="row g-3 mb-3">
    <!-- Uptime -->
    <div class="col-12 col-md-4">
      <div class="card h-100 card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-clock-history text-info fs-4"></i>
            <span class="text-muted small text-uppercase fw-semibold">Uptime</span>
          </div>
          <div class="fs-2 fw-bold text-white" id="uptime-human">—</div>
          <div class="text-muted small mt-1" id="uptime-detail">—</div>
        </div>
      </div>
    </div>

    <!-- CPU Temp -->
    <div class="col-12 col-md-4">
      <div class="card h-100 card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-thermometer-half text-warning fs-4"></i>
            <span class="text-muted small text-uppercase fw-semibold">Température CPU</span>
          </div>
          <div class="fs-2 fw-bold" id="cpu-temp">—</div>
          <div class="text-muted small mt-1" id="cpu-model">—</div>
        </div>
      </div>
    </div>

    <!-- CPU Info -->
    <div class="col-12 col-md-4">
      <div class="card h-100 card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-cpu text-success fs-4"></i>
            <span class="text-muted small text-uppercase fw-semibold">Charge système</span>
          </div>
          <div class="row text-center mt-2">
            <div class="col-4">
              <div class="fs-4 fw-bold text-success" id="load-1">—</div>
              <div class="text-muted" style="font-size:0.7rem">1 min</div>
            </div>
            <div class="col-4">
              <div class="fs-4 fw-bold text-warning" id="load-5">—</div>
              <div class="text-muted" style="font-size:0.7rem">5 min</div>
            </div>
            <div class="col-4">
              <div class="fs-4 fw-bold text-info" id="load-15">—</div>
              <div class="text-muted" style="font-size:0.7rem">15 min</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 2: RAM + Swap -->
  <div class="row g-3 mb-3">
    <!-- RAM Gauge -->
    <div class="col-12 col-md-6">
      <div class="card h-100 card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-memory text-primary fs-4"></i>
              <span class="text-muted small text-uppercase fw-semibold">RAM</span>
            </div>
            <span class="badge bg-primary" id="ram-badge">—</span>
          </div>
          <div class="progress mb-2" style="height: 20px; border-radius: 6px;">
            <div id="ram-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                 role="progressbar" style="width: 0%"></div>
          </div>
          <div class="d-flex justify-content-between text-muted small">
            <span>Utilisée : <strong id="ram-used" class="text-white">—</strong></span>
            <span>Totale : <strong id="ram-total" class="text-white">—</strong></span>
            <span>Libre : <strong id="ram-avail" class="text-white">—</strong></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Swap -->
    <div class="col-12 col-md-6">
      <div class="card h-100 card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-hdd-rack text-secondary fs-4"></i>
              <span class="text-muted small text-uppercase fw-semibold">Swap</span>
            </div>
            <span class="badge bg-secondary" id="swap-badge">—</span>
          </div>
          <div class="progress mb-2" style="height: 20px; border-radius: 6px;">
            <div id="swap-bar" class="progress-bar progress-bar-striped bg-secondary"
                 role="progressbar" style="width: 0%"></div>
          </div>
          <div class="d-flex justify-content-between text-muted small">
            <span>Utilisé : <strong id="swap-used" class="text-white">—</strong></span>
            <span>Total : <strong id="swap-total" class="text-white">—</strong></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 3: Disques -->
  <div class="row g-3 mb-3">
    <div class="col-12">
      <div class="card card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-hdd text-warning fs-4"></i>
            <span class="text-muted small text-uppercase fw-semibold">Stockage</span>
          </div>
          <div id="disks-container" class="row g-3">
            <div class="text-muted">Chargement…</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Row 4: Graphiques temps réel -->
  <div class="row g-3 mb-3">
    <!-- CPU Load Chart -->
    <div class="col-12 col-md-6">
      <div class="card card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-graph-up text-success fs-5"></i>
            <span class="text-muted small text-uppercase fw-semibold">Charge CPU — Historique (1 min)</span>
          </div>
          <canvas id="chart-load" height="120"></canvas>
        </div>
      </div>
    </div>

    <!-- RAM Chart -->
    <div class="col-12 col-md-6">
      <div class="card card-stat">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-graph-up-arrow text-primary fs-5"></i>
            <span class="text-muted small text-uppercase fw-semibold">RAM — Historique (%)</span>
          </div>
          <canvas id="chart-ram" height="120"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="text-center text-muted small py-2">
    HomeStatus — Auto-refresh toutes les 5 secondes &nbsp;|&nbsp; 
    <span id="refresh-countdown">5</span>s avant prochain refresh
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
