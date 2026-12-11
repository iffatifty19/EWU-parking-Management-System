
<?php
session_start();
include "db_conn.php";

// Only Admin can cancel bookings
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: parking_slots.php");
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$zone_id = intval($_POST['zone_id'] ?? 0);

if ($booking_id <= 0) {
    header(
        "Location: parking_slots.php?message=Invalid booking&type=error"
    );
    exit();
}

try {

    $conn->begin_transaction();

    // Lock the booking
    $stmt = $conn->prepare(
        "SELECT booking_status
         FROM bookings
         WHERE booking_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $booking_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        throw new Exception("Booking not found.");
    }

    $booking = $result->fetch_assoc();

    if ($booking['booking_status'] != 'Booked') {
        throw new Exception(
            "Only Booked status reservations can be cancelled here. Active or Exit Pending bookings require Guard exit confirmation."
        );
    }

    // Cancel booking
    $update = $conn->prepare(
        "UPDATE bookings
         SET booking_status = 'Cancelled'
         WHERE booking_id = ?"
    );

    $update->bind_param("i", $booking_id);
    $update->execute();

    $conn->commit();

    header(
        "Location: parking_slots.php?zone_id=" . $zone_id .
        "&message=" . urlencode("Booking cancelled successfully.") .
        "&type=success"
    );
    exit();

} catch (Exception $e) {

    $conn->rollback();

    header(
        "Location: parking_slots.php?zone_id=" . $zone_id .
        "&message=" . urlencode($e->getMessage()) .
        "&type=error"
    );
    exit();
}
?>
