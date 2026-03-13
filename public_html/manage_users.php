<?php
// protect the page
require_once 'auth.php';
requireSuperAdmin(); //only super admin can manage users

require_once $_SERVER['DOCUMENT_ROOT'] . '/db.php';

try {
    //adding a new user (form)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
        $new_username = trim($_POST['new_username']);
        $new_password = $_POST['new_password']; // Note: In a real app, use password_hash()!
        $new_role = $_POST['new_role'];
        $new_permissions = $_POST['new_permissions'];

        $stmt = $pdo->prepare("INSERT INTO app_users (username, password, role, permissions) VALUES (:username, :password, :role, :permissions)");
        $stmt->execute([
            ':username' => $new_username,
            ':password' => $new_password,
            ':role' => $new_role,
            ':permissions' => $new_permissions
        ]);
        $success_message = "User '$new_username' added successfully!";
    }

    //all users displayed in table
    $stmt = $pdo->query("SELECT id, username, role, permissions FROM app_users ORDER BY id DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <style>
        body { font-family: sans-serif; background: #f4f7f6; margin: 0; padding: 0; }
        nav { background: #2c3e50; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        nav a { color: white; text-decoration: none; padding: 8px 15px; background: #34495e; border-radius: 4px; font-size: 0.9em; margin-left: 10px; }
        nav a:hover { background: #465c71; }
        .container { max-width: 900px; margin: 20px auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background: #27ae60; color: white; border: none; padding: 10px 15px; cursor: pointer; border-radius: 4px; font-size: 1em; }
        button:hover { background: #219150; }
        .success { color: #27ae60; font-weight: bold; margin-bottom: 15px; }
    </style>
</head>
<body>

    <nav>
        <h2>Super Admin Area</h2>
        <div>
            <a href="dashboard.php">Back to Dashboard</a>
            <a href="logout.php" style="background: #e74c3c;">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h3>Add New User</h3>
            <?php if (isset($success_message)) echo "<p class='success'>$success_message</p>"; ?>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="new_username" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <select name="new_role" required>
                        <option value="viewer">Viewer</option>
                        <option value="analyst">Analyst</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Data Permissions (For Analysts)</label>
                    <select name="new_permissions">
                        <option value="none">None (Viewers)</option>
                        <option value="performance">Performance Data Only</option>
                        <option value="behavior">Behavior Data Only</option>
                        <option value="all">All Data</option>
                    </select>
                </div>
                
                <button type="submit">Create User</button>
            </form>
        </div>

        <div class="card">
            <h3>Current Users</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Permissions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['id']); ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><?php echo htmlspecialchars($u['role']); ?></td>
                        <td><?php echo htmlspecialchars($u['permissions']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>

