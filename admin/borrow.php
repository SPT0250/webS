
<?php
// ตรวจสอบสิทธิ์ Admin
require_once "../config/admin_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// สร้าง CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

// รับคำค้นหา
$search = trim($_GET["search"] ?? "");

// --------------------------------------
// อนุมัติหรือปฏิเสธคำขอยืม
// --------------------------------------
if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && (isset($_POST["approve_book"]) || isset($_POST["reject_book"]))
) {

    // ตรวจสอบ CSRF Token
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "คำขอไม่ถูกต้อง กรุณาลองใหม่";

    } else {

        $borrowingId = filter_var(
            $_POST["borrowing_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if (!$borrowingId) {
            $error = "ไม่พบรหัสรายการยืม";

        } else {

            try {
                // เริ่ม Transaction
                $conn->beginTransaction();

                // ตรวจสอบรายการคำขอ
                $stmt = $conn->prepare("
                    SELECT id, book_id, status
                    FROM borrowings
                    WHERE id = :id
                    FOR UPDATE
                ");

                $stmt->execute(["id" => $borrowingId]);
                $request = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$request || $request["status"] !== "pending") {
                    throw new Exception("รายการนี้ไม่ได้อยู่ในสถานะรออนุมัติ");
                }

                // ------------------------------
                // กรณีอนุมัติ
                // ------------------------------
                if (isset($_POST["approve_book"])) {

                    // ตรวจสอบจำนวนหนังสือ
                    $stmt = $conn->prepare("
                        SELECT available_copies
                        FROM books
                        WHERE id = :id
                        FOR UPDATE
                    ");

                    $stmt->execute(["id" => $request["book_id"]]);
                    $book = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$book || $book["available_copies"] <= 0) {
                        throw new Exception("หนังสือไม่มีจำนวนพร้อมให้ยืมแล้ว");
                    }

                    // เปลี่ยนสถานะและกำหนดวันยืม 7 วัน
                    $stmt = $conn->prepare("
                        UPDATE borrowings
                        SET status = 'borrowed',
                            borrow_date = CURDATE(),
                            due_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                        WHERE id = :id
                    ");

                    $stmt->execute(["id" => $borrowingId]);

                    // ลดจำนวนหนังสือที่พร้อมให้ยืม
                    $stmt = $conn->prepare("
                        UPDATE books
                        SET available_copies = available_copies - 1
                        WHERE id = :id
                        AND available_copies > 0
                    ");

                    $stmt->execute(["id" => $request["book_id"]]);

                    if ($stmt->rowCount() !== 1) {
                        throw new Exception("ไม่สามารถตัดจำนวนหนังสือได้");
                    }

                } else {

                    // ------------------------------
                    // กรณีปฏิเสธ
                    // ------------------------------
                    $stmt = $conn->prepare("
                        UPDATE borrowings
                        SET status = 'rejected'
                        WHERE id = :id
                    ");

                    $stmt->execute(["id" => $borrowingId]);
                }

                // ยืนยัน Transaction
                $conn->commit();

                header("Location: borrow.php?success=update");
                exit;

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

// --------------------------------------
// บันทึกการคืนหนังสือ
// --------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["return_book"])) {

    // ตรวจสอบ CSRF Token
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "คำขอไม่ถูกต้อง กรุณาลองใหม่";

    } else {

        $borrowingId = filter_var(
            $_POST["borrowing_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if (!$borrowingId) {
            $error = "ไม่พบรหัสรายการยืม";

        } else {

            try {
                // เริ่ม Transaction
                $conn->beginTransaction();

                // ตรวจสอบรายการยืม
                $stmt = $conn->prepare("
                    SELECT id, book_id, status
                    FROM borrowings
                    WHERE id = :id
                    FOR UPDATE
                ");

                $stmt->execute(["id" => $borrowingId]);
                $borrowing = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$borrowing || $borrowing["status"] !== "borrowed") {
                    throw new Exception("รายการนี้ไม่อยู่ในสถานะกำลังยืม");
                }

                // เปลี่ยนสถานะเป็นคืนแล้ว
                $stmt = $conn->prepare("
                    UPDATE borrowings
                    SET status = 'returned',
                        return_date = CURDATE()
                    WHERE id = :id
                ");

                $stmt->execute(["id" => $borrowingId]);

                // เพิ่มจำนวนหนังสือที่พร้อมให้ยืม
                $stmt = $conn->prepare("
                    UPDATE books
                    SET available_copies = LEAST(
                        total_copies,
                        available_copies + 1
                    )
                    WHERE id = :book_id
                ");

                $stmt->execute([
                    "book_id" => $borrowing["book_id"]
                ]);

                // ยืนยัน Transaction
                $conn->commit();

                header("Location: borrowings.php?success=return");
                exit;

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

// --------------------------------------
// ค้นหาและแสดงรายการยืม-คืน
// --------------------------------------
$sql = "
    SELECT
        borrowings.id,
        borrowings.borrow_date,
        borrowings.due_date,
        borrowings.return_date,
        borrowings.status,
        users.fullname,
        users.username,
        books.title,
        books.author
    FROM borrowings
    INNER JOIN users ON borrowings.user_id = users.id
    INNER JOIN books ON borrowings.book_id = books.id
    WHERE users.fullname LIKE :search1
       OR users.username LIKE :search2
       OR books.title LIKE :search3
    ORDER BY borrowings.id DESC
";

$stmt = $conn->prepare($sql);

$keyword = "%" . $search . "%";

$stmt->execute([
    "search1" => $keyword,
    "search2" => $keyword,
    "search3" => $keyword
]);

$borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------
// นับจำนวนรายการแต่ละสถานะ
// --------------------------------------

// กำลังยืม
$stmt = $conn->query("
    SELECT COUNT(*)
    FROM borrowings
    WHERE status = 'borrowed'
");
$borrowedCount = $stmt->fetchColumn();

// คืนแล้ว
$stmt = $conn->query("
    SELECT COUNT(*)
    FROM borrowings
    WHERE status = 'returned'
");
$returnedCount = $stmt->fetchColumn();

// รออนุมัติ
$stmt = $conn->query("
    SELECT COUNT(*)
    FROM borrowings
    WHERE status = 'pending'
");
$pendingCount = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>จัดการรายการยืม-คืน</title>

    <link rel="stylesheet" href="css/borrow.css">
</head>
<body>

<div class="container">

    <!-- ส่วนหัว -->
    <div class="header">
        <h1>จัดการรายการยืม-คืน</h1>
        <a href="dashboard.php" class="btn-back">กลับหน้าหลัก</a>
    </div>

    <!-- สรุปจำนวนรายการ -->
    <div class="summary">

        <div class="summary-card">
            <h3>รออนุมัติ</h3>
            <p><?php echo $pendingCount; ?> รายการ</p>
        </div>

        <div class="summary-card">
            <h3>กำลังยืม</h3>
            <p><?php echo $borrowedCount; ?> รายการ</p>
        </div>

        <div class="summary-card">
            <h3>คืนแล้ว</h3>
            <p><?php echo $returnedCount; ?> รายการ</p>
        </div>

    </div>

    <!-- แจ้งเตือน -->
    <?php if ($error): ?>
        <div class="alert error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["success"]) && $_GET["success"] === "update"): ?>
        <div class="alert success">
            ดำเนินการจัดการคำขอยืมเรียบร้อยแล้ว
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["success"]) && $_GET["success"] === "return"): ?>
        <div class="alert success">
            บันทึกการคืนหนังสือเรียบร้อยแล้ว
        </div>
    <?php endif; ?>

    <!-- ค้นหารายการ -->
    <form method="GET" class="search-form">

        <input
            type="text"
            name="search"
            placeholder="ค้นหาชื่อสมาชิกหรือชื่อหนังสือ..."
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">ค้นหา</button>

        <a href="borrowings.php" class="btn-clear">ล้าง</a>

    </form>

    <!-- ตารางรายการยืม-คืน -->
    <div class="table-wrapper">

        <table>
            <thead>
                <tr>
                    <th>รหัส</th>
                    <th>สมาชิก</th>
                    <th>หนังสือ</th>
                    <th>วันที่ยืม</th>
                    <th>กำหนดคืน</th>
                    <th>วันที่คืน</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($borrowings) > 0): ?>

                <?php foreach ($borrowings as $row): ?>

                    <?php
                    // ตรวจสอบสถานะเกินกำหนดคืน
                    $isOverdue = (
                        $row["status"] === "borrowed"
                        && !empty($row["due_date"])
                        && strtotime($row["due_date"]) < strtotime(date("Y-m-d"))
                    );
                    ?>

                    <tr>

                        <td>
                            <?php echo $row["id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["fullname"]); ?>
                            <small>
                                (@<?php echo htmlspecialchars($row["username"]); ?>)
                            </small>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["title"]); ?>
                            <small>
                                <?php echo htmlspecialchars($row["author"]); ?>
                            </small>
                        </td>

                        <!-- วันที่ยืม -->
                        <td>
                            <?php
                            echo !empty($row["borrow_date"])
                                ? date("d/m/Y", strtotime($row["borrow_date"]))
                                : "-";
                            ?>
                        </td>

                        <!-- กำหนดคืน -->
                        <td>
                            <?php
                            echo !empty($row["due_date"])
                                ? date("d/m/Y", strtotime($row["due_date"]))
                                : "-";
                            ?>
                        </td>

                        <!-- วันที่คืน -->
                        <td>
                            <?php
                            echo !empty($row["return_date"])
                                ? date("d/m/Y", strtotime($row["return_date"]))
                                : "-";
                            ?>
                        </td>

                        <!-- สถานะ -->
                        <td>

                            <?php if ($row["status"] === "pending"): ?>

                                <span class="status pending">
                                    รออนุมัติ
                                </span>

                            <?php elseif ($row["status"] === "rejected"): ?>

                                <span class="status rejected">
                                    ถูกปฏิเสธ
                                </span>

                            <?php elseif ($row["status"] === "returned"): ?>

                                <span class="status returned">
                                    คืนแล้ว
                                </span>

                            <?php elseif ($isOverdue): ?>

                                <span class="status overdue">
                                    เกินกำหนด
                                </span>

                            <?php else: ?>

                                <span class="status borrowed">
                                    กำลังยืม
                                </span>

                            <?php endif; ?>

                        </td>

                        <!-- จัดการรายการ -->
                        <td>

                            <?php if ($row["status"] === "pending"): ?>

                                <!-- ปุ่มอนุมัติ -->
                                <form method="POST"
                                    class="action-form"
                                    onsubmit="return confirm('ยืนยันอนุมัติคำขอยืมนี้หรือไม่?');">

                                    <input type="hidden"
                                        name="borrowing_id"
                                        value="<?php echo $row["id"]; ?>">

                                    <input type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <button
                                        type="submit"
                                        name="approve_book"
                                        class="btn-approve">
                                        อนุมัติ
                                    </button>

                                </form>

                                <!-- ปุ่มปฏิเสธ -->
                                <form method="POST"
                                    class="action-form"
                                    onsubmit="return confirm('ยืนยันปฏิเสธคำขอยืมนี้หรือไม่?');">

                                    <input type="hidden"
                                        name="borrowing_id"
                                        value="<?php echo $row["id"]; ?>">

                                    <input type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <button
                                        type="submit"
                                        name="reject_book"
                                        class="btn-reject">
                                        ปฏิเสธ
                                    </button>

                                </form>

                            <?php elseif ($row["status"] === "borrowed"): ?>

                                <!-- ปุ่มบันทึกการคืน -->
                                <form method="POST"
                                    onsubmit="return confirm('ยืนยันการคืนหนังสือรายการนี้หรือไม่?');">

                                    <input type="hidden"
                                        name="borrowing_id"
                                        value="<?php echo $row["id"]; ?>">

                                    <input type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <button
                                        type="submit"
                                        name="return_book"
                                        class="btn-return">
                                        บันทึกการคืน
                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="completed">
                                    เสร็จสิ้น
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="no-data">
                        ไม่พบรายการยืม-คืนหนังสือ
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
