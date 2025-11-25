<!DOCTYPE html>
<html>
<head>
    <title>File Verification</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>File Changes Verification</h1>
    
    <div class="info">
        <strong>Current File Location:</strong><br>
        <?php echo __FILE__; ?>
    </div>
    
    <h2>Checking Files...</h2>
    
    <?php
    $files_to_check = [
        'reservation.php' => [
            'Price: KES' => 'Price display',
            'Total Price: KES' => 'Total price display',
            'M-Travel Bus and Travel' => 'Title'
        ],
        'login.php' => [
            'M-Travel Bus and Travel' => 'Title'
        ],
        'index.php' => [
            'M-Travel Bus and Travel' => 'Title',
            'KES <?php' => 'Price display'
        ]
    ];
    
    foreach ($files_to_check as $file => $checks) {
        echo "<h3>Checking: $file</h3>";
        if (file_exists($file)) {
            $content = file_get_contents($file);
            foreach ($checks as $search => $description) {
                if (strpos($content, $search) !== false) {
                    echo "<p class='success'>✓ $description: FOUND</p>";
                } else {
                    echo "<p class='error'>✗ $description: NOT FOUND</p>";
                }
            }
        } else {
            echo "<p class='error'>File not found!</p>";
        }
    }
    ?>
    
    <hr>
    <h2>Instructions:</h2>
    <ol>
        <li>If all checks show ✓ (green), files are correct</li>
        <li>Copy ALL files to: <strong>C:\xampp2\htdocs\testing\</strong></li>
        <li>Restart Apache in XAMPP</li>
        <li>Access: <a href="http://localhost/testing/login.php">http://localhost/testing/login.php</a></li>
        <li>Clear browser cache (Ctrl + Shift + Delete)</li>
    </ol>
</body>
</html>



