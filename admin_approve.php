<?php
session_start();
require_once 'db.php';

// ประมวลผลเมื่อ Admin กดปุ่ม
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $action  = $_POST['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $msg = "อนุมัติผู้ใช้งานเรียบร้อยแล้ว";
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE users SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $msg = "ปฏิเสธการสมัครเรียบร้อยแล้ว";
    }
}

// ดึงรายการผู้สมัครที่รอการตรวจสอบ (status = 'pending')
$result = $conn->query("SELECT * FROM users WHERE status = 'pending' ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการอนุมัติสมาชิก - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style> body { font-family: 'Prompt', sans-serif; } </style>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded-xl shadow">
        <h2 class="text-xl font-bold mb-4">รายการคำขอสมัครสมาชิก (รออนุมัติ)</h2>
        
        <?php if (!empty($msg)): ?>
            <div class="mb-4 p-3 bg-blue-100 text-blue-700 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b bg-gray-50">
                    <th class="p-3">Username</th>
                    <th class="p-3">ชื่อ-นามสกุล</th>
                    <th class="p-3">อีเมล</th>
                    <th class="p-3">สิทธิ์</th>
                    <th class="p-3 text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3"><?= htmlspecialchars($row['username']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($row['fullname']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($row['email']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($row['role']) ?></td>
                            <td class="p-3 flex justify-center gap-2">
                                <!-- ปุ่มยืนยัน -->
                                <form method="POST">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 text-sm">ยืนยัน</button>
                                </form>
                                <!-- ปุ่มยกเลิก -->
                                <form method="POST">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 text-sm">ยกเลิก</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="p-4 text-center text-gray-500">ไม่มีคำขอที่รออนุมัติ</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>