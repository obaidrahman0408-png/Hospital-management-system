<?php
require_once __DIR__ . '/config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    if ($patient_name === '' || $phone === '' || $doctor_id <= 0 || $appt_date === '') {
        $error = 'Naam, Phone, Doctor aur Date zaroori hain.';
    } else {
        try {
            $pdo->beginTransaction();

            // Check karein ke patient pehle se hai ya naya
            $find = $pdo->prepare('SELECT id FROM patients WHERE LOWER(name) = LOWER(?) AND phone = ? LIMIT 1');
            $find->execute([$patient_name, $phone]);
            $existing = $find->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $patient_id = (int) $existing['id'];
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
            $appt_id = (int) $pdo->lastInsertId();

            $pdo->commit();
            $message = 'Aapki appointment request receive ho gayi hai! Token / Slip #: ' . $appt_id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Booking save nahi ho saki. Dobara koshish karein.';
        }
    }
}

$doctors = $pdo->query('SELECT id, name, specialization, timing, fee FROM doctors ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Book Appointment - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body class="py-5">
<div class="container" style="max-width: 680px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2">
      <span class="avatar-badge">HMS</span>
      <div>
        <h5 class="page-title mb-0">Online Appointment Booking</h5>
      </div>
    </div>
    <a href="login.php" class="btn btn-light border btn-sm" style="border-radius:10px;">Staff Login</a>
  </div>

  <div class="hms-card p-4 p-md-5">
    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="row g-3">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Full Name</label>
        <input type="text" name="patient_name" class="form-control" placeholder="Name"required>
      </div>

      <div class="col-md-6">
        <label class="form-label small fw-semibold">Phone Number</label>
        <input type="text" name="phone" class="form-control" placeholder="0300-1234567" required>
      </div>

      <div class="col-md-4">
        <label class="form-label small fw-semibold">Age</label>
        <input type="number" name="age" class="form-control" placeholder="25">
      </div>

      <div class="col-md-4">
        <label class="form-label small fw-semibold">Gender</label>
        <select name="gender" class="form-select">
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label small fw-semibold">Preferred Date</label>
        <input type="date" name="appt_date" class="form-control" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
      </div>

      <div class="col-12">
        <label class="form-label small fw-semibold">Select Doctor</label>
        <select name="doctor_id" id="doctorSelect" class="form-select" required>
          <option value="">-- Choose Doctor --</option>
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

      <div class="col-12">
        <label class="form-label small fw-semibold">Problem / Reason for Visit</label>
        <input type="text" name="issue" class="form-control" placeholder="Fever, checkup, follow-up...">
      </div>

      <div class="col-12 pt-1">
        <button type="submit" class="btn btn-hms w-100 py-2">Book Appointment</button>
      </div>
    </form>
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