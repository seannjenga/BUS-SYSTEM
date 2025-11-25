<?php
require_once 'config.php';
requireLogin();

$bus_id = $_GET['bus_id'] ?? 0;
$selected_date = $_GET['date'] ?? date('Y-m-d');

$conn = getDBConnection();

// Get bus details
$stmt = $conn->prepare("SELECT * FROM buses WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $bus_id);
$stmt->execute();
$bus_result = $stmt->get_result();

if ($bus_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$bus = $bus_result->fetch_assoc();
$stmt->close();

// Get booked seats for selected date
$stmt = $conn->prepare("SELECT seat_number FROM bookings WHERE bus_id = ? AND travel_date = ? AND booking_status = 'confirmed'");
$stmt->bind_param("is", $bus_id, $selected_date);
$stmt->execute();
$booked_result = $stmt->get_result();
$booked_seats = [];
while ($row = $booked_result->fetch_assoc()) {
    $booked_seats[] = $row['seat_number'];
}
$stmt->close();

// Get user's bookings for this bus and date
$stmt = $conn->prepare("SELECT seat_number FROM bookings WHERE bus_id = ? AND travel_date = ? AND user_id = ? AND booking_status = 'confirmed'");
$stmt->bind_param("isi", $bus_id, $selected_date, $_SESSION['user_id']);
$stmt->execute();
$user_bookings_result = $stmt->get_result();
$user_booked_seats = [];
while ($row = $user_bookings_result->fetch_assoc()) {
    $user_booked_seats[] = $row['seat_number'];
}
$stmt->close();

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
    <title>Reservation - M-Travel Bus and Travel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>M-Travel Bus and Travel</h2>
            <div class="nav-links">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                <a href="index.php" class="btn btn-secondary">Back to Buses</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="reservation-header">
            <h1><?php echo htmlspecialchars($bus['bus_name']); ?></h1>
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
                <strong>Price: KES <?php echo number_format($bus['price'], 2); ?> per seat</strong>
            </div>
        </div>

        <div class="date-selector">
            <label for="travel-date">Select Travel Date:</label>
            <input type="date" id="travel-date" name="travel_date" value="<?php echo htmlspecialchars($selected_date); ?>" min="<?php echo date('Y-m-d'); ?>">
            <button onclick="changeDate()" class="btn btn-primary">Change Date</button>
        </div>

        <div class="seat-selection">
            <h2>Select Your Seats</h2>
            <div class="seat-legend">
                <div class="legend-item">
                    <div class="seat available"></div>
                    <span>Available</span>
                </div>
                <div class="legend-item">
                    <div class="seat booked"></div>
                    <span>Booked</span>
                </div>
                <div class="legend-item">
                    <div class="seat selected"></div>
                    <span>Selected</span>
                </div>
                <div class="legend-item">
                    <div class="seat your-booking"></div>
                    <span>Your Booking</span>
                </div>
            </div>

            <div class="bus-layout">
                <div class="driver-area">Driver</div>
                <div class="seats-grid" id="seats-grid">
                    <?php
                    $total_seats = $bus['total_seats'];
                    $seats_per_row = 4;
                    $rows = ceil($total_seats / $seats_per_row);
                    
                    for ($i = 1; $i <= $total_seats; $i++) {
                        $is_booked = in_array($i, $booked_seats);
                        $is_user_booking = in_array($i, $user_booked_seats);
                        $seat_class = $is_user_booking ? 'your-booking' : ($is_booked ? 'booked' : 'available');
                        $disabled = $is_booked && !$is_user_booking ? 'disabled' : '';
                        
                        if (($i - 1) % $seats_per_row == 0) {
                            echo '<div class="seat-row">';
                        }
                        
                        echo '<button class="seat ' . $seat_class . '" data-seat="' . $i . '" ' . $disabled . '>';
                        echo $i;
                        echo '</button>';
                        
                        if ($i % $seats_per_row == 0 || $i == $total_seats) {
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <div class="selected-seats-info">
                <p>Selected Seats: <span id="selected-seats-count">0</span></p>
                <p>Total Price: KES <span id="total-price">0.00</span></p>
            </div>

            <button id="book-btn" class="btn btn-primary btn-large" onclick="bookSeats()" disabled>Proceed to Checkout</button>
        </div>
    </div>

    <script>
        const busId = <?php echo $bus_id; ?>;
        const pricePerSeat = <?php echo $bus['price']; ?>;
        const selectedDate = '<?php echo $selected_date; ?>';
        let selectedSeats = [];

        function changeDate() {
            const date = document.getElementById('travel-date').value;
            window.location.href = `reservation.php?bus_id=${busId}&date=${date}`;
        }

        document.querySelectorAll('.seat.available, .seat.your-booking').forEach(seat => {
            seat.addEventListener('click', function() {
                const seatNum = parseInt(this.dataset.seat);
                
                if (this.classList.contains('your-booking')) {
                    alert('This is your booking. You cannot select it again.');
                    return;
                }

                if (this.classList.contains('selected')) {
                    this.classList.remove('selected');
                    selectedSeats = selectedSeats.filter(s => s !== seatNum);
                } else {
                    this.classList.add('selected');
                    selectedSeats.push(seatNum);
                }
                
                updateBookingInfo();
            });
        });

        function updateBookingInfo() {
            const count = selectedSeats.length;
            const total = count * pricePerSeat;
            
            document.getElementById('selected-seats-count').textContent = count;
            document.getElementById('total-price').textContent = total.toFixed(2);
            document.getElementById('book-btn').disabled = count === 0;
        }

        function bookSeats() {
            if (selectedSeats.length === 0) {
                alert('Please select at least one seat');
                return;
            }

            if (!confirm(`Confirm booking for ${selectedSeats.length} seat(s) on ${selectedDate}?`)) {
                return;
            }

            fetch('api/book.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    bus_id: busId,
                    travel_date: selectedDate,
                    seats: selectedSeats
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Redirect to checkout page with booking details
                    const bookingIds = data.booking_ids.join(',');
                    window.location.href = `checkout.php?booking_ids=${bookingIds}&bus_id=${busId}&travel_date=${selectedDate}`;
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error booking seats. Please try again.');
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>

