<?php
session_start();
include 'navbar.php';

// Check if staff is logged in
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'staff'){
    header("Location: stafflogin.php");
    exit();
}

// Initialize staff info from session
$staff_id    = $_SESSION['staff_id'] ?? 'ID123';
$staff_name  = $_SESSION['staff_name'] ?? 'Staff';
$staff_email = $_SESSION['staff_email'] ?? 'example@email.com';
$staff_image = $_SESSION['staff_image'] ?? 'default.png';

$error = "";

// Handle form submit
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // Get updated name and email
    $staff_name = trim($_POST['name']);
    $staff_email = trim($_POST['email']);

    // Handle profile image upload
    if(isset($_FILES['profile_image']) && $_FILES['profile_image']['name'] != ""){
        $file = $_FILES['profile_image'];
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if(in_array($ext, $allowed) && $file['size'] <= 2*1024*1024){ // max 2MB
            $upload_dir = 'uploads/';
            if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $new_name = 'staff_'.$staff_id.'.'.$ext;
            if(move_uploaded_file($file['tmp_name'], $upload_dir.$new_name)){
                $staff_image = $new_name;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type or file too large (max 2MB).";
        }
    }

    // Save updates in session
    $_SESSION['staff_name']  = $staff_name;
    $_SESSION['staff_email'] = $staff_email;
    $_SESSION['staff_image'] = $staff_image;

    if(empty($error)){
        header("Location: staffprofile.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Staff Profile</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { font-family:Arial,sans-serif; background:#f4f6f8; margin:0; padding:0; }
.main{ flex:1; padding:25px; display:flex; justify-content:center; align-items:flex-start; min-height:100vh; }
.profile-container{ max-width:600px; width:100%; background:#fff; padding:25px; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08); text-align:center; }
.profile-container h2{ margin-bottom:20px; color:#2C3E50; }
.profile-image{ width:120px; height:120px; border-radius:50%; object-fit:cover; border:3px solid #4f46e5; margin-bottom:15px; }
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
</head>
<body>

<div class="main">
    <div class="profile-container">
        <h2>Edit Profile</h2>

        <?php if(!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Current profile image -->
        <img src="uploads/<?= htmlspecialchars($staff_image) ?>" class="profile-image" id="preview">

        <!-- Edit form -->
        <form method="POST" enctype="multipart/form-data">
            <input type="file" name="profile_image" accept="image/*" onchange="previewImage(event)">

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($staff_name) ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($staff_email) ?>">
            </div>

            <div class="actions">
                <button type="button" class="btn btn-secondary" onclick="location.href='staffprofile.php'">Cancel</button>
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

</body>
</html>