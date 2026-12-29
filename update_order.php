<?php
session_start();

// ดึงไฟล์เชื่อมต่อฐานข้อมูลจากโฟลเดอร์หลัก
if (file_exists('../db.php')) {
    require_once '../db.php';
}

// รับค่าสั่งซื้อและ Action จาก URL
$order_id = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$action   = isset($_GET['action']) ? trim($_GET['action']) : '';

if (!empty($order_id) && !empty($action)) {
    
    // แปลง action เป็นสถานะที่จะบันทึก
    if ($action === 'confirm') {
        $new_status = 'confirmed';
        $msg = "ยืนยันคำสั่งซื้อ $order_id เรียบร้อยแล้ว";
        $msg_type = "success";
    } elseif ($action === 'cancel') {
        $new_status = 'cancelled';
        $msg = "ยกเลิกคำสั่งซื้อ $order_id เรียบร้อยแล้ว";
        $msg_type = "danger";
    } else {
        $new_status = '';
    }

    if (!empty($new_status)) {
        
        // 1. อัปเดตข้อมูลใน MySQL Database (หากมีการเชื่อมต่อ)
        if (isset($conn) && $conn) {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_number = ? OR id = ?");
            if ($stmt) {
                $stmt->bind_param("sss", $new_status, $order_id, $order_id);
                $stmt->execute();
                $stmt->close();
            }
        }

        // 2. อัปเดตข้อมูลใน Session (รองรับกรณีรันแบบไม่มี Database)
        if (isset($_SESSION['orders'][$order_id])) {
            $_SESSION['orders'][$order_id]['status'] = $new_status;
        }

        // ตั้งค่าแจ้งเตือน Flash Message
        $_SESSION['flash_message'] = $msg;
        $_SESSION['flash_type'] = $msg_type;
    }
}

// Redirect ส่งกลับไปยังหน้า admin/index.php
header("Location: index.php");
exit();
?>