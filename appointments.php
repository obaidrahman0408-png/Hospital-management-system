<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/navbar.php';

$message = '';
$error = '';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM appointments WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: appointments.php?deleted=1');
        exit;
    }
}
if (isset($_GET['deleted'])) {
    $message = 'Appointment delete ho gayi.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'Pending';
    if ($id > 0 && in_array($status, ['Pending', 'Completed', 'Cancelled'], true)) {
        $stmt = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        $message = 'Status update ho gaya.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'book') {
    $patient_name = trim($_POST['patient_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $age          = (int) ($_POST['age'] ?? 0);
    $gender       = $_POST['gender'] ?? 'Male';
    $issue        = trim($_POST['issue'] ?? '');
    $doctor_id    = (int) ($_POST['doctor_id'] ?? 0);
    $appt_date    = trim($_POST['appt_date'] ?? '');

    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $gender = 'Male';
    }

    if ($patient_name === '' || $doctor_id <= 0 || $appt_date === '') {
        $error = 'Patient ka naam, Doctor aur Date zaroori hain.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($phone !== '') {
                $find = $pdo->prepare('SELECT id FROM patients WHERE LOWER(name) = LOWER(?) AND phone = ? LIMIT 1');
                $find->execute([$patient_name, $phone]);
            } else {
                $find = $pdo->prepare('SELECT id FROM patients WHERE LOWER(name) = LOWER(?) LIMIT 1');
                $find->execute([$patient_name]);
            }
            $existingPatient = $find->fetch(PDO::FETCH_ASSOC);

            if ($existingPatient) {
                $patient_id = (int) $existingPatient['id'];
                if ($issue !== '') {
                    $upd = $pdo->prepare('UPDATE patients SET issue = ? WHERE id = ?');
                    $upd->execute([$issue, $patient_id]);
                }
            } else {
                $insPatient = $pdo->prepare(
                    'INSERT INTO patients (name, age, gender, phone, issue) VALUES (?, ?, ?, ?, ?)'
                );
                $insPatient->execute([$patient_name, $age ?: null, $gender, $phone, $issue]);
                $patient_id = (int) $pdo->lastInsertId();
            }

            $insAppt = $pdo->prepare(
                'INSERT INTO appointments (patient_id, doctor_id, appt_date, status) VALUES (?, ?, ?, ?)'
            );
            $insAppt->execute([$patient_id, $doctor_id, $appt_date, 'Pending']);

            $pdo->commit();
            $message = $existingPatient
                ? 'Existing patient ki appointment book ho gayi.'
                : 'Naya patient save aur appointment book ho gayi.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Save nahi ho saka: ' . $e->getMessage();
        }
    }
}

$filter = $_GET['filter'] ?? 'All';
$allowedFilters = ['All', 'Pending', 'Completed', 'Cancelled'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'All';
}

$search = trim($_GET['search'] ?? '');

$patientSuggestions = $pdo->query('SELECT name, phone FROM patients ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
$doctors            = $pdo->query('SELECT id, name, specialization, timing, fee FROM doctors ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$sql = '
    SELECT a.id, a.appt_date, a.status,
           p.name AS patient_name, p.phone AS patient_phone, p.issue AS patient_issue,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
';
$where = [];
$params = [];

if ($filter !== 'All') {
    $where[] = 'a.status = ?';
    $params[] = $filter;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.phone LIKE ? OR d.name LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Appointments - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="container pb-5">
  <div class="page-header">
    <div>
      <h3 class="page-title">Appointments Queue</h3>
    </div>
    <div class="d-flex gap-1 flex-wrap">
      <?php foreach ($allowedFilters as $f): ?>
        <a href="appointments.php?filter=<?= urlencode($f) ?>&search=<?= urlencode($search) ?>"
           class="btn btn-sm <?= $filter === $f ? 'btn-hms' : 'btn-light border' ?>"
           style="border-radius:999px;"><?= $f ?></a>
      <?php endforeach; ?>
      <a href="export_appointments.php" class="btn btn-sm btn-light border" style="border-radius:999px;">Export CSV</a>
    </div>
  </div>

  <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="hms-card p-4 mb-4">
    <h6 class="fw-bold mb-3">Book Appointment (Old or New Patient)</h6>
    <form method="POST" class="row g-3">
      <input type="hidden" name="action" value="book">

      <div class="col-md-4">
        <label class="form-label small fw-semibold">Patient Name</label>
        <input type="text" name="patient_name" class="form-control" list="patientList" placeholder="Naam likhein (old ya new)..." required>
        <datalist id="patientList">
          <?php foreach ($patientSuggestions as $ps): ?>
            <option value="<?= htmlspecialchars($ps['name']) ?>"><?= htmlspecialchars($ps['phone'] ?? '') ?></option>
          <?php endforeach; ?>
        </datalist>
      </div>

      <div class="col-md-3">
        <label class="form-label small fw-semibold">Phone</label>
        <input type="text" name="phone" class="form-control" placeholder="0300-1234567">
      </div>

      <div class="col-md-2">
        <label class="form-label small fw-semibold">Age</label>
        <input type="number" name="age" class="form-control" placeholder="25">
      </div>

      <div class="col-md-3">
        <label class="form-label small fw-semibold">Gender</label>
        <select name="gender" class="form-select">
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label small fw-semibold">Doctor</label>
        <select name="doctor_id" id="doctorSelect" class="form-select" required>
          <option value="">-- Select Doctor --</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>"
                    data-fee="<?= htmlspecialchars((string)number_format((float)($d['fee'] ?? 0), 0)) ?>"
                    data-timing="<?= htmlspecialchars($d['timing'] ?? '—') ?>">
              <?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['specialization']) ?>) — <?= htmlspecialchars($d['timing'] ?? '—') ?> | PKR <?= number_format((float)($d['fee'] ?? 0), 0) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div id="doctorInfo" class="small text-muted mt-1" style="display:none;"></div>
      </div>

      <div class="col-md-3">
        <label class="form-label small fw-semibold">Date</label>
        <input type="date" name="appt_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="col-md-3">
        <label class="form-label small fw-semibold">Issue / Notes</label>
        <input type="text" name="issue" class="form-control" placeholder="Fever, checkup...">
      </div>

      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-hms w-100">Book Slot</button>
      </div>
    </form>
  </div>

  <div class="hms-card p-4">
    <form method="GET" class="row g-2 mb-3">
      <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
      <div class="col">
        <input type="text" name="search" class="form-control" placeholder="Patient naam, phone, ya doctor search karein..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-dark" style="border-radius:10px;">Search</button>
        <?php if ($search !== '' || $filter !== 'All'): ?>
          <a href="appointments.php" class="btn btn-light border" style="border-radius:10px;">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Date</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$appointments): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Koi appointment record nahi mila.</td></tr>
          <?php else: ?>
            <?php foreach ($appointments as $a): ?>
              <tr>
                <td class="fw-semibold text-nowrap"><?= htmlspecialchars($a['appt_date'] ?? '') ?></td>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($a['patient_name'] ?? 'Unknown') ?></div>
                  <small class="text-muted">
                    <?= htmlspecialchars($a['patient_phone'] ?? '') ?>
                    <?php if (!empty($a['patient_issue'])): ?>
                      <?= !empty($a['patient_phone']) ? ' · ' : '' ?><?= htmlspecialchars($a['patient_issue']) ?>
                    <?php endif; ?>
                  </small>
                </td>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($a['doctor_name'] ?? '—') ?></div>
                  <small class="text-muted"><?= htmlspecialchars($a['specialization'] ?? '') ?></small>
                </td>
                <td>
                  <span class="status-pill status-<?= htmlspecialchars($a['status'] ?? 'Pending') ?>"><?= htmlspecialchars($a['status'] ?? 'Pending') ?></span>
                </td>
                <td class="text-end">
                  <form method="POST" class="d-inline-flex gap-1 align-items-center">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                    <select name="status" class="form-select form-select-sm" style="width:125px;">
                      <?php foreach (['Pending', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($a['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                    <a href="receipt.php?id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-dark">Slip</a>
                    <a href="appointments.php?delete=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Is appointment ko delete karna hai?');">Delete</a>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.getElementById('doctorSelect').addEventListener('change', function () {
  const opt = this.options[this.selectedIndex];
  const info = document.getElementById('doctorInfo');
  if (!this.value) {
    info.style.display = 'none';
    info.textContent = '';
    return;
  }
  info.style.display = 'block';
  info.innerHTML = '<strong>Fee:</strong> PKR ' + opt.dataset.fee + ' &nbsp;|&nbsp; <strong>Timing:</strong> ' + opt.dataset.timing;
});
</script>
</body>
</html>