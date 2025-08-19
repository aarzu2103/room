<?php
require_once 'includes/functions.php';
require_once 'config/database.php';

require_role('ADMIN');

$database = new Database();
$pdo = $database->getConnection();

// Auto-update pending bookings
update_pending_bookings($pdo);

// Get all resources
$stmt = $pdo->prepare("SELECT * FROM resources WHERE is_active = 1 ORDER BY type, CAST(identifier AS UNSIGNED), identifier");
$stmt->execute();
$resources = $stmt->fetchAll();

// Get today's advanced bookings
$todayAdvanced = get_today_advanced_bookings($pdo);
$todayAdvancedIds = array_column($todayAdvanced, 'resource_id');

$flash = get_flash_message();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - L.P.S.T Bookings</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="top-nav">
        <div class="nav-links">
            <a href="advanced.php" class="nav-button">Advanced Booking</a>
        </div>
        <a href="/" class="nav-brand">L.P.S.T Bookings</a>
        <div class="nav-links">
            <a href="admin/profile.php" class="nav-button">Profile</a>
            <span style="margin-right: 1rem;">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="logout.php" class="nav-button danger">Logout</a>
        </div>
    </nav>

    <div class="container">
        <?php if ($flash): ?>
            <div class="flash-message flash-<?= $flash['type'] ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <h2>Room & Hall Status</h2>
        
        <div class="resources-grid">
            <?php foreach ($resources as $resource): ?>
                <?php 
                $booking = get_resource_status($resource['id'], $pdo);
                $isOccupied = $booking !== false;
                $isTodayAdvance = in_array($resource['id'], $todayAdvancedIds);
                ?>
                
                <div class="resource-box <?= $isOccupied ? 'occupied' : ($isTodayAdvance ? 'today-advance' : 'vacant') ?>">
                    <?php if (!$booking['is_paid'] && $isOccupied): ?>
                        <div class="unpaid-ribbon">UNPAID</div>
                    <?php endif; ?>
                    
                    <div class="status-badge <?= $isOccupied ? 'status-' . strtolower($booking['status']) : 'status-vacant' ?>">
                        <?= $isOccupied ? $booking['status'] : 'VACANT' ?>
                    </div>
                    
                    <?php if ($isTodayAdvance): ?>
                        <div class="status-badge today-badge">TODAY: ADVANCED BOOKING</div>
                    <?php endif; ?>
                    
                    <div class="resource-title">
                        <?= htmlspecialchars($resource['display_name']) ?>
                    </div>
                    
                    <?php if ($isOccupied): ?>
                        <div style="font-size: 0.8rem; margin: 0.5rem 0;">
                            <strong>Client:</strong> <?= htmlspecialchars($booking['client_name']) ?><br>
                            <strong>Check-in:</strong> <?= date('M j, Y g:i A', strtotime($booking['check_in'])) ?><br>
                            <?php if ($booking['status'] !== 'PENDING'): ?>
                                <div class="live-counter" data-checkin="<?= $booking['check_in'] ?>">
                                    Calculating...
                                </div>
                            <?php else: ?>
                                <div style="color: var(--danger-color); font-weight: 600;">
                                    ⚠️ REQUIRES ACTION
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="resource-actions">
                        <?php if (!$isOccupied && !$isTodayAdvance): ?>
                            <a href="booking_new.php?type=<?= $resource['type'] ?>&id=<?= $resource['id'] ?>" class="btn btn-primary">Book Now</a>
                        <?php elseif ($isTodayAdvance): ?>
                            <a href="booking_advance_convert.php?resource_id=<?= $resource['id'] ?>" class="btn btn-success">Convert to Active</a>
                        <?php else: ?>
                            <a href="booking_manage.php?id=<?= $booking['id'] ?>" class="btn btn-warning">Details</a>
                        <?php endif; ?>
                        
                        <button onclick="openPaymentModal(<?= $resource['id'] ?>, '<?= htmlspecialchars($resource['display_name']) ?>')" 
                                class="btn btn-outline">Make Payment</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (!empty($todayAdvanced)): ?>
            <div class="advanced-section">
                <h3>Today's Advanced Bookings Ready for Check-in</h3>
                <div class="advanced-grid">
                    <?php foreach ($todayAdvanced as $booking): ?>
                        <div class="advanced-box">
                            <strong><?= htmlspecialchars($booking['display_name']) ?></strong><br>
                            Client: <?= htmlspecialchars($booking['client_name']) ?><br>
                            <a href="booking_advance_convert.php?resource_id=<?= $booking['resource_id'] ?>" 
                               class="btn btn-success" style="margin-top: 0.5rem;">Convert to Active Booking</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Make Payment</h3>
                <button type="button" class="close-modal" onclick="closePaymentModal()">&times;</button>
            </div>
            <form id="paymentForm" method="POST" action="payment_process.php">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <input type="hidden" name="resource_id" id="paymentResourceId">
                
                <div class="form-group">
                    <label class="form-label">Resource</label>
                    <input type="text" id="paymentResourceName" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="amount" class="form-label">Amount (₹)</label>
                    <input type="number" id="amount" name="amount" class="form-control" min="1" step="0.01" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Pay Now via UPI</button>
            </form>
        </div>
    </div>

    <script src="assets/script.js"></script>
</body>
</html>