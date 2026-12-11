
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only Guard can access this page
if ($_SESSION['role'] != "Guard") {
    header("Location: dashboard.php");
    exit();
}

// Get today's bookings
$booking_query = $conn->prepare(
    "SELECT
        b.booking_id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.booking_status,
        b.actual_entry_time,
        b.actual_exit_time,

        u.ewu_id,
        u.name,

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

     WHERE b.booking_date = CURDATE()

     ORDER BY b.start_time ASC"
);

$booking_query->execute();

$bookings = $booking_query->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Today's Bookings</title>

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

        .booked {
            color: orange;
            font-weight: bold;
        }

        .active {
            color: green;
            font-weight: bold;
        }

        .exit-pending {
            color: red;
            font-weight: bold;
        }

        .completed {
            color: blue;
            font-weight: bold;
        }

        .cancelled {
            color: gray;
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

    <h2>Today's Parking Bookings</h2>

    <p>
        Guard:
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <p>
        Date:
        <?php echo date("d M Y"); ?>
    </p>

    <?php if ($bookings->num_rows > 0) { ?>

        <table>

            <tr>
                <th>Booking ID</th>
                <th>User Name</th>
                <th>EWU ID</th>
                <th>Vehicle</th>
                <th>Registration Number</th>
                <th>Zone</th>
                <th>Slot</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
            </tr>

            <?php while ($booking = $bookings->fetch_assoc()) { ?>

                <?php
                $status_class = strtolower(
                    str_replace(" ", "-", $booking['booking_status'])
                );
                ?>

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

                    <td class="<?php echo $status_class; ?>">
                        <?php echo htmlspecialchars($booking['booking_status']); ?>
                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>No bookings found for today.</p>

    <?php } ?>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>
