
<?php
// ตรวจสอบสิทธิ์ Admin
require_once "../config/admin_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// สร้าง Token ป้องกัน CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// รับคำค้นหา
$search = trim($_GET["search"] ?? "");

// ตัวแปรแจ้งเตือน
$error = "";

// =====================================
// ระบบลบสมาชิก
// =====================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_member"])) {

    // ตรวจสอบ Token
    if (
        !hash_equals(
            $_SESSION["csrf_token"],
            $_POST["csrf_token"] ?? ""
        )
    ) {
        $error = "คำขอไม่ถูกต้อง กรุณาลองใหม่";

    } else {

        $memberId = filter_var(
            $_POST["member_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        // ตรวจสอบ ID สมาชิก
        if (!$memberId || $memberId <= 0) {

            $error = "ไม่พบรหัสสมาชิก";

        } elseif ($memberId == $_SESSION["user_id"]) {

            $error = "ไม่สามารถลบบัญชีของตัวเองได้";

        } else {

            try {

                // ลบเฉพาะบัญชี Member
                $sql = "DELETE FROM users
                        WHERE id = :id
                        AND role = 'member'";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":id" => $memberId
                ]);

                if ($stmt->rowCount() > 0) {

                    header("Location: members.php?success=delete");
                    exit;

                } else {

                    $error = "ไม่พบสมาชิก หรือไม่สามารถลบบัญชีนี้ได้";

                }

            } catch (PDOException $e) {

                $error = "ไม่สามารถลบสมาชิกได้ อาจมีข้อมูลที่เกี่ยวข้อง";

            }
        }
    }
}

// =====================================
// ระบบค้นหาและแสดงสมาชิก
// =====================================
$sql = "SELECT id, fullname, username, email, role, created_at
        FROM users
        WHERE fullname LIKE :search1
        OR username LIKE :search2
        OR email LIKE :search3
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);

$keyword = "%" . $search . "%";

$stmt->execute([
    ":search1" => $keyword,
    ":search2" => $keyword,
    ":search3" => $keyword
]);

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับจำนวนสมาชิก
$sqlCount = "SELECT COUNT(*) FROM users WHERE role = 'member'";
$totalMembers = $conn->query($sqlCount)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>จัดการสมาชิก | Admin</title>

    <link rel="stylesheet" href="css/users.css">
</head>

<body>

<div class="container">

    <!-- กลับหน้าหลัก -->
    <a href="dashboard.php" class="back">
        ← กลับหน้าหลัก Admin
    </a>

    <!-- ส่วนหัว -->
    <div class="header">

        <div>
            <h1>จัดการสมาชิก</h1>
            <p>จัดการข้อมูลสมาชิกภายในระบบ</p>
        </div>

        <div class="member-count">
            สมาชิกทั้งหมด
            <strong><?php echo $totalMembers; ?></strong>
            คน
        </div>

    </div>

    <!-- แจ้งเตือน -->
    <?php if ($error !== ""): ?>

        <div class="alert error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET["success"]) && $_GET["success"] === "delete"): ?>

        <div class="alert success">
            ลบสมาชิกเรียบร้อยแล้ว
        </div>

    <?php endif; ?>

    <!-- ช่องค้นหา -->
    <form method="GET" class="search-box">

        <input
            type="text"
            name="search"
            placeholder="ค้นหาชื่อ ชื่อผู้ใช้ หรืออีเมล"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">ค้นหา</button>

        <?php if ($search !== ""): ?>

            <a href="members.php" class="reset">
                ล้างค้นหา
            </a>

        <?php endif; ?>

    </form>

    <!-- ตารางสมาชิก -->
    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>ชื่อ-นามสกุล</th>
                    <th>ชื่อผู้ใช้</th>
                    <th>อีเมล</th>
                    <th>สิทธิ์</th>
                    <th>วันที่สมัคร</th>
                    <th>จัดการ</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($result) > 0): ?>

                    <?php foreach ($result as $member): ?>

                        <tr>

                            <!-- รหัสสมาชิก -->
                            <td>
                                <?php echo htmlspecialchars($member["id"]); ?>
                            </td>

                            <!-- ชื่อสมาชิก -->
                            <td>
                                <?php echo htmlspecialchars($member["fullname"]); ?>
                            </td>

                            <!-- ชื่อผู้ใช้ -->
                            <td>
                                <?php echo htmlspecialchars($member["username"]); ?>
                            </td>

                            <!-- อีเมล -->
                            <td>
                                <?php echo htmlspecialchars($member["email"]); ?>
                            </td>

                            <!-- สิทธิ์ -->
                            <td>

                                <?php if ($member["role"] === "admin"): ?>

                                    <span class="role admin">Admin</span>

                                <?php else: ?>

                                    <span class="role member">Member</span>

                                <?php endif; ?>

                            </td>

                            <!-- วันที่สมัคร -->
                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date("d/m/Y", strtotime($member["created_at"]))
                                );
                                ?>
                            </td>

                            <!-- จัดการ -->
                            <td>

                                <?php if ($member["role"] === "member"): ?>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('ยืนยันการลบสมาชิก <?php echo htmlspecialchars(addslashes($member["fullname"]), ENT_QUOTES); ?> หรือไม่?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="member_id"
                                            value="<?php echo htmlspecialchars($member["id"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_member"
                                            value="1"
                                            class="btn-delete"
                                        >
                                            ลบสมาชิก
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="protected">บัญชีผู้ดูแล</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            ไม่พบข้อมูลสมาชิก
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
