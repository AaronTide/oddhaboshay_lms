
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

$tid = (int)$_SESSION['teacher_id'];
$msg = '';
$msg_type = 'success';

// Allowed material types and notice priorities
$allowed_types = ['video', 'pdf', 'notice'];

$allowed_priorities = [
    'Final Exam',
    'Mid',
    'Class Test',
    'Assignment',
    'Report',
    'Other'
];

// Handle material upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {

    $course_id = (int)($_POST['course_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $priority = null;
    $file_path = null;

    // Validate material type
    if (!in_array($type, $allowed_types, true)) {

        $msg = 'Invalid material type.';
        $msg_type = 'danger';

    } elseif ($course_id <= 0 || $title === '') {

        $msg = 'Please select a course and enter a title.';
        $msg_type = 'danger';

    } else {

        // Verify that the selected course belongs to this teacher
        $check = $conn->prepare(
            'SELECT id FROM courses WHERE id = ? AND teacher_id = ?'
        );

        $check->bind_param('ii', $course_id, $tid);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {

            $msg = 'Unauthorized: This is not your course.';
            $msg_type = 'danger';

        } else {

            // Validate notice
            if ($type === 'notice') {

                $priority = $_POST['priority'] ?? '';

                if (!in_array($priority, $allowed_priorities, true)) {

                    $msg = 'Please select a valid notice priority.';
                    $msg_type = 'danger';

                } elseif ($content === '') {

                    $msg = 'Please enter the notice text.';
                    $msg_type = 'danger';

                }

            }

            // Validate video
            elseif ($type === 'video') {

                $url = filter_var($content, FILTER_VALIDATE_URL);
                $host = $url ? strtolower(parse_url($url, PHP_URL_HOST) ?? '') : '';

                

            }

            // Handle PDF upload
            elseif ($type === 'pdf') {

                if (!isset($_FILES['pdf_file']) ||
                    $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {

                    $msg = 'Please select a PDF file to upload.';
                    $msg_type = 'danger';

                } elseif ($_FILES['pdf_file']['size'] > 10 * 1024 * 1024) {

                    $msg = 'PDF file must not exceed 10MB.';
                    $msg_type = 'danger';

                } else {

                    // Verify actual file MIME type
                    $tmp_file = $_FILES['pdf_file']['tmp_name'];

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($tmp_file);

                    if ($mime !== 'application/pdf') {

                        $msg = 'Only PDF files are allowed.';
                        $msg_type = 'danger';

                    } else {

                        $upload_dir = '../uploads/pdfs/';

                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }

                        // Generate a unique filename
                        $filename = bin2hex(random_bytes(12)) . '.pdf';

                        $target = $upload_dir . $filename;

                        if (move_uploaded_file($tmp_file, $target)) {

                            $file_path = 'uploads/pdfs/' . $filename;

                        } else {

                            $msg = 'File upload failed. Please try again.';
                            $msg_type = 'danger';

                        }
                    }
                }
            }

            // Save material to database
            if (!$msg) {

                $stmt = $conn->prepare(
                    'INSERT INTO course_materials
                    (course_id, teacher_id, type, priority, title, content, file_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                $stmt->bind_param(
                    'iisssss',
                    $course_id,
                    $tid,
                    $type,
                    $priority,
                    $title,
                    $content,
                    $file_path
                );

                if ($stmt->execute()) {

                    $msg = ucfirst($type) . ' uploaded successfully!';

                } else {

                    $msg = 'DB Error: ' . $stmt->error;
                    $msg_type = 'danger';

                    // Remove uploaded PDF if database insertion fails
                    if ($file_path && file_exists('../' . $file_path)) {
                        unlink('../' . $file_path);
                    }
                }
            }
        }

        $check->close();
    }
}

// Fetch teacher's courses
$courses_stmt = $conn->prepare(
    'SELECT id, course_code, course_name, semester, section
     FROM courses
     WHERE teacher_id = ?
     ORDER BY course_code, semester, section'
);

$courses_stmt->bind_param('i', $tid);
$courses_stmt->execute();

$courses = $courses_stmt->get_result();

$pre_course = (int)($_GET['course_id'] ?? ($_POST['course_id'] ?? 0));

// Fetch unread message count
$unread_stmt = $conn->prepare(
    "SELECT COUNT(*) AS cnt
     FROM messages
     WHERE receiver_type = 'teacher'
     AND receiver_id = ?
     AND is_read = 0"
);

$unread_stmt->bind_param('i', $tid);
$unread_stmt->execute();

$unread_count = $unread_stmt->get_result()->fetch_assoc()['cnt'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Upload Material - Oddhaboshay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <h2>Oddha<span>boshay</span></h2>
            <p>Teacher Panel</p>
        </div>

        <nav class="sidebar-nav">

            <a href="dashboard.php">
                <span class="icon">🏠</span> Dashboard
            </a>

            <a href="my_courses.php">
                <span class="icon">📚</span> My Courses
            </a>

            <a href="upload_material.php" class="active">
                <span class="icon">⬆️</span> Upload Material
            </a>

            <a href="messages.php">
                <span class="icon">✉️</span> Messages

                <?php if ($unread_count > 0): ?>
                    <span class="badge badge-pending"
                          style="margin-left:auto;">
                        <?= $unread_count ?>
                    </span>
                <?php endif; ?>

            </a>

        </nav>

        <div class="sidebar-footer">

            <div class="user-info">
                <?= htmlspecialchars($_SESSION['teacher_tid']) ?>
            </div>

            <div class="user-name">
                <?= htmlspecialchars($_SESSION['teacher_name']) ?>
            </div>

            <a href="logout.php"
               class="btn btn-danger btn-sm"
               style="margin-top:10px;">
                Logout
            </a>

        </div>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <div class="top-header">
            <div>
                <h1>Upload Course Material</h1>
                <div class="breadcrumb">Teacher &rsaquo; Upload</div>
            </div>
        </div>


        <!-- Success / Error Message -->
        <?php if ($msg): ?>

            <div class="alert alert-<?= $msg_type ?>">
                <?= htmlspecialchars($msg) ?>
            </div>

        <?php endif; ?>


        <!-- Upload Form -->
        <div class="card">

            <div class="card-header">
                <h3>📤 Upload New Material</h3>
            </div>

            <form method="POST" enctype="multipart/form-data">

                <!-- Course and Material Type -->
                <div class="form-row">

                    <div class="form-group">

                        <label for="course_select">Select Course</label>

                        <select name="course_id"
                                required
                                id="course_select">

                            <option value="">-- Select Course --</option>

                            <?php while ($c = $courses->fetch_assoc()): ?>

                                <option
                                    value="<?= $c['id'] ?>"
                                    <?= $c['id'] == $pre_course ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($c['course_code']) ?>
                                    - <?= htmlspecialchars($c['course_name']) ?>
                                    - Semester <?= htmlspecialchars((string)$c['semester']) ?>
                                    - Section <?= htmlspecialchars($c['section']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="type_select">Material Type</label>

                        <select name="type"
                                id="type_select"
                                required
                                onchange="toggleFields()">

                            <option value="notice">📢 Notice</option>
                            <option value="video">🎬 Video Link</option>
                            <option value="pdf">📄 PDF File</option>

                        </select>

                    </div>

                </div>


                <!-- Notice Priority -->
                <div class="form-group"
                     id="priority_field"
                     style="display:none;">

                    <label for="priority_select">
                        Notice Priority
                    </label>

                    <select name="priority"
                            id="priority_select">

                        <option value="">-- Select Notice Priority --</option>

                        <option value="Final Exam">Final Exam</option>
                        <option value="Mid">Mid</option>
                        <option value="Class Test">Class Test</option>
                        <option value="Assignment">Assignment</option>
                        <option value="Report">Report</option>
                        <option value="Other">Other</option>

                    </select>

                </div>


                <!-- Material Title -->
                <div class="form-group">

                    <label for="title_input" id="title_label">
                        Notice Title
                    </label>

                    <input type="text"
                           name="title"
                           id="title_input"
                           placeholder="Enter notice title..."
                           required>

                </div>


                <!-- Notice / Video Content -->
                <div class="form-group"
                     id="content_field">

                    <label id="content_label" for="content_input">
                        Notice Text
                    </label>

                    <textarea name="content"
                              id="content_input"
                              placeholder="Write your notice/announcement here..."
                              rows="4"></textarea>

                </div>


                <!-- PDF Upload -->
                <div class="form-group"
                     id="pdf_field"
                     style="display:none;">

                    <label for="pdf_input">Upload PDF File</label>

                    <input type="file"
                           name="pdf_file"
                           accept=".pdf,application/pdf"
                           id="pdf_input">

                    <small style="color:#64748b;">
                        Only .pdf files are accepted. Max 10MB.
                    </small>

                </div>


                <button type="submit"
                        name="upload"
                        class="btn btn-success">

                    Upload Material

                </button>

            </form>

        </div>


        <!-- Quick Tips -->
        <div class="card">

            <div class="card-header">
                <h3>💡 Upload Guide</h3>
            </div>

            <div style="display:grid;
                        grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
                        gap:16px;">

                <div style="background:#f0f7ff;
                            border-radius:10px;
                            padding:16px;">

                    <h4 style="color:#1e40af;margin-bottom:6px;">
                        📢 Notice
                    </h4>

                    <p style="font-size:0.85rem;color:#475569;">
                        Write announcements, reminders, or schedule changes.
                        Select a priority to help students identify important notices.
                    </p>

                </div>


                <div style="background:#f0fdf4;
                            border-radius:10px;
                            padding:16px;">

                    <h4 style="color:#065f46;margin-bottom:6px;">
                        🎬 Video
                    </h4>

                    <p style="font-size:0.85rem;color:#475569;">
                        Enter a video name and paste its YouTube URL.
                        Students will see the video name instead of the raw URL.
                    </p>

                </div>


                <div style="background:#fdf4ff;
                            border-radius:10px;
                            padding:16px;">

                    <h4 style="color:#6b21a8;margin-bottom:6px;">
                        📄 PDF
                    </h4>

                    <p style="font-size:0.85rem;color:#475569;">
                        Upload lecture notes, assignments, or handout PDFs
                        from your computer.
                    </p>

                </div>

            </div>

        </div>

    </main>

</div>


<script src="../assets/js/main.js"></script>

<script>

// Show/hide fields based on selected material type

function toggleFields() {

    var type = document.getElementById('type_select').value;

    var contentField = document.getElementById('content_field');
    var pdfField = document.getElementById('pdf_field');
    var priorityField = document.getElementById('priority_field');

    var contentLabel = document.getElementById('content_label');
    var contentInput = document.getElementById('content_input');

    var prioritySelect = document.getElementById('priority_select');

    var titleInput = document.getElementById('title_input');
    var titleLabel = document.getElementById('title_label');

    var pdfInput = document.getElementById('pdf_input');


    // Hide all conditional fields first

    contentField.style.display = 'none';
    pdfField.style.display = 'none';
    priorityField.style.display = 'none';


    // Reset required fields

    contentInput.required = false;
    prioritySelect.required = false;
    pdfInput.required = false;


    // PDF selected

    if (type === 'pdf') {

        pdfField.style.display = 'block';

        pdfInput.required = true;

        titleLabel.textContent = 'Material Title';

        titleInput.placeholder = 'e.g. Lecture 1 Notes';

    }


    // Video selected

    else if (type === 'video') {

        contentField.style.display = 'block';

        contentLabel.textContent = 'YouTube URL';

        contentInput.placeholder =
            'Paste YouTube video URL here...';

        contentInput.required = true;

        titleLabel.textContent =
            'Video Name (shown to students)';

        titleInput.placeholder =
            'e.g. Introduction to Database Normalization';

    }


    // Notice selected

    else if (type === 'notice') {

        contentField.style.display = 'block';

        priorityField.style.display = 'block';

        contentLabel.textContent = 'Notice Text';

        contentInput.placeholder =
            'Write your notice/announcement here...';

        contentInput.required = true;

        prioritySelect.required = true;

        titleLabel.textContent = 'Notice Title';

        titleInput.placeholder =
            'Enter notice title...';

    }

}


// Run when page loads

document.addEventListener('DOMContentLoaded', toggleFields);

</script>

</body>
</html>
