<?php
// Simple admin portal login - minimal, for local use only. Set ADMIN_PASS in environment or edit.
session_start();
$admin_user = 'admin';
$admin_pass = 'changeme'; // CHANGE this before production

if (isset($_POST['user']) && isset($_POST['pass'])) {
    if ($_POST['user'] === $admin_user && $_POST['pass'] === $admin_pass) {
        $_SESSION['admin']=true;
        header('Location: dashboard.php');
        exit;
    } else {
        $err = 'Invalid';
    }
}
?><!doctype html>
<html><head><meta charset="utf-8"><title>Portal Login</title></head><body>
<h3>Portal Login</h3>
<?php if (!empty($err)) echo '<p style="color:red">'.$err.'</p>';?>
<form method="post">
<label>User</label><input name="user"><br>
<label>Pass</label><input name="pass" type="password"><br>
<button>Login</button>
</form>
</body></html>
