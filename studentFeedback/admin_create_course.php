<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') != 'admin') {
    header("Location: login_admin.php");
    exit();
}

$success_message = "";
$error_message = "";

// Add new course
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_course'])) {
    $course_name = mysqli_real_escape_string($conn, $_POST['course_name']);
    $course_code = mysqli_real_escape_string($conn, $_POST['course_code']);
    $instructor = mysqli_real_escape_string($conn, $_POST['instructor']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    $semester = (int)$_POST['semester'];
    $session = mysqli_real_escape_string($conn, $_POST['session']);
    
    if (!empty($course_name) && !empty($course_code)) {
        $insert_sql = "INSERT INTO courses (course_name, course_code, instructor, department, semester, session) 
                       VALUES ('$course_name', '$course_code', '$instructor', '$department', $semester, '$session')";
        if (mysqli_query($conn, $insert_sql)) {
            $new_id = mysqli_insert_id($conn);
            mysqli_query($conn, "UPDATE courses SET course_id = $new_id WHERE id = $new_id");
            $success_message = "Course added successfully!";
        } else {
            $error_message = "Error: " . mysqli_error($conn);
        }
    }
}

// Delete course
if (isset($_GET['delete'])) {
    $course_id = (int)$_GET['delete'];
    if (mysqli_query($conn, "DELETE FROM courses WHERE id = $course_id")) {
        $success_message = "Course deleted!";
    }
}

// Get all courses
$courses_query = "SELECT * FROM courses ORDER BY department, semester, course_name";
$courses_result = mysqli_query($conn, $courses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #667eea; margin-bottom: 10px; }
        .subtitle { color: #666; margin-bottom: 30px; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .form-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #dc2626;
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #667eea;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        tr:hover { background: #f8f9fa; }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-sem1 { background: #dbeafe; color: #1e40af; }
        .badge-sem2 { background: #dcfce7; color: #166534; }
        .badge-sem3 { background: #fef3c7; color: #92400e; }
        .badge-sem4 { background: #fce7f3; color: #9f1239; }
        .success-msg {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #86efac;
        }
        .error-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard_admin.php" class="back-link">← Back to Dashboard</a>
        
        <h1>Manage Courses</h1>
        <p class="subtitle">Create and manage courses for students</p>

        <?php if(!empty($success_message)): ?>
            <div class="success-msg">✅ <?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if(!empty($error_message)): ?>
            <div class="error-msg">❌ <?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="form-section">
            <h2 style="margin-bottom: 20px;">Add New Course</h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Course Name</label>
                        <input type="text" name="course_name" placeholder="e.g. Introduction to Programming" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Course Code</label>
                        <input type="text" name="course_code" placeholder="e.g. CS101" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Instructor</label>
                        <input type="text" name="instructor" placeholder="e.g. Dr. Smith" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" required>
                            <option value="">Select Department</option>
                            <option value="Computer Science">Computer Science</option>
                            <option value="Information Technology">Information Technology</option>
                            <option value="Software Engineering">Software Engineering</option>
                            <option value="Business Administration">Business Administration</option>
                            <option value="Engineering">Engineering</option>
                            <option value="Mathematics">Mathematics</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" required>
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                            <option value="3">Semester 3</option>
                            <option value="4">Semester 4</option>
                            <option value="5">Semester 5</option>
                            <option value="6">Semester 6</option>
                            <option value="7">Semester 7</option>
                            <option value="8">Semester 8</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Session</label>
                        <select name="session" required>
                            <option value="Fall 2025">Fall 2025</option>
                            <option value="Spring 2026">Spring 2026</option>
                            <option value="Summer 2026">Summer 2026</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
            </form>
        </div>

        <h2>Existing Courses</h2>
        <table>
            <thead>
                <tr>
                    <th>Course Name</th>
                    <th>Code</th>
                    <th>Instructor</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($courses_result)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td><strong><?php echo htmlspecialchars($row['course_code']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['instructor']); ?></td>
                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                    <td>
                        <span class="badge badge-sem<?php echo $row['semester']; ?>">
                            Semester <?php echo $row['semester']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $row['id']; ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('Delete this course?')">
                            Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
