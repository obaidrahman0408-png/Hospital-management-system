<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/navbar.php';

$message = '';
$error = '';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM doctors WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: doctors.php?deleted=1');
        exit;
    }
}
if (isset($_GET['deleted'])) {
    $message = 'Doctor record delete ho gaya.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = (int) ($_POST['id'] ?? 0);
    $name           = trim($_POST['name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $timing         = trim($_POST['timing'] ?? '09:00 AM - 02:00 PM');
    $fee            = (float) ($_POST['fee'] ?? 0);
    if ($fee < 0) {
        $fee = 0;
    }

    if ($name === '' || $specialization === '') {
        $error = 'Doctor ka naam aur specialization zaroori hai.';
    } elseif ($id > 0) {
        $stmt = $pdo->prepare('UPDATE doctors SET name = ?, specialization = ?, phone = ?, timing = ?, fee = ? WHERE id = ?');
        $stmt->execute([$name, $specialization, $phone, $timing, $fee, $id]);
        $message = 'Doctor record update ho gaya.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO doctors (name, specialization, phone, timing, fee) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $specialization, $phone, $timing, $fee]);
        $message = 'Doctor add ho gaya.';
    }
}

$editDoctor = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editDoctor = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$doctors = $pdo->query('SELECT id, name, specialization, phone, timing, fee FROM doctors ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Doctors - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="container pb-5">
  <div class="page-header">
    <div>
      <h3 class="page-title">Doctors Directory</h3>
      <p class="page-subtitle">Specialists, contact numbers aur duty records manage karein.</p>
    </div>
    <span class="spec-pill">Total: <?= count($doctors) ?></span>
  </div>

  <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="hms-card p-4 mb-4">
    <h6 class="fw-bold mb-3"><?= $editDoctor ? 'Edit Doctor' : 'Add New Doctor' ?></h6>
    <form method="POST" class="row g-3">
      <input type="hidden" name="id" value="<?= (int)($editDoctor['id'] ?? 0) ?>">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Full Name</label>
        <input type="text" name="name" class="form-control" placeholder="Dr. Ayesha Khan" value="<?= htmlspecialchars($editDoctor['name'] ?? '') ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Specialization</label>
        <input type="text" name="specialization" class="form-control" placeholder="Cardiology" value="<?= htmlspecialchars($editDoctor['specialization'] ?? '') ?>" required>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Phone</label>
        <input type="text" name="phone" class="form-control" placeholder="0300-1234567" value="<?= htmlspecialchars($editDoctor['phone'] ?? '') ?>">
      </div>
      <div class="col-md-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-hms w-100"><?= $editDoctor ? 'Update' : 'Save' ?></button>
        <?php if ($editDoctor): ?><a href="doctors.php" class="btn btn-light border">Cancel</a><?php endif; ?>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Timing</label>
        <input type="text" name="timing" class="form-control" placeholder="05:00 PM - 09:00 PM" value="<?= htmlspecialchars($editDoctor['timing'] ?? '') ?>" required>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Fee (PKR)</label>
        <input type="number" step="0.01" min="0" name="fee" class="form-control" placeholder="1500" value="<?= htmlspecialchars((string)($editDoctor['fee'] ?? '')) ?>" required>
      </div>
    </form>
  </div>

  <div class="hms-card p-4">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Doctor</th>
            <th>Specialization</th>
            <th>Phone</th>
            <th>Timing</th>
            <th>Fee</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$doctors): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Abhi koi doctor add nahi hai.</td></tr>
          <?php else: ?>
            <?php foreach ($doctors as $i => $doc): ?>
              <?php $initials = strtoupper(substr(preg_replace('/^Dr\.?\s*/i', '', $doc['name']), 0, 2)); ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="avatar-badge"><?= htmlspecialchars($initials) ?></span>
                    <span class="fw-semibold"><?= htmlspecialchars($doc['name']) ?></span>
                  </div>
                </td>
                <td><span class="spec-pill"><?= htmlspecialchars($doc['specialization']) ?></span></td>
                <td><?= htmlspecialchars($doc['phone'] ?? '—') ?></td>
                <td class="small text-nowrap"><?= htmlspecialchars($doc['timing'] ?? '—') ?></td>
                <td class="fw-semibold text-nowrap">PKR <?= number_format((float)($doc['fee'] ?? 0), 2) ?></td>
                <td class="text-end text-nowrap">
                  <a href="doctors.php?edit=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                  <a href="doctors.php?delete=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Is doctor ko delete karna hai?');">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>