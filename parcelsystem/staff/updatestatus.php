<?php
session_start();
include 'config.php';
include 'navbar.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'staff'){
    header("Location: stafflogin.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['staff_name'] ?? 'Staff';

// All possible statuses
$all_statuses = ['Booked','Picked Up','In Transit','At Sorting Center','Out for Delivery','Delivered','Delayed','Returned','Cancelled'];

// --- Handle status update only ---
if(isset($_POST['update_status'])){
    $parcel_id = intval($_POST['parcel_id'] ?? 0);
    $new_status = $_POST['current_status'] ?? '';
    if($parcel_id && in_array($new_status, $all_statuses)){
        $stmt = $conn->prepare("UPDATE bookings SET status=? WHERE id=? AND staff_id=?");
        $stmt->bind_param("sii", $new_status, $parcel_id, $staff_id);
        $stmt->execute();
        $stmt->close();
        header("Location: delivery.php");
        exit();
    }
}

// --- Mark as delivered ---
if(isset($_POST['deliver'])){
    $parcel_id = intval($_POST['parcel_id'] ?? 0);
    if($parcel_id){
        $conn->query("UPDATE bookings SET status='Delivered' WHERE id=$parcel_id AND staff_id=$staff_id");
        header("Location: delivery.php");
        exit();
    }
}

// Fetch parcels for this staff
$parcels = $conn->query("SELECT * FROM bookings WHERE staff_id=$staff_id AND status!='Delivered' ORDER BY id DESC");

// Function for colored badges
function statusBadge($status){
    $colors = [
        'Booked'=>'#6c757d','Picked Up'=>'#007bff','In Transit'=>'#17a2b8',
        'At Sorting Center'=>'#6610f2','Out for Delivery'=>'#fd7e14','Delivered'=>'#28a745',
        'Delayed'=>'#ffc107','Returned'=>'#6f42c1','Cancelled'=>'#dc3545','Pending'=>'#6c757d'
    ];
    $color = $colors[$status] ?? '#6c757d';
    return "<span style='background:$color;color:#fff;padding:3px 8px;border-radius:12px;font-size:0.85em;'>$status</span>";
}
?>

<div class="container" style="padding:25px;">
    <h2 style="margin-bottom:20px; color:#333;">Update Parcel Status</h2>

    <?php if($parcels->num_rows>0): ?>
    <table style="width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05);">
        <thead style="background:#f7f7f7;">
            <tr>
                <th style="padding:12px;">ID</th>
                <th>Sender</th>
                <th>Receiver</th>
                <th>Status</th>
                <th>Update Status</th>
                <th>Mark Delivered</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row=$parcels->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #eee; transition:0.2s;" 
                onmouseover="this.style.background='#f0f8ff'" onmouseout="this.style.background='#fff'">
                <td style="padding:10px;"><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['sender_name']) ?></td>
                <td><?= htmlspecialchars($row['receiver_name']) ?></td>
                <td><?= statusBadge($row['status']) ?></td>
                <td>
                    <form method="POST" style="display:flex; gap:5px; align-items:center;">
                        <input type="hidden" name="parcel_id" value="<?= $row['id'] ?>">
                        <select name="current_status" class="status-select">
                            <?php foreach($all_statuses as $status): ?>
                                <option value="<?= $status ?>" <?= $row['status']==$status?'selected':'' ?>><?= $status ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" class="btn-update">Update</button>
                    </form>
                </td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="parcel_id" value="<?= $row['id'] ?>">
                        <button type="submit" name="deliver" class="btn-deliver">Mark Delivered</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color:#555;">No pending parcels.</p>
    <?php endif; ?>
</div>

<style>
.status-select { padding:5px 8px; border-radius:5px; border:1px solid #ccc; }
.btn-update { background:#007bff; color:#fff; border:none; padding:6px 10px; border-radius:6px; cursor:pointer; }
.btn-deliver { background:#28a745; color:#fff; border:none; padding:6px 10px; border-radius:6px; cursor:pointer; }
</style>
