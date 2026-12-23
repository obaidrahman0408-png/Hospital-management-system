<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/navbar.php';

$patientsCount  = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
$doctorsCount   = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();
$todayAppts     = (int) $pdo->query('SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE()')->fetchColumn();
$totalAppts     = (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
$pendingAppts   = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn();
$completedAppts = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn();
$cancelledAppts = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Cancelled'")->fetchColumn();

$completionRate = $totalAppts > 0 ? round(($completedAppts / $totalAppts) * 100) : 0;

$todaySql = '
    SELECT a.id, a.status,
           p.name AS patient_name, p.phone AS patient_phone,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
    WHERE a.appt_date = CURDATE()
    ORDER BY a.id DESC
    LIMIT 5
';
$todayQueue = $pdo->query($todaySql)->fetchAll(PDO::FETCH_ASSOC);

$recentSql = '
    SELECT a.id, a.appt_date, a.status,
           p.name AS patient_name, p.phone AS patient_phone,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
    ORDER BY a.id DESC
    LIMIT 6
';
$recentAppointments = $pdo->query($recentSql)->fetchAll(PDO::FETCH_ASSOC);

$doctorLoadSql = '
    SELECT d.name, d.specialization, COUNT(a.id) AS total_appts
    FROM doctors d
    LEFT JOIN appointments a ON d.id = a.doctor_id
    GROUP BY d.id, d.name, d.specialization
    ORDER BY total_appts DESC, d.name ASC
    LIMIT 4
';
$doctorLoads = $pdo->query($doctorLoadSql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - Hospital Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="container pb-5">

  <!-- Executive Hero Banner -->
  <div class="hero-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
        <span class="badge rounded-pill bg-white text-dark fw-semibold">Live Clinic Overview</span>
        <span class="small opacity-75"><?= date('l, d M Y') ?></span>
      </div>
      <h3 class="fw-bold mb-1">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?></h3>
      <p class="page-subtitle mb-0">Patients, doctors and pateints appointments today</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="patients.php" class="btn btn-light fw-semibold" style="border-radius:10px;">+ Patient</a>
      <a href="doctors.php" class="btn btn-outline-light" style="border-radius:10px;">+ Doctor</a>
      <a href="appointments.php" class="btn btn-hms border border-light border-opacity-25">Book Appointment</a>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
      <div class="hms-card kpi-card p-4">
        <div class="kpi-bar kpi-teal"></div>
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="text-muted small fw-semibold">Total Patients</div>
            <h2 class="fw-bold mt-1 mb-0"><?= $patientsCount ?></h2>
          </div>
          <span class="kpi-icon" style="background:#ccfbf1;color:#0f766e;">PT</span>
        </div>
        <div class="mt-3">
          <a href="patients.php" class="small text-decoration-none fw-semibold" style="color:var(--primary);">Manage records →</a>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-lg-3">
      <div class="hms-card kpi-card p-4">
        <div class="kpi-bar kpi-blue"></div>
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="text-muted small fw-semibold">Active Doctors</div>
            <h2 class="fw-bold mt-1 mb-0"><?= $doctorsCount ?></h2>
          </div>
          <span class="kpi-icon" style="background:#e0f2fe;color:#0284c7;">DR</span>
        </div>
        <div class="mt-3">
          <a href="doctors.php" class="small text-decoration-none fw-semibold" style="color:#0284c7;">View directory →</a>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-lg-3">
      <div class="hms-card kpi-card p-4">
        <div class="kpi-bar kpi-amber"></div>
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="text-muted small fw-semibold">Today's Appointments</div>
            <h2 class="fw-bold mt-1 mb-0"><?= $todayAppts ?></h2>
          </div>
          <span class="kpi-icon" style="background:#fef3c7;color:#b45309;">TD</span>
        </div>
        <div class="mt-3 d-flex align-items-center justify-content-between">
          <span class="status-pill status-Pending"><?= $pendingAppts ?> Pending</span>
          <a href="appointments.php" class="small text-decoration-none text-muted">Queue →</a>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-lg-3">
      <div class="hms-card kpi-card p-4">
        <div class="kpi-bar kpi-green"></div>
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="text-muted small fw-semibold">Completion Rate</div>
            <h2 class="fw-bold mt-1 mb-0"><?= $completionRate ?>%</h2>
          </div>
          <span class="kpi-icon" style="background:#dcfce7;color:#15803d;">OK</span>
        </div>
        <div class="progress mt-3" style="height:6px;border-radius:999px;">
          <div class="progress-bar bg-success" style="width:<?= $completionRate ?>%;"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Analytics + Today's Schedule -->
  <div class="row g-4 mb-4">
    <div class="col-lg-4">
      <div class="hms-card p-4 h-100">
        <h6 class="fw-bold mb-1">Status Distribution</h6>
        <p class="text-muted small mb-3">Pending, Completed aur Cancelled visits</p>
        <div style="height:215px;">
          <canvas id="statusChart"></canvas>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="hms-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h6 class="fw-bold mb-0">Today's Queue</h6>
            <small class="text-muted"> scheduled visits</small>
          </div>
          <span class="spec-pill"><?= count($todayQueue) ?></span>
        </div>
        <?php if (!$todayQueue): ?>
          <div class="text-center text-muted small py-5">Aaj ki koi appointment book nahi hai.</div>
        <?php else: ?>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($todayQueue as $q): ?>
              <div class="queue-item">
                <div>
                  <div class="fw-semibold small"><?= htmlspecialchars($q['patient_name'] ?? 'Unknown') ?></div>
                  <div class="text-muted" style="font-size:0.78rem;"><?= htmlspecialchars($q['doctor_name'] ?? '—') ?></div>
                </div>
                <span class="status-pill status-<?= htmlspecialchars($q['status'] ?? 'Pending') ?>"><?= htmlspecialchars($q['status'] ?? 'Pending') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="hms-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h6 class="fw-bold mb-0">Doctor Workload</h6>
            <small class="text-muted">Appointments share</small>
          </div>
          <a href="doctors.php" class="small text-decoration-none fw-semibold" style="color:var(--primary);">All →</a>
        </div>
        <?php if (!$doctorLoads): ?>
          <div class="text-center text-muted small py-5">Abhi koi doctor add nahi hai.</div>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($doctorLoads as $doc): ?>
              <?php $pct = $totalAppts > 0 ? round(((int)$doc['total_appts'] / $totalAppts) * 100) : 0; ?>
              <div>
                <div class="d-flex justify-content-between small mb-1">
                  <span class="fw-semibold text-truncate pe-2"><?= htmlspecialchars($doc['name']) ?></span>
                  <span class="text-muted text-nowrap"><?= (int)$doc['total_appts'] ?></span>
                </div>
                <div class="progress" style="height:7px;border-radius:999px;">
                  <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--primary);"></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Appointments -->
  <div class="hms-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h6 class="fw-bold mb-0">Recent Appointments</h6>
        <small class="text-muted">Latest bookings aur slip print option</small>
      </div>
      <form action="appointments.php" method="GET" class="d-flex gap-2">
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Quick search..." style="width:190px;">
        <button type="submit" class="btn btn-sm btn-dark" style="border-radius:8px;">Find</button>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Date</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Status</th>
            <th class="text-end">Slip</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$recentAppointments): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Abhi koi appointment record nahi hai.</td></tr>
          <?php else: ?>
            <?php foreach ($recentAppointments as $row): ?>
              <tr>
                <td class="fw-semibold text-nowrap"><?= htmlspecialchars($row['appt_date'] ?? '') ?></td>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($row['patient_name'] ?? 'Unknown') ?></div>
                  <small class="text-muted"><?= htmlspecialchars($row['patient_phone'] ?? '') ?></small>
                </td>
                <td>
                  <?= htmlspecialchars($row['doctor_name'] ?? '—') ?>
                  <small class="text-muted">· <?= htmlspecialchars($row['specialization'] ?? '') ?></small>
                </td>
                <td><span class="status-pill status-<?= htmlspecialchars($row['status'] ?? 'Pending') ?>"><?= htmlspecialchars($row['status'] ?? 'Pending') ?></span></td>
                <td class="text-end">
                  <a href="receipt.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-dark">Slip</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('statusChart');
if (ctx) {
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Pending', 'Completed', 'Cancelled'],
      datasets: [{
        data: [<?= $pendingAppts ?>, <?= $completedAppts ?>, <?= $cancelledAppts ?>],
        backgroundColor: ['#f59e0b', '#16a34a', '#ef4444'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '66%',
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });
}
</script>
</body>
</html>