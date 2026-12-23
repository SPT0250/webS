
<?php
require_once "../config/user_auth.php";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Home</title>
    <link rel="stylesheet" href="css/home.css">
</head>
<body>

    <div class="container">

        <div class="header">
            <h1>ระบบยืม-คืนหนังสือ</h1>

            <h3>
                ยินดีต้อนรับ
                <?php echo htmlspecialchars($_SESSION["fullname"]); ?>
            </h3>
        </div>

        <h2 class="menu-title">เมนูการใช้งาน</h2>

        <div class="menu">

            <div class="menu-card">
                <h3>รายการหนังสือ</h3>
                <p>ค้นหาและเลือกหนังสือที่ต้องการยืม</p>
                <a href="books.php">ดูหนังสือ</a>
            </div>

            <div class="menu-card">
                <h3>หนังสือที่กำลังยืม</h3>
                <p>ตรวจสอบรายการหนังสือที่กำลังยืมอยู่</p>
                <a href="my_borrow.php">ดูรายการยืม</a>
            </div>

            <div class="menu-card">
                <h3>ประวัติการยืม-คืน</h3>
                <p>ตรวจสอบประวัติการยืมและคืนหนังสือ</p>
                <a href="history.php">ดูประวัติ</a>
            </div>

        </div>

        <a href="../logout.php" class="logout">ออกจากระบบ</a>

    </div>

</body>
</html>
