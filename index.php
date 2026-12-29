<?php
session_start();
if (file_exists('../db.php')) {
    require_once '../db.php';
}

$orders = [];

// 1. ดึงข้อมูลจากฐานข้อมูล MySQL (ถ้ามี)
if (isset($conn) && $conn) {
    $sql = "SELECT * FROM orders ORDER BY id DESC";
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $orders[$row['order_number']] = [
                'order_number' => $row['order_number'],
                'fullname' => $row['fullname'],
                'phone' => $row['phone'],
                'address' => $row['address'],
                'total_amount' => $row['total_amount'],
                'payment_method' => $row['payment_method'],
                'slip_image' => !empty($row['slip_image']) ? '../uploads/slips/' . $row['slip_image'] : '',
                'status' => $row['status'],
                'created_at' => isset($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s')
            ];
        }
    }
}

// 2. ดึงข้อมูลจาก Session (สำรองไว้ใช้กรณีไม่มี DB)
if (isset($_SESSION['orders']) && !empty($_SESSION['orders'])) {
    foreach ($_SESSION['orders'] as $ord_no => $ord_data) {
        if (!isset($orders[$ord_no])) {
            $orders[$ord_no] = $ord_data;
        } else {
            // ซิงค์สถานะจาก Session กรณีอัปเดตผ่าน Session
            $orders[$ord_no]['status'] = $ord_data['status'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบจัดการคำสั่งซื้อ - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f4f8fb; }
        .sidebar { background-color: #0a2540; min-height: 100vh; color: #fff; }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-confirmed { background-color: #198754; color: #fff; }
        .badge-cancelled { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <div class="col-md-3 col-lg-2 sidebar p-3 d-none d-md-block">
            <h4 class="fw-bold text-primary mb-4"><i class="bi bi-shield-lock me-2"></i>Admin Panel</h4>
            <ul class="nav nav-pills flex-column mb-auto">
                <li class="nav-item">
                    <a href="index.php" class="nav-link active rounded-3 mb-2"><i class="bi bi-receipt me-2"></i>คำสั่งซื้อทั้งหมด</a>
                </li>
                <li>
                    <a href="../index.php" class="nav-link text-white-50 rounded-3"><i class="bi bi-shop me-2"></i>กลับหน้าร้านค้า</a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                <h3 class="fw-bold"><i class="bi bi-box-seam text-primary me-2"></i>รายการสั่งซื้อทั้งหมด</h3>
                <button class="btn btn-sm btn-outline-secondary" onclick="location.reload();"><i class="bi bi-arrow-clockwise me-1"></i>รีเฟรชข้อมูล</button>
            </div>

            <!-- กล่องแจ้งเตือนเมื่อกด ยืนยัน / ยกเลิก -->
            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i><?php echo $_SESSION['flash_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php 
                    unset($_SESSION['flash_message']);
                    unset($_SESSION['flash_type']);
                ?>
            <?php endif; ?>

            <?php if (empty($orders)): ?>
                <div class="card border-0 shadow-sm p-5 text-center my-4">
                    <i class="bi bi-inbox text-muted display-4 mb-3"></i>
                    <h5 class="text-muted">ยังไม่มีรายการสั่งซื้อเข้ามาในขณะนี้</h5>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขที่สั่งซื้อ</th>
                                    <th>ลูกค้า / เบอร์โทร</th>
                                    <th>ยอดรวม</th>
                                    <th>การชำระเงิน</th>
                                    <th>หลักฐาน (สลิป)</th>
                                    <th>สถานะ</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $ord): ?>
                                    <tr>
                                        <td class="fw-bold text-primary"><?php echo htmlspecialchars($ord['order_number']); ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($ord['fullname']); ?></div>
                                            <small class="text-muted"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($ord['phone']); ?></small>
                                        </td>
                                        <td class="fw-bold"><?php echo number_format($ord['total_amount'], 2); ?> ฿</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?php echo ($ord['payment_method'] === 'qr') ? 'QR Code' : 'โอนธนาคาร'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($ord['slip_image'])): ?>
                                                <a href="<?php echo htmlspecialchars($ord['slip_image']); ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill">
                                                    <i class="bi bi-file-image me-1"></i>ดูสลิป
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">ไม่มีสลิป</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ord['status'] === 'pending'): ?>
                                                <span class="badge badge-pending px-3 py-2 rounded-pill"><i class="bi bi-hourglass-split me-1"></i>รอการยืนยัน</span>
                                            <?php elseif ($ord['status'] === 'confirmed'): ?>
                                                <span class="badge badge-confirmed px-3 py-2 rounded-pill"><i class="bi bi-check-circle me-1"></i>ยืนยันแล้ว</span>
                                            <?php else: ?>
                                                <span class="badge badge-cancelled px-3 py-2 rounded-pill"><i class="bi bi-x-circle me-1"></i>ยกเลิกแล้ว</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($ord['status'] === 'pending'): ?>
                                                <!-- ปุ่มกด ยืนยัน -->
                                                <a href="update_order.php?order_id=<?php echo urlencode($ord['order_number']); ?>&action=confirm" 
                                                   class="btn btn-sm btn-success rounded-pill px-3 me-1" 
                                                   onclick="return confirm('ยืนยันว่าได้รับยอดชำระเงินเรียบร้อยแล้ว?');">
                                                    <i class="bi bi-check-lg me-1"></i>ยืนยัน
                                                </a>
                                                <!-- ปุ่มกด ยกเลิก -->
                                                <a href="update_order.php?order_id=<?php echo urlencode($ord['order_number']); ?>&action=cancel" 
                                                   class="btn btn-sm btn-outline-danger rounded-pill px-3" 
                                                   onclick="return confirm('คุณต้องการยกเลิกคำสั่งซื้อนี้หรือไม่?');">
                                                    <i class="bi bi-x-lg me-1"></i>ยกเลิก
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small"><i class="bi bi-lock me-1"></i>ทำรายการแล้ว</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>