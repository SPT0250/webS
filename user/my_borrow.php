
<?php
// ตรวจสอบสิทธิ์สมาชิก
require_once "../config/user_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// รับ ID สมาชิกที่เข้าสู่ระบบ
$user_id = $_SESSION["user_id"];

// ดึงรายการหนังสือที่กำลังยืม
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
    AND borrowings.status IN ('pending', 'borrowed')
    ORDER BY borrowings.id DESC
";

$stmt = $conn->prepare($sql);

$stmt->execute([
    "user_id" => $user_id
]);

$borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>หนังสือที่กำลังยืม</title>

    <link rel="stylesheet" href="css/my_borrow.css">
</head>
<body>

<div class="container">

    <!-- ส่วนหัว -->
    <div class="header">

        <div>
            <h1>หนังสือที่กำลังยืม</h1>
            <p>รายการหนังสือที่คุณกำลังยืมอยู่</p>
        </div>

        <a href="home.php" class="btn-back">
            กลับหน้าหลัก
        </a>

    </div>

    <!-- จำนวนหนังสือ -->
    <div class="book-count">
        พบหนังสือที่กำลังยืมทั้งหมด
        <span><?php echo count($borrowings); ?></span>
        รายการ
    </div>

    <!-- รายการหนังสือ -->
    <div class="book-list">

        <?php if (count($borrowings) > 0): ?>

            <?php foreach ($borrowings as $book): ?>

                <?php
                // ตรวจสอบสถานะเกินกำหนดคืน
                $today = date("Y-m-d");

                $isOverdue = (
                    $book["status"] === "borrowed" &&
                    !empty($book["due_date"]) &&
                    $book["due_date"] < $today
                );
                ?>

                <div class="book-card">

                    <!-- รูปปกหนังสือ -->
                    <div class="book-image">

                        <?php if (!empty($book["image"])): ?>

                            <img
                                src="../uploads/books/<?php echo htmlspecialchars($book["image"]); ?>"
                                alt="<?php echo htmlspecialchars($book["title"]); ?>"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                ไม่มีรูปปก
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- รายละเอียดหนังสือ -->
                    <div class="book-info">

                        <h3>
                            <?php echo htmlspecialchars($book["title"]); ?>
                        </h3>

                        <p>
                            ผู้แต่ง:
                            <?php echo htmlspecialchars($book["author"]); ?>
                        </p>

                        <p>
                            หมวดหมู่:
                            <?php echo htmlspecialchars($book["category"]); ?>
                        </p>

                        <p>
                            วันที่ยืม:
                            <?php
                            echo !empty($book["borrow_date"])
                                ? date("d/m/Y", strtotime($book["borrow_date"]))
                                : "-";
                            ?>
                        </p>

                        <p>
                            กำหนดคืน:
                            <?php
                            echo !empty($book["due_date"])
                                ? date("d/m/Y", strtotime($book["due_date"]))
                                : "-";
                            ?>
                        </p>

                        <!-- สถานะหนังสือ -->
                        <div class="book-status">

                            <?php if ($book["status"] === "pending"): ?>

                                <span class="status-pending">
                                    รออนุมัติ
                                </span>

                            <?php elseif ($isOverdue): ?>

                                <span class="status-overdue">
                                    เกินกำหนดคืน
                                </span>

                            <?php else: ?>

                                <span class="status-borrowed">
                                    กำลังยืม
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-data">

                <h3>ยังไม่มีหนังสือที่กำลังยืม</h3>

                <p>คุณยังไม่มีรายการยืมหนังสือในขณะนี้</p>

                <a href="books.php" class="btn-browse">
                    เลือกดูหนังสือ
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
