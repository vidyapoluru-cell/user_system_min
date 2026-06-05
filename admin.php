<?php
require 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? '';
$id     = intval($_GET['id'] ?? 0);

$message = '';

// Add user
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $role  = $_POST['role'] ?? 'user';

    if ($name && $email && $pass) {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
        $stmt->bind_param('ssss', $name, $email, $hash, $role);
        if ($stmt->execute()) $message = 'User added';
        else $message = 'Error: '.$conn->error;
    } else {
        $message = 'All fields required';
    }
}

// Edit user
if ($action === 'edit' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $role  = $_POST['role'] ?? 'user';

    if ($name && $email) {
        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET name=?,email=?,password=?,role=? WHERE id=?");
            $stmt->bind_param('ssssi', $name, $email, $hash, $role, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?,email=?,role=? WHERE id=?");
            $stmt->bind_param('sssi', $name, $email, $role, $id);
        }
        if ($stmt->execute()) $message = 'User updated';
        else $message = 'Error: '.$conn->error;
    } else {
        $message = 'Name and email required';
    }
}

// Delete user
if ($action === 'delete' && $id > 0 && $id != $_SESSION['user_id']) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: admin.php');
    exit;
}

// If editing, load data
$editUser = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $conn->prepare("SELECT id,name,email,role FROM users WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
}

$users = $conn->query("SELECT id,name,email,role,created_at FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin</title>
</head>
<body>
<p>
    Logged in as <?php echo htmlspecialchars($_SESSION['user_name']); ?> (admin)
    | <a href="user.php">User view</a>
    | <a href="login.php?logout=1" onclick="event.preventDefault(); window.location='logout.php';">Logout</a>
</p>

<h2>Admin Dashboard</h2>
<?php if ($message): ?>
<p style="color:green;"><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<h3><?php echo $editUser ? 'Edit User' : 'Add User'; ?></h3>
<form method="post" action="admin.php?action=<?php echo $editUser ? 'edit&id='.$editUser['id'] : 'add'; ?>">
    <label>Name:</label><br>
    <input type="text" name="name" required
           value="<?php echo $editUser ? htmlspecialchars($editUser['name']) : ''; ?>"><br>
    <label>Email:</label><br>
    <input type="email" name="email" required
           value="<?php echo $editUser ? htmlspecialchars($editUser['email']) : ''; ?>"><br>
    <label>Password (blank = keep same):</label><br>
    <input type="text" name="password"><br>
    <label>Role:</label><br>
    <select name="role">
        <option value="user"  <?php if ($editUser && $editUser['role']=='user') echo 'selected'; ?>>User</option>
        <option value="admin" <?php if ($editUser && $editUser['role']=='admin') echo 'selected'; ?>>Admin</option>
    </select><br><br>
    <button type="submit"><?php echo $editUser ? 'Update' : 'Add'; ?></button>
</form>

<h3>All Users</h3>
<table border="1" cellpadding="5" cellspacing="0">
    <tr>
        <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th>
    </tr>
    <?php while ($u = $users->fetch_assoc()): ?>
    <tr>
        <td><?php echo $u['id']; ?></td>
        <td><?php echo htmlspecialchars($u['name']); ?></td>
        <td><?php echo htmlspecialchars($u['email']); ?></td>
        <td><?php echo $u['role']; ?></td>
        <td><?php echo $u['created_at']; ?></td>
        <td>
            <a href="admin.php?action=edit&id=<?php echo $u['id']; ?>">Edit</a>
            <?php if ($u['id'] != $_SESSION['user_id']): ?>
            | <a href="admin.php?action=delete&id=<?php echo $u['id']; ?>"
                 onclick="return confirm('Delete user?');">Delete</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
</body>
</html>