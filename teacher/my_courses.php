<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['teacher_id'])) { header('Location: login.php'); exit(); }

$tid       = $_SESSION['teacher_id'];
$course_id = intval($_GET['course_id'] ?? 0);
$unread_count = $conn->query("SELECT COUNT(*) as cnt FROM messages WHERE receiver_type='teacher' AND receiver_id=$tid AND is_read=0")->fetch_assoc()['cnt'];

// Get all courses for this teacher
$courses = $conn->query("SELECT * FROM courses WHERE teacher_id=$tid ORDER BY course_code");

// If a course is selected, get its students and materials
$selected_course = null;
$students = null;
$materials = null;
if ($course_id) {
    $selected_course = $conn->query("SELECT * FROM courses WHERE id=$course_id AND teacher_id=$tid")->fetch_assoc();
    if ($selected_course) {
        // Get approved students
        $students = $conn->query("
            SELECT s.student_id, s.name, s.email, s.department, e.requested_at
            FROM   enrollments e
            JOIN   students s ON e.student_id = s.id
            WHERE  e.course_id=$course_id AND e.status='approved'
            ORDER  BY s.name
        ");
        $materials = $conn->query("SELECT * FROM course_materials WHERE course_id=$course_id ORDER BY type, created_at DESC");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Courses - Oddhaboshay Teacher</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand"><h2>Oddha<span>boshay</span></h2><p>Teacher Panel</p></div>
        <nav class="sidebar-nav">
            <a href="dashboard.php">        <span class="icon">🏠</span> Dashboard</a>
            <a href="my_courses.php" class="active"><span class="icon">📚</span> My Courses</a>
            <a href="upload_material.php">  <span class="icon">⬆️</span> Upload Material</a>
            <a href="messages.php">         <span class="icon">✉️</span> Messages
                <?php if ($unread_count > 0): ?><span class="badge badge-pending" style="margin-left:auto;"><?= $unread_count ?></span><?php endif; ?>
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info"><?= htmlspecialchars($_SESSION['teacher_tid']) ?></div>
            <div class="user-name"><?= htmlspecialchars($_SESSION['teacher_name']) ?></div>
            <a href="logout.php" class="btn btn-danger btn-sm" style="margin-top:10px;">Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="top-header">
            <div><h1>My Courses</h1><div class="breadcrumb">Teacher &rsaquo; Courses</div></div>
        </div>

        <!-- Course Selector -->
        
<!-- Course Selector -->
<div class="card">
    <div class="card-header">
        <h3>Select a Course to View Details</h3>
    </div>

    <div class="course-grid teacher-course-grid">

        <?php while ($c = $courses->fetch_assoc()): ?>

        <a href="?course_id=<?= (int)$c['id'] ?>"
           class="course-card teacher-select-card"
           style="border-top-color: <?= $c['id'] == $course_id ? '#10b981' : '#e2e8f0' ?>;
                  text-decoration:none;
                  color:inherit;
                  <?= $c['id'] == $course_id ? 'background:#f0fdf4;' : '' ?>">

            <span class="course-code">
                <?= htmlspecialchars($c['course_code']) ?>
            </span>

            <h4><?= htmlspecialchars($c['course_name']) ?></h4>

            <div class="teacher-course-details">
                <span>
                    <strong>Semester:</strong>
                    <?= htmlspecialchars((string)$c['semester']) ?>
                </span>

                <span>
                    <strong>Section:</strong>
                    <?= htmlspecialchars($c['section']) ?>
                </span>
            </div>

            <p style="font-size:0.8rem;color:#94a3b8;margin-top:12px;">
                <?= $c['credits'] ?> Credits
            </p>

            <span class="teacher-course-action">
                <?= $c['id'] == $course_id ? '✓ Currently Selected' : 'View Course →' ?>
            </span>

        </a>

        <?php endwhile; ?>

    </div>
</div>


        <?php if ($selected_course): ?>

        <!-- Enrolled Students -->
        <div class="card">
            <div class="card-header">
                <h3>✅ Enrolled Students - <?= htmlspecialchars($selected_course['course_name']) ?></h3>
                <span style="font-size:0.82rem;color:#64748b;"><?= $students->num_rows ?> student(s)</span>
            </div>
            <?php if ($students->num_rows === 0): ?>
                <div class="empty-state"><span class="empty-icon">📭</span><p>No students enrolled yet.</p></div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Department</th><th>Enrolled On</th></tr></thead>
                        <tbody>
                            <?php while ($s = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['student_id']) ?></td>
                                <td><?= htmlspecialchars($s['name']) ?></td>
                                <td><?= htmlspecialchars($s['email']) ?></td>
                                <td><?= htmlspecialchars($s['department']) ?></td>
                                <td><?= date('d M Y', strtotime($s['requested_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Course Materials -->
        
<!-- Course Materials -->
<div class="card">
    <div class="card-header">
        <h3>📂 Course Materials</h3>
        <a href="upload_material.php?course_id=<?= (int)$selected_course['id'] ?>"
           class="btn btn-success btn-sm">⬆️ Upload New</a>
    </div>

    <?php if ($materials->num_rows === 0): ?>
        <div class="empty-state">
            <span class="empty-icon">📂</span>
            <p>No materials uploaded for this course.</p>
        </div>
    <?php else: ?>

        <?php while ($m = $materials->fetch_assoc()): ?>
        <div class="material-card">

            <div class="mat-info">
                <h4><?= htmlspecialchars($m['title']) ?></h4>

                <?php if ($m['type'] === 'notice' && !empty($m['priority'])): ?>
                    <span class="badge badge-priority" style ="margin-left:auto;display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600; background: #ee6939; color: #000000;">
                        <?= htmlspecialchars($m['priority']) ?> 
                    </span>
                <?php endif; ?>



               

                <?php if ($m['type'] === 'notice' || $m['type'] === 'pdf'): ?>
                    <p><?= htmlspecialchars($m['content'] ?: '') ?></p>
                <?php elseif ($m['type'] === 'video'): ?>
                    <p style="font-size:0.82rem;color:#64748b;">
                        YouTube lecture
                    </p>
                <?php endif; ?>

                <small style="color:#94a3b8;">
                    <?= date('d M Y', strtotime($m['created_at'])) ?>
                </small>
            </div>

            <div class="material-actions" style =" display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;" >

                <span class="badge badge-<?= htmlspecialchars($m['type']) ?>">
                    <?= ucfirst(htmlspecialchars($m['type'])) ?>
                </span>

                <?php if ($m['type'] === 'pdf' && !empty($m['file_path'])): ?>
                    <a href="../<?= htmlspecialchars($m['file_path']) ?>"
                       target="_blank"
                       class="btn btn-warning btn-sm">
                        📥 Download
                    </a>

                <?php elseif ($m['type'] === 'video' && !empty($m['content'])): ?>
                    <a href="<?= htmlspecialchars($m['content']) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-primary btn-sm">
                        ▶ Watch
                    </a>
                <?php endif; ?>

                <a href="edit_material.php?id=<?= (int)$m['id'] ?>"
                   class="btn btn-sm btn-primary">
                    ✏️ Edit
                </a>

                <form method="POST" style = "margin: 0;"
                      action="delete_material.php"
                      onsubmit="return confirm('Are you sure you want to delete this material?');">
                    <input type="hidden" name="material_id"
                           value="<?= (int)$m['id'] ?>">
                    <input type="hidden" name="course_id"
                           value="<?= (int)$selected_course['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                        🗑️ Delete
                    </button>
                </form>

            </div>
        </div>
        <?php endwhile; ?>

    <?php endif; ?>
</div>


        <?php endif; ?>
    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
