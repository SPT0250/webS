
<?php
// ตรวจสอบสิทธิ์สมาชิก
require_once "../config/user_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// ดึงหมวดหมู่หนังสือทั้งหมด
$categoryStmt = $conn->query("
    SELECT DISTINCT category
    FROM books
    WHERE category IS NOT NULL
    AND category != ''
    ORDER BY category ASC
");

$categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

// รับหมวดหมู่ที่เลือก
$category = trim($_GET["category"] ?? "");

// รับคำค้นหา
$search = trim($_GET["search"] ?? "");

// คำสั่ง SQL ดึงข้อมูลหนังสือ
$sql = "
    SELECT *
    FROM books
    WHERE 1=1
";

$params = [];

// ค้นหาจากชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่
if ($search !== "") {

    $sql .= "
        AND (
            title LIKE :search1
            OR author LIKE :search2
            OR category LIKE :search3
        )
    ";

    $keyword = "%" . $search . "%";

    $params["search1"] = $keyword;
    $params["search2"] = $keyword;
    $params["search3"] = $keyword;
}

// กรองตามหมวดหมู่ที่เลือก
if ($category !== "") {

    $sql .= " AND category = :category";

    $params["category"] = $category;
}

// เรียงลำดับหนังสือ
$sql .= " ORDER BY id DESC";

// เตรียมและประมวลผล SQL
$stmt = $conn->prepare($sql);
$stmt->execute($params);

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>รายการหนังสือ</title>

    <link rel="stylesheet" href="css/books.css">
</head>
<body>

<div class="container">

    <!-- ส่วนหัว -->
    <div class="header">
        <div>
            <h1>รายการหนังสือ</h1>
            <p>เลือกหนังสือที่ต้องการยืม</p>
        </div>

        <a href="home.php" class="btn-back">กลับหน้าหลัก</a>
    </div>

    <!-- ช่องค้นหาและเลือกหมวดหมู่ -->
    <form method="GET" class="search-form">

        <!-- ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่ -->
        <input
            type="text"
            name="search"
            placeholder="ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่..."
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <!-- เลือกหมวดหมู่ -->
        <select name="category">

            <option value="">ทุกหมวดหมู่</option>

            <?php foreach ($categories as $cat): ?>

                <option
                    value="<?php echo htmlspecialchars($cat); ?>"
                    <?php echo ($category === $cat) ? "selected" : ""; ?>
                >
                    <?php echo htmlspecialchars($cat); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- ปุ่มค้นหา -->
        <button type="submit">ค้นหา</button>

        <!-- ปุ่มล้างการค้นหา -->
        <a href="books.php" class="btn-clear">ล้าง</a>

    </form>

    <!-- จำนวนหนังสือ -->
    <div class="book-count">
        พบหนังสือทั้งหมด <?php echo count($books); ?> รายการ
    </div>

    <!-- แสดงรายการหนังสือ -->
    <div class="book-list">

        <?php if (count($books) > 0): ?>

            <?php foreach ($books as $book): ?>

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

                        <p class="available">
                            พร้อมให้ยืม:
                            <?php echo (int)$book["available_copies"]; ?>
                            เล่ม
                        </p>

                        <!-- ปุ่มยืมหนังสือ -->
                        <?php if ($book["available_copies"] > 0): ?>

                            <a
                                href="../borrow.php?id=<?php echo (int)$book["id"]; ?>"
                                class="btn-borrow"
                                onclick="return confirm('ยืนยันส่งคำขอยืมหนังสือเล่มนี้หรือไม่?');"
                            >
                                ส่งคำขอยืม
                            </a>

                        <?php else: ?>

                            <button class="btn-unavailable" disabled>
                                หนังสือหมด
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-data">
                ไม่พบหนังสือที่ค้นหา
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
