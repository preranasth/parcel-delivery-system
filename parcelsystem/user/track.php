<?php
session_start();
include 'config.php';
include 'navbar.php';

$tracking_number = $_GET['tn'] ?? '';
$parcel = null;

if ($tracking_number) {
    $stmt = $conn->prepare("
        SELECT b.*, 
               s.name AS driver_name, 
               s.current_lat AS driver_lat, 
               s.current_lng AS driver_lng
        FROM bookings b
        LEFT JOIN deliverystaff s ON b.staff_id = s.id
        WHERE b.tracking_number = ?");
    $stmt->bind_param("s", $tracking_number);
    $stmt->execute();
    $parcel = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Live Tracking | SwiftParcel</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #eef2ff, #f9fafc);
        }

        .track-container {
            max-width: 950px;
            margin: 50px auto;
            padding: 25px;
            background: #fff;
            border-radius: 25px;
            box-shadow: 0 12px 35px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
            color: #2A3EB1;
            font-size: 28px;
            margin-bottom: 25px;
        }

        form {
            text-align: center;
            margin-bottom: 30px;
        }

        input[type="text"] {
            padding: 12px 20px;
            width: 300px;
            border-radius: 30px;
            border: 1px solid #ccc;
            outline: none;
            transition: 0.3s;
        }

        input[type="text"]:focus {
            border-color: #2A3EB1;
            box-shadow: 0 0 10px rgba(42,62,177,0.2);
        }

        button {
            padding: 12px 28px;
            background: linear-gradient(135deg, #2A3EB1, #4c6ef5);
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
            margin-left: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(42,62,177,0.3);
        }

        .info-panel {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            background: #f8f9ff;
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 25px;
            border: 1px solid #e0e4ff;
        }

        .info-panel div {
            flex: 1;
            min-width: 250px;
            line-height: 1.8;
        }

        .info-panel div i {
            color: #2A3EB1;
            width: 18px;
            display: inline-block;
        }

        .info-panel strong {
            color: #2A3EB1;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .pending {background: #f59e0b;}       /* ⏳ Pending */
        .booked {background: #6b7280;}        /* 📌 Booked */
        .delivered {background: #10b981;}     /* ✅ Delivered */
        .cancelled {background: #dc2626;}     /* ❌ Cancelled */
        .intransit {background: #0891b2;}     /* 🚚 In Transit */

        #live-map {
            height: 500px;
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.1);
            border: 3px solid #f1f3ff;
        }

        .msg {
            text-align: center;
            font-size: 16px;
            margin-top: 20px;
        }

        .error { color: #dc2626; }
        .info { color: #555; }

        /* Responsive */
        @media(max-width:768px){
            .info-panel {
                flex-direction: column;
            }
            input[type="text"] { width: 90%; }
        }
    </style>
</head>
<body>

<div class="track-container">
    <h2>📦 Live Parcel Tracking</h2>

    <form method="GET">
        <input type="text" name="tn" value="<?= htmlspecialchars($tracking_number) ?>" placeholder="Enter Tracking Number">
        <button type="submit"><i class="fas fa-search"></i> Track</button>
    </form>

    <?php if ($parcel): ?>
        <div class="info-panel">
            <div>
                <div><i class="fas fa-info-circle"></i> <strong>Status:</strong> 
                    <span class="status-badge <?= strtolower(str_replace(' ','',$parcel['status'])) ?>">
                        <?php
                        $statusEmoji = [
                            'pending'=>'⏳','booked'=>'📌','delivered'=>'✅','cancelled'=>'❌','intransit'=>'🚚'
                        ];
                        echo ($statusEmoji[strtolower(str_replace(' ','',$parcel['status']))] ?? '') . ' ' . $parcel['status'];
                        ?>
                    </span>
                </div>
                <div><i class="fas fa-user"></i> <strong>Driver:</strong> <?= $parcel['driver_name'] ?? 'Not assigned yet' ?></div>
                <div><i class="fas fa-box"></i> <strong>Parcel Type:</strong> <?= htmlspecialchars($parcel['package_type']) ?></div>
                <div><i class="fas fa-weight-scale"></i> <strong>Weight:</strong> <?= htmlspecialchars($parcel['parcel_weight']) ?> kg</div>
            </div>
            <div>
                <div><i class="fas fa-user-friends"></i> <strong>Receiver:</strong> <?= htmlspecialchars($parcel['receiver_name']) ?></div>
                <div><i class="fas fa-map-marker-alt"></i> <strong>Destination:</strong> <?= htmlspecialchars($parcel['receiver_address']) ?></div>
                <div><i class="fas fa-road"></i> <strong>Distance:</strong> <?= $parcel['distance_km'] ?? '-' ?> km</div>
            </div>
        </div>

        <?php if($parcel['driver_lat'] && $parcel['driver_lng']): ?>
            <div id="live-map"></div>
        <?php else: ?>
            <p class="msg info">🚚 Driver has not accepted the parcel yet. Live tracking will appear soon.</p>
        <?php endif; ?>

        <?php if($parcel['driver_lat'] && $parcel['driver_lng']): ?>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            var map = L.map('live-map').setView([<?= $parcel['pickup_lat'] ?? 27.7172 ?>, <?= $parcel['pickup_lng'] ?? 85.3240 ?>], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

            var scooterIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/1048/1048315.png',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            });

            var pickup = L.marker([<?= $parcel['pickup_lat'] ?>, <?= $parcel['pickup_lng'] ?>]).addTo(map).bindPopup("📍 Pickup Location");
            var delivery = L.marker([<?= $parcel['delivery_lat'] ?>, <?= $parcel['delivery_lng'] ?>]).addTo(map).bindPopup("🏁 Delivery Location");
            var driverMarker = L.marker([<?= $parcel['driver_lat'] ?>, <?= $parcel['driver_lng'] ?>], {icon: scooterIcon}).addTo(map).bindPopup("🚴 Driver Location");

            var route = L.polyline([
                [<?= $parcel['driver_lat'] ?>, <?= $parcel['driver_lng'] ?>],
                [<?= $parcel['delivery_lat'] ?>, <?= $parcel['delivery_lng'] ?>]
            ], {color: 'blue', dashArray: '8, 6'}).addTo(map);

            map.flyTo([<?= $parcel['driver_lat'] ?>, <?= $parcel['driver_lng'] ?>], 14);

            async function updateTracking() {
                try {
                    const response = await fetch('get_driver_location.php?tn=<?= $tracking_number ?>');
                    const data = await response.json();
                    if(data.lat && data.lng){
                        driverMarker.setLatLng([data.lat, data.lng]);
                        route.setLatLngs([
                            [data.lat, data.lng],
                            [<?= $parcel['delivery_lat'] ?>, <?= $parcel['delivery_lng'] ?>]
                        ]);
                    }
                } catch(e){
                    console.error("Tracking error:", e);
                }
            }

            setInterval(updateTracking, 5000);
        </script>
        <?php endif; ?>

    <?php elseif(isset($_GET['tn'])): ?>
        <p class="msg error">❌ Parcel not found. Please check your tracking number.</p>
    <?php endif; ?>

</div>

</body>
</html>