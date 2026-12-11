
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

// Only Admin can update slot status
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: parking_slots.php");
    exit();
}

$slot_id = intval($_POST['slot_id'] ?? 0);
$zone_id = intval($_POST['zone_id'] ?? 0);
$new_status = $_POST['new_status'] ?? '';

$allowed_statuses = ['Available', 'Unavailable'];

if ($slot_id <= 0 || !in_array($new_status, $allowed_statuses)) {
    header("Location: parking_slots.php?message=Invalid request&type=error");
    exit();
}

try {
    $conn->begin_transaction();

    // Lock the selected slot
    $stmt = $conn->prepare(
        "SELECT slot_status
         FROM parking_slots
         WHERE slot_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $slot_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        throw new Exception("Parking slot not found.");
    }

    $slot = $result->fetch_assoc();

    // Check current and future active bookings
    $booking_check = $conn->prepare(
        "SELECT booking_id
         FROM bookings
         WHERE slot_id = ?
         AND booking_status IN ('Booked', 'Active', 'Exit Pending')
         AND (
             booking_date > CURDATE()
             OR (
                 booking_date = CURDATE()
                 AND end_time > CURTIME()
             )
         )
         LIMIT 1
         FOR UPDATE"
    );

    $booking_check->bind_param("i", $slot_id);
    $booking_check->execute();

    $booking_result = $booking_check->get_result();

    if ($new_status == 'Unavailable') {

        if ($slot['slot_status'] == 'Occupied' ||
            $slot['slot_status'] == 'Exit Pending') {
            throw new Exception(
                "Occupied or Exit Pending slot cannot be made Unavailable."
            );
        }

        if ($booking_result->num_rows > 0) {
            throw new Exception(
                "This slot has a current or future booking. Cancel the booking first."
            );
        }

    } elseif ($new_status == 'Available') {

        if ($slot['slot_status'] != 'Unavailable') {
            throw new Exception("This slot is not marked Unavailable.");
        }

        if ($booking_result->num_rows > 0) {
            throw new Exception(
                "This slot has a current or future booking."
            );
        }
    }

    // Update slot status
    $update = $conn->prepare(
        "UPDATE parking_slots
         SET slot_status = ?
         WHERE slot_id = ?"
    );

    $update->bind_param("si", $new_status, $slot_id);
    $update->execute();

    $conn->commit();

    $message = ($new_status == 'Unavailable')
        ? "Slot marked as Unavailable successfully."
        : "Slot is now Available.";

    header(
        "Location: parking_slots.php?zone_id=" . $zone_id .
        "&message=" . urlencode($message) . "&type=success"
    );
    exit();

} catch (Exception $e) {

    $conn->rollback();

    header(
        "Location: parking_slots.php?zone_id=" . $zone_id .
        "&message=" . urlencode($e->getMessage()) . "&type=error"
    );
    exit();
}
?>
