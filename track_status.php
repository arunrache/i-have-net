<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ดึงออเดอร์ของผู้ใช้งานคนนี้
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ติดตามสถานะการสั่งซื้อ</title>
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        .btn-pay { background-color: #008CBA; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; display: inline-block; }
    </style>
</head>
<body>
    <h2>ติดตามสถานะคำสั่งซื้อของคุณ</h2>
    <table>
        <thead>
            <tr>
                <th>รหัสออเดอร์</th>
                <th>ราคารวม</th>
                <th>สถานะ</th>
                <th>ขั้นตอนถัดไป</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td>#<?php echo $row['id']; ?></td>
                <td><?php echo number_format($row['total_price'], 2); ?> บาท</td>
                <td>
                    <?php 
                        if ($row['status'] == 'pending') echo '<b style="color:orange;">⏳ รอแอดมินอนุมัติคำสั่งซื้อ</b>';
                        elseif ($row['status'] == 'approved') echo '<b style="color:green;">✅ ได้รับการอนุมัติแล้ว</b>';
                        elseif ($row['status'] == 'rejected') echo '<b style="color:red;">❌ คำสั่งซื้อถูกปฏิเสธ</b>';
                        elseif ($row['status'] == 'paid') echo '<b style="color:blue;">💰 ชำระเงินเรียบร้อยแล้ว</b>';
                    ?>
                </td>
                <td>
                    <?php if ($row['status'] == 'approved'): ?>
                        <a href="pay.php?order_id=<?php echo $row['id']; ?>" class="btn-pay">💳 ชำระเงินกดที่นี่</a>
                    <?php elseif ($row['status'] == 'pending'): ?>
                        <span>กรุณารอแอดมินตรวจสอบ</span>
                    <?php elseif ($row['status'] == 'rejected'): ?>
                        <span>คำสั่งซื้อถูกยกเลิก</span>
                    <?php elseif ($row['status'] == 'paid'): ?>
                        <span>รอดำเนินการจัดส่ง</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>