<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['Student', 'Faculty'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $booking_id = intval($_POST['booking_id']);

    $stmt = $conn->prepare("
        SELECT booking_id
        FROM bookings
        WHERE booking_id = ?
        AND user_id = ?
        AND booking_status = 'Active'
    ");

    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    $booking = $stmt->get_result()->fetch_assoc();

    if ($booking) {

        $stmt = $conn->prepare("
            UPDATE bookings
            SET booking_status = 'Exit Pending'
            WHERE booking_id = ?
            AND user_id = ?
            AND booking_status = 'Active'
        ");

        $stmt->bind_param("ii", $booking_id, $user_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {

            $event = "Exit Requested";
            $text = "You requested early exit for Booking ID: " . $booking_id;

            $notify = $conn->prepare("
                INSERT IGNORE INTO notifications
                (user_id, booking_id, event_type, message)
                VALUES (?, ?, ?, ?)
            ");

            $notify->bind_param("iiss", $user_id, $booking_id, $event, $text);
            $notify->execute();

            $message = "Exit request submitted. Please wait for Guard confirmation.";

        } else {
            $message = "Unable to submit exit request.";
        }

    } else {
        $message = "No active booking found.";
    }
}

$stmt = $conn->prepare("
    SELECT booking_id, booking_date, start_time, end_time
    FROM bookings
    WHERE user_id = ?
    AND booking_status = 'Active'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$active_bookings = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Request Exit</title>
    <style>
        body {
            font-family: Arial;
            background: #f2f4f7;
            padding: 30px;
        }
        .container {
            width: 500px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        select, button {
            padding: 10px;
            margin-top: 10px;
            width: 100%;
        }
        button {
            background: #1769aa;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Request Early Exit</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <?php if ($active_bookings->num_rows > 0) { ?>

        <form method="POST">
            <label>Select Active Booking</label>

            <select name="booking_id" required>
                <?php while ($row = $active_bookings->fetch_assoc()) { ?>
                    <option value="<?php echo $row['booking_id']; ?>">
                        Booking #<?php echo $row['booking_id']; ?>
                        - <?php echo $row['booking_date']; ?>
                    </option>
                <?php } ?>
            </select>

            <button type="submit">Request Exit</button>
        </form>

    <?php } else { ?>
        <p>You do not have any active booking.</p>
    <?php } ?>

    <br>
    <a href="dashboard.php">Back to Dashboard</a>
</div>

</body>
</html>