
<?php
session_start();

// ตรวจสอบว่าล็อกอินแล้วหรือยัง
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// ตรวจสอบว่าเป็นสมาชิกทั่วไปหรือไม่
if ($_SESSION["role"] !== "member") {
    header("Location: ../admin/dashboard.php");
    exit();
}
?>
