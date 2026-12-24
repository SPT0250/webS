
<?php
require_once "../config/admin_auth.php";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>

    <div class="container">

        <div class="header">
            <h1>ระบบจัดการยืม-คืนหนังสือ</h1>

            <h3>
                ยินดีต้อนรับ Admin
                <?php echo htmlspecialchars($_SESSION["fullname"]); ?>
            </h3>
        </div>

        <h2 class="menu-title">เมนูจัดการระบบ</h2>

        <div class="menu">

            <div class="menu-card">
                <h3>จัดการหนังสือ</h3>
                <p>เพิ่ม แก้ไข ลบ และตรวจสอบข้อมูลหนังสือ</p>
                <a href="books.php">จัดการหนังสือ</a>
            </div>

            <div class="menu-card">
                <h3>จัดการสมาชิก</h3>
                <p>ตรวจสอบและจัดการข้อมูลสมาชิกในระบบ</p>
                <a href="users.php">จัดการสมาชิก</a>
            </div>

            <div class="menu-card">
                <h3>จัดการรายการยืม-คืน</h3>
                <p>ตรวจสอบและจัดการรายการยืมและคืนหนังสือ</p>
                <a href="borrow.php">จัดการยืม-คืน</a>
            </div>

        </div>

        <a href="../logout.php"
   class="logout"
   onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?');">
    ออกจากระบบ
</a>

    </div>

</body>
</html>
