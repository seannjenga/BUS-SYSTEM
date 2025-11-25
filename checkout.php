<?php
require_once 'config.php';
requireLogin();

// Get booking details from URL
$booking_ids_param = $_GET['booking_ids'] ?? '';
$bus_id = $_GET['bus_id'] ?? 0;
$travel_date = $_GET['travel_date'] ?? '';

if (empty($booking_ids_param) || empty($bus_id) || empty($travel_date)) {
    header('Location: index.php');
    exit();
}

// Convert booking_ids from comma-separated string to array
$booking_ids = explode(',', $booking_ids_param);
$booking_ids = array_filter(array_map('intval', $booking_ids)); // Remove empty values and convert to int

if (empty($booking_ids)) {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get bus details
$stmt = $conn->prepare("SELECT * FROM buses WHERE id = ?");
$stmt->bind_param("i", $bus_id);
$stmt->execute();
$bus_result = $stmt->get_result();
$bus = $bus_result->fetch_assoc();
$stmt->close();

// Get booking details
$placeholders = implode(',', array_fill(0, count($booking_ids), '?'));
$stmt = $conn->prepare("SELECT b.*, u.full_name, u.email FROM bookings b 
                       JOIN users u ON b.user_id = u.id 
                       WHERE b.id IN ($placeholders) AND b.user_id = ? 
                       ORDER BY b.seat_number");
$types = str_repeat('i', count($booking_ids));
// Convert booking_ids to integers
$booking_ids_int = array_map('intval', $booking_ids);
$params = array_merge($booking_ids_int, [$user_id]);
$stmt->bind_param($types . "i", ...$params);
$stmt->execute();
$bookings_result = $stmt->get_result();
$bookings = [];
while ($row = $bookings_result->fetch_assoc()) {
    $bookings[] = $row;
}
$stmt->close();

if (empty($bookings)) {
    $conn->close();
    header('Location: index.php');
    exit();
}

// Calculate total
$total_price = count($bookings) * $bus['price'];
$seats = array_column($bookings, 'seat_number');
sort($seats);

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
    <title>Checkout - M-Travel Bus and Travel</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .checkout-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .success-badge {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 32px;
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            border: 2px solid #10b981;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.6s ease-out;
        }
        .booking-summary {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            border: 1px solid #e5e7eb;
        }
        .booking-summary h2 {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 32px;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 16px 0;
            border-bottom: 1px solid #e5e7eb;
            align-items: flex-start;
        }
        .summary-row:last-child {
            border-bottom: none;
        }
        .summary-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            min-width: 180px;
        }
        .summary-value {
            color: #1f2937;
            font-weight: 500;
            text-align: right;
            flex: 1;
        }
        .seats-list {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 12px;
            justify-content: flex-end;
        }
        .seat-badge {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .seat-badge:hover {
            transform: scale(1.05);
        }
        .total-row {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            color: white;
            padding: 28px;
            border-radius: 12px;
            margin-top: 32px;
            font-size: 32px;
            font-weight: 700;
            text-align: center;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.3);
            letter-spacing: -0.5px;
        }
        .booking-id {
            font-family: 'Inter', monospace;
            background: #f3f4f6;
            padding: 8px 14px;
            border-radius: 6px;
            font-weight: 600;
            color: #2563eb;
            font-size: 13px;
        }
        .action-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        .important-notice {
            margin-top: 24px;
            padding: 20px;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            color: #92400e;
            font-weight: 500;
            line-height: 1.6;
        }
        .important-notice strong {
            display: block;
            margin-bottom: 8px;
            font-size: 16px;
        }
        @media print {
            .navbar, .action-buttons, .no-print {
                display: none;
            }
            .booking-summary {
                box-shadow: none;
                border: 1px solid #e5e7eb;
            }
        }
        @media (max-width: 768px) {
            .summary-row {
                flex-direction: column;
                gap: 8px;
            }
            .summary-label {
                min-width: auto;
            }
            .summary-value {
                text-align: left;
            }
            .seats-list {
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>M-Travel Bus and Travel</h2>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                <a href="index.php" class="btn btn-secondary">Home</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="checkout-container">
            <div class="success-badge">
                ✓ Booking Confirmed Successfully!
            </div>

            <div class="booking-summary">
                <h2>Booking Summary</h2>
                
                <div class="summary-row">
                    <span class="summary-label">Booking ID(s):</span>
                    <span class="summary-value">
                        <?php 
                        $booking_id_list = array_column($bookings, 'id');
                        echo '<span class="booking-id">#' . implode('</span>, <span class="booking-id">#', $booking_id_list) . '</span>';
                        ?>
                    </span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Passenger Name:</span>
                    <span class="summary-value"><?php echo htmlspecialchars($bookings[0]['full_name']); ?></span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Email:</span>
                    <span class="summary-value"><?php echo htmlspecialchars($bookings[0]['email']); ?></span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Bus Name:</span>
                    <span class="summary-value"><?php echo htmlspecialchars($bus['bus_name']); ?> (<?php echo htmlspecialchars($bus['bus_number']); ?>)</span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Route:</span>
                    <span class="summary-value">
                        <?php echo htmlspecialchars($bus['route_from']); ?> → <?php echo htmlspecialchars($bus['route_to']); ?>
                    </span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Travel Date:</span>
                    <span class="summary-value"><?php echo date('F d, Y', strtotime($travel_date)); ?></span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Departure Time:</span>
                    <span class="summary-value"><?php echo date('h:i A', strtotime($bus['departure_time'])); ?></span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Arrival Time:</span>
                    <span class="summary-value"><?php echo date('h:i A', strtotime($bus['arrival_time'])); ?></span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Seats Booked:</span>
                    <span class="summary-value">
                        <div class="seats-list">
                            <?php foreach ($seats as $seat): ?>
                                <span class="seat-badge">Seat <?php echo $seat; ?></span>
                            <?php endforeach; ?>
                        </div>
                    </span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Number of Seats:</span>
                    <span class="summary-value"><?php echo count($seats); ?> seat(s)</span>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Price per Seat:</span>
                    <span class="summary-value">KES <?php echo number_format($bus['price'], 2); ?></span>
                </div>

                <div class="total-row">
                    Total Amount: KES <?php echo number_format($total_price, 2); ?>
                </div>

                <div class="important-notice">
                    <strong>Important:</strong> Please arrive at least 30 minutes before departure time. 
                    Bring a valid ID and this booking confirmation.
                </div>
            </div>

            <div class="action-buttons">
                <button onclick="window.print()" class="btn btn-primary">Print Ticket</button>
                <a href="index.php" class="btn btn-secondary">Book Another Trip</a>
            </div>
        </div>
    </div>
</body>
</html>

