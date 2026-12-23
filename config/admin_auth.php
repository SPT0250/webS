
<?php
session_start();

// ตรวจสอบว่าล็อกอินแล้วหรือยัง
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// ตรวจสอบว่าเป็น Admin หรือไม่
if ($_SESSION["role"] !== "admin") {
    header("Location: ../user/home.php");
    exit();
}
?>