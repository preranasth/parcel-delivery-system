<?php
session_start();
include 'config.php'; // adjust path
include 'navbar.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id    = $_SESSION['user_id'];
$user_name  = $_SESSION['user_name'] ?? 'User';
$user_email = $_SESSION['user_email'] ?? '';
$user_phone = $_SESSION['user_phone'] ?? '';
$user_address = $_SESSION['user_address'] ?? '';
$user_image = $_SESSION['user_image'] ?? 'default.png';

$error = '';

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Handle image upload
    if(isset($_FILES['profile_image']) && $_FILES['profile_image']['name'] != ''){
        $file_name = time() . "_" . $_FILES['profile_image']['name'];

        // shared uploads folder
        $upload_dir = __DIR__ . "/../uploads/";
        if(!is_dir($upload_dir)){
            mkdir($upload_dir, 0755, true);
        }

        $target = $upload_dir . $file_name;
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];

        if(in_array($ext, $allowed)){
            if(move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)){
                $user_image = $file_name;

                // Save in DB
                $stmt_img = $conn->prepare("UPDATE `users` SET `profile_image`=? WHERE `id`=?");
                $stmt_img->bind_param("si", $user_image, $user_id);
                $stmt_img->execute();

                $_SESSION['user_image'] = $user_image;
            } else {
                $error = "Failed to upload image. Check folder permissions.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG allowed!";
        }
    }

    // Update other fields if no error
    if(empty($error)){
        $stmt = $conn->prepare("UPDATE `users` SET `name`=?, `email`=?, `phone`=?, `address`=? WHERE `id`=?");
        $stmt->bind_param("ssssi", $name, $email, $phone, $address, $user_id);
        if($stmt->execute()){
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['user_address'] = $address;

            header("Location: profile.php");
            exit();
        } else {
            $error = "Failed to update profile: " . $stmt->error;
        }
    }
}

// Load latest session data
$user_name    = $_SESSION['user_name'] ?? $user_name;
$user_email   = $_SESSION['user_email'] ?? $user_email;
$user_phone   = $_SESSION['user_phone'] ?? $user_phone;
$user_address = $_SESSION['user_address'] ?? $user_address;
$user_image   = $_SESSION['user_image'] ?? $user_image;
?>

<style>
.main{ flex:1; padding:25px; background:#f4f6f8; }
.profile-container{ max-width:700px; margin:0 auto; background:#fff; padding:25px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08); text-align:center; }
.profile-container h2{ margin-bottom:20px; color:#2C3E50; }
.profile-image{ width:110px; height:110px; border-radius:50%; object-fit:cover; border:3px solid #4f46e5; margin-bottom:10px; }
input[type="file"]{ margin-bottom:15px; }
.form-group{ margin-bottom:15px; text-align:left; }
label{ display:block; font-size:14px; color:#555; margin-bottom:5px; }
input,textarea{ width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; font-size:14px; }
.actions{ display:flex; justify-content:flex-end; gap:15px; margin-top:15px; }
.btn{ padding:10px 18px; border:none; border-radius:8px; cursor:pointer; font-weight:600; }
.btn-primary{background:#4f46e5;color:#fff;}
.btn-secondary{background:#e5e7eb;}
.error{ background:#fee2e2; color:#991b1b; padding:10px; border-radius:8px; margin-bottom:15px; }
</style>

<div class="main">
    <div class="profile-container">
        <h2>Edit Profile</h2>

        <?php if(!empty($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <img src="../uploads/<?= htmlspecialchars($user_image) ?>" class="profile-image" id="preview">

        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="profile_image" accept="image/*" onchange="previewImage(event)">

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($user_name) ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($user_email) ?>">
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($user_phone) ?>">
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="3"><?= htmlspecialchars($user_address) ?></textarea>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-secondary" onclick="location.href='profile.php'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(event){
    const reader = new FileReader();
    reader.onload = function(){
        document.getElementById('preview').src = reader.result;
    }
    reader.readAsDataURL(event.target.files[0]);
}
</script>