<?php
session_start();
if (file_exists('db.php')) {
    require_once 'db.php';
}

// คำนวณจำนวนสินค้าทั้งหมดในตะกร้า
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += intval($qty);
    }
}

// ตรวจสอบสถานะการเข้าสู่ระบบ
$is_loggedin = isset($_SESSION['user_id']) || isset($_SESSION['user']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'ผู้ใช้งาน';
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เกี่ยวกับเรา - i have NET</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Google Fonts (Kanit) -->
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f4f8fb;
            color: #333;
        }

        .top-bar {
            background-color: #0b5ed7;
            font-size: 0.875rem;
        }

        .navbar-custom {
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.08);
        }
        .navbar-custom .navbar-brand {
            color: #0d6efd;
            font-weight: 700;
            font-size: 1.6rem;
        }
        .navbar-custom .nav-link {
            color: #495057;
            font-weight: 500;
            margin: 0 5px;
            transition: all 0.3s;
        }
        .navbar-custom .nav-link:hover, 
        .navbar-custom .nav-link.active {
            color: #0d6efd;
        }

        /* Hero Header */
        .about-hero {
            background: linear-gradient(135deg, #0d6efd 0%, #00d2ff 100%);
            color: white;
            padding: 80px 0 60px;
            border-radius: 0 0 40px 40px;
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.15);
        }

        /* Feature Cards */
        .feature-card {
            border: none;
            border-radius: 20px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(13, 110, 253, 0.12);
        }
        .icon-box {
            width: 70px;
            height: 70px;
            border-radius: 18px;
            background: #e7f1ff;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 20px;
        }

        /* Info Glass Card */
        .glass-card {
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid rgba(13, 110, 253, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        }

        footer {
            background-color: #0a2540;
            color: #e0e6ed;
        }
    </style>
</head>
<body>

    <!-- 1. Top Announcement Bar -->
    <div class="top-bar text-white py-2">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-telephone-fill me-1"></i> ติดต่อสอบถาม: 082-292-5180 | 
                <i class="bi bi-clock-fill ms-2 me-1"></i> เปิดบริการ 08.30 - 18.00 น.
            </div>
            <div>
                <a href="track_status.php" class="text-white text-decoration-none me-3"><i class="bi bi-truck me-1"></i> เช็คสถานะพัสดุ</a>
                <a href="help.php" class="text-white text-decoration-none"><i class="bi bi-headset me-1"></i> ช่วยเหลือ</a>
            </div>
        </div>
    </div>

    <!-- 2. Main Header / Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-wifi fs-2 me-2"></i>
                <span>i have <span class="text-dark">NET</span></span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door me-1"></i> สินค้าทั้งหมด
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="about.php"><i class="bi bi-info-circle me-1"></i> เกี่ยวกับเรา</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <!-- ปุ่มตะกร้าสินค้า -->
                    <a href="cart.php" class="btn btn-outline-primary position-relative rounded-pill px-3 fw-bold me-1">
                        <i class="bi bi-cart3 fs-5 me-1"></i> ตะกร้าสินค้า
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $cart_count; ?>
                        </span>
                    </a>

                    <!-- ปุ่มโปรไฟล์/เข้าสู่ระบบ -->
                    <?php if ($is_loggedin): ?>
                        <div class="dropdown">
                            <button class="btn btn-light rounded-pill border dropdown-toggle d-flex align-items-center gap-2 px-3 py-1" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle fs-4 text-primary"></i>
                                <span class="fw-medium text-dark small"><?php echo htmlspecialchars($username); ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="userMenu">
                                <li><a class="dropdown-item py-2" href="profile.php"><i class="bi bi-person me-2 text-muted"></i> ข้อมูลส่วนตัว</a></li>
                                <li><a class="dropdown-item py-2 text-primary fw-medium" href="admin/login.php"><i class="bi bi-shield-lock me-2"></i> ระบบผู้ดูแลระบบ (Admin)</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> ออกจากระบบ</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary rounded-pill px-3 d-flex align-items-center gap-2 fw-medium shadow-sm">
                            <i class="bi bi-person-circle fs-5"></i>
                            <span>เข้าสู่ระบบ</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- 3. Hero Header Section -->
    <section class="about-hero text-center mb-5">
        <div class="container">
            <span class="badge bg-white text-primary fw-bold px-3 py-2 rounded-pill mb-3 shadow-sm">
                <i class="bi bi-star-fill text-warning me-1"></i> ผู้นำด้านอุปกรณ์เครือข่าย
            </span>
            <h1 class="display-4 fw-bold mb-3">เกี่ยวกับ i have NET</h1>
            <p class="lead opacity-90 mx-auto" style="max-width: 700px;">
                ศูนย์รวมอุปกรณ์อินเทอร์เน็ตและไอทีคุณภาพสูง พร้อมยกระดับประสบการณ์การเชื่อมต่อของคุณให้เร็ว แรง และครอบคลุมทั่วทุกมุมบ้าน
            </p>
        </div>
    </section>

    <!-- 4. Story & Mission Section -->
    <main class="container mb-5">
        <div class="row align-items-center g-5 mb-5">
            <div class="col-lg-6">
                <div class="glass-card p-4 p-md-5">
                    <span class="text-primary fw-bold text-uppercase tracking-wider small">จุดเริ่มต้นของเรา</span>
                    <h2 class="fw-bold text-dark mt-2 mb-4">เชื่อมต่อทุกความเป็นไปได้ ให้ชีวิตดิจิทัลของคุณง่ายขึ้น</h2>
                    <p class="text-muted leading-relaxed">
                        <strong>i have NET</strong> ก่อตั้งขึ้นด้วยความตั้งใจที่จะแก้ปัญหาเน็ตบ้านช้า สัญญาณหลุดบ่อย หรือจุดอับสัญญาณที่หลายคนต้องเผชิญ เราคัดสรรเฉพาะอุปกรณ์ Network ประสิทธิภาพสูง เช่น Wi-Fi 6 Routers, Mesh Wi-Fi และ Network Switches จากแบรนด์ชั้นนำระดับโลก
                    </p>
                    <p class="text-muted mb-0">
                        เราไม่เพียงแค่นำเสนอสินค้าคุณภาพ แต่เรายังให้ความสำคัญกับบริการหลังการขายและการให้คำแนะนำที่ตรงจุด เพื่อให้ลูกค้าทุกคนได้รับโซลูชันเครือข่ายที่ดีที่สุดสำหรับบ้านและองค์กร
                    </p>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="p-4 bg-white rounded-4 shadow-sm border text-center">
                    <i class="bi bi-router text-primary display-1 mb-3 d-block"></i>
                    <h4 class="fw-bold">มั่นใจในคุณภาพศูนย์แท้ 100%</h4>
                    <p class="text-muted small">สินค้าทุกชิ้นผ่านการรับรองมาตรฐานสากล พร้อมรับประกันศูนย์ไทย</p>
                </div>
            </div>
        </div>

        <!-- 5. Highlights / Why Choose Us -->
        <div class="text-center mb-5">
            <h3 class="fw-bold text-dark mb-2">ทำไมต้องเลือก i have NET?</h3>
            <p class="text-muted">เหตุผลที่ลูกค้าทั่วประเทศไว้วางใจเลือกใช้บริการของเรา</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card h-100 p-4 feature-card">
                    <div class="icon-box">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold mb-3">ประกันศูนย์แท้ 100%</h5>
                    <p class="text-muted small mb-0">
                        สินค้าทุกชิ้นส่งตรงจากผู้ผลิตและตัวแทนจำหน่ายอย่างเป็นทางการ มั่นใจได้ในคุณภาพและการรับประกัน
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 p-4 feature-card">
                    <div class="icon-box">
                        <i class="bi bi-truck"></i>
                    </div>
                    <h5 class="fw-bold mb-3">จัดส่งด่วน รวดเร็ว</h5>
                    <p class="text-muted small mb-0">
                        ระบบจัดส่งมาตรฐานสูง สินค้าแพ็คกันกระแทกอย่างดี ส่งถึงมือลูกค้าอย่างปลอดภัยและรวดเร็ว
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 p-4 feature-card">
                    <div class="icon-box">
                        <i class="bi bi-headset"></i>
                    </div>
                    <h5 class="fw-bold mb-3">ทีมงานเชี่ยวชาญให้คำแนะนำ</h5>
                    <p class="text-muted small mb-0">
                        ยินดีให้คำปรึกษาการเลือกซื้ออุปกรณ์ให้เหมาะสมกับพื้นที่และการใช้งาน เพื่อประสิทธิภาพสูงสุด
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Contact Banner -->
        <div class="glass-card p-4 p-md-5 text-center text-md-start">
            <div class="row align-items-center">
                <div class="col-md-8 mb-3 mb-md-0">
                    <h4 class="fw-bold text-dark mb-2">ต้องการคำปรึกษาเรื่องสัญญาณอินเทอร์เน็ต?</h4>
                    <p class="text-muted mb-0">ทีมงาน i have NET พร้อมดูแลและตอบทุกข้อสงสัยของคุณทุกวัน</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="tel:0822925180" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-telephone-fill me-2"></i> โทร 082-292-5180
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- 7. Footer -->
    <footer class="pt-5 pb-3 mt-5">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <h5 class="fw-bold text-white mb-3"><i class="bi bi-wifi me-2"></i>i have NET</h5>
                    <p class="small text-white-50">ร้านค้าออนไลน์จำหน่ายอุปกรณ์เครือข่ายอินเทอร์เน็ตอันดับหนึ่ง สินค้าประกันศูนย์ ส่งไว บริการหลังการขายประทับใจ</p>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold text-white mb-3">ลิงก์ด่วน</h5>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none">หน้าแรกสินค้า</a></li>
                        <li class="mb-2"><a href="about.php" class="text-white-50 text-decoration-none">เกี่ยวกับเรา</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold text-white mb-3">ติดต่อเรา</h5>
                    <p class="small text-white-50 mb-1"><i class="bi bi-geo-alt me-2"></i>67 ถนน IT อุดรธานี</p>
                    <p class="small text-white-50 mb-1"><i class="bi bi-envelope me-2"></i>arunrachkahhakhun@gmail.com</p>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="text-center small text-white-50">
                &copy; 2026 i have NET. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>