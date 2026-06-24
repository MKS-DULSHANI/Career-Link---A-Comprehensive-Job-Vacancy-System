<?php
// jobs/apply.php
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';

// Only seekers can apply for jobs
requireRole('seeker');

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$job_id = $_GET['id'];
$seeker_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if already applied
$check_stmt = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND seeker_id = ?");
$check_stmt->execute([$job_id, $seeker_id]);
if ($check_stmt->fetch()) {
    $error = "You have already applied for this position.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $allowed = ['pdf', 'doc', 'docx'];
    $upload_dir = '../assets/uploads/';
    
    $new_cv_filename = null;
    $new_cl_filename = null;

    // 1. Process CV File Upload
    if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
        $cv_filename = $_FILES['cv']['name'];
        $cv_filetype = strtolower(pathinfo($cv_filename, PATHINFO_EXTENSION));
        
        if (!in_array($cv_filetype, $allowed)) {
            $error = "Invalid CV file type. Only PDF, DOC, and DOCX are allowed.";
        } elseif ($_FILES['cv']['size'] > 5 * 1024 * 1024) {
            $error = "CV file is too large. Maximum size allowed is 5MB.";
        } else {
            $new_cv_filename = uniqid() . '_cv_' . $seeker_id . '.' . $cv_filetype;
        }
    } else {
        $error = "Please upload your CV.";
    }

    // 2. Process Cover Letter File Upload (Only if no previous errors)
    if (empty($error) && isset($_FILES['cover_letter']) && $_FILES['cover_letter']['error'] == 0) {
        $cl_filename = $_FILES['cover_letter']['name'];
        $cl_filetype = strtolower(pathinfo($cl_filename, PATHINFO_EXTENSION));
        
        if (!in_array($cl_filetype, $allowed)) {
            $error = "Invalid Cover Letter file type. Only PDF, DOC, and DOCX are allowed.";
        } elseif ($_FILES['cover_letter']['size'] > 5 * 1024 * 1024) {
            $error = "Cover Letter file is too large. Maximum size allowed is 5MB.";
        } else {
            $new_cl_filename = uniqid() . '_cl_' . $seeker_id . '.' . $cl_filetype;
        }
    } elseif (empty($error)) {
        $error = "Please upload your Cover Letter.";
    }

    // 3. Move files and update Database if everything passes validation
    if (empty($error)) {
        $cv_dest = $upload_dir . $new_cv_filename;
        $cl_dest = $upload_dir . $new_cl_filename;

        if (move_uploaded_file($_FILES['cv']['tmp_name'], $cv_dest) && move_uploaded_file($_FILES['cover_letter']['tmp_name'], $cl_dest)) {
            
            // Insert both file paths securely into the database
            $stmt = $pdo->prepare("INSERT INTO applications (job_id, seeker_id, cover_letter, cv_path) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$job_id, $seeker_id, $new_cl_filename, $new_cv_filename])) {
                $success = "Your application has been submitted successfully!";
            } else {
                $error = "Database error. Could not submit application.";
            }
        } else {
            $error = "Error saving your uploaded files. Please check directory permissions.";
        }
    }
}

include '../includes/header.php'; 
?>

<style>
    /* Modern UI Overrides for Application Page */
    .apply-wrapper {
        padding: 4rem 5%;
        min-height: 75vh;
        background-color: #f8fafc;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .back-link-container {
        width: 100%;
        max-width: 650px;
        margin-bottom: 1.5rem;
    }
    
    .back-link-container a {
        color: #64748b;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s;
    }
    
    .back-link-container a:hover {
        color: var(--primary-color);
    }
    
    .apply-card {
        background: var(--white);
        padding: 3rem;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        width: 100%;
        max-width: 650px;
        border-top: 4px solid var(--primary-color);
    }
    
    .apply-header {
        text-align: center;
        margin-bottom: 2.5rem;
    }
    
    .apply-header h2 {
        font-size: 2.2rem;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 0.5rem;
    }
    
    .apply-header p {
        color: #64748b;
        font-size: 1.05rem;
    }
    
    .form-group {
        margin-bottom: 2rem;
    }
    
    .form-group label {
        display: block;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.8rem;
        font-size: 0.95rem;
    }
    
    /* Modern File Upload Zone */
    .file-upload-box {
        border: 2px dashed #cbd5e1;
        background-color: #f8fafc;
        padding: 2rem 1.5rem;
        border-radius: 8px;
        text-align: center;
        transition: all 0.3s ease;
    }
    
    .file-upload-box:hover {
        border-color: var(--primary-color);
        background-color: #f1f5f9;
    }
    
    .file-upload-box input[type="file"] {
        width: 100%;
        cursor: pointer;
        color: #475569;
    }
    
    .btn-submit {
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 16px;
        width: 100%;
        border-radius: 8px;
        font-size: 1.15rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 1rem;
    }
    
    .btn-submit:hover {
        background: #0056b3;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 86, 179, 0.2);
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 2rem;
        font-weight: 600;
        text-align: center;
    }
    .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #f87171; }
    .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #4ade80; }
</style>

<main class="apply-wrapper">
    
    <div class="back-link-container">
        <a href="details.php?id=<?php echo htmlspecialchars($job_id); ?>">&larr; Back to Job Details</a>
    </div>

    <div class="apply-card">
        
        <div class="apply-header">
            <h2>Submit Your Application</h2>
            <p>Upload your documents to apply for this job position.</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <div style="margin-top: 15px;">
                    <a href="../seeker/my_applications.php" class="btn-submit" style="display:inline-block; text-decoration:none;">Track My Application</a>
                </div>
            </div>
        <?php else: ?>
            <form method="POST" action="" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Upload CV (PDF, DOC, DOCX)</label>
                    <div class="file-upload-box">
                        <input type="file" name="cv" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Upload Cover Letter Document (PDF, DOC, DOCX)</label>
                    <div class="file-upload-box">
                        <input type="file" name="cover_letter" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Submit Application</button>
            </form>
        <?php endif; ?>
        
    </div>
</main>

<?php include '../includes/footer.php'; ?>