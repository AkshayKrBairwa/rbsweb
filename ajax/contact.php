<?php
require_once '../app/config.php';
require_once '../app/helpers.php';

header('Content-Type: application/json');

// Check for duplicate submission (same message within 30 seconds)
function isDuplicateMessage($email, $message) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM contact_messages WHERE email = ? AND message = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 SECOND) LIMIT 1");
    $stmt->bind_param("ss", $email, $message);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() !== null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'contact') {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            jsonResponse(false, 'Invalid request. Please refresh the page and try again.');
        }
        
        $first_name = cleanInput($_POST['first_name'] ?? '');
        $last_name = cleanInput($_POST['last_name'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $phone = cleanInput($_POST['phone'] ?? '');
        $city = cleanInput($_POST['city'] ?? '');
        $service = cleanInput($_POST['service'] ?? '');
        $message = cleanInput($_POST['message'] ?? '');
        
        // Validate required fields
        if (empty($first_name) || empty($email) || empty($message)) {
            jsonResponse(false, 'Please fill in all required fields.');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Please enter a valid email address.');
        }
        
        // Check for duplicate
        if (isDuplicateMessage($email, $message)) {
            jsonResponse(false, 'You have already sent this message. We will get back to you soon!');
        }
        
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO contact_messages (first_name, last_name, email, phone, city, service, message, ip_address) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $ip_address = getClientIP();
        $stmt->bind_param("ssssssss", $first_name, $last_name, $email, $phone, $city, $service, $message, $ip_address);
        
        if ($stmt->execute()) {
            // Try to send email notification (but don't fail if it doesn't work on localhost)
            $to = getSetting('company_email');
            if (!empty($to) && $to !== 'info@rajoriya.in') {
                $subject = "New Contact Form Submission - " . getSetting('site_title');
                $body = "
                <h2>New Contact Form Submission</h2>
                <p><strong>Name:</strong> $first_name $last_name</p>
                <p><strong>Email:</strong> $email</p>
                <p><strong>Phone:</strong> $phone</p>
                <p><strong>City:</strong> $city</p>
                <p><strong>Service Interested:</strong> $service</p>
                <p><strong>Message:</strong><br>$message</p>
                <p><strong>Submitted:</strong> " . date('Y-m-d H:i:s') . "</p>
                ";
                
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: $email" . "\r\n";
                $headers .= "Reply-To: $email" . "\r\n";
                
                @mail($to, $subject, $body, $headers);
            }
            
            jsonResponse(true, 'Thank you for your message. We will get back to you soon!');
        } else {
            jsonResponse(false, 'Failed to send message. Please try again.');
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'get_unread_count') {
        $db = getDB();
        $result = $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
        $row = $result->fetch_assoc();
        
        jsonResponse(true, '', ['count' => $row['count']]);
    }
}

jsonResponse(false, 'Invalid request');
?>