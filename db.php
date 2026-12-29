<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ihavenet_db"; // ตั้งชื่อฐานข้อมูลตามที่คุณใช้

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    // ในกรณีที่เชื่อมต่อฐานข้อมูลไม่ได้ หน้า index.php จะดึงข้อมูลตัวอย่าง (Fallback) มาแสดงแทน
    $conn = false;
} else {
    $conn->set_charset("utf8mb4");
}
?>