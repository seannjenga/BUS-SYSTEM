-- Database: bus_reservation_db

-- Table for Bus Routes and Schedules
CREATE TABLE routes (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    departure_time TIME NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    total_seats INT(5) NOT NULL,
    bus_id VARCHAR(20) NOT NULL
);

-- Table for Reservations (Bookings)
-- Stores individual reservations made by users for a specific route and date
CREATE TABLE reservations (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_id INT(11) UNSIGNED NOT NULL,
    travel_date DATE NOT NULL,
    seats_booked VARCHAR(255) NOT NULL COMMENT 'Comma-separated seat IDs (e.g., A1,A2,B1)',
    user_identifier VARCHAR(100) NOT NULL COMMENT 'Unique identifier for the user (session ID or user ID)',
    total_price DECIMAL(10, 2) NOT NULL,
    booking_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- Initial Sample Data
INSERT INTO routes (source, destination, departure_time, price, total_seats, bus_id) VALUES
('New York, NY', 'Boston, MA', '08:00:00', 45.00, 40, 'B-101'),
('New York, NY', 'Philadelphia, PA', '10:30:00', 25.00, 30, 'B-102'),
('Boston, MA', 'New York, NY', '14:00:00', 45.00, 40, 'B-101'),
('Philadelphia, PA', 'Washington D.C.', '16:00:00', 30.00, 30, 'B-103');