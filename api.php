<?php
include 'db_config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$user_id = get_user_identifier();

// Helper function to return JSON response
function json_response($success, $message, $data = []) {
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

// Check if a seat is already booked for a specific route and date
function is_seat_booked($conn, $route_id, $travel_date, $seat) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE route_id = ? AND travel_date = ? AND FIND_IN_SET(?, seats_booked) > 0");
    $stmt->bind_param("iss", $route_id, $travel_date, $seat);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return $count > 0;
}

switch ($action) {
    case 'getRoutes':
        $sql = "SELECT * FROM routes ORDER BY source";
        $result = $conn->query($sql);
        $routes = [];
        while($row = $result->fetch_assoc()) {
            $routes[] = $row;
        }
        json_response(true, 'Routes fetched successfully', $routes);
        break;

    case 'getSeats':
        $route_id = $_GET['route_id'] ?? 0;
        $date = $_GET['date'] ?? '';

        if (!$route_id || !$date) {
            json_response(false, 'Missing route ID or date.');
        }

        // Query all reservations for this route and date
        $stmt = $conn->prepare("SELECT seats_booked FROM reservations WHERE route_id = ? AND travel_date = ?");
        $stmt->bind_param("is", $route_id, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        $booked_seats = [];
        while($row = $result->fetch_assoc()) {
            // Explode the comma-separated string into an array and merge
            $booked_seats = array_merge($booked_seats, explode(',', $row['seats_booked']));
        }
        
        // Ensure unique seats and remove empty strings
        $booked_seats = array_filter(array_unique($booked_seats));

        json_response(true, 'Seats fetched successfully', ['bookedSeats' => array_values($booked_seats)]);
        break;

    case 'bookSeats':
        // Ensure the request is POST and required data is present
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response(false, 'Invalid request method.');
        }
        $data = json_decode(file_get_contents('php://input'), true);

        $route_id = $data['route_id'] ?? 0;
        $date = $data['date'] ?? '';
        $seats_array = $data['seats'] ?? [];
        $total_price = $data['total_price'] ?? 0.0;

        if (!$route_id || !$date || empty($seats_array) || !$total_price) {
            json_response(false, 'Missing required booking data.');
        }
        
        $seats_booked_string = implode(',', $seats_array);

        // --- Start of Transaction Simulation (Crucial for concurrency) ---
        $conn->begin_transaction();
        try {
            // 1. Concurrency Check: Check if any selected seat is already booked
            foreach ($seats_array as $seat) {
                if (is_seat_booked($conn, $route_id, $date, $seat)) {
                    // Conflict detected, abort transaction
                    $conn->rollback();
                    json_response(false, "Conflict: Seat {$seat} was just booked by another user. Please re-select.");
                }
            }

            // 2. Perform Booking: Insert the reservation
            $stmt = $conn->prepare("INSERT INTO reservations (route_id, travel_date, seats_booked, user_identifier, total_price) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssd", $route_id, $date, $seats_booked_string, $user_id, $total_price);
            
            if (!$stmt->execute()) {
                throw new Exception("Database insertion failed: " . $stmt->error);
            }
            $stmt->close();

            // 3. Commit Transaction
            $conn->commit();
            json_response(true, 'Booking successful!', ['reservation_id' => $conn->insert_id]);

        } catch (Exception $e) {
            $conn->rollback();
            json_response(false, 'Booking failed: ' . $e->getMessage());
        }
        // --- End of Transaction Simulation ---
        break;

    case 'getReservations':
        // Fetch reservations only for the current user
        $stmt = $conn->prepare("
            SELECT r.*, t.source, t.destination, t.departure_time, t.price 
            FROM reservations r
            JOIN routes t ON r.route_id = t.id
            WHERE r.user_identifier = ?
            ORDER BY r.booking_time DESC
        ");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        $reservations = [];
        while($row = $result->fetch_assoc()) {
            $reservations[] = $row;
        }
        json_response(true, 'Reservations fetched successfully', $reservations);
        break;

    default:
        json_response(false, 'Invalid API action.');
        break;
}

$conn->close();
?>