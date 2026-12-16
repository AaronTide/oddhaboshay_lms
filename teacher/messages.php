
<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

$tid = (int) $_SESSION['teacher_id'];
$msg = '';
$msg_type = 'success';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Handle sending a new message or replying to an existing conversation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {

    $message = trim($_POST['message']);
    $conversation_id = (int)($_POST['conversation_id'] ?? 0);

    if ($message === '') {
        $msg = 'Please enter a message.';
        $msg_type = 'danger';

    } elseif ($conversation_id > 0) {

        // REPLY TO AN EXISTING CONVERSATION
        $stmt = $conn->prepare("
            SELECT id, student_id
            FROM conversations
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->bind_param('ii', $conversation_id, $tid);
        $stmt->execute();
        $conversation = $stmt->get_result()->fetch_assoc();

        if (!$conversation) {
            $msg = 'Conversation not found.';
            $msg_type = 'danger';
        } else {
            $student_id = (int)$conversation['student_id'];

            $stmt = $conn->prepare("
                INSERT INTO messages
                (conversation_id, sender_type, sender_id,
                 receiver_type, receiver_id, subject, message)
                VALUES (?, 'teacher', ?, 'student', ?, NULL, ?)
            ");
            $stmt->bind_param(
                'iiis',
                $conversation_id,
                $tid,
                $student_id,
                $message
            );

            if ($stmt->execute()) {
                $conn->query("
                    UPDATE conversations
                    SET updated_at = CURRENT_TIMESTAMP
                    WHERE id = $conversation_id
                ");

                header("Location: messages.php?conversation_id=" . $conversation_id);
                exit();
            } else {
                $msg = 'Error sending reply.';
                $msg_type = 'danger';
            }
        }

    } else {

        // START A NEW CONVERSATION
        $course_id = (int)($_POST['course_id'] ?? 0);
        $student_id = (int)($_POST['student_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');

        if (!$course_id || !$student_id || $subject === '') {
            $msg = 'Please complete all fields.';
            $msg_type = 'danger';
        } else {

            // Confirm that this course belongs to the teacher
            $stmt = $conn->prepare("
                SELECT id
                FROM courses
                WHERE id = ? AND teacher_id = ?
            ");
            $stmt->bind_param('ii', $course_id, $tid);
            $stmt->execute();
            $valid_course = $stmt->get_result()->fetch_assoc();

            // Confirm that the student is approved for this course
            $stmt = $conn->prepare("
                SELECT id
                FROM enrollments
                WHERE course_id = ?
                  AND student_id = ?
                  AND status = 'approved'
            ");
            $stmt->bind_param('ii', $course_id, $student_id);
            $stmt->execute();
            $valid_student = $stmt->get_result()->fetch_assoc();

            if (!$valid_course || !$valid_student) {
                $msg = 'Invalid course or student enrollment.';
                $msg_type = 'danger';
            } else {

                // Get the existing conversation or create a new one
                $stmt = $conn->prepare("
                    INSERT INTO conversations
                    (course_id, teacher_id, student_id, subject)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    id = LAST_INSERT_ID(id),
                    updated_at = CURRENT_TIMESTAMP
                ");
                $stmt->bind_param(
                    'iiis',
                    $course_id,
                    $tid,
                    $student_id,
                    $subject
                );

                if ($stmt->execute()) {
                    $conversation_id = (int)$conn->insert_id;

                    $stmt = $conn->prepare("
                        INSERT INTO messages
                        (conversation_id, sender_type, sender_id,
                         receiver_type, receiver_id, subject, message)
                        VALUES (?, 'teacher', ?, 'student', ?, ?, ?)
                    ");
                    $stmt->bind_param(
                        'iiiss',
                        $conversation_id,
                        $tid,
                        $student_id,
                        $subject,
                        $message
                    );

                    if ($stmt->execute()) {
                        $conn->query("
                            UPDATE conversations
                            SET updated_at = CURRENT_TIMESTAMP
                            WHERE id = $conversation_id
                        ");

                        header("Location: messages.php?conversation_id=" . $conversation_id);
                        exit();
                    } else {
                        $msg = 'Error sending message.';
                        $msg_type = 'danger';
                    }
                } else {
                    $msg = 'Could not create the conversation.';
                    $msg_type = 'danger';
                }
            }
        }
    }
}

// Get the teacher's assigned courses
$stmt = $conn->prepare("
    SELECT id, course_code, course_name, semester, section
    FROM courses
    WHERE teacher_id = ?
    ORDER BY semester, course_code
");
$stmt->bind_param('i', $tid);
$stmt->execute();
$courses = $stmt->get_result();

// Selected course for composing a new message
$selected_course = (int)($_GET['course_id'] ?? 0);

// Get approved students enrolled in the selected course
$students = null;

if ($selected_course > 0) {
    $stmt = $conn->prepare("
        SELECT s.id, s.student_id, s.name, s.department
        FROM enrollments e
        JOIN students s ON e.student_id = s.id
        JOIN courses c ON e.course_id = c.id
        WHERE e.course_id = ?
          AND c.teacher_id = ?
          AND e.status = 'approved'
        ORDER BY s.name
    ");
    $stmt->bind_param('ii', $selected_course, $tid);
    $stmt->execute();
    $students = $stmt->get_result();
}

// Open a conversation if requested
$conversation_id = (int)($_GET['conversation_id'] ?? 0);
$active_conversation = null;
$chat_messages = null;

if ($conversation_id > 0) {
    $stmt = $conn->prepare("
        SELECT c.*, s.name AS student_name,
               s.student_id AS student_number,
               co.course_code, co.course_name,
               co.semester, co.section
        FROM conversations c
        JOIN students s ON c.student_id = s.id
        JOIN courses co ON c.course_id = co.id
        WHERE c.id = ? AND c.teacher_id = ?
    ");
    $stmt->bind_param('ii', $conversation_id, $tid);
    $stmt->execute();
    $active_conversation = $stmt->get_result()->fetch_assoc();

    if ($active_conversation) {

        // Mark only this conversation's incoming messages as read
        $stmt = $conn->prepare("
            UPDATE messages
            SET is_read = 1
            WHERE conversation_id = ?
              AND receiver_type = 'teacher'
              AND receiver_id = ?
              AND is_read = 0
        ");
        $stmt->bind_param('ii', $conversation_id, $tid);
        $stmt->execute();

        // Load the full conversation
        $stmt = $conn->prepare("
            SELECT *
            FROM messages
            WHERE conversation_id = ?
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->bind_param('i', $conversation_id);
        $stmt->execute();
        $chat_messages = $stmt->get_result();
    }
}

// Inbox: conversations containing messages received by this teacher
$stmt = $conn->prepare("
    SELECT c.*,
           s.name AS student_name,
           s.student_id AS student_number,
           co.course_code, co.semester, co.section,
           (SELECT m.message
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.id DESC LIMIT 1) AS last_message,
           (SELECT m.created_at
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.id DESC LIMIT 1) AS last_time,
           (SELECT COUNT(*)
            FROM messages m
            WHERE m.conversation_id = c.id
              AND m.receiver_type = 'teacher'
              AND m.receiver_id = ?
              AND m.is_read = 0) AS unread_count
    FROM conversations c
    JOIN students s ON c.student_id = s.id
    JOIN courses co ON c.course_id = co.id
    WHERE c.teacher_id = ?
      AND EXISTS (
          SELECT 1 FROM messages m
          WHERE m.conversation_id = c.id
            AND m.receiver_type = 'teacher'
            AND m.receiver_id = ?
      )
    ORDER BY c.updated_at DESC
");
$stmt->bind_param('iii', $tid, $tid, $tid);
$stmt->execute();
$inbox = $stmt->get_result();

// Sent: conversations containing messages sent by this teacher
$stmt = $conn->prepare("
    SELECT c.*,
           s.name AS student_name,
           s.student_id AS student_number,
           co.course_code, co.semester, co.section,
           (SELECT m.message
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.id DESC LIMIT 1) AS last_message,
           (SELECT m.created_at
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.id DESC LIMIT 1) AS last_time
    FROM conversations c
    JOIN students s ON c.student_id = s.id
    JOIN courses co ON c.course_id = co.id
    WHERE c.teacher_id = ?
      AND EXISTS (
          SELECT 1 FROM messages m
          WHERE m.conversation_id = c.id
            AND m.sender_type = 'teacher'
            AND m.sender_id = ?
      )
    ORDER BY c.updated_at DESC
");
$stmt->bind_param('ii', $tid, $tid);
$stmt->execute();
$sent = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages - Oddhaboshay Teacher</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .tab-btn {
            padding: 8px 20px;
            border: none;
            background: #f1f5f9;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: #64748b;
            margin-right: 8px;
        }

        .tab-btn.active {
            background: #10b981;
            color: white;
        }

        .tab-content { display: none; }
        .tab-content.show { display: block; }

        .conversation-item {
            display: block;
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 12px;
            text-decoration: none;
            color: inherit;
            transition: background 0.2s;
        }

        .conversation-item:hover {
            background: #f8fafc;
        }

        .conversation-item.unread {
            border-left: 4px solid #10b981;
            background: #f0fdf4;
        }

        .conversation-top {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .conversation-course {
            font-size: 0.82rem;
            color: #64748b;
            margin-top: 5px;
        }

        .conversation-preview {
            color: #64748b;
            font-size: 0.9rem;
            margin-top: 8px;
        }

        .unread-badge {
            background: #10b981;
            color: white;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
        }

        .chat-header {
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 18px;
        }

        .chat-messages {
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-height: 500px;
            overflow-y: auto;
            padding: 10px 4px;
        }

        .chat-bubble {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .chat-bubble.teacher {
            align-self: flex-end;
            background: #dcfce7;
            border-bottom-right-radius: 4px;
        }

        .chat-bubble.student {
            align-self: flex-start;
            background: #f1f5f9;
            border-bottom-left-radius: 4px;
        }

        .chat-sender {
            font-size: 0.78rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: #475569;
        }

        .chat-time {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 7px;
            text-align: right;
        }

        .chat-compose {
            border-top: 1px solid #e2e8f0;
            padding-top: 18px;
            margin-top: 18px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            color: #0f766e;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .chat-bubble { max-width: 90%; }
        }
    </style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>Oddha<span>boshay</span></h2>
            <p>Teacher Panel</p>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php"><span class="icon">🏠</span> Dashboard</a>
            <a href="my_courses.php"><span class="icon">📚</span> My Courses</a>
            <a href="upload_material.php"><span class="icon">⬆️</span> Upload Material</a>
            <a href="messages.php" class="active"><span class="icon">✉️</span> Messages</a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info"><?= h($_SESSION['teacher_tid']) ?></div>
            <div class="user-name"><?= h($_SESSION['teacher_name']) ?></div>
            <a href="logout.php" class="btn btn-danger btn-sm" style="margin-top:10px;">Logout</a>
        </div>
    </aside>

    <main class="main-content">

        <div class="top-header">
            <div>
                <h1>Messages</h1>
                <div class="breadcrumb">Teacher &rsaquo; Messages</div>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= h($msg_type) ?>">
                <?= h($msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($active_conversation): ?>

            <!-- OPEN CHAT -->
            <div class="card">

                <a href="messages.php" class="back-link">← Back to conversations</a>

                <div class="chat-header">
                    <h3><?= h($active_conversation['student_name']) ?>
                        (<?= h($active_conversation['student_number']) ?>)
                    </h3>

                    <p>
                        <?= h($active_conversation['course_code']) ?>
                        — Semester <?= h($active_conversation['semester']) ?>,
                        Section <?= h($active_conversation['section']) ?>
                    </p>

                    <strong><?= h($active_conversation['subject']) ?></strong>
                </div>

                <div class="chat-messages" id="chatMessages">

                    <?php while ($m = $chat_messages->fetch_assoc()): ?>
                        <div class="chat-bubble <?= $m['sender_type'] === 'teacher' ? 'teacher' : 'student' ?>">

                            <div class="chat-sender">
                                <?= $m['sender_type'] === 'teacher' ? 'You' : h($active_conversation['student_name']) ?>
                            </div>

                            <div><?= nl2br(h($m['message'])) ?></div>

                            <span class="chat-time">
                                <?= date('d M Y, h:i A', strtotime($m['created_at'])) ?>
                            </span>
                        </div>
                    <?php endwhile; ?>

                </div>

                <div class="chat-compose">
                    <form method="POST">
                        <input type="hidden" name="conversation_id"
                               value="<?= $conversation_id ?>">

                        <div class="form-group">
                            <textarea name="message" rows="3"
                                      placeholder="Write your reply..."
                                      required></textarea>
                        </div>

                        <button type="submit" name="send_msg" class="btn btn-success">
                            Send Reply
                        </button>
                    </form>
                </div>

            </div>

        <?php else: ?>

            <!-- COMPOSE NEW MESSAGE -->
            <div class="card">
                <div class="card-header">
                    <h3>✏️ Start a Conversation</h3>
                </div>

                <form method="GET">
                    <div class="form-group">
                        <label>Select Course</label>
                        <select name="course_id" required onchange="this.form.submit()">
                            <option value="">-- Select Your Course --</option>

                            <?php while ($c = $courses->fetch_assoc()): ?>
                                <option value="<?= (int)$c['id'] ?>"
                                    <?= $selected_course === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= h($c['course_code']) ?> -
                                    <?= h($c['course_name']) ?>
                                    (Semester <?= h($c['semester']) ?>,
                                    Section <?= h($c['section']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </form>

                <?php if ($selected_course > 0 && $students): ?>

                    <form method="POST">

                        <input type="hidden" name="course_id"
                               value="<?= $selected_course ?>">

                        <div class="form-group">
                            <label>Select Student</label>

                            <select name="student_id" required>
                                <option value="">-- Select Enrolled Student --</option>

                                <?php while ($s = $students->fetch_assoc()): ?>
                                    <option value="<?= (int)$s['id'] ?>">
                                        <?= h($s['name']) ?>
                                        (<?= h($s['student_id']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject"
                                   placeholder="Message subject" required>
                        </div>

                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="message" rows="4"
                                      placeholder="Write your message..."
                                      required></textarea>
                        </div>

                        <button type="submit" name="send_msg" class="btn btn-success">
                            Send Message
                        </button>
                    </form>

                <?php elseif ($selected_course > 0): ?>

                    <p style="color:#64748b;">
                        No approved students are enrolled in this course yet.
                    </p>

                <?php endif; ?>
            </div>

            <!-- INBOX AND SENT -->
            <div class="card">

                <div style="margin-bottom:18px;">
                    <button type="button" class="tab-btn active"
                            onclick="showTab('tab-inbox', this)">
                        📥 Inbox (<?= $inbox->num_rows ?>)
                    </button>

                    <button type="button" class="tab-btn"
                            onclick="showTab('tab-sent', this)">
                        📤 Sent (<?= $sent->num_rows ?>)
                    </button>
                </div>

                <!-- INBOX -->
                <div id="tab-inbox" class="tab-content show">

                    <?php if ($inbox->num_rows === 0): ?>

                        <div class="empty-state">
                            <span class="empty-icon">📭</span>
                            <p>No conversations in your inbox.</p>
                        </div>

                    <?php else: ?>

                        <?php while ($c = $inbox->fetch_assoc()): ?>

                            <a class="conversation-item <?= $c['unread_count'] > 0 ? 'unread' : '' ?>"
                               href="messages.php?conversation_id=<?= (int)$c['id'] ?>">

                                <div class="conversation-top">
                                    <strong>
                                        <?= h($c['student_name']) ?>
                                        (<?= h($c['student_number']) ?>)
                                    </strong>

                                    <span style="color:#64748b;font-size:0.8rem;">
                                        <?= date('d M Y, h:i A', strtotime($c['last_time'])) ?>
                                    </span>
                                </div>

                                <div class="conversation-course">
                                    <?= h($c['course_code']) ?> —
                                    Semester <?= h($c['semester']) ?>,
                                    Section <?= h($c['section']) ?>
                                </div>

                                <div style="margin-top:6px;">
                                    <strong><?= h($c['subject']) ?></strong>
                                    <?php if ($c['unread_count'] > 0): ?>
                                        <span class="unread-badge">
                                            <?= (int)$c['unread_count'] ?> unread
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="conversation-preview">
                                    <?= h($c['last_message']) ?>
                                </div>

                            </a>

                        <?php endwhile; ?>

                    <?php endif; ?>
                </div>

                <!-- SENT -->
                <div id="tab-sent" class="tab-content">

                    <?php if ($sent->num_rows === 0): ?>

                        <div class="empty-state">
                            <span class="empty-icon">📤</span>
                            <p>No conversations started yet.</p>
                        </div>

                    <?php else: ?>

                        <?php while ($c = $sent->fetch_assoc()): ?>

                            <a class="conversation-item"
                               href="messages.php?conversation_id=<?= (int)$c['id'] ?>">

                                <div class="conversation-top">
                                    <strong>
                                        To: <?= h($c['student_name']) ?>
                                        (<?= h($c['student_number']) ?>)
                                    </strong>

                                    <span style="color:#64748b;font-size:0.8rem;">
                                        <?= date('d M Y, h:i A', strtotime($c['last_time'])) ?>
                                    </span>
                                </div>

                                <div class="conversation-course">
                                    <?= h($c['course_code']) ?> —
                                    Semester <?= h($c['semester']) ?>,
                                    Section <?= h($c['section']) ?>
                                </div>

                                <div style="margin-top:6px;">
                                    <strong><?= h($c['subject']) ?></strong>
                                </div>

                                <div class="conversation-preview">
                                    <?= h($c['last_message']) ?>
                                </div>

                            </a>

                        <?php endwhile; ?>

                    <?php endif; ?>
                </div>

            </div>

        <?php endif; ?>

    </main>
</div>

<script src="../assets/js/main.js"></script>

<script>
function showTab(tabId, button) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('show');
    });

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    document.getElementById(tabId).classList.add('show');
    button.classList.add('active');
}

// Scroll to the latest message when opening a conversation
const chatMessages = document.getElementById('chatMessages');

if (chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}
</script>

</body>
</html>
