
<?php
// เริ่มต้น Session
session_start();

// ตรวจสอบว่าผู้ใช้เข้าสู่ระบบแล้วหรือไม่
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

// ตรวจสอบสิทธิ์สมาชิก
if (($_SESSION["role"] ?? "") !== "member") {
    header("Location: index.php");
    exit();
}

// เชื่อมต่อฐานข้อมูล
require_once "config/database.php";

// รับรหัสหนังสือ
$bookId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$bookId) {
    header("Location: home.php?error=invalid");
    exit();
}

try {
    // เริ่ม Transaction
    $conn->beginTransaction();

    // ตรวจสอบหนังสือและล็อกข้อมูล
    $stmt = $conn->prepare("
        SELECT id, title, available_copies
        FROM books
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute(["id" => $bookId]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$book) {
        throw new Exception("ไม่พบหนังสือที่เลือก");
    }

    // ตรวจสอบจำนวนหนังสือ
    if ($book["available_copies"] <= 0) {
        throw new Exception("หนังสือเล่มนี้ไม่มีจำนวนพร้อมให้ยืม");
    }

    // ตรวจสอบว่ามีคำขอที่รออนุมัติหรือกำลังยืมอยู่หรือไม่
    $stmt = $conn->prepare("
        SELECT id
        FROM borrowings
        WHERE user_id = :user_id
        AND book_id = :book_id
        AND status IN ('pending', 'borrowed')
    ");

    $stmt->execute([
        "user_id" => $_SESSION["user_id"],
        "book_id" => $bookId
    ]);

    if ($stmt->fetch()) {
        throw new Exception("คุณมีคำขอยืมหรือกำลังยืมหนังสือเล่มนี้อยู่แล้ว");
    }

    // บันทึกคำขอยืม โดยยังไม่ตัดจำนวนหนังสือ
    $stmt = $conn->prepare("
        INSERT INTO borrowings (
            user_id,
            book_id,
            borrow_date,
            due_date,
            status
        )
        VALUES (
            :user_id,
            :book_id,
            NULL,
            NULL,
            'pending'
        )
    ");

    $stmt->execute([
        "user_id" => $_SESSION["user_id"],
        "book_id" => $bookId
    ]);

    // ยืนยันการบันทึก
    $conn->commit();

    header("Location: user/home.php?success=borrow_request");
    exit();

} catch (Exception $e) {

    // ยกเลิกเมื่อเกิดข้อผิดพลาด
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION["borrow_error"] = $e->getMessage();

    header("Location: user/home.php?error=borrow");
    exit();

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $_SESSION["borrow_error"] = "ไม่สามารถส่งคำขอยืมได้";

    header("Location: home.php?error=borrow");
    exit();
}
?>
