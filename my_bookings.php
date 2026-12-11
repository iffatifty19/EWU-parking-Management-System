
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role != "Student" && $role != "Faculty") {
    header("Location: dashboard.php");
    exit();
}

$message = "";

// Cancel booking
if ($_SERVER['REQUEST_METHOD'] == "POST" &&
    isset($_POST['cancel_booking'])) {

    $booking_id = intval($_POST['booking_id']);

    // Check booking belongs to the logged-in user
    $check_query = $conn->prepare(
        "SELECT booking_id
         FROM bookings
         WHERE booking_id = ?
         AND user_id = ?
         AND booking_status = 'Booked'
         AND actual_entry_time IS NULL
         AND TIMESTAMP(booking_date, start_time) > NOW()"
    );

    $check_query->bind_param("ii", $booking_id, $user_id);
    $check_query->execute();

    $check_result = $check_query->get_result();

    if ($check_result->num_rows > 0) {

        // Cancel booking
        $cancel_query = $conn->prepare(
            "UPDATE bookings
             SET booking_status = 'Cancelled'
             WHERE booking_id = ?
             AND user_id = ?
             AND booking_status = 'Booked'
             AND actual_entry_time IS NULL
             AND TIMESTAMP(booking_date, start_time) > NOW()"
        );

        $cancel_query->bind_param("ii", $booking_id, $user_id);

        if ($cancel_query->execute() &&
            $cancel_query->affected_rows > 0) {

            $message = "Booking cancelled successfully!";

        } else {

            $message = "Unable to cancel booking.";

        }

    } else {

        $message = "This booking cannot be cancelled.";

    }
}


// Get user's booking history
$booking_query = $conn->prepare(
    "SELECT
        b.booking_id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.booking_status,
        b.actual_entry_time,
        b.actual_exit_time,
        v.registration_number,
        v.vehicle_type,
        ps.slot_number,
        pz.zone_name

     FROM bookings b

     JOIN vehicles v
     ON b.vehicle_id = v.vehicle_id

     JOIN parking_slots ps
     ON b.slot_id = ps.slot_id

     JOIN parking_zones pz
     ON ps.zone_id = pz.zone_id

     WHERE b.user_id = ?

     ORDER BY b.booking_id DESC"
);

$booking_query->bind_param("i", $user_id);
$booking_query->execute();

$bookings = $booking_query->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>My Bookings</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        h2 {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #007bff;
            color: white;
        }

        button {
            background: #dc3545;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            background: #d4edda;
            color: #155724;
            margin-top: 15px;
        }

        .status {
            font-weight: bold;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            background: #555;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
        }

    </style>

</head>

<body>

    <h2>My Bookings</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <?php if ($bookings->num_rows > 0) { ?>

        <table>

            <tr>
                <th>Booking ID</th>
                <th>Vehicle</th>
                <th>Slot Number</th>
                <th>Booking Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Actual Entry</th>
                <th>Actual Exit</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($booking = $bookings->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $booking['booking_id']; ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $booking['registration_number']
                        );
                        ?>
                        <br>
                        (<?php
                        echo htmlspecialchars($booking['vehicle_type']);
                        ?>)
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars($booking['slot_number']);
                        ?>
                    </td>

                    <td>
                        <?php echo $booking['booking_date']; ?>
                    </td>

                    <td>
                        <?php echo date(
                            "h:i A",
                            strtotime($booking['start_time'])
                        ); ?>
                    </td>

                    <td>
                        <?php echo date(
                            "h:i A",
                            strtotime($booking['end_time'])
                        ); ?>
                    </td>

                    <td>
                        <?php
                        echo $booking['actual_entry_time']
                            ? date("d M Y h:i A", strtotime($booking['actual_entry_time']))
                            : "-";
                        ?>
                    </td>

                    <td>
                        <?php
                        echo $booking['actual_exit_time']
                            ? date("d M Y h:i A", strtotime($booking['actual_exit_time']))
                            : "-";
                        ?>
                    </td>

                    <td class="status">
                        <?php
                        echo htmlspecialchars($booking['booking_status']);
                        ?>
                    </td>

                    <td>

                        <?php
                        $can_cancel =
                            $booking['booking_status'] == "Booked" &&
                            strtotime(
                                $booking['booking_date'] . " " .
                                $booking['start_time']
                            ) > time() &&
                            empty($booking['actual_entry_time']);
                        ?>

                        <?php if ($can_cancel) { ?>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                <input type="hidden"
                                       name="booking_id"
                                       value="<?php echo $booking['booking_id']; ?>">

                                <button type="submit"
                                        name="cancel_booking">
                                    Cancel Booking
                                </button>

                            </form>

                        <?php } else { ?>

                            -

                        <?php } ?>

                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>You have no booking history.</p>

    <?php } ?>


    <a href="dashboard.php">Back to Dashboard</a>

</body>
</html>
