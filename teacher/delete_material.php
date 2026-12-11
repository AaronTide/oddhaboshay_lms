
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_courses.php');
    exit();
}

$tid = (int)$_SESSION['teacher_id'];
$material_id = (int)($_POST['material_id'] ?? 0);
$course_id = (int)($_POST['course_id'] ?? 0);

// Find the material only if it belongs to this teacher and course.
$stmt = $conn->prepare("
    SELECT id, file_path
    FROM course_materials
    WHERE id = ? AND course_id = ? AND teacher_id = ?
");
$stmt->bind_param('iii', $material_id, $course_id, $tid);
$stmt->execute();

$material = $stmt->get_result()->fetch_assoc();

if ($material) {
    $delete = $conn->prepare("
        DELETE FROM course_materials
        WHERE id = ? AND course_id = ? AND teacher_id = ?
    ");
    $delete->bind_param('iii', $material_id, $course_id, $tid);

    if ($delete->execute()) {
        // Remove the physical PDF file as well, if one exists.
        if (!empty($material['file_path'])) {
            $file = realpath(__DIR__ . '/../' . $material['file_path']);
            $upload_dir = realpath(__DIR__ . '/../uploads/pdfs');

            if ($file && $upload_dir &&
                strpos($file, $upload_dir . DIRECTORY_SEPARATOR) === 0 &&
                is_file($file)) {
                unlink($file);
            }
        }
    }
}

header('Location: my_courses.php?course_id=' . $course_id);
exit();
?>
