
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] != "Admin") {
    header("Location: dashboard.php");
    exit();
}

$message = "";


// Cancel booking
if ($_SERVER['REQUEST_METHOD'] == "POST" &&
    isset($_POST['cancel_booking'])) {

    $booking_id = intval($_POST['booking_id']);

    // Check booking
    $check_query = $conn->prepare(
        "SELECT booking_id
         FROM bookings
         WHERE booking_id = ?
         AND booking_status = 'Booked'
         AND actual_entry_time IS NULL"
    );

    $check_query->bind_param("i", $booking_id);
    $check_query->execute();

    $check_result = $check_query->get_result();

    if ($check_result->num_rows > 0) {

        // Cancel booking
        $cancel_query = $conn->prepare(
            "UPDATE bookings
             SET booking_status = 'Cancelled'
             WHERE booking_id = ?
             AND booking_status = 'Booked'
             AND actual_entry_time IS NULL"
        );

        $cancel_query->bind_param("i", $booking_id);

        if ($cancel_query->execute() &&
            $cancel_query->affected_rows > 0) {

            $message = "Booking cancelled successfully.";

        } else {

            $message = "Unable to cancel booking.";

        }

    } else {

        $message = "This booking cannot be cancelled.";

    }
}


// Get all bookings
$booking_query = $conn->query(
    "SELECT
        b.booking_id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.booking_status,
        b.actual_entry_time,
        b.actual_exit_time,

        u.name,
        u.ewu_id,
        u.role,

        v.vehicle_type,
        v.registration_number,

        ps.slot_number,
        pz.zone_name

     FROM bookings b

     JOIN users u
     ON b.user_id = u.user_id

     JOIN vehicles v
     ON b.vehicle_id = v.vehicle_id

     JOIN parking_slots ps
     ON b.slot_id = ps.slot_id

     JOIN parking_zones pz
     ON ps.zone_id = pz.zone_id

     ORDER BY b.booking_id DESC"
);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Manage Bookings</title>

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
            background: #e2e3e5;
            padding: 12px;
            margin-top: 15px;
        }

        .status {
            font-weight: bold;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background: #555;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

    </style>

</head>

<body>

    <h2>Manage Bookings</h2>

    <p>
        Admin:
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <?php if ($booking_query->num_rows > 0) { ?>

        <table>

            <tr>
                <th>Booking ID</th>
                <th>User Name</th>
                <th>EWU ID</th>
                <th>Role</th>
                <th>Vehicle Type</th>
                <th>Registration Number</th>
                <th>Zone</th>
                <th>Slot</th>
                <th>Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($booking = $booking_query->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $booking['booking_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['ewu_id']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['role']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['vehicle_type']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['registration_number']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['zone_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($booking['slot_number']); ?>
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

                    <td class="status">
                        <?php echo htmlspecialchars($booking['booking_status']); ?>
                    </td>

                    <td>

                        <?php if (
                            $booking['booking_status'] == "Booked" &&
                            empty($booking['actual_entry_time'])
                        ) { ?>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                <input type="hidden"
                                       name="booking_id"
                                       value="<?php echo $booking['booking_id']; ?>">

                                <button type="submit"
                                        name="cancel_booking">
                                    Cancel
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

        <p>No bookings found.</p>

    <?php } ?>


    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>
