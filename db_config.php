<?php
// Database connection parameters
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', ''); // Default XAMPP password is empty
define('DB_NAME', 'bus_reservation_db');

// Attempt to establish connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Return a JSON error and stop execution
    header('Content-Type: application/json');
    die(json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Function to safely get the user identifier (simulating authentication)
function get_user_identifier() {
    // In a real application, this would be a logged-in user ID.
    // Here, we use a simple session ID or a fallback UUID.
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_uuid'])) {
        // Generate a simple UUID if none exists
        $_SESSION['user_uuid'] = uniqid('user_', true);
    }
    return $_SESSION['user_uuid'];
}
?>