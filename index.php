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
    <style>
        body{font-family: Tahoma, Arial; background:#f6f7fb;}
        .card{max-width:420px;margin:10vh auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
        .title{font-size:20px;margin-bottom:12px;text-align:center}
        .field{margin-bottom:12px}
        label{display:block;margin-bottom:6px;color:#374151}
        input{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px}
        .btn{width:100%;padding:10px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer}
        .error{color:#b91c1c;margin:10px 0;text-align:center}
        .hint{font-size:12px;color:#6b7280;margin-top:8px;text-align:center}
    </style>
    </head>
<body>
    <div class="card">
        <div style="text-align:center;margin-bottom:20px">
            <a href="index.php" style="text-decoration:none;display:inline-block">
                <div style="font-size:32px;font-weight:bold;color:#2563eb;margin-bottom:8px">WE</div>
                <div style="font-size:14px;color:#6b7280">نظام المهام والدرجات</div>
            </a>
        </div>
        <div class="title">تسجيل الدخول</div>
        <?php if($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="index.php">
            <div class="field">
                <label>رقم العامل</label>
                <input type="text" name="username" placeholder="مثال: 106964" required>
            </div>
            <div class="field">
                <label>كلمة المرور</label>
                <input type="password" name="password" placeholder="كلمة المرور الخاصة بك" required>
            </div>
            <button class="btn" type="submit">دخول</button>
        </form>
    </div>
</body>
</html>
