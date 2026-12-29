<?php
session_start();
require_once 'db.php';

// ตรวจสอบว่าได้รับการส่งข้อมูลแบบ POST หรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

// รับค่าและทำความสะอาดข้อมูลเพื่อป้องกันการสุ่มเสี่ยง
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$email    = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';
$confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
$full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$phone    = isset($_POST['phone']) ? trim($_POST['phone']) : '';

// 1. ตรวจสอบการกรอกข้อมูลพื้นฐาน
if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
    $_SESSION['error'] = "กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน";
    header("Location: register.php");
    exit();
}

// 2. ตรวจสอบว่ารหัสผ่านตรงกันหรือไม่
if ($password !== $confirm_password) {
    $_SESSION['error'] = "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน";
    header("Location: register.php");
    exit();
}

// 3. ตรวจสอบรูปแบบอีเมล
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "รูปแบบอีเมลไม่ถูกต้อง";
    header("Location: register.php");
    exit();
}

// 4. ตรวจสอบการเชื่อมต่อฐานข้อมูล
if (!$conn) {
    $_SESSION['error'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
    header("Location: register.php");
    exit();
}

try {
    // 5. ตรวจสอบว่า Username หรือ Email มีในระบบแล้วหรือยัง
    $check_sql = "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['error'] = "ชื่อผู้ใช้งานหรืออีเมลนี้ถูกใช้งานในระบบแล้ว";
        $stmt->close();
        header("Location: register.php");
        exit();
    }
    $stmt->close();

    // 6. เข้ารหัสรหัสผ่าน (Password Hashing) เพื่อความปลอดภัย
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // 7. บันทึกข้อมูลลงฐานข้อมูล (กำหนด role เป็น 'member' โดยอัตโนมัติ)
    $insert_sql = "INSERT INTO users (username, email, password, full_name, phone, role, created_at) VALUES (?, ?, ?, ?, ?, 'member', NOW())";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $phone);

    if ($stmt->execute()) {
        $_SESSION['success'] = "สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ";
        $stmt->close();
        header("Location: login.php");
        exit();
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง";
        $stmt->close();
        header("Location: register.php");
        exit();
    }

} catch (Exception $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดของระบบ: " . $e->getMessage();
    header("Location: register.php");
    exit();
}
?>