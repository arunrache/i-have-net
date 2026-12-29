<?php
session_start();
require_once 'db.php';

// คำนวณนับจำนวนรายการทั้งหมดในตะกร้า
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += intval($qty);
    }
}

$is_loggedin = isset($_SESSION['user_id']) || isset($_SESSION['user']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'ผู้ใช้งาน';

// ดึงหมวดหมู่
$cat_sql = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn ? $conn->query($cat_sql) : false;

// รายการสินค้าตัวอย่างสำรอง (เหมือนหน้า index.php)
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

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $db_products = [];

    // ดึงข้อมูลจากฐานข้อมูลถ้าเชื่อมต่อได้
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

    // รวมข้อมูลสินค้ากับจำนวนใน Cart
    foreach ($_SESSION['cart'] as $id => $qty) {
        $product = null;
        if (isset($db_products[$id])) {
            $product = $db_products[$id];
        } elseif (isset($default_products[$id])) {
            $product = $default_products[$id];
        }

        if ($product) {
            $subtotal = $product['price'] * $qty;
            $grand_total += $subtotal;
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'qty' => $qty,
                'subtotal' => $subtotal
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตะกร้าสินค้า - i have NET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f4f8fb; color: #333; }
        .navbar-custom { background-color: #ffffff; box-shadow: 0 4px 15px rgba(13, 110, 253, 0.08); }
        .cart-table-img { width: 70px; height: 70px; object-fit: contain; }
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
                <a href="index.php" class="btn btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> เลือกซื้อสินค้าต่อ
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h4 class="fw-bold mb-4"><i class="bi bi-cart3 text-primary me-2"></i>ตะกร้าสินค้าของคุณ</h4>

                    <?php if (empty($cart_items)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-cart-x text-muted" style="font-size: 4rem;"></i>
                            <h5 class="text-muted mt-3">ไม่มีสินค้าในตะกร้าของคุณ</h5>
                            <a href="index.php" class="btn btn-primary rounded-pill mt-3 px-4">ไปเลือกซื้อสินค้า</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr class="text-muted small">
                                        <th style="width: 45%;">สินค้า</th>
                                        <th style="width: 20%;">ราคา</th>
                                        <th style="width: 20%;" class="text-center">จำนวน</th>
                                        <th style="width: 15%;" class="text-end">รวม</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart_items as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" class="cart-table-img rounded border" alt="" onerror="this.src='https://via.placeholder.com/70';">
                                                    <div>
                                                        <h6 class="mb-1 fw-bold text-dark small"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                        <a href="add_to_cart.php?id=<?php echo $item['id']; ?>&action=remove" class="text-danger small text-decoration-none" onclick="return confirm('ต้องการลบรายการนี้ใช่หรือไม่?');">
                                                            <i class="bi bi-trash me-1"></i>ลบ
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="fw-medium"><?php echo number_format($item['price'], 2); ?> ฿</td>
                                            <td>
                                                <div class="d-flex align-items-center justify-content-center gap-2">
                                                    <a href="add_to_cart.php?id=<?php echo $item['id']; ?>&action=decrease" class="btn btn-sm btn-outline-secondary rounded-circle py-0 px-2">-</a>
                                                    <span class="fw-bold px-2"><?php echo $item['qty']; ?></span>
                                                    <a href="add_to_cart.php?id=<?php echo $item['id']; ?>&action=add" class="btn btn-sm btn-outline-secondary rounded-circle py-0 px-2">+</a>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold text-primary">
                                                <?php echo number_format($item['subtotal'], 2); ?> ฿
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <a href="clear_cart.php" class="text-muted small text-decoration-none" onclick="return confirm('คุณต้องการล้างสินค้าทั้งหมดในตะกร้าหรือไม่?');">
                                <i class="bi bi-trash3 me-1"></i>ล้างตะกร้าสินค้าทั้งหมด
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- สรุปยอดเงิน -->
            <?php if (!empty($cart_items)): ?>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h5 class="fw-bold mb-3">สรุปคำสั่งซื้อ</h5>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">ราคารวมสินค้า</span>
                        <span class="fw-medium"><?php echo number_format($grand_total, 2); ?> ฿</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">ค่าจัดส่ง</span>
                        <span class="text-success fw-medium">ฟรีค่าจัดส่ง</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold fs-5">ยอดชำระสุทธิ</span>
                        <span class="fw-bold fs-4 text-primary"><?php echo number_format($grand_total, 2); ?> ฿</span>
                    </div>
                    <a href="checkout.php" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow-sm">
                        ดำเนินการสั่งซื้อ <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center small text-white-50 mt-auto">
        <div class="container">&copy; 2026 i have NET. All rights reserved.</div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>