<?php
// This script generates password hashes for the database
// Run this once to get the correct password hash for "admin123"

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: admin123\n";
echo "Hash: " . $hash . "\n\n";

echo "Use this hash in your database schema.sql file:\n";
echo "INSERT INTO users (username, email, password, full_name) VALUES\n";
echo "('sean', 'admin@example.com', '" . $hash . "', 'Sean Njenga'),\n";
echo "('john', 'john@example.com', '" . $hash . "', 'John Doe');\n";
?>



