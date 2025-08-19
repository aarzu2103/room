<?php
require_once 'includes/functions.php';
require_role('ADMIN');

if (!isset($_SESSION['payment_amount']) || !isset($_SESSION['upi_url'])) {
    redirect_with_message('grid.php', 'Payment session expired', 'error');
}

$amount = $_SESSION['payment_amount'];
$upiUrl = $_SESSION['upi_url'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - L.P.S.T Bookings</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2>Complete Payment</h2>
            
            <div class="dashboard-card" style="text-align: center;">
                <h3>Amount: <?= format_currency($amount) ?></h3>
                
                <div style="margin: 2rem 0;">
                    <a href="<?= htmlspecialchars($upiUrl) ?>" class="btn btn-primary" style="font-size: 1.2rem;">
                        Pay Now via UPI
                    </a>
                </div>
                
                <p style="margin: 1rem 0; color: var(--dark-color);">
                    Click the button above to open your UPI app and complete the payment.
                </p>
                
                <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                    <p style="font-size: 0.9rem; color: var(--dark-color);">
                        After completing the payment, inform the admin for confirmation.
                    </p>
                    <a href="grid.php" class="btn btn-outline">Return to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<?php
// Clear payment session
unset($_SESSION['payment_amount']);
unset($_SESSION['payment_resource']);
unset($_SESSION['upi_url']);
?>