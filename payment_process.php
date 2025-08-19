<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

require_role('ADMIN');

$database = new Database();
$pdo = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    redirect_with_message('grid.php', 'Invalid request', 'error');
}

$resourceId = $_POST['resource_id'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);

if (empty($resourceId) || $amount <= 0) {
    redirect_with_message('grid.php', 'Invalid payment details', 'error');
}

// Get UPI settings
$stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'upi_id'");
$stmt->execute();
$upiId = $stmt->fetchColumn() ?: 'owner@upi';

// Create payment record
try {
    $stmt = $pdo->prepare("
        INSERT INTO payments (booking_id, amount, payment_method, payment_status, admin_id) 
        VALUES (0, ?, 'UPI', 'PENDING', ?)
    ");
    $stmt->execute([$amount, $_SESSION['user_id']]);
    
    // Generate UPI payment URL
    $upiUrl = "upi://pay?pa=" . urlencode($upiId) . "&pn=LPST%20Bookings&am=" . $amount . "&cu=INR&tn=Room%20Payment";
    
    // Redirect to payment confirmation page
    $_SESSION['payment_amount'] = $amount;
    $_SESSION['payment_resource'] = $resourceId;
    $_SESSION['upi_url'] = $upiUrl;
    
    header('Location: payment_confirm.php');
    exit;
    
} catch (Exception $e) {
    redirect_with_message('grid.php', 'Payment processing failed', 'error');
}
?>