<?php
require_once 'db.php';

$message = '';
$status_type = '';

// บันทึกข้อมูลเมื่อมีการส่งฟอร์มเพิ่มสินค้า
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);

    // การจัดการไฟล์รูปภาพที่อัปโหลด
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image']['tmp_name'];
        $original_name = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        // อนุญาตเฉพาะไฟล์รูปภาพ
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($ext, $allowed)) {
            // ตั้งชื่อไฟล์ใหม่เพื่อป้องกันชื่อซ้ำ
            $image_name = uniqid('prod_', true) . '.' . $ext;
            
            // ตรวจสอบว่ามีโฟลเดอร์ images หรือไม่ หากไม่มีให้สร้างใหม่
            $upload_dir = 'images/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // ย้ายไฟล์ที่อัปโหลดไปยังโฟลเดอร์ images/
            if (!move_uploaded_file($file_tmp, $upload_dir . $image_name)) {
                $message = "เกิดข้อผิดพลาดในการบันทึกไฟล์รูปภาพ";
                $status_type = "danger";
            }
        } else {
            $message = "รองรับเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP, GIF) เท่านั้น";
            $status_type = "danger";
        }
    }

    if (empty($message)) {
        // เพิ่มข้อมูลลงในฐานข้อมูล
        $stmt = $conn->prepare("INSERT INTO products (name, category_id, price, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidss", $name, $category_id, $price, $description, $image_name);

        if ($stmt->execute()) {
            $message = "เพิ่มสินค้าเรียบร้อยแล้ว!";
            $status_type = "success";
        } else {
            $message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
            $status_type = "danger";
        }
        $stmt->close();
    }
}

// ดึงหมวดหมู่สำหรับใส่ใน Dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");

// ดึงรายการสินค้าทั้งหมดมาแสดง
$products_result = $conn->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า - i have NET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f4f8fb; }
        .preview-box { width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px border #ccc; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-primary"><i class="bi bi-box-seam me-2"></i>ระบบจัดการสินค้า (Admin)</h2>
        <a href="index.php" class="btn btn-outline-primary"><i class="bi bi-shop me-1"></i> กลับหน้าหน้าร้าน</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- ฟอร์มเพิ่มสินค้าพร้อมที่ใส่อัปโหลดรูปภาพ -->
    <div class="card shadow-sm border-0 mb-5">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="bi bi-plus-circle me-1"></i> เพิ่มสินค้าใหม่
        </div>
        <div class="card-body">
            <form action="admin_products.php" method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">ชื่อสินค้า</label>
                        <input type="text" name="name" class="form-control" placeholder="เช่น Router Wi-Fi 6 AX3000" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">หมวดหมู่</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- เลือกหมวดหมู่ --</option>
                            <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">ราคา (บาท)</label>
                        <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold">รายละเอียดสินค้า</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="ระบุรายละเอียดคุณสมบัติสินค้า..."></textarea>
                    </div>

                    <!-- ช่องอัปโหลดรูปภาพสินค้า -->
                    <div class="col-md-12">
                        <label class="form-label fw-bold">รูปภาพสินค้า</label>
                        <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(event)" required>
                        <div class="form-text">รองรับไฟล์ประเภท .jpg, .jpeg, .png, .webp</div>
                        <div class="mt-2">
                            <img id="img-preview" src="#" alt="ตัวอย่างรูป" class="preview-box d-none">
                        </div>
                    </div>

                    <div class="col-12 text-end">
                        <button type="submit" name="add_product" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-save me-1"></i> บันทึกสินค้า
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ตารางแสดงรายการสินค้าที่มีในระบบ -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold">
            <i class="bi bi-list-ul me-1"></i> รายการสินค้าทั้งหมด
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 80px;">รูปภาพ</th>
                            <th>ชื่อสินค้า</th>
                            <th>หมวดหมู่</th>
                            <th>ราคา</th>
                            <th>รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($products_result && $products_result->num_rows > 0): ?>
                            <?php while ($prod = $products_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($prod['image']) && file_exists('images/' . $prod['image'])): ?>
                                            <img src="images/<?php echo htmlspecialchars($prod['image']); ?>" class="preview-box" alt="Product Image">
                                        <?php else: ?>
                                            <span class="badge bg-secondary">ไม่มีรูป</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($prod['name']); ?></td>
                                    <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($prod['category_name']); ?></span></td>
                                    <td class="text-primary fw-bold"><?php echo number_format($prod['price'], 2); ?> ฿</td>
                                    <td class="text-muted small"><?php echo htmlspecialchars($prod['description']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">ยังไม่มีสินค้าในระบบ</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // ฟังก์ชั่นแสดงตัวอย่างรูปภาพก่อนกดอัปโหลด
    function previewImage(event) {
        const reader = new FileReader();
        const imageField = document.getElementById('img-preview');
        
        reader.onload = function() {
            if (reader.readyState === 2) {
                imageField.src = reader.result;
                imageField.classList.remove('d-none');
            }
        }
        if (event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>