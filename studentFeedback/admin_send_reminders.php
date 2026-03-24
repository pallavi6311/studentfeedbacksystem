<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') != 'admin') {
    header("Location: login_admin.php");
    exit();
}

$output = "";
$success = false;
$students_pending = [];

// Get all students with incomplete feedback (not all courses completed)
$students_query = "
    SELECT u.id, u.name, u.email, u.department,
           (SELECT COUNT(*) FROM courses WHERE department = u.department) as total_courses,
           COUNT(DISTINCT fr.course_id) as completed_courses
    FROM users u
    LEFT JOIN feedback_responses fr ON u.id = fr.student_id
    WHERE u.role = 'student'
    GROUP BY u.id
    HAVING completed_courses < total_courses
    ORDER BY u.name
";
$students_result = mysqli_query($conn, $students_query);
while($row = mysqli_fetch_assoc($students_result)) {
    $students_pending[] = $row;
}

// Send email via Python
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_email'])) {
    $sender_email = mysqli_real_escape_string($conn, $_POST['sender_email']);
    $app_password = $_POST['app_password'];
    
    $command = "python C:\\xampps\\htdocs\\studentFeedback\\send_emails_python.py " .
               escapeshellarg($sender_email) . " " .
               escapeshellarg($app_password) . " 2>&1";
    
    $output = shell_exec($command);
    $success = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Feedback Reminders</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 30px;
        }
        .container { max-width: 900px; margin: 0 auto; }
        .back-link {
            display: inline-block;
            color: #4e54c8;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
        }
        h1 { color: #333; margin-bottom: 5px; }
        .subtitle { color: #666; margin-bottom: 30px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        .card h2 { color: #333; margin-bottom: 20px; font-size: 1.2rem; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; font-size: 0.9rem; }
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
        }
        input:focus { outline: none; border-color: #4e54c8; }
        .hint { font-size: 0.78rem; color: #999; margin-top: 5px; }
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4e54c8, #8f94fb);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(78,84,200,0.4); }
        .student-list { max-height: 350px; overflow-y: auto; }
        .student-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            gap: 12px;
        }
        .avatar {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #4e54c8, #8f94fb);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 700; font-size: 1rem;
            flex-shrink: 0;
        }
        .student-info { flex-grow: 1; }
        .student-name { font-weight: 600; color: #333; font-size: 0.95rem; }
        .student-email { color: #999; font-size: 0.8rem; }
        .badge-pending {
            background: #fee2e2; color: #dc2626;
            padding: 4px 10px; border-radius: 20px;
            font-size: 0.75rem; font-weight: 600;
        }
        .output {
            margin-top: 20px;
            background: #1e1e1e;
            color: #00ff00;
            padding: 20px;
            border-radius: 10px;
            font-family: monospace;
            font-size: 0.85rem;
            white-space: pre-wrap;
            max-height: 250px;
            overflow-y: auto;
        }
        .no-pending {
            text-align: center;
            padding: 30px;
            color: #10b981;
            font-weight: 600;
        }
        .count-badge {
            display: inline-block;
            background: #fee2e2;
            color: #dc2626;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard_admin.php" class="back-link">← Back to Dashboard</a>
        <h1>Send Feedback Reminders</h1>
        <p class="subtitle">Send email reminders to students who haven't submitted feedback</p>

        <div class="grid">
            <!-- Left: Email Form -->
            <div class="card">
                <h2>Email Configuration</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>From Email (Your Gmail)</label>
                        <input type="email" name="sender_email"
                               placeholder="your-email@gmail.com"
                               value="<?php echo isset($_POST['sender_email']) ? htmlspecialchars($_POST['sender_email']) : ''; ?>"
                               required>
                        <p class="hint">This Gmail will send the reminder emails</p>
                    </div>

                    <div class="form-group">
                        <label>Gmail App Password</label>
                        <input type="password" name="app_password"
                               placeholder="16-character app password"
                               required>
                        <p class="hint">Get from: myaccount.google.com/apppasswords</p>
                    </div>

                    <div class="form-group" style="background: #f0f9ff; padding: 15px; border-radius: 10px; border: 1px solid #bae6fd;">
                        <label style="color: #0369a1;">To (Students with 0 feedback)</label>
                        <?php if(count($students_pending) > 0): ?>
                            <?php foreach($students_pending as $s): ?>
                                <div style="color: #0369a1; font-size: 0.85rem; padding: 3px 0;">
                                    → <?php echo htmlspecialchars($s['email']); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="color: #10b981; font-size: 0.85rem;">All students have submitted feedback!</div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" name="send_email" class="btn">
                        Send Reminder Emails (<?php echo count($students_pending); ?> students)
                    </button>
                </form>

                <?php if($success && $output): ?>
                    <div class="output"><?php echo htmlspecialchars($output); ?></div>
                <?php endif; ?>
            </div>

            <!-- Right: Pending Students -->
            <div class="card">
                <h2>
                    Students with No Feedback
                    <span class="count-badge"><?php echo count($students_pending); ?></span>
                </h2>

                <?php if(count($students_pending) > 0): ?>
                <div class="student-list">
                    <?php foreach($students_pending as $student): ?>
                    <div class="student-item">
                        <div class="avatar">
                            <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                        </div>
                        <div class="student-info">
                            <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                            <div class="student-email"><?php echo htmlspecialchars($student['email']); ?></div>
                        </div>
                        <span class="badge-pending">
                            <?php echo $student['completed_courses']; ?>/<?php echo $student['total_courses']; ?> Completed
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-pending">
                    All students have submitted feedback!
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
