<?php
// 1. Show all errors for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

// 2. Database configuration
$servername = "localhost"; 
$username = "root";        
$password = "";            
$dbname = "parcelsystems"; 

// 3. Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Ensure data saves immediately
$conn->autocommit(TRUE);

$success = $error = '';
$firstName = $lastName = $email = $phone = $subject = $message = '';

// 4. Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName  = trim($_POST['lastName'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $subject   = trim($_POST['subject'] ?? '');
    $message   = trim($_POST['message'] ?? '');

    if ($firstName && $lastName && $email && $message) {
        $fullName = $firstName . ' ' . $lastName;

        // Prepare SQL to match your table columns
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            $error = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("sssss", $fullName, $email, $phone, $subject, $message);

            if ($stmt->execute()) {
                $success = "Message sent successfully!";
                // Clear form after successful submission
                $firstName = $lastName = $email = $phone = $subject = $message = '';
            } else {
                $error = "Failed to send message: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "Please fill in all required fields (First Name, Last Name, Email, Message).";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Parcel System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<?php include 'nav.php'; ?>

<section class="page-header">
    <div class="container">
        <h1>Contact Us</h1>
        <p>We're here to help and answer any questions you might have</p>
    </div>
</section>

<section class="contact-section">
    <div class="container">
        <div class="contact-grid">
            <div class="contact-form-wrapper">
                <h2>Send Us a Message</h2>

                <?php if($success) echo "<p style='color:green; font-weight:bold; padding: 10px; background: #e6ffed; border-radius: 5px;'>$success</p>"; ?>
                <?php if($error) echo "<p style='color:red; font-weight:bold; padding: 10px; background: #fff0f0; border-radius: 5px;'>$error</p>"; ?>

                <form class="contact-form" id="contactForm" method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name</label>
                            <input type="text" id="firstName" name="firstName" required value="<?php echo htmlspecialchars($firstName); ?>">
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name</label>
                            <input type="text" id="lastName" name="lastName" required value="<?php echo htmlspecialchars($lastName); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <select id="subject" name="subject" required>
                            <option value="">Select a subject</option>
                            <option value="general" <?php if($subject=="general") echo "selected"; ?>>General Inquiry</option>
                            <option value="support" <?php if($subject=="support") echo "selected"; ?>>Customer Support</option>
                            <option value="tracking" <?php if($subject=="tracking") echo "selected"; ?>>Tracking Issue</option>
                            <option value="billing" <?php if($subject=="billing") echo "selected"; ?>>Billing Question</option>
                            <option value="partnership" <?php if($subject=="partnership") echo "selected"; ?>>Partnership Opportunity</option>
                            <option value="feedback" <?php if($subject=="feedback") echo "selected"; ?>>Feedback</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="6" required><?php echo htmlspecialchars($message); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>

            <div class="contact-info-wrapper">
                <h2>Get in Touch</h2>
                <p>Have a question or need assistance? Our team is ready to help you.</p>
                <div class="contact-info-cards">
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-phone"></i></div>
                        <div class="info-content">
                            <h4>Phone</h4>
                            <p>+977 9867676767</p>
                            <p class="info-note">Mon-Fri, 8am-8pm EST</p>
                        </div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <div class="info-content">
                            <h4>Email</h4>
                            <p>info@parcelsystem.com</p>
                            <p class="info-note">We'll respond within 24 hours</p>
                        </div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="info-content">
                            <h4>Office Address</h4>
                            <p>Sanepa, Lalitpur</p>
                        </div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-clock"></i></div>
                        <div class="info-content">
                            <h4>Business Hours</h4>
                            <p>Monday - Friday: 8am - 8pm</p>
                            <p>Saturday - Sunday: 9am - 5pm</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
<script src="js/main.js"></script>
</body>
</html>
<?php $conn->close(); ?>