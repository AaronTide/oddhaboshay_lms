
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

$tid = (int)$_SESSION['teacher_id'];
$material_id = (int)($_GET['id'] ?? $_POST['material_id'] ?? 0);

$priorities = [
    'Final Exam', 'Mid', 'Class Test',
    'Assignment', 'Report', 'Other'
];

$stmt = $conn->prepare("
    SELECT * FROM course_materials
    WHERE id = ? AND teacher_id = ?
");
$stmt->bind_param('ii', $material_id, $tid);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc();

if (!$material) {
    die('Material not found or you are not authorized to edit it.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $priority = null;

    if ($material['type'] === 'notice') {
        $priority = $_POST['priority'] ?? '';

        if (!in_array($priority, $priorities, true)) {
            $error = 'Please select a valid notice priority.';
        }
    }

    if ($title === '') {
        $error = 'Title cannot be empty.';
    }

    

    if (!$error) {
        $update = $conn->prepare("
            UPDATE course_materials
            SET title = ?, content = ?, priority = ?
            WHERE id = ? AND teacher_id = ?
        ");
        $update->bind_param(
            'sssii',
            $title,
            $content,
            $priority,
            $material_id,
            $tid
        );

        if ($update->execute()) {
            header('Location: my_courses.php?course_id=' . (int)$material['course_id']);
            exit();
        } else {
            $error = 'Could not update the material. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Material</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 30px;
        }
        .edit-container {
            max-width: 600px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
        }
        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: 600;
        }
        input, textarea, select {
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }
        textarea { min-height: 120px; }
        button, .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 16px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            background: #2563eb;
            color: white;
        }
        .back-btn { background: #64748b; }
        .error { color: #dc2626; }
    </style>
</head>
<body>

<div class="edit-container">
    <h2>✏️ Edit Material</h2>

    <p>Material type: <strong><?= htmlspecialchars(ucfirst($material['type'])) ?></strong></p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="material_id" value="<?= $material_id ?>">

        <label>Title</label>
        <input type="text" name="title" maxlength="200"
               value="<?= htmlspecialchars($_POST['title'] ?? $material['title']) ?>"
               required>

        <?php if ($material['type'] === 'notice'): ?>
            <label>Notice Priority</label>
            <select name="priority" required>
                <?php foreach ($priorities as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>"
                        <?= (($_POST['priority'] ?? $material['priority']) === $p) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <?php if ($material['type'] !== 'pdf' || !empty($material['content'])): ?>
            <label>
                <?= $material['type'] === 'video' ? 'YouTube URL' : 'Content / Description' ?>
            </label>
            <textarea name="content"><?= htmlspecialchars($_POST['content'] ?? $material['content']) ?></textarea>
        <?php else: ?>
            <input type="hidden" name="content" value="">
            <p>The existing PDF file will remain attached.</p>
        <?php endif; ?>

        <button type="submit">Save Changes</button>
        <a class="back-btn"
           href="my_courses.php?course_id=<?= (int)$material['course_id'] ?>">
            Cancel
        </a>
    </form>
</div>

</body>
</html>
