<?php
session_start();
require_once 'db.php';

// ตรวจสอบการส่งข้อมูล
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit();
}

// 1. รับค่าจากฟอร์ม
$fullname       = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
$phone          = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$email          = isset($_POST['email']) ? trim($_POST['email']) : '';
$address        = isset($_POST['address']) ? trim($_POST['address']) : '';
$province       = isset($_POST['province']) ? trim($_POST['province']) : '';
$zipcode        = isset($_POST['zipcode']) ? trim($_POST['zipcode']) : '';
$payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : 'qr';
$user_id        = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;

// 2. คำนวณราคารวม
$default_products = [
    1 => ['name' => 'TP-Link Archer AX55 Dual-Band Wi-Fi 6 Router', 'price' => 2490.00],
    2 => ['name' => 'ASUS RT-AX82U AX5400 Dual Band Wi-Fi 6 Router', 'price' => 5290.00],
    3 => ['name' => 'Deco X20 AX1800 Whole Home Mesh Wi-Fi 6 (Pack 2)', 'price' => 3990.00],
    4 => ['name' => 'Mercusys Halo H80X AX3000 Mesh System (Pack 3)', 'price' => 4590.00],
    5 => ['name' => 'TP-Link TL-SG108 8-Port Gigabit Desktop Switch', 'price' => 690.00],
    6 => ['name' => 'Cisco CBS110-8T-D 8-Port Unmanaged Gigabit Switch', 'price' => 1890.00],
    7 => ['name' => 'LINK CAT6 UTP Cable 10M (สายแลนสำเร็จรูป)', 'price' => 190.00],
    8 => ['name' => 'TP-Link UB500 Bluetooth 5.0 Nano USB Adapter', 'price' => 290.00]
];

$cart_items = [];
$grand_total = 0;

$product_ids = array_keys($_SESSION['cart']);
$db_products = [];

if ($conn) {
    $ids_string = implode(',', array_map('intval', $product_ids));
    if (!empty($ids_string)) {
        $sql = "SELECT * FROM products WHERE id IN ($ids_string)";
        $res = $conn->query($sql);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $db_products[$row['id']] = $row;
            }
        }
    }
}

foreach ($_SESSION['cart'] as $id => $qty) {
    $product = isset($db_products[$id]) ? $db_products[$id] : (isset($default_products[$id]) ? $default_products[$id] : null);
    if ($product) {
        $subtotal = $product['price'] * $qty;
        $grand_total += $subtotal;
        $cart_items[] = [
            'id' => $id,
            'name' => $product['name'],
            'price' => $product['price'],
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
    }
}

// 3. จัดการอัปโหลดไฟล์สลิป
$slip_filename = '';
if (isset($_FILES['slip_image']) && $_FILES['slip_image']['error'] === UPLOAD_ERR_OK) {
    $file_tmp  = $_FILES['slip_image']['tmp_name'];
    $file_name = $_FILES['slip_image']['name'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    if (in_array($file_ext, $allowed_exts)) {
        $upload_dir = 'uploads/slips/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $slip_filename = 'slip_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        move_uploaded_file($file_tmp, $upload_dir . $slip_filename);
    }
}

$order_id = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
$full_address = "$address ต.$province $zipcode";

// 4. บันทึกลง MySQL Database (ถ้าเชื่อมต่อสำเร็จ)
if ($conn) {
    $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, fullname, phone, email, address, total_amount, payment_method, slip_image, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
    if ($stmt) {
        $stmt->bind_param("sissssdss", $order_id, $user_id, $fullname, $phone, $email, $full_address, $grand_total, $payment_method, $slip_filename);
        $stmt->execute();
        $inserted_order_id = $stmt->insert_id;
        $stmt->close();

        $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        if ($item_stmt) {
            foreach ($cart_items as $item) {
                $item_stmt->bind_param("iisdid", $inserted_order_id, $item['id'], $item['name'], $item['price'], $item['qty'], $item['subtotal']);
                $item_stmt->execute();
            }
            $item_stmt->close();
        }
    }
}

// 5. บันทึกลง Session เป็นสำรองกรณีไม่มี DB เพื่อให้ admin/index.php ดึงไปโชว์ได้
if (!isset($_SESSION['orders'])) {
    $_SESSION['orders'] = [];
}

$_SESSION['orders'][$order_id] = [
    'order_number' => $order_id,
    'fullname' => $fullname,
    'phone' => $phone,
    'email' => $email,
    'address' => $full_address,
    'total_amount' => $grand_total,
    'payment_method' => $payment_method,
    'slip_image' => $slip_filename ? 'uploads/slips/' . $slip_filename : '',
    'status' => 'pending', // สถานะเริ่มต้น = รอตรวจสอบ/ยืนยัน
    'created_at' => date('Y-m-d H:i:s'),
    'items' => $cart_items
];

// เคลียร์ตะกร้าสินค้า
unset($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สั่งซื้อสำเร็จ - i have NET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f4f8fb; }
        .success-card { border: none; border-radius: 1.25rem; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .icon-box { width: 80px; height: 80px; background-color: #d1e7dd; color: #0f5132; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem auto; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100 justify-content-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card success-card bg-white p-4 p-md-5 text-center">
                    <div class="icon-box"><i class="bi bi-check-lg fs-1"></i></div>
                    <h3 class="fw-bold text-success mb-1">สั่งซื้อสินค้าสำเร็จ!</h3>
                    <p class="text-muted small mb-4">รายการสั่งซื้อของคุณส่งไปยังแอดมินเพื่อรอการยืนยันแล้ว</p>
                    <div class="alert alert-light border rounded-3 text-start mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">เลขที่คำสั่งซื้อ:</span>
                            <span class="fw-bold text-primary small"><?php echo $order_id; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">ชื่อผู้รับ:</span>
                            <span class="fw-medium small"><?php echo htmlspecialchars($fullname); ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                            <span class="fw-bold small">ยอดชำระสุทธิ:</span>
                            <span class="fw-bold fs-5 text-primary"><?php echo number_format($grand_total, 2); ?> ฿</span>
                        </div>
                    </div>
                    <a href="index.php" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm">
                        <i class="bi bi-house-door me-1"></i> กลับสู่หน้าหลัก
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>