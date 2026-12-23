<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username aur password dono likhein.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Galat username ya password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - HMS Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100">
  <div class="container" style="max-width: 420px;">
    <div class="hms-card p-4 p-md-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="avatar-badge">HMS</span>
        <div>
          <h5 class="page-title">Hospital Login</h5>
          <p class="page-subtitle mb-0">Only Staff Portal Login </p>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="row g-3">
        <div class="col-12">
          <label class="form-label small fw-semibold">Username</label>
          <input type="text" name="username" class="form-control" autocomplete="username" required>
        </div>
        <div class="col-12">
          <label class="form-label small fw-semibold">Password</label>
          <input type="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="col-12 pt-1">
          <button type="submit" class="btn btn-hms w-100 py-2">Login</button>
        </div>
      </form>
      <div class="text-center mt-3 pt-3 border-top">
  
  <a href="book.php" class="small fw-semibold text-decoration-none" style="color:var(--primary);">Patient Appointment Slots→</a>
</div>
    </div>
  </div>
</body>
</html>