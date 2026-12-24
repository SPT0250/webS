
<?php
// ตรวจสอบสิทธิ์สมาชิก
require_once "../config/user_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// รับ ID สมาชิกที่เข้าสู่ระบบ
$user_id = $_SESSION["user_id"];

// ดึงรายการคำขอยืมหนังสือของสมาชิก
$sql = "
    SELECT
        borrowings.id,
        borrowings.borrow_date,
        borrowings.due_date,
        borrowings.status,
        books.title,
        books.author,
        books.category,
        books.image
    FROM borrowings
    INNER JOIN books
        ON borrowings.book_id = books.id
    WHERE borrowings.user_id = :user_id
    ORDER BY borrowings.id DESC
";

$stmt = $conn->prepare($sql);

$stmt->execute([
    "user_id" => $user_id
]);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับจำนวนคำขอแต่ละสถานะ
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($requests as $request) {

    if ($request["status"] === "pending") {
        $pendingCount++;
    }

    if ($request["status"] === "borrowed") {
        $approvedCount++;
    }

    if ($request["status"] === "rejected") {
        $rejectedCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>คำขอขอยืมหนังสือ</title>

    <link rel="stylesheet" href="css/my_requests.css">
</head>
<body>

<div class="container">

    <!-- ส่วนหัว -->
    <div class="header">

        <div>
            <h1>คำขอขอยืมหนังสือ</h1>
            <p>ตรวจสอบสถานะคำขอยืมหนังสือของคุณ</p>
        </div>

        <a href="home.php" class="btn-back">
            กลับหน้าหลัก
        </a>

    </div>

    <!-- สรุปจำนวนคำขอ -->
    <div class="summary">

        <div class="summary-card">
            <h3>คำขอทั้งหมด</h3>
            <p><?php echo count($requests); ?></p>
        </div>

        <div class="summary-card pending-box">
            <h3>รออนุมัติ</h3>
            <p><?php echo $pendingCount; ?></p>
        </div>

        <div class="summary-card approved-box">
            <h3>อนุมัติแล้ว</h3>
            <p><?php echo $approvedCount; ?></p>
        </div>

        <div class="summary-card rejected-box">
            <h3>ไม่อนุมัติ</h3>
            <p><?php echo $rejectedCount; ?></p>
        </div>

    </div>

    <!-- จำนวนรายการ -->
    <div class="request-count">
        รายการคำขอทั้งหมด <?php echo count($requests); ?> รายการ
    </div>

    <!-- รายการคำขอ -->
    <div class="request-list">

        <?php if (count($requests) > 0): ?>

            <?php foreach ($requests as $request): ?>

                <div class="request-card">

                    <!-- รูปปกหนังสือ -->
                    <div class="book-image">

                        <?php if (!empty($request["image"])): ?>

                            <img
                                src="../uploads/books/<?php echo htmlspecialchars($request["image"]); ?>"
                                alt="<?php echo htmlspecialchars($request["title"]); ?>"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                ไม่มีรูปปก
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- รายละเอียดหนังสือ -->
                    <div class="request-info">

                        <h3>
                            <?php echo htmlspecialchars($request["title"]); ?>
                        </h3>

                        <p>
                            ผู้แต่ง:
                            <?php echo htmlspecialchars($request["author"]); ?>
                        </p>

                        <p>
                            หมวดหมู่:
                            <?php echo htmlspecialchars($request["category"]); ?>
                        </p>

                        <p>
                            รหัสคำขอ:
                            #<?php echo (int)$request["id"]; ?>
                        </p>

                        <?php if ($request["status"] === "pending"): ?>

                            <div class="status status-pending">
                                รอ Admin อนุมัติ
                            </div>

                            <p class="status-detail">
                                ส่งคำขอเรียบร้อยแล้ว กรุณารอการตรวจสอบ
                            </p>

                        <?php elseif ($request["status"] === "borrowed"): ?>

                            <div class="status status-approved">
                                อนุมัติแล้ว
                            </div>

                            <p>
                                วันที่ยืม:
                                <?php
                                echo !empty($request["borrow_date"])
                                    ? date("d/m/Y", strtotime($request["borrow_date"]))
                                    : "-";
                                ?>
                            </p>

                            <p>
                                กำหนดคืน:
                                <?php
                                echo !empty($request["due_date"])
                                    ? date("d/m/Y", strtotime($request["due_date"]))
                                    : "-";
                                ?>
                            </p>

                        <?php elseif ($request["status"] === "rejected"): ?>

                            <div class="status status-rejected">
                                ไม่อนุมัติ
                            </div>

                            <p class="status-detail">
                                คำขอยืมหนังสือไม่ได้รับการอนุมัติ
                            </p>

                        <?php elseif ($request["status"] === "returned"): ?>

                            <div class="status status-returned">
                                คืนหนังสือแล้ว
                            </div>

                            <p class="status-detail">
                                รายการยืมนี้เสร็จสิ้นแล้ว
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <!-- ไม่มีคำขอ -->
            <div class="no-data">

                <h3>ยังไม่มีคำขอยืมหนังสือ</h3>

                <p>
                    คุณยังไม่ได้ส่งคำขอยืมหนังสือ
                </p>

                <a href="books.php" class="btn-browse">
                    เลือกดูหนังสือ
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
