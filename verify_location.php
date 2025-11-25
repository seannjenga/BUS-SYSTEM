<?php
// This script helps verify where files are located and what's being served

echo "<h1>File Location Verification</h1>";
echo "<style>body { font-family: Arial; padding: 20px; } .info { background: #e3f2fd; padding: 15px; margin: 10px 0; border-radius: 5px; } .success { background: #c8e6c9; padding: 15px; margin: 10px 0; border-radius: 5px; } .error { background: #ffcdd2; padding: 15px; margin: 10px 0; border-radius: 5px; }</style>";

echo "<div class='info'>";
echo "<h2>Current File Location:</h2>";
echo "<p><strong>" . __FILE__ . "</strong></p>";
echo "</div>";

$expected_path = "C:\\xampp2\\htdocs\\testing\\";
$current_path = __DIR__ . "\\";

echo "<div class='info'>";
echo "<h2>Path Check:</h2>";
if (stripos($current_path, "xampp2\\htdocs\\testing") !== false) {
    echo "<p class='success'>✓ Files are in the CORRECT location (XAMPP htdocs)</p>";
} else {
    echo "<p class='error'>✗ Files are in the WRONG location!</p>";
    echo "<p>Current: <strong>" . $current_path . "</strong></p>";
    echo "<p>Should be: <strong>" . $expected_path . "</strong></p>";
    echo "<p><strong>ACTION NEEDED:</strong> Copy all files from current location to: <code>" . $expected_path . "</code></p>";
}
echo "</div>";

echo "<div class='info'>";
echo "<h2>File Check:</h2>";
$required_files = [
    'login.php',
    'index.php',
    'reservation.php',
    'checkout.php',
    'config.php',
    'api/book.php',
    'css/style.css'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>✓ $file exists</p>";
        
        // Check for key content
        if ($file == 'login.php') {
            $content = file_get_contents($file);
            if (strpos($content, 'M-Travel Bus and Travel') !== false) {
                echo "<p class='success'>&nbsp;&nbsp;→ Contains 'M-Travel Bus and Travel' ✓</p>";
            } else {
                echo "<p class='error'>&nbsp;&nbsp;→ Missing 'M-Travel Bus and Travel' ✗</p>";
            }
        }
        
        if ($file == 'reservation.php') {
            $content = file_get_contents($file);
            if (strpos($content, 'Total Price: KES') !== false) {
                echo "<p class='success'>&nbsp;&nbsp;→ Contains 'KES' currency ✓</p>";
            } else {
                echo "<p class='error'>&nbsp;&nbsp;→ Missing 'KES' currency ✗</p>";
            }
        }
        
        if ($file == 'checkout.php') {
            $content = file_get_contents($file);
            if (strpos($content, 'Booking Confirmed') !== false) {
                echo "<p class='success'>&nbsp;&nbsp;→ Checkout page exists ✓</p>";
            } else {
                echo "<p class='error'>&nbsp;&nbsp;→ Checkout page incomplete ✗</p>";
            }
        }
    } else {
        echo "<p class='error'>✗ $file NOT FOUND</p>";
    }
}
echo "</div>";

echo "<div class='info'>";
echo "<h2>How to Fix:</h2>";
if (stripos($current_path, "xampp2\\htdocs\\testing") === false) {
    echo "<ol>";
    echo "<li>Open File Explorer</li>";
    echo "<li>Navigate to: <code>" . $current_path . "</code></li>";
    echo "<li>Select ALL files and folders (Ctrl+A)</li>";
    echo "<li>Copy (Ctrl+C)</li>";
    echo "<li>Navigate to: <code>C:\\xampp2\\htdocs\\</code></li>";
    echo "<li>Create folder 'testing' if it doesn't exist</li>";
    echo "<li>Paste files (Ctrl+V)</li>";
    echo "<li>Refresh this page: <a href='verify_location.php'>verify_location.php</a></li>";
    echo "</ol>";
} else {
    echo "<p class='success'>Files are in the correct location! If you still can't see changes:</p>";
    echo "<ol>";
    echo "<li>Clear browser cache: Ctrl + Shift + Delete</li>";
    echo "<li>Hard refresh: Ctrl + F5</li>";
    echo "<li>Try incognito/private mode</li>";
    echo "<li>Restart Apache in XAMPP</li>";
    echo "</ol>";
}
echo "</div>";

echo "<hr>";
echo "<p><a href='login.php'>Try Login Page</a> | <a href='index.php'>Try Home Page</a></p>";
?>



