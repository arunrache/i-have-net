<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username         = trim($_POST['username'] ?? '');
    $fullname         = trim($_POST['fullname'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role             = trim($_POST['role'] ?? 'user');

    // 1. ตรวจสอบข้อมูลนำเข้า
    if (empty($username)) { $errors[] = "กรุณากรอกชื่อผู้ใช้ (Username)"; }
    if (empty($fullname)) { $errors[] = "กรุณากรอกชื่อ-นามสกุล"; }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "กรุณากรอกอีเมลให้ถูกต้อง"; }
    if (strlen($password) < 6) { $errors[] = "รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร"; }
    if ($password !== $confirm_password) { $errors[] = "รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน"; }
    if (!in_array($role, ['user', 'admin'])) { $role = 'user'; }

    // 2. ตรวจสอบ Username หรือ Email ซ้ำในระบบ
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "ชื่อผู้ใช้ หรือ อีเมลนี้ถูกใช้งานในระบบแล้ว";
        }
        $stmt->close();
    }

    // 3. บันทึกข้อมูลเข้าฐานข้อมูล
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("INSERT INTO users (username, password, fullname, email, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $hashed_password, $fullname, $email, $role);

        if ($stmt->execute()) {
            $role_text = ($role === 'admin') ? 'ผู้ดูแลระบบ (Admin)' : 'ผู้ใช้งานทั่วไป';
            $success = "สมัครสมาชิกระดับ [{$role_text}] สำเร็จ! ข้อมูลถูกบันทึกเรียบร้อยแล้ว";
        } else {
            $errors[] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - IHavenet</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Prompt) -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Prompt', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
        }

        /* ตกแต่งแสงเรืองแสงพื้นหลังสไตล์ iOS */
        .ios-glow-1 {
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: #007aff;
            filter: blur(100px);
            top: 5%;
            right: 15%;
            opacity: 0.5;
            z-index: 0;
        }

        .ios-glow-2 {
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: #5856d6;
            bottom: 5%;
            left: 15%;
            opacity: 0.5;
            z-index: 0;
        }

        /* การ์ดกระจกใสแบบ iOS (Glassmorphism) */
        .glass-card {
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(30px) saturate(190%);
            -webkit-backdrop-filter: blur(30px) saturate(190%);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3),
                        inset 0 1px 1px rgba(255, 255, 255, 0.5);
        }

        /* ช่องกรอกข้อมูลแบบกระจกใส */
        .glass-input {
            background: rgba(255, 255, 255, 0.18) !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
            color: #ffffff !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .glass-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
            font-weight: 300;
        }

        .glass-input:focus {
            border-color: rgba(255, 255, 255, 0.8) !important;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.2) !important;
            background: rgba(255, 255, 255, 0.28) !important;
        }

        /* Dropdown แบบกระจก */
        .glass-select option {
            background-color: #1e293b;
            color: #ffffff;
        }

        /* ปุ่มสีฟ้าสไตล์ iOS */
        .btn-ios {
            background: linear-gradient(135deg, #007aff 0%, #0056b3 100%);
            box-shadow: 0 10px 25px rgba(0, 122, 255, 0.4);
            transition: all 0.3s ease;
        }

        .btn-ios:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(0, 122, 255, 0.5);
        }

        .btn-ios:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative overflow-x-hidden">

    <!-- แสงเรืองแสงด้านหลัง -->
    <div class="ios-glow-1"></div>
    <div class="ios-glow-2"></div>

    <div class="max-w-md w-full space-y-6 glass-card p-8 sm:p-10 rounded-[36px] relative z-10">
        <div>
            <div class="flex justify-center">
                <a href="index.php" class="text-3xl font-bold text-white flex items-center gap-2 drop-shadow-md">
                    <i class="fa-solid fa-wifi text-blue-400"></i> IHavenet
                </a>
            </div>
            <h2 class="mt-4 text-center text-2xl font-bold text-white tracking-tight drop-shadow-sm">สมัครสมาชิกใหม่</h2>
            <p class="mt-2 text-center text-sm text-white/80 font-light">
                หรือ <a href="login.php" class="font-medium text-blue-300 hover:text-white transition">เข้าสู่ระบบหากมีบัญชีอยู่แล้ว</a>
            </p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-500/20 border border-red-400/40 backdrop-blur-md p-4 rounded-2xl text-white text-sm">
                <ul class="list-disc list-inside space-y-1 font-light">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="bg-emerald-500/20 border border-emerald-400/40 backdrop-blur-md p-5 rounded-2xl text-white text-sm flex flex-col items-center gap-3">
                <p class="font-medium text-center leading-relaxed"><?= htmlspecialchars($success) ?></p>
                <a href="login.php" class="mt-1 inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-5 py-2.5 rounded-2xl text-xs font-semibold shadow-lg transition transform hover:-translate-y-0.5">
                    ไปยังหน้าเข้าสู่ระบบ <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        <?php else: ?>

        <form class="mt-6 space-y-4" action="register.php" method="POST">
            <div>
                <label for="username" class="block text-xs font-light text-white/90 mb-1.5 ml-1">ชื่อผู้ใช้ (Username)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input id="username" name="username" type="text" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input text-sm outline-none"
                           placeholder="เช่น johndoe">
                </div>
            </div>

            <div>
                <label for="fullname" class="block text-xs font-light text-white/90 mb-1.5 ml-1">ชื่อ-นามสกุล</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-id-card"></i>
                    </span>
                    <input id="fullname" name="fullname" type="text" required value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                           class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input text-sm outline-none"
                           placeholder="เช่น สมชาย ใจดี">
                </div>
            </div>

            <div>
                <label for="email" class="block text-xs font-light text-white/90 mb-1.5 ml-1">อีเมล</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-envelope"></i>
                    </span>
                    <input id="email" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input text-sm outline-none"
                           placeholder="name@example.com">
                </div>
            </div>

            <div>
                <label for="role" class="block text-xs font-light text-white/90 mb-1.5 ml-1">ระดับผู้ใช้งาน</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-user-gear"></i>
                    </span>
                    <select id="role" name="role" required
                            class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input glass-select text-sm outline-none appearance-none cursor-pointer">
                        <option value="user" <?= (($_POST['role'] ?? '') === 'user') ? 'selected' : '' ?>>ผู้ใช้งานทั่วไป (User)</option>
                        <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>ผู้ดูแลระบบ (Admin)</option>
                    </select>
                    <span class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-white/60">
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                    </span>
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-light text-white/90 mb-1.5 ml-1">รหัสผ่าน</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input id="password" name="password" type="password" required
                           class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input text-sm outline-none"
                           placeholder="อย่างน้อย 6 ตัวอักษร">
                </div>
            </div>

            <div>
                <label for="confirm_password" class="block text-xs font-light text-white/90 mb-1.5 ml-1">ยืนยันรหัสผ่าน</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-white/60">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <input id="confirm_password" name="confirm_password" type="password" required
                           class="w-full pl-11 pr-4 py-3 rounded-2xl glass-input text-sm outline-none"
                           placeholder="กรอกรหัสผ่านอีกครั้ง">
                </div>
            </div>

            <div class="pt-3">
                <button type="submit" 
                        class="w-full py-3.5 px-4 rounded-2xl text-sm font-semibold text-white btn-ios focus:outline-none transition">
                    <i class="fa-solid fa-user-plus mr-1.5"></i> ยืนยันการลงทะเบียน
                </button>
            </div>
        </form>
        <?php endif; ?>

        <div class="text-center pt-4 border-t border-white/10">
            <a href="index.php" class="text-xs text-white/70 hover:text-white transition inline-flex items-center gap-1 font-light">
                <i class="fa-solid fa-arrow-left"></i> กลับสู่หน้าหลัก
            </a>
        </div>
    </div>

</body>
</html>