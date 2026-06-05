<?php
require 'config.php';
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if ($name && $email) {
        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET name=?,email=?,password=? WHERE id=?");
            $stmt->bind_param('sssi', $name, $email, $hash, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?,email=? WHERE id=?");
            $stmt->bind_param('ssi', $name, $email, $user_id);
        }
        if ($stmt->execute()) {
            $message = 'Profile updated';
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;
        } else {
            $message = 'Error: '.$conn->error;
        }
    } else {
        $message = 'Name and email required';
    }
}

$stmt = $conn->prepare("SELECT id,name,email,role FROM users WHERE id=?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>User</title>
</head>
<body>
<p>
    Logged in as <?php echo htmlspecialchars($_SESSION['user_name']); ?> (<?php echo htmlspecialchars($_SESSION['user_role']); ?>)
    <?php if (isAdmin()): ?> | <a href="admin.php">Admin</a><?php endif; ?>
    | <a href="logout.php">Logout</a>
</p>

<h2>User Dashboard</h2>
<?php if ($message): ?>
<p style="color:green;"><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<h3>My Profile</h3>
<form method="post">
    <label>Name:</label><br>
    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required><br>
    <label>Email:</label><br>
    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required><br>
    <label>New password (blank = keep same):</label><br>
    <input type="text" name="password"><br><br>
    <button type="submit">Save</button>
</form>
</body>
</html>