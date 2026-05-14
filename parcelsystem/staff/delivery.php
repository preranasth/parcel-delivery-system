<?php
session_start();
include 'config.php';
include 'navbar.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'staff'){
    header("Location: login.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];

// --- Handle Accept/Reject action (only staff_response, status unchanged) ---
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['parcel_id'], $_POST['action'])){
    $parcel_id = intval($_POST['parcel_id']);
    $response = $_POST['action'] === 'accept' ? 'Accepted' : 'Rejected';

    $stmt = $conn->prepare("UPDATE bookings SET staff_response=? WHERE id=? AND staff_id=?");
    $stmt->bind_param("sii", $response, $parcel_id, $staff_id);
    $stmt->execute();
    $stmt->close();

    header("Location: delivery.php"); // Refresh page
    exit();
}

// --- Fetch assigned parcels ---
$assigned_parcels = $conn->query("SELECT * FROM bookings WHERE staff_id=$staff_id");
?>

<div class="container" style="padding:25px;">
    <h2 style="margin-bottom:20px; color:#333;">My Deliveries</h2>

    <?php if($assigned_parcels->num_rows>0): ?>
    <table style="width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05);">
        <thead style="background:#f7f7f7;">
            <tr>
                <th style="padding:12px;">ID</th>
                <th>Sender</th>
                <th>Receiver</th>
                <th>Weight</th>
                <th>Package Type</th>
                <th>Status</th>
                <th>Staff Response</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $assigned_parcels->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #eee; transition:0.2s;" 
                onmouseover="this.style.background='#f0f8ff'" onmouseout="this.style.background='#fff'">
                <td style="padding:10px;"><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['sender_name']) ?></td>
                <td><?= htmlspecialchars($row['receiver_name']) ?></td>
                <td><?= htmlspecialchars($row['parcel_weight']) ?> kg</td>
                <td><?= htmlspecialchars($row['package_type']) ?></td>
                <td style="font-weight:bold; color:
                    <?php 
                        switch($row['status']){
                            case 'In Transit': echo '#3498db'; break;
                            case 'Rejected': echo '#e74c3c'; break;
                            case 'Booked': echo '#f39c12'; break;
                            default: echo '#333';
                        }
                    ?>;">
                    <?= $row['status'] ?>
                </td>
                <td><?= $row['staff_response'] ?: 'Pending' ?></td>
                <td>
                    <?php if(strtolower(trim($row['staff_response'] ?? 'Pending')) == 'pending'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="parcel_id" value="<?= $row['id'] ?>">
                        <button type="submit" name="action" value="accept" style="padding:5px 10px; background:#2ecc71; color:#fff; border:none; border-radius:5px; cursor:pointer;">Accept</button>
                        <button type="submit" name="action" value="reject" style="padding:5px 10px; background:#e74c3c; color:#fff; border:none; border-radius:5px; cursor:pointer;">Reject</button>
                    </form>
                    <?php else: ?>
                        <span style="color:#888;">No action</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="color:#555;">No assigned parcels.</p>
    <?php endif; ?>
</div>
<?php
include 'config.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'staff'){
    header("Location: stafflogin.php");
    exit();
}

$staff_id = $_SESSION['staff_id'];

// Warehouse coordinates
$warehouse_lat = 27.7172;
$warehouse_lon = 85.3240;

/* ---------------- Haversine Distance Function ---------------- */
function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // KM
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $earthRadius * $c;
}

/* ---------------- Fetch Parcels ---------------- */
$query = "
SELECT id, sender_name, receiver_name, parcel_weight, package_type, status,
       pickup_lat, pickup_lng, delivery_lat, delivery_lng
FROM bookings 
WHERE staff_id = $staff_id AND status != 'Delivered'
";

$result = $conn->query($query);

$parcels = [];

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        $parcels[] = $row;
    }
}

/* ---------------- Generate Delivery Order (Nearest Neighbor) ---------------- */
$delivery_order = [];
$visited = array_fill(0, count($parcels), false);
$current_lat = $warehouse_lat;
$current_lon = $warehouse_lon;
$total_distance_all = 0;

while(count($delivery_order) < count($parcels)){
    $nearest_idx = -1;
    $min_distance = PHP_INT_MAX;

    foreach($parcels as $i => $parcel){
        if(!$visited[$i]){
            $dist = haversineDistance($current_lat, $current_lon, $parcel['pickup_lat'], $parcel['pickup_lng']);
            if($dist < $min_distance){
                $min_distance = $dist;
                $nearest_idx = $i;
            }
        }
    }

    if($nearest_idx != -1){
        $parcel = $parcels[$nearest_idx];

        $distance_to_pickup = haversineDistance($current_lat, $current_lon, $parcel['pickup_lat'], $parcel['pickup_lng']);
        $distance_to_delivery = haversineDistance($parcel['pickup_lat'], $parcel['pickup_lng'], $parcel['delivery_lat'], $parcel['delivery_lng']);
        $total_distance = $distance_to_pickup + $distance_to_delivery;
        $total_distance_all += $total_distance;

        $delivery_order[] = [
            'id' => $parcel['id'],
            'pickup' => $parcel['sender_name'],
            'pickup_lat' => $parcel['pickup_lat'],
            'pickup_lng' => $parcel['pickup_lng'],
            'delivery' => $parcel['receiver_name'],
            'delivery_lat' => $parcel['delivery_lat'],
            'delivery_lng' => $parcel['delivery_lng'],
            'weight' => $parcel['parcel_weight'],
            'package' => $parcel['package_type'],
            'status' => $parcel['status'],
            'distance' => $total_distance
        ];

        $current_lat = $parcel['delivery_lat'];
        $current_lon = $parcel['delivery_lng'];

        $visited[$nearest_idx] = true;
    }
}

?>

<div class="container" style="padding:25px;">
    <h2 style="margin-bottom:20px; color:#333;">Optimized Delivery Order & Map</h2>

    <!-- Map -->
    <div id="map" style="height:500px; width:100%; margin-bottom:20px;"></div>

    <?php if(!empty($delivery_order)): ?>
    <table style="width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05);">
        <thead style="background:#f7f7f7;">
            <tr>
                <th>Step</th>
                <th>Parcel ID</th>
                <th>Pickup → Delivery</th>
                <th>Weight</th>
                <th>Package</th>
                <th>Status</th>
                <th>Total Distance (km)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $highlighted = false;
            foreach($delivery_order as $index => $parcel):
                $highlight = '';
                if(!$highlighted && in_array($parcel['status'], ['Pending', 'Picked Up', 'In Transit'])){
                    $highlight = 'background-color:#d1f7d1; font-weight:bold;';
                    $highlighted = true;
                }
            ?>
            <tr style="<?= $highlight ?>">
                <td><?= $index+1 ?></td>
                <td><?= $parcel['id'] ?></td>
                <td><?= htmlspecialchars($parcel['pickup']) ?> → <?= htmlspecialchars($parcel['delivery']) ?></td>
                <td><?= $parcel['weight'] ?> kg</td>
                <td><?= htmlspecialchars($parcel['package']) ?></td>
                <td><?= $parcel['status'] ?></td>
                <td><?= number_format($parcel['distance'],2) ?> km</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="font-weight:bold; background:#f0f0f0;">
                <td colspan="6" style="text-align:right;">Total Distance:</td>
                <td><?= number_format($total_distance_all,2) ?> km</td>
            </tr>
        </tfoot>
    </table>

    <?php else: ?>
        <p>No assigned deliveries.</p>
    <?php endif; ?>
</div>

<!-- Leaflet JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
var map = L.map('map').setView([<?= $warehouse_lat ?>, <?= $warehouse_lon ?>], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: 'Map data © <a href="https://openstreetmap.org">OpenStreetMap</a>'
}).addTo(map);

// Warehouse marker
var warehouse = L.marker([<?= $warehouse_lat ?>, <?= $warehouse_lon ?>]).addTo(map).bindPopup("Warehouse");

var routeCoords = [[<?= $warehouse_lat ?>, <?= $warehouse_lon ?>]];

<?php foreach($delivery_order as $parcel): ?>
    // Pickup marker
    var pickup = [<?= $parcel['pickup_lat'] ?>, <?= $parcel['pickup_lng'] ?>];
    L.marker(pickup).addTo(map).bindPopup("Parcel <?= $parcel['id'] ?> Pickup: <?= htmlspecialchars($parcel['pickup']) ?>");
    routeCoords.push(pickup);

    // Delivery marker
    var delivery = [<?= $parcel['delivery_lat'] ?>, <?= $parcel['delivery_lng'] ?>];
    L.marker(delivery).addTo(map).bindPopup("Parcel <?= $parcel['id'] ?> Delivery: <?= htmlspecialchars($parcel['delivery']) ?>");
    routeCoords.push(delivery);
<?php endforeach; ?>

// Draw route polyline
L.polyline(routeCoords, {color: 'blue'}).addTo(map);
map.fitBounds(routeCoords);
</script>