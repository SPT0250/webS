
    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    session_start();
    require_once "config/database.php";

    $error = "";
    $success = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        // รับข้อมูลจากฟอร์ม
        $fullname = trim($_POST["fullname"]);
        $username = trim($_POST["username"]);
        $email = trim($_POST["email"]);
        $password = $_POST["password"];
        $confirm_password = $_POST["confirm_password"];

        // ตรวจสอบข้อมูล
        if ($fullname == "" || $username == "" || $email == "" || $password == "") {
            $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "รูปแบบอีเมลไม่ถูกต้อง";

        } elseif ($password !== $confirm_password) {
            $error = "รหัสผ่านไม่ตรงกัน";

        } else {

            // ตรวจสอบชื่อผู้ใช้ซ้ำ
            $check = $conn->prepare(
                "SELECT id FROM users WHERE username = ?"
            );
            $check->execute([$username]);

            if ($check->rowCount() > 0) {
                $error = "ชื่อผู้ใช้นี้มีอยู่แล้ว";

            } else {

                // เข้ารหัสรหัสผ่าน
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // บันทึกข้อมูลสมาชิก
                // บันทึกข้อมูลสมาชิก โดยกำหนดสิทธิ์เป็น User
                $sql = "INSERT INTO users
                (fullname, username, email, password, role)
                VALUES (?, ?, ?, ?, 'member')";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $fullname,
                    $username,
                    $email,
                    $hashed_password
            ]);

                $success = "สมัครสมาชิกสำเร็จ สามารถเข้าสู่ระบบได้แล้ว";
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>สมัครสมาชิก</title>
        <link rel="stylesheet" href="css/register.css">
    </head>

    <body>

        <div class="register-container">

            <h2>สมัครสมาชิก</h2>
            <p>สร้างบัญชีเพื่อเข้าใช้งานระบบยืม-คืนหนังสือ</p>

            <?php if ($error != ""): ?>
                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success != ""): ?>
                <div class="success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <label>ชื่อ-นามสกุล</label>
                <input type="text" name="fullname" placeholder="กรอกชื่อ-นามสกุล" required>

                <label>ชื่อผู้ใช้</label>
                <input type="text" name="username" placeholder="กรอกชื่อผู้ใช้" required>

                <label>อีเมล</label>
                <input type="email" name="email" placeholder="กรอกอีเมล" required>

                <label>รหัสผ่าน</label>
                <input type="password" name="password" placeholder="กรอกรหัสผ่าน" required>

                <label>ยืนยันรหัสผ่าน</label>
                <input type="password" name="confirm_password" placeholder="กรอกรหัสผ่านอีกครั้ง" required>

                <button type="submit">สมัครสมาชิก</button>

            </form>

            <div class="login-link">
                มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a>
            </div>

        </div>

    </body>
    </html>