<?php
session_start();
include 'config.php';
include 'navbar.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

/* =========================
   HANDLE CANCEL REQUEST
========================= */
if(isset($_GET['cancel'])){
    $tn = $_GET['cancel'];

    $stmt = $conn->prepare("
        UPDATE bookings 
        SET status='Cancelled' 
        WHERE tracking_number=? 
        AND user_id=? 
        AND status IN ('Pending','Booked')
    ");
    $stmt->bind_param("si", $tn, $user_id);
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}

// Fetch bookings
$sql = "
    SELECT tracking_number, sender_name, receiver_name,
           parcel_weight, booking_date, status
    FROM bookings
    WHERE user_id = $user_id
    ORDER BY booking_date DESC
";
$parcels = $conn->query($sql);
?>

<style>
body {
    background: #eef2ff;
    font-family: 'Segoe UI', Tahoma, sans-serif;
    margin: 0;
}

/* HEADER */
.dashboard-container {
    max-width: 1200px;
    margin: 50px auto;
    padding: 20px 30px;
}

.dashboard-header {
    text-align: center;
    margin-bottom: 40px;
    background: linear-gradient(90deg, #2A3EB1, #4c6ef5);
    color: #fff;
    padding: 25px 20px;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.dashboard-header h1 {
    font-size: 32px;
    margin: 0;
}

.dashboard-header p {
    font-size: 15px;
    color: #e0e0ff;
}

/* ✅ IMPROVED GRID */
.card-wrapper {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

/* ✅ MODERN CARD */
.parcel-card {
    background: linear-gradient(145deg, #ffffff, #f8faff);
    padding: 22px 24px;
    border-radius: 22px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    transition: all 0.35s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.parcel-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, #2A3EB1, #4c6ef5);
}

.parcel-card:hover {
    transform: translateY(-10px) scale(1.01);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
}

/* INFO */
.parcel-info {
    margin-bottom: 15px;
}

.parcel-info div {
    display: flex;
    align-items: center;
    margin-bottom: 12px;
    font-size: 14.5px;
}

.parcel-info strong {
    width: 95px;
    color: #2A3EB1;
}

/* STATUS */
.status-badge {
    padding: 6px 14px;
    border-radius: 25px;
    font-size: 13px;
    font-weight: 600;
    color: #fff;
}

.pending {background: #f59e0b;}
.booked {background: #6b7280;}
.delivered {background: #10b981;}
.cancelled {background: #dc2626;}
.intransit {background: #0891b2;}

/* FOOTER AREA */
.parcel-status {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 10px;
    padding-top: 12px;
    border-top: 1px dashed #e0e7ff;
}

/* BUTTONS */
.action-buttons a {
    text-decoration: none;
    background: linear-gradient(135deg, #2A3EB1, #4c6ef5);
    color: #fff;
    padding: 7px 14px;
    border-radius: 12px;
    font-size: 13px;
    margin-left: 5px;
    transition: 0.3s;
}

.action-buttons a:hover {
    transform: translateY(-2px);
}

/* CANCEL BUTTON */
.cancel-btn {
    background: #dc2626 !important;
}

/* EMPTY */
.no-parcels {
    text-align: center;
    margin-top: 50px;
    color: #555;
}
</style>

<div class="dashboard-container">

    <div class="dashboard-header">
        <h1>Hello, <?= htmlspecialchars($user_name) ?> 👋</h1>
        <p>Today is <?= date('l, d M Y') ?>. Check your booked deliveries below.</p>
    </div>

    <?php if($parcels->num_rows > 0): ?>
        <div class="card-wrapper">

            <?php while($row = $parcels->fetch_assoc()): ?>
                <div class="parcel-card">

                    <div class="parcel-info">
                        <div>
                            <strong>Tracking:</strong>
                            <a href="track.php?tn=<?= $row['tracking_number'] ?>">
                                <?= $row['tracking_number'] ?>
                            </a>
                        </div>
                        <div><strong>Sender:</strong> <?= htmlspecialchars($row['sender_name']) ?></div>
                        <div><strong>Receiver:</strong> <?= htmlspecialchars($row['receiver_name']) ?></div>
                        <div><strong>Weight:</strong> <?= $row['parcel_weight'] ?> kg</div>
                        <div><strong>Date:</strong> <?= date('d M, Y', strtotime($row['booking_date'])) ?></div>
                    </div>

                    <div class="parcel-status">
                        <span class="status-badge <?= strtolower(str_replace(' ','',$row['status'])) ?>">
                            <?= $row['status'] ?>
                        </span>

                        <div class="action-buttons">
                            <a href="track.php?tn=<?= $row['tracking_number'] ?>">
                                Track
                            </a>

                            <?php if(in_array($row['status'], ['Pending','Booked'])): ?>
                                <a href="?cancel=<?= $row['tracking_number'] ?>"
                                   class="cancel-btn"
                                   onclick="return confirm('Cancel this booking?')">
                                   Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            <?php endwhile; ?>

        </div>
    <?php else: ?>
        <div class="no-parcels">
            You have no deliveries booked yet.
        </div>
    <?php endif; ?>

</div>