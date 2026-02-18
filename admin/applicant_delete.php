<?php
session_start();
require_once '../db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    die('Invalid applicant ID.');
}

// First, get file paths to delete physical files
$stmt = $conn->prepare('SELECT id_document_path, accreditation_document_path, company_registration_document_path, qualification_document_path FROM construction_applications WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$files = $result->fetch_assoc();

if ($files) {
    // Delete physical files
    foreach ($files as $file) {
        if (!empty($file)) {
            $filePath = '../uploads/' . $file;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
    }
}

// Delete from database
$stmt = $conn->prepare('DELETE FROM construction_applications WHERE id = ?');
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    $_SESSION['message'] = 'Applicant deleted successfully.';
    $_SESSION['message_type'] = 'success';
} else {
    $_SESSION['message'] = 'Failed to delete applicant.';
    $_SESSION['message_type'] = 'danger';
}

header('Location: admin_portal.php#applicants');
exit();
?>