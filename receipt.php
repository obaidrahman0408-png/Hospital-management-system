<?php
require_once __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid appointment ID.');
}

$stmt = $pdo->prepare('
    SELECT a.id, a.appt_date, a.status,
           p.name AS patient_name, p.age AS patient_age, p.gender AS patient_gender,
           p.phone AS patient_phone, p.issue AS patient_issue,
           d.name AS doctor_name, d.specialization, d.phone AS doctor_phone,
           d.timing AS doctor_timing, d.fee AS doctor_fee
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
    WHERE a.id = ?
    LIMIT 1
');
$stmt->execute([$id]);
$appt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appt) {
    http_response_code(404);
    exit('Appointment record nahi mila.');
}

$fee = (float) ($appt['doctor_fee'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt #<?= (int)$appt['id'] ?> - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    .receipt-box { max-width: 620px; margin: 36px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 28px; }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
      .receipt-box { border: none; margin: 0; padding: 0; max-width: 100%; }
    }
  </style>
</head>
<body class="bg-light">
<div class="receipt-box">
  <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
    <div>
      <h4 class="mb-0 fw-bold">HMS Mini — Visit Receipt</h4>
      <small class="text-muted">Slip / Token #<?= (int)$appt['id'] ?></small>
    </div>
    <span class="badge text-bg-secondary"><?= htmlspecialchars($appt['status'] ?? 'Pending') ?></span>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-sm-6">
      <div class="small text-muted">Patient Details</div>
      <div class="fw-semibold"><?= htmlspecialchars($appt['patient_name'] ?? 'Unknown') ?></div>
      <div class="small">Phone: <?= htmlspecialchars($appt['patient_phone'] ?? '—') ?></div>
      <div class="small">Age / Gender: <?= htmlspecialchars((string)($appt['patient_age'] ?? '—')) ?> / <?= htmlspecialchars($appt['patient_gender'] ?? '—') ?></div>
      <?php if (!empty($appt['patient_issue'])): ?>
        <div class="small">Issue: <?= htmlspecialchars($appt['patient_issue']) ?></div>
      <?php endif; ?>
    </div>
    <div class="col-sm-6">
      <div class="small text-muted">Doctor &amp; Schedule</div>
      <div class="fw-semibold"><?= htmlspecialchars($appt['doctor_name'] ?? '—') ?></div>
      <div class="small"><?= htmlspecialchars($appt['specialization'] ?? '') ?></div>
      <div class="small">Timing: <?= htmlspecialchars($appt['doctor_timing'] ?? '—') ?></div>
      <div class="small">Appt Date: <?= htmlspecialchars($appt['appt_date'] ?? '') ?></div>
    </div>
  </div>

  <table class="table table-bordered mb-4">
    <thead class="table-light">
      <tr>
        <th>Description</th>
        <th class="text-end">Amount</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Consultation Fee (<?= htmlspecialchars($appt['doctor_name'] ?? 'Doctor') ?>)</td>
        <td class="text-end fw-semibold">PKR <?= number_format($fee, 2) ?></td>
      </tr>
    </tbody>
    <tfoot>
      <tr>
        <th class="text-end">Total Payable</th>
        <th class="text-end">PKR <?= number_format($fee, 2) ?></th>
      </tr>
    </tfoot>
  </table>

  <div class="d-flex justify-content-between no-print">
    <a href="appointments.php" class="btn btn-light border">Back to Queue</a>
    <button type="button" onclick="window.print();" class="btn btn-dark">Print Receipt</button>
  </div>
</div>
</body>
</html>