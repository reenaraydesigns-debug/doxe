<?php
session_start();
require_once '../db_connect.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Handle theme color change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['themeColor'])) {
    $_SESSION['theme_color'] = $_POST['themeColor'];
    $_SESSION['dark_mode'] = ($_POST['themeColor'] === 'dark') ? true : false;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit();
}

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Fetch stats
$stats = [
    'total' => 0,
    'pending' => 0,
    'invited' => 0,
    'successful' => 0,
    'declined' => 0,
    'freelancers' => 0,
    'accredited' => 0,
    'registered' => 0
];

$result = $conn->query("SELECT COUNT(*) as total FROM construction_applications");
if ($result && $row = $result->fetch_assoc()) $stats['total'] = (int)$row['total'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE status = 'Pending'");
if ($result && $row = $result->fetch_assoc()) $stats['pending'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE status = 'Invited'");
if ($result && $row = $result->fetch_assoc()) $stats['invited'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE status = 'Successful'");
if ($result && $row = $result->fetch_assoc()) $stats['successful'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE status = 'Declined'");
if ($result && $row = $result->fetch_assoc()) $stats['declined'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE position = 'Freelancer'");
if ($result && $row = $result->fetch_assoc()) $stats['freelancers'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE accreditation != '' AND accreditation != 'N/A'");
if ($result && $row = $result->fetch_assoc()) $stats['accredited'] = (int)$row['cnt'];

$result = $conn->query("SELECT COUNT(*) as cnt FROM construction_applications WHERE company_registration != '' AND company_registration != 'N/A'");
if ($result && $row = $result->fetch_assoc()) $stats['registered'] = (int)$row['cnt'];

// Fetch all applicants
$applicants = [];
$result = $conn->query("SELECT * FROM construction_applications ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $applicants[] = $row;
    }
}

// Handle interview scheduling
$interview_success = '';
$interview_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_interview'])) {
    $applicant_id = intval($_POST['applicant_id'] ?? 0);
    $date = $_POST['interview_date'] ?? '';
    $time = $_POST['interview_time'] ?? '';
    $address = trim($_POST['interview_address'] ?? '');
    $status = $_POST['interview_status'] ?? '';
    $notes = trim($_POST['interview_notes'] ?? '');
    $interview_type = $_POST['interview_type'] ?? 'standard';
    $project_scope = $_POST['project_scope'] ?? null;
    $rate_discussion = $_POST['rate_discussion'] ?? null;
    
    if (!$applicant_id || !$date || !$time || !$address || !$status) {
        $interview_error = 'All fields except notes are required.';
    } else {
        $conn->begin_transaction();
        
        try {
            // Update applications table
            $stmt = $conn->prepare('UPDATE construction_applications SET interview_date=?, interview_time=?, interview_address=?, interview_status=?, interview_notes=?, interview_type=?, project_scope=?, rate_discussion=? WHERE id=?');
            $stmt->bind_param('ssssssssi', $date, $time, $address, $status, $notes, $interview_type, $project_scope, $rate_discussion, $applicant_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update interview details");
            }
            
            // Fetch applicant email
            $stmt2 = $conn->prepare('SELECT email, first_name, last_name FROM construction_applications WHERE id=?');
            $stmt2->bind_param('i', $applicant_id);
            $stmt2->execute();
            $stmt2->bind_result($email, $first_name, $last_name);
            $stmt2->fetch();
            $stmt2->close();
            
            // Send email (simplified - configure your SMTP)
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'your-email@gmail.com';
                $mail->Password   = 'your-app-password';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->setFrom('noreply@ikworxconstruction.com', 'IKWORX Construction');
                $mail->addAddress($email, $first_name . ' ' . $last_name);
                $mail->isHTML(true);
                $mail->Subject = 'Interview Scheduled - IKWORX Construction';
                
                $interviewTypeLabels = [
                    'standard' => 'Standard Interview',
                    'freelancer' => 'Freelancer Assessment',
                    'virtual' => 'Virtual Meeting'
                ];
                
                $mail->Body = "
                    <html>
                    <body>
                        <h2>Dear $first_name,</h2>
                        <p>Your interview with IKWORX Construction has been scheduled:</p>
                        <ul>
                            <li><strong>Date:</strong> $date</li>
                            <li><strong>Time:</strong> $time</li>
                            <li><strong>Location:</strong> $address</li>
                            <li><strong>Type:</strong> {$interviewTypeLabels[$interview_type]}</li>
                            " . (!empty($notes) ? "<li><strong>Notes:</strong> $notes</li>" : "") . "
                        </ul>
                        <p>Please bring your ID and relevant certifications.</p>
                        <p>Best regards,<br>IKWORX Construction Team</p>
                    </body>
                    </html>
                ";
                
                $mail->send();
                $conn->commit();
                $interview_success = 'Interview scheduled and email sent successfully!';
            } catch (Exception $e) {
                $conn->rollback();
                $interview_error = 'Interview saved but email failed: ' . $mail->ErrorInfo;
            }
        } catch (Exception $e) {
            $conn->rollback();
            $interview_error = 'Failed to schedule interview: ' . $e->getMessage();
        }
    }
}

// Handle Add Admin User
$add_admin_success = '';
$add_admin_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $adminName = trim($_POST['adminName'] ?? '');
    $adminEmail = trim($_POST['adminEmail'] ?? '');
    $adminPassword = $_POST['adminPassword'] ?? '';
    $adminConfirmPassword = $_POST['adminConfirmPassword'] ?? '';
    
    if (empty($adminName) || empty($adminEmail) || empty($adminPassword) || empty($adminConfirmPassword)) {
        $add_admin_error = 'All fields are required.';
    } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $add_admin_error = 'Invalid email address.';
    } elseif ($adminPassword !== $adminConfirmPassword) {
        $add_admin_error = 'Passwords do not match.';
    } elseif (strlen($adminPassword) < 6) {
        $add_admin_error = 'Password must be at least 6 characters.';
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
        $check_stmt->bind_param("s", $adminEmail);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $add_admin_error = 'Email already exists.';
        } else {
            $password_hash = password_hash($adminPassword, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO admin_users (name, email, password_hash, created_at) VALUES (?, ?, ?, NOW())");
            $insert_stmt->bind_param("sss", $adminName, $adminEmail, $password_hash);
            
            if ($insert_stmt->execute()) {
                $add_admin_success = 'Admin user added successfully!';
            } else {
                $add_admin_error = 'Failed to add admin user.';
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}

// Prepare chart data
$positionCounts = [];
$result = $conn->query("SELECT position, COUNT(*) as count FROM construction_applications GROUP BY position");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $positionCounts[$row['position']] = (int)$row['count'];
    }
}

$statusCounts = [];
$result = $conn->query("SELECT status, COUNT(*) as count FROM construction_applications GROUP BY status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $statusCounts[$row['status']] = (int)$row['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IKWORX Construction - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: <?php
                if (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) echo '#222';
                else echo isset($_SESSION['theme_color']) ? htmlspecialchars($_SESSION['theme_color']) : '#e67e22';
            ?>;
            --secondary-color: <?php echo (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) ? '#181818' : '#1a3b4f'; ?>;
            --light-color: <?php echo (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) ? '#000' : '#f4f4f4'; ?>;
            --text-color: <?php echo (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) ? '#fff' : '#333'; ?>;
            --card-bg: <?php echo (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) ? '#23272b' : 'white'; ?>;
        }
        body {
            background-color: var(--light-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-color);
        }
        .sidebar {
            background: var(--primary-color);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 60px;
            width: 250px;
            transition: background 0.3s;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
            padding-top: 80px;
        }
        .navbar {
            background: var(--primary-color);
            color: white;
            position: fixed;
            width: calc(100% - 250px);
            margin-left: 250px;
            z-index: 1000;
        }
        .navbar .nav-link, .navbar .navbar-brand {
            color: white !important;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
        }
        .sidebar-menu li {
            padding: 10px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-menu li a {
            color: white;
            text-decoration: none;
            display: block;
        }
        .sidebar-menu li:hover, .sidebar-menu li.active {
            background: rgba(255,255,255,0.1);
        }
        .card {
            background: var(--card-bg);
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .card-header {
            background: var(--primary-color);
            color: white;
            font-weight: 600;
            border-radius: 10px 10px 0 0 !important;
        }
        .stats-card {
            text-align: center;
            padding: 20px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-invited { background: #cce5ff; color: #004085; }
        .status-successful { background: #d4edda; color: #155724; }
        .status-declined { background: #f8d7da; color: #721c24; }
        .action-btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            margin-right: 5px;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content, .navbar {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-hard-hat me-2"></i>IKWORX Construction
        </div>
        <ul class="sidebar-menu">
            <li class="active"><a href="#dashboard" onclick="showSection('dashboard')"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="#applicants" onclick="showSection('applicants')"><i class="fas fa-users me-2"></i> Applicants</a></li>
            <li><a href="#interviews" onclick="showSection('interviews')"><i class="fas fa-calendar-day me-2"></i> Interviews</a></li>
            <li><a href="#analytics" onclick="showSection('analytics')"><i class="fas fa-chart-pie me-2"></i> Analytics</a></li>
            <li><a href="#users" onclick="showSection('users')"><i class="fas fa-user-cog me-2"></i> Users</a></li>
            <li><a href="#settings" onclick="showSection('settings')"><i class="fas fa-cog me-2"></i> Settings</a></li>
            <li><a href="?logout=1"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <span class="navbar-brand">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
            <div class="navbar-nav ms-auto">
                <span class="nav-item nav-link">
                    <i class="fas fa-bell"></i>
                </span>
                <span class="nav-item nav-link">
                    <i class="fas fa-envelope"></i>
                </span>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <!-- Dashboard Section -->
        <section id="dashboard" class="content-section">
            <h2 class="mb-4">Dashboard</h2>
            <div class="row">
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['total']; ?></div>
                        <div class="stats-label">Total Applicants</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['pending']; ?></div>
                        <div class="stats-label">Pending Review</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['invited']; ?></div>
                        <div class="stats-label">Interviews Scheduled</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['successful']; ?></div>
                        <div class="stats-label">Successful</div>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['freelancers']; ?></div>
                        <div class="stats-label">Freelancers</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['accredited']; ?></div>
                        <div class="stats-label">Accredited</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="stats-number"><?php echo $stats['registered']; ?></div>
                        <div class="stats-label">Registered Companies</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Applicants Section -->
        <section id="applicants" class="content-section" style="display: none;">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>All Applicants</span>
                    <button class="btn btn-sm btn-light" onclick="exportData()">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Applied</th>
                                    <th>Status</th>
                                    <th>Accreditation</th>
                                    <th>Company Reg</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applicants as $app): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($app['position']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($app['created_at'])); ?></td>
                                    <td>
                                        <?php
                                            $status = strtolower($app['status'] ?? 'pending');
                                            $badge = 'status-pending';
                                            if ($status === 'invited') $badge = 'status-invited';
                                            elseif ($status === 'successful') $badge = 'status-successful';
                                            elseif ($status === 'declined') $badge = 'status-declined';
                                        ?>
                                        <span class="status-badge <?php echo $badge; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($app['accreditation']) && $app['accreditation'] != 'N/A'): ?>
                                            <i class="fas fa-check-circle text-success"></i> Yes
                                        <?php else: ?>
                                            <i class="fas fa-times-circle text-danger"></i> No
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($app['company_registration']) && $app['company_registration'] != 'N/A'): ?>
                                            <i class="fas fa-check-circle text-success"></i> Yes
                                        <?php else: ?>
                                            <i class="fas fa-times-circle text-danger"></i> No
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="applicant_view.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-primary action-btn">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="applicant_edit.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-success action-btn">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" onclick="deleteApplicant(<?php echo $app['id']; ?>)" class="btn btn-sm btn-danger action-btn">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Interviews Section -->
        <section id="interviews" class="content-section" style="display: none;">
            <div class="card">
                <div class="card-header">Schedule Interview</div>
                <div class="card-body">
                    <?php if ($interview_success): ?>
                        <div class="alert alert-success"><?php echo $interview_success; ?></div>
                    <?php elseif ($interview_error): ?>
                        <div class="alert alert-danger"><?php echo $interview_error; ?></div>
                    <?php endif; ?>

                    <form method="post" id="interviewForm">
                        <input type="hidden" name="schedule_interview" value="1">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Interview Type</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="interview_type" id="type_standard" value="standard" checked>
                                    <label class="btn btn-outline-primary" for="type_standard">Standard</label>
                                    
                                    <input type="radio" class="btn-check" name="interview_type" id="type_freelancer" value="freelancer">
                                    <label class="btn btn-outline-primary" for="type_freelancer">Freelancer</label>
                                    
                                    <input type="radio" class="btn-check" name="interview_type" id="type_virtual" value="virtual">
                                    <label class="btn btn-outline-primary" for="type_virtual">Virtual</label>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="applicantSelect" class="form-label">Applicant</label>
                                <select class="form-select" id="applicantSelect" name="applicant_id" required>
                                    <option value="">Select applicant...</option>
                                    <?php foreach ($applicants as $app): ?>
                                        <option value="<?php echo $app['id']; ?>" data-position="<?php echo $app['position']; ?>">
                                            <?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name'] . ' - ' . $app['position']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="interviewDate" class="form-label">Date</label>
                                <input type="date" class="form-control" id="interviewDate" name="interview_date" required>
                            </div>
                            <div class="col-md-2">
                                <label for="interviewTime" class="form-label">Time</label>
                                <input type="time" class="form-control" id="interviewTime" name="interview_time" required>
                            </div>
                            <div class="col-md-4">
                                <label for="interviewStatus" class="form-label">Status</label>
                                <select class="form-select" id="interviewStatus" name="interview_status" required>
                                    <option value="Scheduled">Scheduled</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                    <option value="Rescheduled">Rescheduled</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="interviewAddress" class="form-label">Location/Meeting Link</label>
                            <input type="text" class="form-control" id="interviewAddress" name="interview_address" required>
                        </div>

                        <div id="freelancerFields" style="display: none;">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="projectScope" class="form-label">Project Scope</label>
                                    <select class="form-select" id="projectScope" name="project_scope">
                                        <option value="">Select scope...</option>
                                        <option value="short-term">Short-term Project</option>
                                        <option value="long-term">Long-term Contract</option>
                                        <option value="ongoing">Ongoing Work</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="rateDiscussion" class="form-label">Rate Discussion</label>
                                    <select class="form-select" id="rateDiscussion" name="rate_discussion">
                                        <option value="">Select...</option>
                                        <option value="yes">Yes - Discuss</option>
                                        <option value="no">No - Rates Set</option>
                                        <option value="negotiable">Negotiable</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="interviewNotes" class="form-label">Notes</label>
                            <textarea class="form-control" id="interviewNotes" name="interview_notes" rows="3"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Schedule Interview</button>
                    </form>
                </div>
            </div>

            <!-- Upcoming Interviews -->
            <div class="card mt-4">
                <div class="card-header">Upcoming Interviews</div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $upcoming = array_filter($applicants, function($app) {
                                return !empty($app['interview_date']) && $app['interview_status'] == 'Scheduled';
                            });
                            usort($upcoming, function($a, $b) {
                                return strtotime($a['interview_date'] . ' ' . $a['interview_time']) - 
                                       strtotime($b['interview_date'] . ' ' . $b['interview_time']);
                            });
                            foreach ($upcoming as $app): 
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($app['interview_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($app['interview_time'])); ?></td>
                                <td><?php echo ucfirst($app['interview_type'] ?? 'Standard'); ?></td>
                                <td><span class="status-badge status-invited">Scheduled</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($upcoming)): ?>
                            <tr><td colspan="5" class="text-center">No upcoming interviews</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Analytics Section -->
        <section id="analytics" class="content-section" style="display: none;">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Applications by Position</div>
                        <div class="card-body">
                            <canvas id="positionChart" style="height: 300px;"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Application Status</div>
                        <div class="card-body">
                            <canvas id="statusChart" style="height: 300px;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Users Section -->
        <section id="users" class="content-section" style="display: none;">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Admin Users</span>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                        <i class="fas fa-user-plus me-1"></i> Add Admin
                    </button>
                </div>
                <div class="card-body">
                    <?php if ($add_admin_success): ?>
                        <div class="alert alert-success"><?php echo $add_admin_success; ?></div>
                    <?php elseif ($add_admin_error): ?>
                        <div class="alert alert-danger"><?php echo $add_admin_error; ?></div>
                    <?php endif; ?>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $admins = [];
                            $result = $conn->query("SELECT id, name, email, created_at FROM admin_users ORDER BY created_at DESC");
                            if ($result) {
                                while ($row = $result->fetch_assoc()) {
                                    $admins[] = $row;
                                }
                            }
                            foreach ($admins as $admin): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($admin['name']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($admin['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Settings Section -->
        <section id="settings" class="content-section" style="display: none;">
            <div class="card">
                <div class="card-header">Portal Settings</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Theme Color</label>
                            <select class="form-select" name="themeColor">
                                <option value="#e67e22" <?php if (($_SESSION['theme_color'] ?? '') == '#e67e22') echo 'selected'; ?>>Orange (Construction)</option>
                                <option value="#3498db" <?php if (($_SESSION['theme_color'] ?? '') == '#3498db') echo 'selected'; ?>>Blue</option>
                                <option value="#2ecc71" <?php if (($_SESSION['theme_color'] ?? '') == '#2ecc71') echo 'selected'; ?>>Green</option>
                                <option value="dark" <?php if (isset($_SESSION['dark_mode']) && $_SESSION['dark_mode']) echo 'selected'; ?>>Dark Mode</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <!-- Add Admin Modal -->
    <div class="modal fade" id="addAdminModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="post" id="addAdminForm">
                        <input type="hidden" name="add_admin" value="1">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="adminName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="adminEmail" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="adminPassword" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" name="adminConfirmPassword" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Admin</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide sections
        function showSection(sectionId) {
            document.querySelectorAll('.content-section').forEach(section => {
                section.style.display = 'none';
            });
            document.getElementById(sectionId).style.display = 'block';
            
            document.querySelectorAll('.sidebar-menu li').forEach(li => {
                li.classList.remove('active');
            });
            event.target.closest('li').classList.add('active');
        }

        // Interview type handling
        document.addEventListener('DOMContentLoaded', function() {
            const typeRadios = document.querySelectorAll('input[name="interview_type"]');
            const freelancerFields = document.getElementById('freelancerFields');
            
            typeRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    freelancerFields.style.display = this.value === 'freelancer' ? 'block' : 'none';
                });
            });

            // Initialize charts
            const positionCtx = document.getElementById('positionChart')?.getContext('2d');
            if (positionCtx) {
                new Chart(positionCtx, {
                    type: 'pie',
                    data: {
                        labels: <?php echo json_encode(array_keys($positionCounts)); ?>,
                        datasets: [{
                            data: <?php echo json_encode(array_values($positionCounts)); ?>,
                            backgroundColor: ['#e67e22', '#3498db', '#2ecc71', '#e74c3c', '#9b59b6']
                        }]
                    }
                });
            }

            const statusCtx = document.getElementById('statusChart')?.getContext('2d');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?php echo json_encode(array_keys($statusCounts)); ?>,
                        datasets: [{
                            data: <?php echo json_encode(array_values($statusCounts)); ?>,
                            backgroundColor: ['#f39c12', '#2ecc71', '#e74c3c', '#3498db']
                        }]
                    }
                });
            }
        });

        // Delete applicant
        function deleteApplicant(id) {
            if (confirm('Are you sure you want to delete this applicant?')) {
                window.location.href = 'applicant_delete.php?id=' + id;
            }
        }

        // Export data
        function exportData() {
            window.location.href = 'export_applicants.php';
        }
    </script>
</body>
</html>