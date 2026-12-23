<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=appointments_' . date('Y-m-d') . '.csv');

$out = fopen('php://output', 'w');

// CSV header row
fputcsv($out, ['ID', 'Date', 'Status', 'Patient', 'Phone', 'Issue', 'Doctor', 'Specialization']);

$sql = '
    SELECT a.id, a.appt_date, a.status,
           p.name AS patient_name, p.phone, p.issue,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    LEFT JOIN doctors d ON a.doctor_id = d.id
    ORDER BY a.id DESC
';

$stmt = $pdo->query($sql);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $row['id'],
        $row['appt_date'],
        $row['status'],
        $row['patient_name'],
        $row['phone'],
        $row['issue'],
        $row['doctor_name'],
        $row['specialization'],
    ]);
}

fclose($out);
exit;