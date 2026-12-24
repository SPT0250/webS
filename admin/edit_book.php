
<?php
// ตรวจสอบสิทธิ์ Admin
require_once "../config/admin_auth.php";

// เชื่อมต่อฐานข้อมูล
require_once "../config/database.php";

// รับ ID หนังสือจาก URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("ไม่พบรหัสหนังสือ");
}

// ดึงข้อมูลหนังสือเดิม
$sql = "SELECT * FROM books WHERE id = :id";
$stmt = $conn->prepare($sql);
$stmt->execute([":id" => $id]);

$book = $stmt->fetch(PDO::FETCH_ASSOC);

// ตรวจสอบว่ามีหนังสือหรือไม่
if (!$book) {
    die("ไม่พบข้อมูลหนังสือ");
}

// ตัวแปรแจ้งเตือน
$error = "";

// =====================================
// ระบบลบหนังสือ
// =====================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_book"])) {

    try {

        // ลบข้อมูลหนังสือจากฐานข้อมูล
        $sql = "DELETE FROM books WHERE id = :id";
        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":id" => $id
        ]);

        // ลบรูปปกหนังสือ
        $imageName = $book["image"] ?? "";

        if ($imageName !== "") {

            $imagePath = "../uploads/books/" . $imageName;

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        // กลับไปหน้ารายการหนังสือ
        header("Location: books.php?success=delete");
        exit;

    } catch (PDOException $e) {

        $error = "ไม่สามารถลบหนังสือได้ อาจมีรายการยืมที่เกี่ยวข้อง";

    }
}

// =====================================
// ระบบแก้ไขหนังสือ
// =====================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_book"])) {

    // รับข้อมูลจากฟอร์ม
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $category = trim($_POST["category"] ?? "");

    $total = filter_var($_POST["total_copies"] ?? null, FILTER_VALIDATE_INT);
    $available = filter_var($_POST["available_copies"] ?? null, FILTER_VALIDATE_INT);

    // ตรวจสอบข้อมูล
    if ($title === "" || $author === "" || $category === "") {

        $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";

    } elseif (
        $total === false || $available === false ||
        $total < 0 || $available < 0 ||
        $available > $total
    ) {

        $error = "จำนวนหนังสือไม่ถูกต้อง";

    } else {

        // ใช้รูปเดิมเป็นค่าเริ่มต้น
        $imageName = $book["image"] ?? "";
        $newImage = "";

        // ตรวจสอบว่ามีการเลือกรูปใหม่หรือไม่
        if (
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {

                $error = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ";

            } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {

                $error = "รูปภาพต้องมีขนาดไม่เกิน 5 MB";

            } else {

                // ตรวจสอบประเภทไฟล์จากเนื้อหาจริง
                $imageInfo = getimagesize($_FILES["image"]["tmp_name"]);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (
                    $imageInfo === false ||
                    !isset($allowedTypes[$imageInfo["mime"]])
                ) {

                    $error = "รองรับเฉพาะ JPG, PNG และ WEBP";

                } else {

                    // สร้างชื่อไฟล์ใหม่แบบสุ่ม
                    $extension = $allowedTypes[$imageInfo["mime"]];
                    $newImage = bin2hex(random_bytes(16)) . "." . $extension;

                    $uploadPath = "../uploads/books/" . $newImage;

                    // ย้ายรูปไปยังโฟลเดอร์
                    if (move_uploaded_file(
                        $_FILES["image"]["tmp_name"],
                        $uploadPath
                    )) {

                        $imageName = $newImage;

                    } else {

                        $error = "ไม่สามารถบันทึกรูปภาพได้";
                        $newImage = "";

                    }
                }
            }
        }

        // บันทึกข้อมูลลงฐานข้อมูล
        if ($error === "") {

            try {

                $sql = "UPDATE books SET
                        title = :title,
                        author = :author,
                        category = :category,
                        total_copies = :total,
                        available_copies = :available,
                        image = :image
                        WHERE id = :id";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ":title" => $title,
                    ":author" => $author,
                    ":category" => $category,
                    ":total" => $total,
                    ":available" => $available,
                    ":image" => $imageName,
                    ":id" => $id
                ]);

                // ลบรูปเก่าหลังบันทึกรูปใหม่สำเร็จ
                if ($newImage !== "") {

                    $oldImage = $book["image"] ?? "";

                    if ($oldImage !== "") {

                        $oldImagePath = "../uploads/books/" . $oldImage;

                        if (is_file($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                }

                // กลับไปหน้ารายการหนังสือ
                header("Location: books.php?success=edit");
                exit;

            } catch (PDOException $e) {

                // ลบรูปใหม่หากบันทึกข้อมูลไม่สำเร็จ
                if ($newImage !== "") {

                    $newImagePath = "../uploads/books/" . $newImage;

                    if (is_file($newImagePath)) {
                        unlink($newImagePath);
                    }
                }

                $error = "ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่";

            }
        }
    }

    // เก็บข้อมูลที่กรอกไว้เมื่อเกิดข้อผิดพลาด
    $book["title"] = $title;
    $book["author"] = $author;
    $book["category"] = $category;
    $book["total_copies"] = $_POST["total_copies"];
    $book["available_copies"] = $_POST["available_copies"];
}

?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>แก้ไขหนังสือ | Admin</title>

    <link rel="stylesheet" href="css/edit_book.css">
</head>

<body>

<div class="container">

    <!-- กลับหน้ารายการหนังสือ -->
    <a href="books.php" class="back">
        ← กลับหน้ารายการหนังสือ
    </a>

    <!-- หัวข้อ -->
    <div class="header">
        <h1>แก้ไขข้อมูลหนังสือ</h1>
        <p>แก้ไขรายละเอียดหนังสือในระบบ</p>
    </div>

    <!-- แจ้งเตือนข้อผิดพลาด -->
    <?php if ($error !== ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <!-- ฟอร์มแก้ไขหนังสือ -->
    <form method="POST" enctype="multipart/form-data">

        <!-- รหัสหนังสือ -->
        <div class="form-group">

            <label>รหัสหนังสือ</label>

            <input
                type="text"
                value="<?php echo htmlspecialchars($book["id"]); ?>"
                disabled
            >

        </div>

        <!-- ชื่อหนังสือ -->
        <div class="form-group">

            <label>ชื่อหนังสือ</label>

            <input
                type="text"
                name="title"
                value="<?php echo htmlspecialchars($book["title"]); ?>"
                required
            >

        </div>

        <!-- ผู้แต่ง -->
        <div class="form-group">

            <label>ชื่อผู้แต่ง</label>

            <input
                type="text"
                name="author"
                value="<?php echo htmlspecialchars($book["author"] ?? ""); ?>"
                required
            >

        </div>

        <!-- หมวดหมู่ -->
        <div class="form-group">

            <label>หมวดหมู่</label>

            <input
                type="text"
                name="category"
                value="<?php echo htmlspecialchars($book["category"] ?? ""); ?>"
                required
            >

        </div>

        <!-- จำนวนหนังสือทั้งหมด -->
        <div class="form-group">

            <label>จำนวนหนังสือทั้งหมด</label>

            <input
                type="number"
                name="total_copies"
                min="0"
                value="<?php echo htmlspecialchars((string)$book["total_copies"]); ?>"
                required
            >

        </div>

        <!-- จำนวนหนังสือพร้อมให้ยืม -->
        <div class="form-group">

            <label>จำนวนหนังสือพร้อมให้ยืม</label>

            <input
                type="number"
                name="available_copies"
                min="0"
                value="<?php echo htmlspecialchars((string)$book["available_copies"]); ?>"
                required
            >

        </div>

        <!-- รูปปกเดิม -->
        <div class="form-group">

            <label>รูปปกหนังสือปัจจุบัน</label>

            <?php
            $imageName = $book["image"] ?? "";
            $imagePath = "../uploads/books/" . $imageName;
            $imageUrl = "../uploads/books/" . rawurlencode($imageName);
            ?>

            <?php if ($imageName !== "" && is_file($imagePath)): ?>

                <img
                    src="<?php echo htmlspecialchars($imageUrl); ?>"
                    class="book-cover"
                    alt="รูปปกหนังสือ"
                >

            <?php else: ?>

                <p>ไม่มีรูปปกหนังสือ</p>

            <?php endif; ?>

        </div>

        <!-- เปลี่ยนรูปปก -->
        <div class="form-group">

            <label>เลือกรูปปกใหม่ (ถ้าต้องการเปลี่ยน)</label>

            <input
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small>รองรับ JPG, PNG, WEBP ขนาดไม่เกิน 5 MB</small>

        </div>

        <!-- ปุ่มบันทึกและยกเลิก -->
        <div class="buttons">

            <button
                type="submit"
                name="update_book"
                value="1"
                class="btn-save"
            >
                บันทึกการแก้ไข
            </button>

            <a href="books.php" class="btn-cancel">
                ยกเลิก
            </a>

        </div>

    </form>

    <!-- ฟอร์มลบหนังสือ -->
    <form
        method="POST"
        onsubmit="return confirm('ยืนยันการลบหนังสือเล่มนี้หรือไม่? การลบไม่สามารถย้อนกลับได้');"
    >

        <button
            type="submit"
            name="delete_book"
            value="1"
            class="btn-delete"
        >
            ลบหนังสือ
        </button>

    </form>

</div>

</body>
</html>
