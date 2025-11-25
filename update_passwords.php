<?php
// Run this script once after setting up the database to ensure passwords are correct
// Access via: http://localhost/testing
///update_passwords.php (if in htdocs)
// Or: http://busreservation.local/update_passwords.php (if using virtual host)
// Or: http://localhost:8000/update_passwords.php (if using PHP built-in server)

require_once 'config.php';

$conn = getDBConnection();

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Normalize usernames to lowercase and set password for 'sean' and 'john'
$stmt = $conn->prepare("UPDATE users SET password = ?, username = LOWER(username) WHERE LOWER(username) = ?");

// Update 'sean' (handles 'Sean' vs 'sean')
$target = 'sean';
$stmt->bind_param("ss", $hash, $target);
$stmt->execute();

// Update 'john'
$target = 'john';
$stmt->bind_param("ss", $hash, $target);
$stmt->execute();

$stmt->close();
$conn->close();

echo "Passwords updated successfully!<br>";
echo "You can now login with:<br>";
echo "Username: sean<br>";
echo "Password: admin123<br>";
echo "or<br>";
echo "Username: john<br>";
echo "Password: admin123<br><br>";
echo "<a href='login.php'>Go to Login</a>";
?>
