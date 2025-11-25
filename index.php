<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();

// Get all active buses
$buses_query = "SELECT * FROM buses WHERE is_active = 1 ORDER BY bus_name";
$buses_result = $conn->query($buses_query);
$buses = [];
while ($row = $buses_result->fetch_assoc()) {
    $buses[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>M-Travel Bus and Travel - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>M-Travel Bus and Travel</h2>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Select Your Bus</h1>
        
        <div class="buses-grid">
            <?php foreach ($buses as $bus): ?>
                <div class="bus-card">
                    <h3><?php echo htmlspecialchars($bus['bus_name']); ?></h3>
                    <p class="bus-number"><?php echo htmlspecialchars($bus['bus_number']); ?></p>
                    <div class="route-info">
                        <span class="route-from"><?php echo htmlspecialchars($bus['route_from']); ?></span>
                        <span class="arrow">→</span>
                        <span class="route-to"><?php echo htmlspecialchars($bus['route_to']); ?></span>
                    </div>
                    <div class="time-info">
                        <span>Departure: <?php echo date('h:i A', strtotime($bus['departure_time'])); ?></span>
                        <span>Arrival: <?php echo date('h:i A', strtotime($bus['arrival_time'])); ?></span>
                    </div>
                    <div class="price-info">
                        <strong>KES <?php echo number_format($bus['price'], 2); ?></strong>
                    </div>
                    <a href="reservation.php?bus_id=<?php echo $bus['id']; ?>" class="btn btn-primary">Book Now</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>

