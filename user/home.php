
<?php
// ตรวจสอบสิทธิ์สมาชิก
require_once "../config/user_auth.php";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>หน้าหลักสมาชิก</title>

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

        <!-- แจ้งเตือนผลการส่งคำขอยืม -->
        <?php if (isset($_GET["success"]) && $_GET["success"] === "borrow_request"): ?>

            <div class="alert success">
                ส่งคำขอยืมหนังสือเรียบร้อยแล้ว กรุณารอ Admin อนุมัติ
            </div>

        <?php endif; ?>

        <?php if (isset($_GET["error"]) && $_GET["error"] === "borrow"): ?>

            <div class="alert error">
                <?php
                echo htmlspecialchars(
                    $_SESSION["borrow_error"] ?? "ไม่สามารถส่งคำขอยืมได้"
                );

                unset($_SESSION["borrow_error"]);
                ?>
            </div>

        <?php endif; ?>

        <div class="menu">

            <!-- รายการหนังสือ -->
            <div class="menu-card">
                <h3>รายการหนังสือ</h3>
                <p>ค้นหาและเลือกหนังสือที่ต้องการยืม</p>
                <a href="books.php">ดูหนังสือ</a>
            </div>

            <!-- หนังสือที่กำลังยืม -->
            <div class="menu-card">
                <h3>หนังสือที่กำลังยืม</h3>
                <p>ตรวจสอบรายการหนังสือที่ได้รับอนุมัติแล้ว</p>
                <a href="my_borrow.php">ดูรายการยืม</a>
            </div>

            <!-- คำขอยืม -->
            <div class="menu-card">
                <h3>คำขอยืมหนังสือ</h3>
                <p>ตรวจสอบคำขอที่รออนุมัติและผลการอนุมัติ</p>
                <a href="my_requests.php">ตรวจสอบคำขอ</a>
            </div>

            <!-- ประวัติการยืม-คืน -->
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
