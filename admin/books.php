
<?php
// ตรวจสอบสิทธิ์ Admin
require_once "../config/admin_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// รับคำค้นหา
$search = trim($_GET["search"] ?? "");

// คำสั่ง SQL ดึงข้อมูลหนังสือ
$sql = "SELECT * FROM books
        WHERE title LIKE :search1
        OR author LIKE :search2
        OR category LIKE :search3
        ORDER BY id DESC";

// เตรียมคำสั่ง SQL
$stmt = $conn->prepare($sql);

// ส่งค่าค้นหา
$keyword = "%" . $search . "%";

$stmt->execute([
    ":search1" => $keyword,
    ":search2" => $keyword,
    ":search3" => $keyword
]);

// รับผลลัพธ์ทั้งหมด
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>รายการหนังสือ | Admin</title>

    <link rel="stylesheet" href="css/books.css">
</head>

<body>

<div class="container">

    <!-- กลับหน้าหลัก -->
    <a href="dashboard.php" class="back">
        ← กลับหน้าหลัก Admin
    </a>

    <!-- ส่วนหัว -->
    <div class="header">

        <h1>รายการหนังสือ</h1>

        <a href="add_book.php" class="btn btn-add">
            + เพิ่มหนังสือ
        </a>

    </div>

    <!-- ช่องค้นหาหนังสือ -->
    <form method="GET" class="search-box">

        <input
            type="text"
            name="search"
            placeholder="ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">ค้นหา</button>

    </form>

    <!-- ตารางรายการหนังสือ -->
    <table>

        <thead>
            <tr>
                <th>รูปปก</th>
                <th>รหัส</th>
                <th>ชื่อหนังสือ</th>
                <th>ผู้แต่ง</th>
                <th>หมวดหมู่</th>
                <th>จำนวนทั้งหมด</th>
                <th>พร้อมให้ยืม</th>
                <th>จัดการ</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($result) > 0): ?>

                <?php foreach ($result as $book): ?>

                    <tr>

                        <!-- แสดงรูปปกหนังสือ -->
                        <td class="image-cell">

                            <?php
                            $imageName = $book["image"] ?? "";

                            $imagePath = __DIR__ . "/../uploads/books/" . $imageName;

                            $imageUrl = "../uploads/books/" . rawurlencode($imageName);
                            ?>

                            <?php if (
                                $imageName != "" &&
                                is_file($imagePath)
                            ): ?>

                                <img
                                    src="<?php echo htmlspecialchars($imageUrl); ?>"
                                    class="book-cover"
                                    alt="ปกหนังสือ"
                                >

                            <?php else: ?>

                                <div class="no-image">
                                    ไม่มีรูป
                                </div>

                            <?php endif; ?>

                        </td>

                        <!-- รหัส -->
                        <td>
                            <?php echo htmlspecialchars($book["id"]); ?>
                        </td>

                        <!-- ชื่อหนังสือ -->
                        <td>
                            <?php echo htmlspecialchars($book["title"]); ?>
                        </td>

                        <!-- ผู้แต่ง -->
                        <td>
                            <?php echo htmlspecialchars($book["author"] ?? ""); ?>
                        </td>

                        <!-- หมวดหมู่ -->
                        <td>
                            <?php echo htmlspecialchars($book["category"] ?? ""); ?>
                        </td>

                        <!-- จำนวนทั้งหมด -->
                        <td>
                            <?php echo htmlspecialchars($book["total_copies"]); ?>
                        </td>

                        <!-- จำนวนพร้อมให้ยืม -->
                        <td>
                            <?php echo htmlspecialchars($book["available_copies"]); ?>
                        </td>

                        <!-- ปุ่มจัดการ -->
                        <td>
                            <a
                                href="edit_book.php?id=<?php echo urlencode($book['id']); ?>"
                                class="btn btn-edit"
                            >
                                แก้ไข
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="empty">
                        ไม่พบรายการหนังสือ
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

</body>
</html>

<?php
// ปิด Cursor ของ PDO
$stmt->closeCursor();
?>
