
<?php
// ตรวจสอบสิทธิ์สมาชิก
require_once "../config/user_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

$user_id = $_SESSION["user_id"];

// สร้าง CSRF Token
if (empty($_SESSION["return_csrf"])) {
    $_SESSION["return_csrf"] = bin2hex(random_bytes(32));
}

// เมื่อสมาชิกกดแจ้งคืนหนังสือ
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["return_book"])) {

    // ตรวจสอบ CSRF Token
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["return_csrf"], $_POST["csrf_token"])
    ) {
        die("คำขอไม่ถูกต้อง");
    }

    $borrowing_id = (int)($_POST["borrowing_id"] ?? 0);

    // เปลี่ยนสถานะเป็นรอ Admin ตรวจสอบการคืน
    $sql = "UPDATE borrowings
            SET status = 'return_requested'
            WHERE id = :id
            AND user_id = :user_id
            AND status = 'borrowed'";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ":id" => $borrowing_id,
        ":user_id" => $user_id
    ]);

    if ($stmt->rowCount() > 0) {
        header("Location: history.php?return=success");
        exit;
    } else {
        header("Location: history.php?return=error");
        exit;
    }
}

// ดึงประวัติการยืมและคืนหนังสือ
$sql = "SELECT
            borrowings.id,
            borrowings.borrow_date,
            borrowings.due_date,
            borrowings.return_date,
            borrowings.status,
            books.title,
            books.author,
            books.category,
            books.image
        FROM borrowings
        INNER JOIN books ON borrowings.book_id = books.id
        WHERE borrowings.user_id = :user_id
        AND borrowings.status IN ('borrowed', 'return_requested', 'returned')
        ORDER BY borrowings.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([":user_id" => $user_id]);
$histories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับจำนวนแต่ละสถานะ
$borrowed_count = 0;
$return_requested_count = 0;
$returned_count = 0;

foreach ($histories as $item) {
    if ($item["status"] === "borrowed") {
        $borrowed_count++;
    } elseif ($item["status"] === "return_requested") {
        $return_requested_count++;
    } elseif ($item["status"] === "returned") {
        $returned_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการยืมและคืนหนังสือ</title>
    <link rel="stylesheet" href="css/history.css">
</head>
<body>

<div class="container">

    <h1>ประวัติการยืมและคืนหนังสือ</h1>
    <p class="subtitle">ตรวจสอบรายการยืมและสถานะการคืนหนังสือของคุณ</p>

    <?php if (isset($_GET["return"]) && $_GET["return"] === "success"): ?>
        <div class="alert success">
            แจ้งคืนหนังสือเรียบร้อยแล้ว กรุณารอ Admin ตรวจสอบ
        </div>
    <?php elseif (isset($_GET["return"]) && $_GET["return"] === "error"): ?>
        <div class="alert error">
            ไม่สามารถแจ้งคืนหนังสือได้ กรุณาลองใหม่อีกครั้ง
        </div>
    <?php endif; ?>

    <!-- สรุปจำนวนรายการ -->
    <div class="summary">

        <div class="summary-card">
            <h3>กำลังยืม</h3>
            <p><?= $borrowed_count ?></p>
        </div>

        <div class="summary-card">
            <h3>รอตรวจสอบการคืน</h3>
            <p><?= $return_requested_count ?></p>
        </div>

        <div class="summary-card">
            <h3>คืนแล้ว</h3>
            <p><?= $returned_count ?></p>
        </div>

    </div>

    <!-- รายการประวัติ -->
    <div class="history-list">

        <?php if (count($histories) > 0): ?>

            <?php foreach ($histories as $item): ?>

                <div class="history-card">

                    <div class="book-image">
                        <?php if (!empty($item["image"])): ?>
                            <img
                                src="../uploads/books/<?= htmlspecialchars($item["image"]) ?>"
                                alt="ปกหนังสือ"
                            >
                        <?php else: ?>
                            <div class="no-image">ไม่มีรูปภาพ</div>
                        <?php endif; ?>
                    </div>

                    <div class="book-info">

                        <h2><?= htmlspecialchars($item["title"]) ?></h2>

                        <p>
                            ผู้แต่ง:
                            <?= htmlspecialchars($item["author"]) ?>
                        </p>

                        <p>
                            หมวดหมู่:
                            <?= htmlspecialchars($item["category"]) ?>
                        </p>

                        <p>
                            วันที่ยืม:
                            <?= $item["borrow_date"] ?: "-" ?>
                        </p>

                        <p>
                            กำหนดคืน:
                            <?= $item["due_date"] ?: "-" ?>
                        </p>

                        <?php if ($item["status"] === "borrowed"): ?>

                            <span class="status borrowed">
                                กำลังยืม
                            </span>

                            <form method="POST" class="return-form"
                                  onsubmit="return confirm('คุณต้องการแจ้งคืนหนังสือเล่มนี้ใช่หรือไม่?')">

                                <input type="hidden" name="borrowing_id"
                                       value="<?= $item["id"] ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION["return_csrf"]) ?>">

                                <button type="submit" name="return_book"
                                        class="btn-return">
                                    แจ้งคืนหนังสือ
                                </button>

                            </form>

                        <?php elseif ($item["status"] === "return_requested"): ?>

                            <span class="status waiting">
                                รอ Admin ตรวจสอบการคืน
                            </span>

                        <?php elseif ($item["status"] === "returned"): ?>

                            <span class="status returned">
                                คืนหนังสือแล้ว
                            </span>

                            <p>
                                วันที่คืน:
                                <?= $item["return_date"] ?: "-" ?>
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-data">
                <h2>ยังไม่มีประวัติการยืมหนังสือ</h2>
                <p>เมื่อคุณยืมหนังสือ รายการจะแสดงที่หน้านี้</p>
                <a href="books.php">ไปเลือกหนังสือ</a>
            </div>

        <?php endif; ?>

    </div>

    <a href="home.php" class="back-btn">กลับหน้าหลัก</a>

</div>

</body>
</html>
            