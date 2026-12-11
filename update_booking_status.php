<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db_conn.php";

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized access.");
}

date_default_timezone_set("Asia/Dhaka");

$current_time = new DateTime();

// Get Booked and Active bookings
$result = $conn->query("
    SELECT booking_id, user_id, booking_date, start_time, end_time,
           booking_status
    FROM bookings
    WHERE booking_status IN ('Booked', 'Active')
");

while ($booking = $result->fetch_assoc()) {

    $booking_id = $booking['booking_id'];
    $user_id = $booking['user_id'];

    $start_datetime = new DateTime(
        $booking['booking_date'] . ' ' . $booking['start_time']
    );

    $end_datetime = new DateTime(
        $booking['booking_date'] . ' ' . $booking['end_time']
    );

    // 1. No-show cancellation after 15 minutes
    if ($booking['booking_status'] == 'Booked') {

        $grace_time = clone $start_datetime;
        $grace_time->modify('+15 minutes');

        if ($current_time > $grace_time) {

            $stmt = $conn->prepare("
                UPDATE bookings
                SET booking_status = 'Cancelled'
                WHERE booking_id = ?
                AND booking_status = 'Booked'
            ");

            $stmt->bind_param("i", $booking_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {

                $event = "No Show";
                $text = "Your Booking ID " . $booking_id .
                        " was cancelled because entry was not confirmed within 15 minutes.";

                $notify = $conn->prepare("
                    INSERT IGNORE INTO notifications
                    (user_id, booking_id, event_type, message)
                    VALUES (?, ?, ?, ?)
                ");

                $notify->bind_param("iiss", $user_id, $booking_id, $event, $text);
                $notify->execute();
            }
        }
    }

    // 2. Change Active booking to Exit Pending after end time
    if ($booking['booking_status'] == 'Active') {

        if ($current_time >= $end_datetime) {

            $stmt = $conn->prepare("
                UPDATE bookings
                SET booking_status = 'Exit Pending'
                WHERE booking_id = ?
                AND booking_status = 'Active'
            ");

            $stmt->bind_param("i", $booking_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {

                $event = "Booking Expired";
                $text = "Your Booking ID " . $booking_id .
                        " has reached its end time. Please complete the exit process.";

                $notify = $conn->prepare("
                    INSERT IGNORE INTO notifications
                    (user_id, booking_id, event_type, message)
                    VALUES (?, ?, ?, ?)
                ");

                $notify->bind_param("iiss", $user_id, $booking_id, $event, $text);
                $notify->execute();
            }
        }
    }
}
?>