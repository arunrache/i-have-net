<?php
session_start();
require_once '../db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        if ($conn) {
            // ดึงข้อมูลผู้ใช้จากฐานข้อมูล โดยเช็ค role เป็น admin
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();
                // ตรวจสอบรหัสผ่าน (ใช้ password_verify สำหรับรหัสผ่านที่ผ่านการ hash)
                if (password_verify($password, $user['password']) || $password === $user['password']) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = 'admin';

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = 'รหัสผ่านไม่ถูกต้อง';
                }
            } else {
                $error = 'ไม่พบบัญชีผู้ใช้ หรือไม่มีสิทธิ์ Admin';
            }
        } else {
            // กรณีไม่มี Database (สำหรับทดสอบ)
            if ($username === 'admin' && $password === '1234') {
                $_SESSION['user_id'] = 1;
                $_SESSION['username'] = 'Admin';
                $_SESSION['role'] = 'admin';

                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
            }
        }
    } else {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ Admin - i have NET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f2f2f7;
            background-image: radial-gradient(at 10% 20%, rgba(255, 149, 0, 0.15) 0px, transparent 50%),
                              radial-gradient(at 90% 80%, rgba(0, 122, 255, 0.1) 0px, transparent 50%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 400px;
        }
        .btn-admin {
            background-color: #ff9500;
            color: #fff;
            border-radius: 50rem;
            font-weight: 500;
        }
        .btn-admin:hover {
            background-color: #e08300;
            color: #fff;
        }
        .form-control {
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            padding: 10px 15px;
        }
    </style>
</head>
<body>

<div class="container p-3">
    <div class="login-card p-4 mx-auto">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-25 rounded-circle p-3 mb-2" style="width: 60px; height: 60px;">
                <i class="bi bi-shield-lock-fill text-warning fs-3"></i>
            </div>
            <h4 class="fw-bold mb-1">เข้าสู่ระบบ Admin</h4>
            <p class="text-muted small">จัดการระบบ i have NET</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger rounded-3 py-2 small" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label small text-muted">ชื่อผู้ใช้ (Username)</label>
                <input type="text" name="username" class="form-control" placeholder="admin" required>
            </div>
            <div class="mb-4">
                <label class="form-label small text-muted">รหัสผ่าน (Password)</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-admin w-100 py-2 mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> เข้าสู่ระบบ
            </button>
            <div class="text-center">
                <a href="../index.php" class="text-decoration-none text-secondary small">
                    <i class="bi bi-arrow-left me-1"></i> กลับหน้าหลัก
                </a>
            </div>
        </form>
    </div>
</div>

</body>
</html>