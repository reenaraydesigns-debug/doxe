<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log for debugging
error_log("=== New Form Submission ===");
error_log("POST size: " . strlen(file_get_contents('php://input')) . " bytes");

// Include database connection
require_once './db_connect.php';

// ====================
// CONFIGURATION
// ====================

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

define('UPLOAD_DIR', $upload_dir);
define('MAX_FILE_SIZE', 17 * 1024 * 1024); // 17MB
define('ALLOWED_FILE_TYPES', ['application/pdf', 'image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png']);
define('ALLOWED_FILE_EXTS', ['pdf', 'jpeg', 'jpg', 'png']);

// ====================
// FORM PROCESSING
// ====================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Check for POST size issues
$contentLength = $_SERVER['CONTENT_LENGTH'] ?? 0;
$postMaxSize = ini_get('post_max_size');
$postMaxBytes = return_bytes($postMaxSize);

if ($contentLength > $postMaxBytes) {
    display_error_page("Upload Too Large", 
        "Your file upload exceeds the server limit of " . $postMaxSize . ". Please reduce file sizes or contact administrator.");
    exit();
}

// Check if POST data is empty
if (empty($_POST)) {
    display_error_page("No Data Received", 
        "No form data was received. This usually happens when file uploads are too large. " .
        "Current server limit: " . ini_get('post_max_size'));
    exit();
}

// Validate required fields
$requiredFields = [
    'firstName', 'lastName', 'idNumber', 'dob', 'email', 'phone', 'address',
    'country', 'timezone', 'position', 'experience', 'skills', 'availability',
    'qualification', 'accreditation', 'companyRegistration', 'disability', 
    'criminalRecord', 'coverLetter', 'terms', 'privacy'
];

$errors = [];

foreach ($requiredFields as $field) {
    $fieldExists = isset($_POST[$field]);
    $fieldValue = $_POST[$field] ?? '';
    
    if (!$fieldExists || (is_array($fieldValue) && empty($fieldValue)) || (!is_array($fieldValue) && trim($fieldValue) === '')) {
        $errors[] = "Required field missing: " . htmlspecialchars($field);
    }
}

// Validate email format if email exists
if (isset($_POST['email']) && !empty($_POST['email'])) {
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
}

// Validate phone number
if (isset($_POST['phone']) && !empty($_POST['phone'])) {
    $phone = preg_replace('/[^0-9+]/', '', $_POST['phone']);
    if (strlen($phone) < 10 || strlen($phone) > 15) {
        $errors[] = "Invalid phone number format";
    }
}

// Validate file uploads
if (isset($_FILES) && !empty($_FILES)) {
    $fileErrors = validate_files($_FILES);
    $errors = array_merge($errors, $fileErrors);
}

// If no errors, process the form
if (empty($errors)) {
    try {
        // Begin transaction
        $conn->begin_transaction();
        
        // Check for duplicate application (within last 30 days)
        $email = trim($_POST['email']);
        $position = trim($_POST['position']);
        
        $dupCheckSql = "SELECT COUNT(*) FROM construction_applications 
                        WHERE email = ? AND position = ? 
                        AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $dupStmt = $conn->prepare($dupCheckSql);
        $dupStmt->bind_param("ss", $email, $position);
        $dupStmt->execute();
        $dupResult = $dupStmt->get_result();
        $dupRow = $dupResult->fetch_row();
        $dupStmt->close();
        
        if ($dupRow[0] > 0) {
            $conn->rollback();
            display_error_page("Duplicate Application", 
                "You have already applied for this position within the last 30 days with the email address <strong>" . htmlspecialchars($email) . "</strong>.");
            exit();
        }
        
        // Process file uploads
        $uploadResults = process_file_uploads($_FILES);
        
        // Prepare data for database
        $data = prepare_application_data($_POST, $uploadResults, $conn);
        
        // Insert into database
        $insertResult = insert_application($conn, $data);
        
        if ($insertResult) {
            $conn->commit();
            
            // Log success
            error_log("Application successfully saved for: " . $data['email']);
            
            // Display success page
            display_success_page("Application Submitted Successfully!", 
                "Thank you for your construction application, <strong>" . htmlspecialchars($data['first_name'] . ' ' . $data['last_name']) . "</strong>!<br><br>
                We have received your application and will review it within 14 business days.<br>
                A confirmation has been sent to: <strong>" . htmlspecialchars($data['email']) . "</strong>");
            exit();
        } else {
            throw new Exception("Database insertion failed");
        }
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Form processing error: " . $e->getMessage());
        display_error_page("Processing Error", 
            "An error occurred while processing your application.<br>Please try again or contact support.<br><br>" .
            "Error: " . $e->getMessage());
        exit();
    }
} else {
    // Show validation errors
    display_validation_errors($errors);
    exit();
}

// ====================
// HELPER FUNCTIONS
// ====================

function return_bytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    $val = (int)$val;
    switch($last) {
        case 'g': $val *= 1024;
        case 'm': $val *= 1024;
        case 'k': $val *= 1024;
    }
    return $val;
}

function validate_files($files) {
    $errors = [];
    
    if (!isset($files) || !is_array($files)) {
        return ['No files uploaded'];
    }
    
    // Validate ID document (required)
    if (!isset($files['idDocument']) || $files['idDocument']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "ID document is required";
    } elseif ($files['idDocument']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Error uploading ID document: " . getUploadError($files['idDocument']['error']);
    } else {
        $fileErrors = validate_single_file($files['idDocument'], 'ID Document');
        $errors = array_merge($errors, $fileErrors);
    }
    
    // Validate accreditation document if provided
    if (isset($files['accreditationDocument']) && $files['accreditationDocument']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($files['accreditationDocument']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading accreditation document: " . getUploadError($files['accreditationDocument']['error']);
        } else {
            $fileErrors = validate_single_file($files['accreditationDocument'], 'Accreditation Document');
            $errors = array_merge($errors, $fileErrors);
        }
    }
    
    // Validate company registration document if provided
    if (isset($files['companyRegistrationDocument']) && $files['companyRegistrationDocument']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($files['companyRegistrationDocument']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading company registration document: " . getUploadError($files['companyRegistrationDocument']['error']);
        } else {
            $fileErrors = validate_single_file($files['companyRegistrationDocument'], 'Company Registration Document');
            $errors = array_merge($errors, $fileErrors);
        }
    }
    
    // Validate qualification document if provided
    if (isset($files['qualificationDocument']) && $files['qualificationDocument']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($files['qualificationDocument']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading qualification document: " . getUploadError($files['qualificationDocument']['error']);
        } else {
            $fileErrors = validate_single_file($files['qualificationDocument'], 'Qualification Document');
            $errors = array_merge($errors, $fileErrors);
        }
    }
    
    return $errors;
}

function getUploadError($errorCode) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds server limit',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds form limit',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
    ];
    return $errors[$errorCode] ?? 'Unknown error (code: ' . $errorCode . ')';
}

function validate_single_file($file, $fieldName) {
    $errors = [];
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $sizeMB = round(MAX_FILE_SIZE / (1024 * 1024), 1);
        $actualSize = round($file['size'] / (1024 * 1024), 1);
        $errors[] = "$fieldName exceeds maximum file size of {$sizeMB}MB (your file: {$actualSize}MB)";
        return $errors;
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($mime, ALLOWED_FILE_TYPES) && !in_array($ext, ALLOWED_FILE_EXTS)) {
        $errors[] = "Invalid file type for $fieldName. Allowed: PDF, JPEG, JPG, PNG. Detected: $mime";
    }
    
    return $errors;
}

function process_file_uploads($files) {
    // Create upload directory if it doesn't exist
    if (!file_exists(UPLOAD_DIR)) {
        if (!mkdir(UPLOAD_DIR, 0755, true)) {
            throw new Exception("Cannot create upload directory");
        }
    }
    
    // Ensure directory is writable
    if (!is_writable(UPLOAD_DIR)) {
        throw new Exception("Upload directory is not writable");
    }
    
    $results = [];
    $fileFields = ['idDocument', 'accreditationDocument', 'companyRegistrationDocument', 'qualificationDocument'];
    
    foreach ($fileFields as $field) {
        if (isset($files[$field]) && $files[$field]['error'] === UPLOAD_ERR_OK) {
            $file = $files[$field];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            // Generate unique filename
            $timestamp = date('Y-m-d_H-i-s');
            $random = bin2hex(random_bytes(4));
            $filename = $field . '_' . $timestamp . '_' . $random . '.' . $ext;
            $targetPath = UPLOAD_DIR . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                // Store relative path for database
                $results[$field . '_path'] = 'uploads/' . $filename;
                error_log("File uploaded: $field -> $filename");
            } else {
                throw new Exception("Failed to upload $field");
            }
        }
    }
    
    return $results;
}

function prepare_application_data($post, $uploads, $conn) {
    // Handle skills array
    $skills = isset($post['skills']) && is_array($post['skills']) ? implode(', ', $post['skills']) : '';
    
    // Handle optional fields
    $accreditation = trim($post['accreditation'] ?? '');
    if (empty($accreditation)) $accreditation = 'N/A';
    
    $companyRegistration = trim($post['companyRegistration'] ?? '');
    if (empty($companyRegistration)) $companyRegistration = 'N/A';
    
    // Handle conditional fields
    $otherQualification = null;
    if (isset($post['qualification']) && $post['qualification'] === 'Other' && isset($post['otherQualText']) && !empty($post['otherQualText'])) {
        $otherQualification = trim($post['otherQualText']);
    }
    
    $disabilityDetails = null;
    if (isset($post['disability']) && $post['disability'] === 'Yes' && isset($post['disabilityDetails']) && !empty($post['disabilityDetails'])) {
        $disabilityDetails = trim($post['disabilityDetails']);
    }
    
    $criminalDetails = null;
    if (isset($post['criminalRecord']) && $post['criminalRecord'] === 'Yes' && isset($post['criminalDetails']) && !empty($post['criminalDetails'])) {
        $criminalDetails = trim($post['criminalDetails']);
    }
    
    $data = [
        'first_name' => $conn->real_escape_string(trim($post['firstName'])),
        'last_name' => $conn->real_escape_string(trim($post['lastName'])),
        'id_number' => $conn->real_escape_string(trim($post['idNumber'])),
        'dob' => $conn->real_escape_string(trim($post['dob'])),
        'email' => $conn->real_escape_string(trim($post['email'])),
        'phone' => $conn->real_escape_string(trim($post['phone'])),
        'address' => $conn->real_escape_string(trim($post['address'])),
        'country' => $conn->real_escape_string(trim($post['country'])),
        'timezone' => $conn->real_escape_string(trim($post['timezone'])),
        'position' => $conn->real_escape_string(trim($post['position'])),
        'experience' => $conn->real_escape_string(trim($post['experience'])),
        'skills' => $conn->real_escape_string($skills),
        'availability' => intval($post['availability']),
        'qualification' => $conn->real_escape_string(trim($post['qualification'])),
        'accreditation' => $conn->real_escape_string($accreditation),
        'company_registration' => $conn->real_escape_string($companyRegistration),
        'other_qualification' => $otherQualification ? $conn->real_escape_string($otherQualification) : null,
        'qualification_details' => isset($post['qualificationDetails']) && !empty($post['qualificationDetails']) ? $conn->real_escape_string(trim($post['qualificationDetails'])) : null,
        'disability' => $conn->real_escape_string(trim($post['disability'])),
        'disability_details' => $disabilityDetails ? $conn->real_escape_string($disabilityDetails) : null,
        'criminal_record' => $conn->real_escape_string(trim($post['criminalRecord'])),
        'criminal_details' => $criminalDetails ? $conn->real_escape_string($criminalDetails) : null,
        'cover_letter' => $conn->real_escape_string(trim($post['coverLetter'])),
        'references_info' => isset($post['references']) && !empty($post['references']) ? $conn->real_escape_string(trim($post['references'])) : null,
        'terms_accepted' => isset($post['terms']) ? 1 : 0,
        'privacy_accepted' => isset($post['privacy']) ? 1 : 0,
        'id_document_path' => $uploads['idDocument_path'] ?? null,
        'accreditation_document_path' => $uploads['accreditationDocument_path'] ?? null,
        'company_registration_document_path' => $uploads['companyRegistrationDocument_path'] ?? null,
        'qualification_document_path' => $uploads['qualificationDocument_path'] ?? null
    ];
    
    return $data;
}

function insert_application($conn, $data) {
    $sql = "INSERT INTO construction_applications (
        first_name, last_name, id_number, dob, email, phone, address, country, timezone,
        position, experience, skills, availability, qualification, accreditation, company_registration,
        other_qualification, qualification_details, disability, disability_details, criminal_record, 
        criminal_details, cover_letter, references_info, id_document_path, accreditation_document_path,
        company_registration_document_path, qualification_document_path, terms_accepted, privacy_accepted
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    // Bind parameters - 30 parameters
    $stmt->bind_param(
        "sssssssssssissssssssssssssssii",
        $data['first_name'],
        $data['last_name'],
        $data['id_number'],
        $data['dob'],
        $data['email'],
        $data['phone'],
        $data['address'],
        $data['country'],
        $data['timezone'],
        $data['position'],
        $data['experience'],
        $data['skills'],
        $data['availability'],
        $data['qualification'],
        $data['accreditation'],
        $data['company_registration'],
        $data['other_qualification'],
        $data['qualification_details'],
        $data['disability'],
        $data['disability_details'],
        $data['criminal_record'],
        $data['criminal_details'],
        $data['cover_letter'],
        $data['references_info'],
        $data['id_document_path'],
        $data['accreditation_document_path'],
        $data['company_registration_document_path'],
        $data['qualification_document_path'],
        $data['terms_accepted'],
        $data['privacy_accepted']
    );
    
    $result = $stmt->execute();
    
    if (!$result) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $stmt->close();
    return $result;
}

function display_error_page($title, $message) {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>$title</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>
            body { 
                background: linear-gradient(135deg, #1a3b4f 0%, #2c3e50 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 20px;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
            }
            .error-card {
                background: white;
                border-left: 4px solid #e67e22;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                text-align: center;
            }
            .error-icon {
                color: #e67e22;
                font-size: 64px;
                margin-bottom: 20px;
            }
            .btn-custom {
                background: #e67e22;
                color: white;
                padding: 12px 35px;
                border-radius: 8px;
                text-decoration: none;
                display: inline-block;
                margin-top: 20px;
                border: none;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            .btn-custom:hover {
                background: #d35400;
                color: white;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='error-card'>
                <div class='error-icon'>⚠️</div>
                <h2 class='mb-4' style='color: #1a3b4f;'>$title</h2>
                <p class='mb-4'>$message</p>
                <a href='index.php' class='btn-custom'>Return to Application</a>
            </div>
        </div>
    </body>
    </html>";
}

function display_success_page($title, $message) {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>$title</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>
            body { 
                background: linear-gradient(135deg, #1a3b4f 0%, #2c3e50 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 20px;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
            }
            .success-card {
                background: white;
                border-left: 4px solid #27ae60;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                text-align: center;
                animation: fadeInUp 0.5s ease-out;
            }
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .success-icon {
                color: #27ae60;
                font-size: 80px;
                margin-bottom: 20px;
            }
            .btn-custom {
                background: #e67e22;
                color: white;
                padding: 12px 35px;
                border-radius: 8px;
                text-decoration: none;
                display: inline-block;
                margin-top: 25px;
                border: none;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            .btn-custom:hover {
                background: #d35400;
                color: white;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
            }
            .confirmation-details {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 20px;
                margin: 20px 0;
                border-left: 3px solid #27ae60;
                text-align: left;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='success-card'>
                <div class='success-icon'>✅</div>
                <h2 class='mb-4' style='color: #1a3b4f;'>$title</h2>
                <div class='confirmation-details'>
                    <p class='mb-0'>$message</p>
                </div>
                <a href='index.php' class='btn-custom'>Submit Another Application</a>
            </div>
        </div>
    </body>
    </html>";
}

function display_validation_errors($errors) {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Validation Errors</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
        <style>
            body { 
                background: linear-gradient(135deg, #1a3b4f 0%, #2c3e50 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                padding: 20px;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
            }
            .error-card {
                background: white;
                border-left: 4px solid #c0392b;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            }
            .btn-custom {
                background: #e67e22;
                color: white;
                padding: 12px 35px;
                border-radius: 8px;
                text-decoration: none;
                display: inline-block;
                margin-top: 20px;
                border: none;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            .btn-custom:hover {
                background: #d35400;
                color: white;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
            }
            .error-list {
                text-align: left;
                color: #c0392b;
                background: #fff5f5;
                padding: 20px;
                border-radius: 10px;
                margin: 20px 0;
            }
            .error-list li {
                margin-bottom: 8px;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='error-card'>
                <h2 class='mb-4 text-center' style='color: #1a3b4f;'>⚠️ Validation Errors Found</h2>
                <div class='error-list'>
                    <ul class='mb-0'>";
    
    foreach ($errors as $error) {
        echo "<li>" . htmlspecialchars($error) . "</li>";
    }
    
    echo "              </ul>
                </div>
                <div class='text-center'>
                    <a href='javascript:history.back()' class='btn-custom'>← Go Back and Fix Errors</a>
                </div>
            </div>
        </div>
    </body>
    </html>";
    
    error_log("Form validation errors: " . implode(", ", $errors));
}
?>