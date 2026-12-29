<?php
session_start();
require_once 'db.php';

// ตรวจสอบว่ามีสินค้าในตะกร้าหรือไม่ หากไม่มีให้ส่งกลับไปหน้า cart.php
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$is_loggedin = isset($_SESSION['user_id']) || isset($_SESSION['user']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'ผู้ใช้งาน';

// ข้อมูลสินค้าสำรอง (กรณีไม่มี DB)
$default_products = [
    1 => ['id' => 1, 'name' => 'TP-Link Archer AX55 Dual-Band Wi-Fi 6 Router', 'price' => 2490.00, 'image' => 'https://static.tp-link.com/upload/image-line/Overview_Archer_AX55_01_normal_20210816012555m.jpg'],
    2 => ['id' => 2, 'name' => 'ASUS RT-AX82U AX5400 Dual Band Wi-Fi 6 Router', 'price' => 5290.00, 'image' => 'https://dlcdnwebimgs.asus.com/gain/ddce3d3f-1497-4175-9d0e-b82d25a7d0aa/w692'],
    3 => ['id' => 3, 'name' => 'Deco X20 AX1800 Whole Home Mesh Wi-Fi 6 (Pack 2)', 'price' => 3990.00, 'image' => 'https://static.tp-link.com/Deco-X20_1-Pack_01_normal_20220126092231o.jpg'],
    4 => ['id' => 4, 'name' => 'Mercusys Halo H80X AX3000 Mesh System (Pack 3)', 'price' => 4590.00, 'image' => 'https://static.mercusys.com/product-image/01_normal20220520070503.jpg'],
    5 => ['id' => 5, 'name' => 'TP-Link TL-SG108 8-Port Gigabit Desktop Switch', 'price' => 690.00, 'image' => 'https://static.tp-link.com/TL-SG108_UN_5.0_01_normal_1590368970352j.jpg'],
    6 => ['id' => 6, 'name' => 'Cisco CBS110-8T-D 8-Port Unmanaged Gigabit Switch', 'price' => 1890.00, 'image' => 'https://sysnetcenter.com/11308-large_default/cisco-cbs110-8t-d-eu-unmanaged-gigabit-switch-8-port-gigabit.webp'],
    7 => ['id' => 7, 'name' => 'LINK CAT6 UTP Cable 10M (สายแลนสำเร็จรูป)', 'price' => 190.00, 'image' => 'https://th.misumi-ec.com/th/linked/material/el/BQQ1/PHOTO/222304002713_001.jpg'],
    8 => ['id' => 8, 'name' => 'TP-Link UB500 Bluetooth 5.0 Nano USB Adapter', 'price' => 290.00, 'image' => 'https://static.tp-link.com/upload/image-line/UB500_Plus_UN_1.0_Overviews_01_normal_20240722020402x.jpg']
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
            'name' => $product['name'],
            'price' => $product['price'],
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
    }
}

// เบอร์พร้อมเพย์สำหรับเจน QR Code (แก้ไขเบอร์โทรศัพท์ หรือ เลขผู้เสียภาษี ได้ที่นี่)
$promptpay_id = "0812345678"; 
$qr_url = "https://promptpay.io/" . $promptpay_id . "/" . sprintf("%.2f", $grand_total) . ".png";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ชำระเงิน - i have NET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f4f8fb; color: #333; }
        .navbar-custom { background-color: #ffffff; box-shadow: 0 4px 15px rgba(13, 110, 253, 0.08); }
        .card-custom { border: none; border-radius: 1rem; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .payment-option-card {
            border: 2px solid #e9ecef;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .payment-option-card:hover, .payment-option-card.active {
            border-color: #0d6efd;
            background-color: #f0f7ff;
        }
        .qr-box {
            background-color: #ffffff;
            border: 2px dashed #0d6efd;
            border-radius: 1rem;
            padding: 1.5rem;
            display: inline-block;
        }
        footer { background-color: #0a2540; color: #e0e6ed; }
    </style>
</head>
<body>

    <!-- Header Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center text-primary fw-bold fs-4" href="index.php">
                <i class="bi bi-wifi fs-2 me-2"></i>
                <span>i have <span class="text-dark">NET</span></span>
            </a>
            <div class="d-flex align-items-center gap-2 ms-auto">
                <a href="cart.php" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> กลับไปตะกร้าสินค้า
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container my-5">
        <form action="process_checkout.php" method="POST" enctype="multipart/form-data">
            <div class="row g-4">
                
                <!-- ฝั่งซ้าย: กรอกข้อมูลที่อยู่และการชำระเงิน -->
                <div class="col-lg-7">
                    
                    <!-- 1. ข้อมูลที่อยู่จัดส่ง -->
                    <div class="card card-custom p-4 bg-white mb-4">
                        <h5 class="fw-bold text-primary mb-3">
                            <i class="bi bi-geo-alt-fill me-2"></i>ข้อมูลการจัดส่งสินค้า
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">ชื่อ-นามสกุลผู้รับ <span class="text-danger">*</span></label>
                                <input type="text" name="fullname" class="form-control" placeholder="นายสมชาย ใจดี" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">เบอร์โทรศัพท์ <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control" placeholder="08X-XXX-XXXX" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">อีเมล (สำหรับรับใบเสร็จ)</label>
                                <input type="email" name="email" class="form-control" placeholder="example@email.com">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-medium">ที่อยู่จัดส่งอย่างละเอียด <span class="text-danger">*</span></label>
                                <textarea name="address" class="form-control" rows="3" placeholder="บ้านเลขที่, ถนน, แขวง/ตำบล, เขต/อำเภอ" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">จังหวัด <span class="text-danger">*</span></label>
                                <input type="text" name="province" class="form-control" placeholder="กรุงเทพมหานคร" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium">รหัสไปรษณีย์ <span class="text-danger">*</span></label>
                                <input type="text" name="zipcode" class="form-control" placeholder="10110" required>
                            </div>
                        </div>
                    </div>

                    <!-- 2. เลือกวิธีการชำระเงิน & QR Code -->
                    <div class="card card-custom p-4 bg-white">
                        <h5 class="fw-bold text-primary mb-3">
                            <i class="bi bi-wallet2 me-2"></i>เลือกวิธีการชำระเงิน
                        </h5>

                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <div class="payment-option-card p-3 text-center active" id="opt-qr" onclick="selectPayment('qr')">
                                    <i class="bi bi-qr-code-scan fs-3 text-primary d-block mb-1"></i>
                                    <span class="fw-bold small">สแกน QR Code</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="payment-option-card p-3 text-center" id="opt-bank" onclick="selectPayment('bank')">
                                    <i class="bi bi-bank fs-3 text-primary d-block mb-1"></i>
                                    <span class="fw-bold small">โอนผ่านธนาคาร</span>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="payment_method" id="payment_method" value="qr">

                        <!-- QR Code PromptPay Box -->
                        <div id="section-qr" class="text-center py-3">
                            <div class="qr-box mb-3 shadow-sm">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/c/c5/PromptPay-logo.png" alt="PromptPay" style="height: 35px;" class="mb-2">
                                <br>
                                <img src="<?php echo $qr_url; ?>" alt="QR Code สำหรับชำระเงิน" class="img-fluid rounded my-2" style="max-width: 210px;">
                                <div class="mt-2">
                                    <span class="badge bg-primary fs-6 font-monospace px-3 py-2">
                                        ยอดชำระ: <?php echo number_format($grand_total, 2); ?> บาท
                                    </span>
                                </div>
                            </div>
                            <p class="text-muted small mb-1">สแกนผ่านแอปพลิเคชันธนาคารใดก็ได้ในประเทศไทย</p>
                            <p class="text-secondary small">ชื่อบัญชี: **บริษัท ไอ แฮฟ เน็ต จำกัด**</p>
                        </div>

                        <!-- รายละเอียดโอนผ่านบัญชีธนาคาร -->
                        <div id="section-bank" class="d-none">
                            <div class="alert alert-light border rounded-3 p-3 mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-bank2 fs-4 text-primary me-2"></i>
                                    <div>
                                        <strong>ธนาคารกสิกรไทย (KBANK)</strong><br>
                                        <span class="text-muted small">เลขที่บัญชี: 123-4-56789-0</span><br>
                                        <span class="text-muted small">ชื่อบัญชี: บจก. ไอ แฮฟ เน็ต</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- แนบหลักฐานการชำระเงิน (สลิป) -->
                        <div class="mt-3">
                            <label class="form-label small fw-medium"><i class="bi bi-paperclip me-1"></i>แนบหลักฐานการโอนเงิน (สลิป)</label>
                            <input type="file" name="slip_image" class="form-control" accept="image/*" required>
                            <div class="form-text">รองรับไฟล์ภาพ .jpg, .png, .jpeg</div>
                        </div>

                    </div>

                </div>

                <!-- ฝั่งขวา: สรุปรายการสั่งซื้อ -->
                <div class="col-lg-5">
                    <div class="card card-custom p-4 bg-white sticky-top" style="top: 100px;">
                        <h5 class="fw-bold mb-3">สรุปรายการสั่งซื้อ</h5>
                        <hr class="mt-0">

                        <div class="cart-summary-list mb-3" style="max-height: 280px; overflow-y: auto;">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3 pe-2">
                                    <div>
                                        <h6 class="mb-0 small fw-bold text-dark"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted">จำนวน: <?php echo $item['qty']; ?> ชิ้น</small>
                                    </div>
                                    <span class="fw-semibold text-dark small"><?php echo number_format($item['subtotal'], 2); ?> ฿</span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">รวมค่าสินค้า</span>
                            <span><?php echo number_format($grand_total, 2); ?> ฿</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">ค่าจัดส่ง</span>
                            <span class="text-success fw-bold">ฟรี</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold">ยอดชำระเงินทั้งสิ้น</span>
                            <span class="fw-bold fs-4 text-primary"><?php echo number_format($grand_total, 2); ?> ฿</span>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow">
                            <i class="bi bi-check-circle me-1"></i> ยืนยันการสั่งซื้อ
                        </button>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="bi bi-shield-lock me-1"></i>ระบบชำระเงินปลอดภัย 100%
                            </small>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center small text-white-50 mt-auto">
        <div class="container">&copy; 2026 i have NET. All rights reserved.</div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPayment(type) {
            const qrCard = document.getElementById('opt-qr');
            const bankCard = document.getElementById('opt-bank');
            const qrSection = document.getElementById('section-qr');
            const bankSection = document.getElementById('section-bank');
            const methodInput = document.getElementById('payment_method');

            if (type === 'qr') {
                qrCard.classList.add('active');
                bankCard.classList.remove('active');
                qrSection.classList.remove('d-none');
                bankSection.classList.add('d-none');
                methodInput.value = 'qr';
            } else {
                bankCard.classList.add('active');
                qrCard.classList.remove('active');
                bankSection.classList.remove('d-none');
                qrSection.classList.add('d-none');
                methodInput.value = 'bank';
            }
        }
    </script>
</body>
</html>