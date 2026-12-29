<?php
session_start();

// ตรวจสอบการรับค่า ID สินค้า
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'add';

if ($product_id > 0) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($action === 'add') {
        // เพิ่มจำนวนสินค้าทีละ 1
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += 1;
        } else {
            $_SESSION['cart'][$product_id] = 1;
        }
    } elseif ($action === 'decrease') {
        // ลดจำนวนสินค้า
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] -= 1;
            if ($_SESSION['cart'][$product_id] <= 0) {
                unset($_SESSION['cart'][$product_id]);
            }
        }
    } elseif ($action === 'remove') {
        // ลบสินค้านั้นออกจากตะกร้า
        unset($_SESSION['cart'][$product_id]);
    }
}

// ย้อนกลับไปยังหน้าที่กดมา
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'cart.php';
header("Location: " . $referer);
exit();
?>