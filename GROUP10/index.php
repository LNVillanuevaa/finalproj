<?php
session_start();
$admin_user = 'admin';
$admin_pass = '1234';
$error = '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

if (isset($_POST['username'], $_POST['password'])) {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);
    if ($user === $admin_user && $pass === $admin_pass) {
        $_SESSION['role'] = $user;
        header('Location: admindashboard.php');
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}

$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Noise Monitoring Dashboard</title>
<link rel="stylesheet" href="styles.css">
</head>
<body class="login-page">

<?php if (!$role): ?>
<div class="login-box">
    <img src="images/logo.jpg" alt="Logo" class="login-logo">
    <h2>Admin Login</h2>
    <form method="POST" onsubmit="return validateLogin();">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button class="btn" type="submit">Login</button>
    </form>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>
</div>
<?php else: ?>
<p>You are logged in as <strong><?= htmlspecialchars($role) ?></strong>. <a href="index.php?logout=true">Logout</a></p>
<?php endif; ?>

<script>
function validateLogin() {
    let user = document.querySelector('input[name="username"]').value.trim();
    let pass = document.querySelector('input[name="password"]').value.trim();
    if (!user || !pass) { alert("Enter username and password!"); return false; }
    return true;
}
</script>

</body>
</html>
