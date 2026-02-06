<?php
session_start();
require_once __DIR__ . '/src/config.php';

// If already logged in, route based on role
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
    } else {
        // Check for admin login
        if ($username === 'admin' && $password === 'admin015') {
            $stmt = $pdo->prepare('SELECT id, name, employee_code, role, password FROM users WHERE username = ? AND role = ? LIMIT 1');
            $stmt->execute([$username, 'admin']);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['employee_code'] = $user['employee_code'];
                header('Location: admin.php');
                exit;
            }
        }
        
        // Check for employee/supervisor logins - use exact password match
        $stmt = $pdo->prepare('SELECT id, name, employee_code, role, password FROM users WHERE (username = ? OR employee_code = ?) LIMIT 1');
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && $user['password'] === $password) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['employee_code'] = $user['employee_code'];
            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        }
        
        $error = 'بيانات الدخول غير صحيحة';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - WE Tasks</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="card card-center">
        <div class="logo">
            <a href="index.php">
                <img src="assets/logo.png" alt="WE Logo" class="logo-image">
                <div class="logo-subtitle">نظام المهام والدرجات</div>
            </a>
        </div>
        <div class="title" style="text-align:center;border:none">تسجيل الدخول</div>
        <?php if($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="index.php">
            <div>
                <label>رقم العامل</label>
                <input type="text" name="username" placeholder="مثال: 106964" required>
            </div>
            <div>
                <label>كلمة المرور</label>
                <input type="password" name="password" placeholder="كلمة المرور الخاصة بك" required>
            </div>
            <button class="btn" type="submit" style="width:100%">دخول</button>
            <div style="font-size:12px;color:#6b7280;margin-top:16px;text-align:center">
                اسم المستخدم هو رقم العامل، وكلمة المرور الافتراضية هي رقم العامل أيضًا.
            </div>
        </form>
    </div>
</body>
</html>
