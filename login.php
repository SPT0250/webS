
<?php
session_start();
require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // รับข้อมูลจากฟอร์ม Login
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // ค้นหาชื่อผู้ใช้ในฐานข้อมูล
    $sql = "SELECT 
            id,
            fullname,
            username,
            email,
            `PASSWORD` AS password,
            role
        FROM users
        WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$username]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $error = "ไม่พบชื่อผู้ใช้นี้ในฐานข้อมูล";

} elseif (!password_verify($password, $user["password"])) {
    $error = "รหัสผ่านไม่ถูกต้อง";

} else {
    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["fullname"] = $user["fullname"];
    $_SESSION["username"] = $user["username"];
    $_SESSION["role"] = $user["role"];

    if ($user["role"] == "admin") {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/home.php");
    }

    exit();
}

    // ตรวจสอบชื่อผู้ใช้และรหัสผ่าน
    if (!$user) {
        $error = "ไม่พบชื่อผู้ใช้นี้ในฐานข้อมูล";

    } elseif (!password_verify($password, $user["password"])) {
        $error = "พบชื่อผู้ใช้แล้ว แต่รหัสผ่านไม่ถูกต้อง";

    } else {

        // สร้าง Session หลังเข้าสู่ระบบสำเร็จ
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["fullname"] = $user["fullname"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];

        // แยกหน้า Admin และ User
        if ($user["role"] == "admin") {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: user/home.php");
        }

        exit();
    }
}
?>



<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ</title>
    <link rel="stylesheet" href="css/login.css">
</head>

<body>

    <div class="login-container">

        <h2>เข้าสู่ระบบ</h2>
        <p>ระบบยืม-คืนหนังสือ</p>

        <?php if ($error != ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label>ชื่อผู้ใช้</label>
            <input type="text" name="username"
                   placeholder="กรอกชื่อผู้ใช้" required>

            <label>รหัสผ่าน</label>
            <input type="password" name="password"
                   placeholder="กรอกรหัสผ่าน" required>

            <button type="submit">เข้าสู่ระบบ</button>

        </form>

        <div class="register-link">
            ยังไม่มีบัญชี?
            <a href="register.php">สมัครสมาชิก</a>
        </div>

    </div>

</body>
</html>