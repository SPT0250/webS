
<?php
// เริ่มต้น Session
session_start();

// ล้างข้อมูล Session ทั้งหมด
$_SESSION = [];

// ทำลาย Session
session_destroy();

// กลับไปหน้าเข้าสู่ระบบ
header("Location: login.php");
exit();
?>
