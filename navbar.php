<?php
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<nav class="navbar navbar-expand-lg navbar-dark hms-nav mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="dashboard.php">
      <span class="avatar-badge" style="width:30px;height:30px;font-size:0.75rem;">HMS</span>
      <span>HMS Mini</span>
    </a>
    <div class="navbar-nav me-auto gap-1">
      <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active fw-semibold' : '' ?>" href="dashboard.php">Dashboard</a>
      <a class="nav-link <?= $currentPage === 'doctors.php' ? 'active fw-semibold' : '' ?>" href="doctors.php">Doctors</a>
      <a class="nav-link <?= $currentPage === 'patients.php' ? 'active fw-semibold' : '' ?>" href="patients.php">Patients</a>
      <a class="nav-link <?= $currentPage === 'appointments.php' ? 'active fw-semibold' : '' ?>" href="appointments.php">Appointments</a>
    </div>
    <span class="navbar-text text-light small me-3">
      <?= htmlspecialchars($_SESSION['username']) ?>
    </span>
    <a class="btn btn-outline-light btn-sm" style="border-radius:8px;" href="logout.php">Logout</a>
  </div>
</nav>