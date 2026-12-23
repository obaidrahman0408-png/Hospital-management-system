<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/navbar.php';

$message = '';
$error = '';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM patients WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: patients.php?deleted=1');
        exit;
    }
}
if (isset($_GET['deleted'])) {
    $message = 'Patient record delete ho gaya.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int) ($_POST['id'] ?? 0);
    $name   = trim($_POST['name'] ?? '');
    $age    = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? 'Male';
    $phone  = trim($_POST['phone'] ?? '');
    $issue  = trim($_POST['issue'] ?? '');

    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $gender = 'Male';
    }

    if ($name === '') {
        $error = 'Patient ka naam zaroori hai.';
    } elseif ($id > 0) {
        $stmt = $pdo->prepare('UPDATE patients SET name = ?, age = ?, gender = ?, phone = ?, issue = ? WHERE id = ?');
        $stmt->execute([$name, $age ?: null, $gender, $phone, $issue, $id]);
        $message = 'Patient record update ho gaya.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO patients (name, age, gender, phone, issue) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $age ?: null, $gender, $phone, $issue]);
        $message = 'Patient add ho gaya.';
    }
}

$editPatient = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editPatient = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM patients WHERE name LIKE ? OR phone LIKE ? ORDER BY id DESC');
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $patients = $pdo->query('SELECT * FROM patients ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Patients - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="container pb-5">
  <div class="page-header">
    <div>
      <h3 class="page-title">Patients Records</h3>
      <p class="page-subtitle">Registration, search, medical notes aur updates ek jagah.</p>
    </div>
    <span class="spec-pill">Showing: <?= count($patients) ?></span>
  </div>

  <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="hms-card p-4">
        <h6 class="fw-bold mb-3"><?= $editPatient ? 'Edit Patient' : 'Register Patient' ?></h6>
        <form method="POST" class="row g-3">
          <input type="hidden" name="id" value="<?= (int)($editPatient['id'] ?? 0) ?>">
          <div class="col-12">
            <label class="form-label small fw-semibold">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editPatient['name'] ?? '') ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Age</label>
            <input type="number" name="age" class="form-control" value="<?= htmlspecialchars((string)($editPatient['age'] ?? '')) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Gender</label>
            <select name="gender" class="form-select">
              <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                <option value="<?= $g ?>" <?= (($editPatient['gender'] ?? 'Male') === $g) ? 'selected' : '' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($editPatient['phone'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Chief Complaint / Notes</label>
            <textarea name="issue" rows="2" class="form-control"><?= htmlspecialchars($editPatient['issue'] ?? '') ?></textarea>
          </div>
          <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-hms w-100"><?= $editPatient ? 'Update Record' : 'Save Patient' ?></button>
            <?php if ($editPatient): ?><a href="patients.php" class="btn btn-light border">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="hms-card p-4">
        <form method="GET" class="row g-2 mb-3">
          <div class="col">
            <input type="text" name="search" class="form-control" placeholder="Search by patient name or phone..." value="<?= htmlspecialchars($search) ?>">
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-dark" style="border-radius:10px;">Search</button>
            <?php if ($search !== ''): ?><a href="patients.php" class="btn btn-light border" style="border-radius:10px;">Reset</a><?php endif; ?>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Age / Gender</th>
                <th>Phone</th>
                <th>Issue</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$patients): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Koi patient record nahi mila.</td></tr>
              <?php else: ?>
                <?php foreach ($patients as $p): ?>
                  <?php $initials = strtoupper(substr($p['name'], 0, 2)); ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <span class="avatar-badge"><?= htmlspecialchars($initials) ?></span>
                        <span class="fw-semibold"><?= htmlspecialchars($p['name']) ?></span>
                      </div>
                    </td>
                    <td><?= htmlspecialchars((string)($p['age'] ?? '—')) ?> yrs · <span class="text-muted"><?= htmlspecialchars($p['gender'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($p['phone'] ?? '—') ?></td>
                    <td><small class="text-muted"><?= htmlspecialchars($p['issue'] ?? '—') ?></small></td>
                    <td class="text-end text-nowrap">
                      <a href="patients.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                      <a href="patients.php?delete=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Is patient ko delete karna hai?');">Delete</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>