<?php
// employer/post_job.php
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
requireRole('employer');

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Verify CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security validation failed.");
    }

    // 2. Sanitize Inputs
    $title       = trim(htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8'));
    $category    = trim(htmlspecialchars($_POST['category'] ?? '', ENT_QUOTES, 'UTF-8'));
    $location    = trim(htmlspecialchars($_POST['location'] ?? '', ENT_QUOTES, 'UTF-8'));
    $salary      = trim(htmlspecialchars($_POST['salary'] ?? '', ENT_QUOTES, 'UTF-8'));
    $job_type    = $_POST['job_type'] ?? '';
    $description = trim($_POST['description'] ?? ''); 
    $employer_id = $_SESSION['user_id'];

    // 3. Validation Logic
    $valid_job_types = ['Full-Time', 'Part-Time', 'Internship', 'Contract'];
    
    if (empty($title) || empty($category) || empty($location) || empty($salary) || empty($job_type) || empty($description)) {
        $error = "All fields are required.";
    } elseif (strlen($title) < 5) {
        $error = "Job title must be at least 5 characters long.";
    } elseif (!in_array($job_type, $valid_job_types)) {
        $error = "Invalid job type selected.";
    } elseif (strlen($description) < 50) {
        $error = "Please provide a more detailed description (at least 50 characters).";
    } else {
        // 4. Secure Database Insertion
        try {
            $stmt = $pdo->prepare("INSERT INTO jobs (employer_id, title, category, location, salary, job_type, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            if ($stmt->execute([$employer_id, $title, $category, $location, $salary, $job_type, $description])) {
                $success = "Job posted successfully! It is currently pending admin approval.";
            }
        } catch (PDOException $e) {
            error_log($e->getMessage()); 
            $error = "A system error occurred. Please try again later.";
        }
    }
}

include '../includes/header.php';
?>

<style>
    .post-job-wrapper {
        display: flex;
        justify-content: center;
        padding: 40px 20px;
        background-color: #f8f9fa;
    }
    .form-card {
        background: #fff;
        padding: 35px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        width: 100%;
        max-width: 650px;
    }
    .form-header h2 {
        margin-bottom: 25px;
        font-size: 26px;
        color: #333;
        border-bottom: 2px solid #eee;
        padding-bottom: 10px;
    }
    .form-group {
        display: flex;
        flex-direction: column; 
        margin-bottom: 20px;
        width: 100%;
    }
    .form-group label {
        font-weight: 600;
        margin-bottom: 8px;
        color: #444;
    }
    .form-control {
        width: 100%;
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 15px;
        box-sizing: border-box;
    }
    .form-control:focus {
        border-color: #007bff;
        outline: none;
    }
    .btn-submit {
        width: 100%;
        padding: 14px;
        background-color: #28a745;
        color: white;
        border: none;
        font-size: 16px;
        font-weight: bold;
        border-radius: 4px;
        cursor: pointer;
        margin-top: 10px;
    }
    .btn-submit:hover {
        background-color: #218838;
    }
    .alert {
        padding: 12px;
        margin-bottom: 20px;
        border-radius: 4px;
        font-weight: bold;
    }
    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
</style>

<main class="post-job-wrapper">
    <div class="form-card">
        <div class="form-header">
            <h2>Post a New Job Vacancy</h2>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?> <br><br>
                <a href="index.php" style="color: #155724; text-decoration: underline; font-weight: bold;">Return to Dashboard</a>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label>Job Title</label>
                    <input type="text" name="title" class="form-control" required minlength="5" placeholder="e.g. Senior Software Engineer">
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control" required placeholder="e.g. Information Technology, Marketing">
                </div>

                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" class="form-control" required placeholder="e.g. Colombo, Remote, Hybrid">
                </div>

                <div class="form-group">
                    <label>Salary Range</label>
                    <input type="text" name="salary" class="form-control" required placeholder="e.g. LKR 100,000 - 150,000">
                </div>

                <div class="form-group">
                    <label>Job Type</label>
                    <select name="job_type" class="form-control" required>
                        <option value="" disabled selected>Select Job Type</option>
                        <option value="Full-Time">Full-Time</option>
                        <option value="Part-Time">Part-Time</option>
                        <option value="Internship">Internship</option>
                        <option value="Contract">Contract</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Full Job Description</label>
                    <textarea name="description" class="form-control" rows="8" required minlength="50" placeholder="Minimum 50 characters..."></textarea>
                </div>

                <button type="submit" class="btn-submit">Submit Job for Approval</button>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>