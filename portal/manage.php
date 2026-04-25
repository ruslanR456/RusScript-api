<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        // toggle revoked
        $stmt = $pdo->prepare('UPDATE api_keys SET revoked = 1 - revoked WHERE id = ?');
        $stmt->execute([$id]);
    }
}
header('Location: dashboard.php');
exit;
