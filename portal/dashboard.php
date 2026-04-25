<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query('SELECT a.id, u.email, a.api_key, a.revoked, a.rate_limit_per_day, a.created_at FROM api_keys a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC');
$keys = $stmt->fetchAll();
?><!doctype html>
<html><head><meta charset="utf-8"><title>Portal Dashboard</title></head><body>
<h2>API Keys</h2>
<table border="1" cellpadding="6"><tr><th>ID</th><th>Email</th><th>Key</th><th>Revoked</th><th>Rate/day</th><th>Created</th><th>Action</th></tr>
<?php foreach($keys as $k): ?>
<tr>
<td><?=htmlspecialchars($k['id'])?></td>
<td><?=htmlspecialchars($k['email'])?></td>
<td style="max-width:300px;word-break:break-all"><?=htmlspecialchars($k['api_key'])?></td>
<td><?= $k['revoked'] ? 'yes' : 'no' ?></td>
<td><?=htmlspecialchars($k['rate_limit_per_day'])?></td>
<td><?=htmlspecialchars($k['created_at'])?></td>
<td><form method="post" action="manage.php"><input type="hidden" name="id" value="<?=htmlspecialchars($k['id'])?>"><button name="toggle">Toggle Revoke</button></form></td>
</tr>
<?php endforeach; ?>
</table>
<p><a href="logout.php">Logout</a></p>
</body></html>
