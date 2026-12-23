
<?php
// เปิดแสดงข้อผิดพลาดระหว่างพัฒนา
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ตรวจสอบสิทธิ์ Admin
require_once "../config/admin_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

$error = "";
$success = "";

// เก็บข้อมูลเดิมในฟอร์ม
$title = "";
$author = "";
$category = "";
$total_copies = "";

// เมื่อกดปุ่มบันทึก
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // รับข้อมูลจากฟอร์ม
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $total_copies = (int)($_POST["total_copies"] ?? 0);

    // ตรวจสอบข้อมูล
    if ($title == "" || $author == "" || $category == "") {

        $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";

    } elseif ($total_copies <= 0) {

        $error = "จำนวนหนังสือต้องมากกว่า 0";

    } elseif (!isset($_FILES["image"])) {

        $error = "กรุณาเลือกรูปปกหนังสือ";

    } elseif ($_FILES["image"]["error"] != UPLOAD_ERR_OK) {

        $error = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ";

    } elseif ($_FILES["image"]["size"] > 100 * 1024 * 1024) {

        $error = "รูปภาพต้องมีขนาดไม่เกิน 100 MB";

    } elseif (!is_uploaded_file($_FILES["image"]["tmp_name"])) {

        $error = "ไฟล์อัปโหลดไม่ถูกต้อง";

    } else {

        // ตรวจสอบว่าเป็นรูปภาพจริงหรือไม่
        $imageInfo = getimagesize($_FILES["image"]["tmp_name"]);

        if ($imageInfo === false) {

            $error = "ไฟล์ที่เลือกไม่ใช่รูปภาพ";

        } else {

            // ชนิดไฟล์ที่อนุญาต
            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $mime = $imageInfo["mime"];

            if (!isset($allowedTypes[$mime])) {

                $error = "รองรับเฉพาะ JPG, PNG และ WEBP";

            } else {

                // สร้างชื่อรูปภาพใหม่
                $extension = $allowedTypes[$mime];
                $imageName = bin2hex(random_bytes(16)) . "." . $extension;

                // กำหนดโฟลเดอร์เก็บรูป
                $uploadDir = __DIR__ . "/../uploads/books/";

                // สร้างโฟลเดอร์ถ้ายังไม่มี
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $imagePath = $uploadDir . $imageName;

                // ตรวจสอบโฟลเดอร์
                if (!is_dir($uploadDir) || !is_writable($uploadDir)) {

                    $error = "ไม่สามารถเข้าถึงโฟลเดอร์เก็บรูปภาพได้";

                } elseif (move_uploaded_file(
                    $_FILES["image"]["tmp_name"],
                    $imagePath
                )) {

                    try {

                        // คำสั่งเพิ่มข้อมูลหนังสือ
                        $sql = "INSERT INTO books
                        (
                            title,
                            author,
                            category,
                            total_copies,
                            available_copies,
                            image
                        )
                        VALUES
                        (
                            :title,
                            :author,
                            :category,
                            :total,
                            :available,
                            :image
                        )";

                        // เตรียม SQL
                        $stmt = $conn->prepare($sql);

                        // บันทึกข้อมูล
                        $stmt->execute([
                            ":title" => $title,
                            ":author" => $author,
                            ":category" => $category,
                            ":total" => $total_copies,
                            ":available" => $total_copies,
                            ":image" => $imageName
                        ]);

                        $success = "เพิ่มหนังสือเรียบร้อยแล้ว";

                        // ล้างข้อมูลหลังบันทึกสำเร็จ
                        $title = "";
                        $author = "";
                        $category = "";
                        $total_copies = "";

                    } catch (PDOException $e) {

                        // ลบรูปหากบันทึกฐานข้อมูลไม่สำเร็จ
                        if (file_exists($imagePath)) {
                            unlink($imagePath);
                        }

                        $error = "ไม่สามารถบันทึกข้อมูลหนังสือได้";
                    }

                } else {

                    $error = "ไม่สามารถอัปโหลดรูปภาพได้";

                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>เพิ่มหนังสือ | Admin</title>

    <!-- เรียกใช้งาน CSS -->
    <link rel="stylesheet" href="css/add_book.css">
</head>

<body>

<div class="container">

    <!-- กลับหน้ารายการหนังสือ -->
    <a href="books.php" class="back">
        ← กลับหน้ารายการหนังสือ
    </a>

    <div class="form-box">

        <h1>เพิ่มหนังสือ</h1>

        <p class="subtitle">
            กรอกข้อมูลหนังสือที่ต้องการเพิ่มเข้าสู่ระบบ
        </p>

        <!-- แสดงข้อความแจ้งเตือน -->
        <?php if ($error != ""): ?>

            <div class="alert error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <?php if ($success != ""): ?>

            <div class="alert success">
                <?php echo htmlspecialchars($success); ?>
            </div>

        <?php endif; ?>

        <!-- ฟอร์มเพิ่มหนังสือ -->
        <form method="POST" enctype="multipart/form-data">

            <!-- ชื่อหนังสือ -->
            <div class="form-group">

                <label>ชื่อหนังสือ</label>

                <input
                    type="text"
                    name="title"
                    placeholder="กรอกชื่อหนังสือ"
                    value="<?php echo htmlspecialchars($title); ?>"
                    required
                >

            </div>

            <!-- ผู้แต่ง -->
            <div class="form-group">

                <label>ผู้แต่ง</label>

                <input
                    type="text"
                    name="author"
                    placeholder="กรอกชื่อผู้แต่ง"
                    value="<?php echo htmlspecialchars($author); ?>"
                    required
                >

            </div>

            <!-- หมวดหมู่ -->
            <div class="form-group">

                <label>หมวดหมู่</label>

                <select name="category" required>

                    <option value="">-- เลือกหมวดหมู่ --</option>

                    <?php
                    $categories = [
                        "เทคโนโลยี",
                        "วิทยาศาสตร์",
                        "คณิตศาสตร์",
                        "ภาษา",
                        "วรรณกรรม",
                        "ประวัติศาสตร์",
                        "ธุรกิจ",
                        "ทั่วไป"
                    ];

                    foreach ($categories as $cat):
                    ?>

                        <option
                            value="<?php echo htmlspecialchars($cat); ?>"
                            <?php echo ($category == $cat) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($cat); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- จำนวนหนังสือ -->
            <div class="form-group">

                <label>จำนวนหนังสือทั้งหมด</label>

                <input
                    type="number"
                    name="total_copies"
                    min="1"
                    placeholder="กรอกจำนวนหนังสือ"
                    value="<?php echo htmlspecialchars((string)$total_copies); ?>"
                    required
                >

            </div>

            <!-- รูปปกหนังสือ -->
            <div class="form-group">

                <label>รูปปกหนังสือ</label>

                <input
                    type="file"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >

                <small>
                    รองรับ JPG, PNG, WEBP ขนาดไม่เกิน 100 MB
                </small>

            </div>

            <!-- ปุ่มบันทึก -->
            <button type="submit" class="btn-save">
                บันทึกหนังสือ
            </button>

            <!-- ปุ่มยกเลิก -->
            <a href="books.php" class="btn-cancel">
                ยกเลิก
            </a>

        </form>

    </div>

</div>

</body>
</html>
