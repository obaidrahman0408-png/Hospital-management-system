<?php
session_start();

$host = "localhost";
$db   = "hms_mini";
$user = "root";
$pass = "";

define('HOSPITAL_NAME', 'Al-Shifa General Hospital');
define('HOSPITAL_TAGLINE', 'Outpatient Visit Slip & Prescription');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}