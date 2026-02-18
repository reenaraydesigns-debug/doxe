<?php
session_start();
require_once '../db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: admin_portal.php');
    exit();
}

$error = '';
$success = '';
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT id FROM admin_users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Email address already registered.';
        } else {
            // Insert new admin (inactive by default for security)
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO admin_users (name, email, password_hash, is_active, created_at) VALUES (?, ?, ?, 0, NOW())");
            $insert_stmt->bind_param("sss", $name, $email, $password_hash);
            
            if ($insert_stmt->execute()) {
                $success = 'Registration successful! Your account is pending approval. You will be notified once activated.';
                
                // You can add email notification to super admin here
                // sendAdminNotification($name, $email);
                
                // Clear form
                $name = $email = '';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - IKWORX Construction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1a3b4f 0%, #2c3e50 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .register-container {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            border-top: 4px solid #e67e22;
            padding: 30px;
        }
        .btn-register {
            background: #e67e22;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 5px;
            width: 100%;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-register:hover {
            background: #d35400;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(230, 126, 34, 0.3);
        }
        .logo-icon {
            color: #e67e22;
            font-size: 3rem;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .strength-weak { background: #dc3545; width: 25%; }
        .strength-fair { background: #fd7e14; width: 50%; }
        .strength-good { background: #ffc107; width: 75%; }
        .strength-strong { background: #28a745; width: 100%; }
        .requirement-item {
            font-size: 0.85rem;
            margin: 5px 0;
            padding-left: 20px;
            position: relative;
        }
        .requirement-item i {
            position: absolute;
            left: 0;
            top: 3px;
            font-size: 0.7rem;
        }
        .requirement-met {
            color: #28a745;
        }
        .requirement-unmet {
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="text-center mb-4">
                <i class="fas fa-hard-hat logo-icon"></i>
                <h2 class="mt-3" style="color: #1a3b4f;">Admin Registration</h2>
                <p class="text-muted">Create your administrator account</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="post" id="registerForm">
                <input type="hidden" name="register" value="1">
                
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($name); ?>" required autofocus>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="password" id="password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength"></div>
                    
                    <div class="mt-2">
                        <div class="requirement-item" id="reqLength">
                            <i class="fas fa-circle"></i> At least 8 characters
                        </div>
                        <div class="requirement-item" id="reqUpper">
                            <i class="fas fa-circle"></i> One uppercase letter
                        </div>
                        <div class="requirement-item" id="reqLower">
                            <i class="fas fa-circle"></i> One lowercase letter
                        </div>
                        <div class="requirement-item" id="reqNumber">
                            <i class="fas fa-circle"></i> One number
                        </div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="form-text"></div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                    <label class="form-check-label" for="terms">
                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                    </label>
                </div>
                
                <button type="submit" class="btn-register" id="submitBtn" disabled>
                    <i class="fas fa-user-plus me-2"></i>Register Account
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p class="mb-0">
                    Already have an account? 
                    <a href="admin_login.php" class="register-link">Login Here</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>By registering as an administrator, you agree to:</p>
                    <ul>
                        <li>Maintain the confidentiality of your login credentials</li>
                        <li>Use the admin portal only for authorized purposes</li>
                        <li>Comply with all company policies and procedures</li>
                        <li>Protect applicant data in accordance with privacy laws</li>
                        <li>Report any security breaches immediately</li>
                    </ul>
                    <p>Unauthorized access or misuse may result in immediate account termination and legal action.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });

        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const password = document.getElementById('confirm_password');
            const icon = this.querySelector('i');
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });

        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const requirements = {
                length: password.length >= 8,
                upper: /[A-Z]/.test(password),
                lower: /[a-z]/.test(password),
                number: /[0-9]/.test(password)
            };

            // Update requirement indicators
            document.getElementById('reqLength').className = requirements.length ? 'requirement-item requirement-met' : 'requirement-item requirement-unmet';
            document.getElementById('reqUpper').className = requirements.upper ? 'requirement-item requirement-met' : 'requirement-item requirement-unmet';
            document.getElementById('reqLower').className = requirements.lower ? 'requirement-item requirement-met' : 'requirement-item requirement-unmet';
            document.getElementById('reqNumber').className = requirements.number ? 'requirement-item requirement-met' : 'requirement-item requirement-unmet';

            // Calculate strength
            let strength = 0;
            if (requirements.length) strength++;
            if (requirements.upper) strength++;
            if (requirements.lower) strength++;
            if (requirements.number) strength++;

            // Update strength bar
            const strengthBar = document.getElementById('passwordStrength');
            strengthBar.className = 'password-strength ';
            if (password.length === 0) {
                strengthBar.className = 'password-strength';
            } else if (strength === 1) {
                strengthBar.className += 'strength-weak';
            } else if (strength === 2) {
                strengthBar.className += 'strength-fair';
            } else if (strength === 3) {
                strengthBar.className += 'strength-good';
            } else if (strength === 4) {
                strengthBar.className += 'strength-strong';
            }

            return strength === 4;
        }

        // Check password match
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirm.length === 0) {
                matchText.textContent = '';
            } else if (password === confirm) {
                matchText.textContent = '✓ Passwords match';
                matchText.className = 'form-text text-success';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.className = 'form-text text-danger';
            }
        }

        // Update submit button state
        function updateSubmitButton() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            const isStrong = checkPasswordStrength();
            const passwordsMatch = password === confirm && password.length > 0;
            
            document.getElementById('submitBtn').disabled = !(isStrong && passwordsMatch && terms);
        }

        // Event listeners
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength();
            checkPasswordMatch();
            updateSubmitButton();
        });

        document.getElementById('confirm_password').addEventListener('input', function() {
            checkPasswordMatch();
            updateSubmitButton();
        });

        document.getElementById('terms').addEventListener('change', updateSubmitButton);
    </script>
</body>
</html>