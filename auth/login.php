<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

$error = $_GET['error'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] !== 'active') {
            $error = "Your account has been disabled.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            
            header("Location: ../index.php");
            exit();
        }
    } else {
        $error = "Invalid email or password.";
    }
}

require_once '../includes/header.php';
?>

<div class="auth-container">
    <h2 style="text-align:center; margin-bottom: 20px; color: var(--primary-color);">PING Login</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Account created successfully. Please login.</div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" style="width: 100%;">Login</button>
    </form>
    
    <div style="text-align:center; margin-top: 15px;">
        <a href="register.php">Don't have an account? Create Employee Account</a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
