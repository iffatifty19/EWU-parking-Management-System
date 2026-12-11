
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] != "Guard") {
    header("Location: dashboard.php");
    exit();
}

$message = "";
$booking = null;


// Handle Entry and Exit
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $booking_id = intval($_POST['booking_id']);
    $registration_number = strtoupper(
        trim($_POST['registration_number'])
    );

    $action = $_POST['action'];

    $conn->begin_transaction();

    try {

        // Find and lock booking
        $query = $conn->prepare(
            "SELECT
                b.*,
                v.registration_number,
                ps.slot_id,
                ps.slot_status

             FROM bookings b

             JOIN vehicles v
             ON b.vehicle_id = v.vehicle_id

             JOIN parking_slots ps
             ON b.slot_id = ps.slot_id

             WHERE b.booking_id = ?

             FOR UPDATE"
        );

        $query->bind_param("i", $booking_id);
        $query->execute();

        $result = $query->get_result();

        if ($result->num_rows == 0) {
            throw new Exception("Booking not found.");
        }

        $booking_data = $result->fetch_assoc();

        // Verify vehicle registration number
        if (strtoupper($booking_data['registration_number'])
            != $registration_number) {

            throw new Exception("Vehicle registration number does not match.");
        }

        $slot_id = $booking_data['slot_id'];

        // Confirm Entry
        if ($action == "entry") {

            if ($booking_data['booking_status'] != "Booked") {
                throw new Exception("Entry cannot be confirmed for this booking.");
            }

            // Check booking time
            $start_datetime = strtotime(
                $booking_data['booking_date'] . " " .
                $booking_data['start_time']
            );

            $end_datetime = strtotime(
                $booking_data['booking_date'] . " " .
                $booking_data['end_time']
            );

            $current_time = time();

            if ($current_time < $start_datetime) {
                throw new Exception("Booking time has not started yet.");
            }

            if ($current_time > $start_datetime + 15 * 60) {
                throw new Exception("Entry time has expired. Booking must be cancelled.");
            }

            if ($current_time >= $end_datetime) {
                throw new Exception("Booking time has already ended.");
            }

            if ($booking_data['slot_status'] == "Occupied" ||
                $booking_data['slot_status'] == "Exit Pending" ||
                $booking_data['slot_status'] == "Unavailable") {

                throw new Exception("Parking slot is not available.");
            }

            // Update booking status
            $update_booking = $conn->prepare(
                "UPDATE bookings
                 SET booking_status = 'Active',
                     actual_entry_time = NOW()
                 WHERE booking_id = ?"
            );

            $update_booking->bind_param("i", $booking_id);
            $update_booking->execute();

            // Update slot status
            $update_slot = $conn->prepare(
                "UPDATE parking_slots
                 SET slot_status = 'Occupied'
                 WHERE slot_id = ?"
            );

            $update_slot->bind_param("i", $slot_id);
            $update_slot->execute();

            $message = "Vehicle entry confirmed successfully.";

        }

        // Confirm Exit
        elseif ($action == "exit") {

            if ($booking_data['booking_status'] != "Active" &&
                $booking_data['booking_status'] != "Exit Pending") {

                throw new Exception("Exit cannot be confirmed for this booking.");
            }

            // Update booking status
            $update_booking = $conn->prepare(
                "UPDATE bookings
                 SET booking_status = 'Completed',
                     actual_exit_time = NOW()
                 WHERE booking_id = ?"
            );

            $update_booking->bind_param("i", $booking_id);
            $update_booking->execute();

            // Update slot status
            $update_slot = $conn->prepare(
                "UPDATE parking_slots
                 SET slot_status = 'Available'
                 WHERE slot_id = ?"
            );

            $update_slot->bind_param("i", $slot_id);
            $update_slot->execute();

            $message = "Vehicle exit confirmed successfully.";

        }
        else {
            throw new Exception("Invalid action.");
        }

        $conn->commit();

    }
    catch (Exception $e) {

        $conn->rollback();
        $message = $e->getMessage();

    }
}


// Search booking
if (isset($_POST['search_booking'])) {

    $booking_id = intval($_POST['search_booking_id']);
    $registration_number = strtoupper(
        trim($_POST['search_registration_number'])
    );

    $search_query = $conn->prepare(
        "SELECT
            b.*,
            u.name,
            u.ewu_id,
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

         WHERE b.booking_id = ?
         AND v.registration_number = ?"
    );

    $search_query->bind_param(
        "is",
        $booking_id,
        $registration_number
    );

    $search_query->execute();

    $search_result = $search_query->get_result();

    if ($search_result->num_rows > 0) {

        $booking = $search_result->fetch_assoc();

    } else {

        $message = "Booking ID or Vehicle Number is incorrect.";

    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Entry and Exit Management</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            background: white;
            max-width: 650px;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            padding: 10px 15px;
            margin-top: 15px;
            border: none;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        .search-btn {
            background: #007bff;
            width: 100%;
        }

        .entry-btn {
            background: green;
        }

        .exit-btn {
            background: #dc3545;
        }

        .message {
            padding: 12px;
            background: #e2e3e5;
            margin-bottom: 15px;
        }

        .details {
            margin-top: 20px;
            padding: 15px;
            background: #f4f6f9;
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

<div class="container">

    <h2>Entry and Exit Management</h2>

    <p>
        Guard:
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <h3>Search Booking</h3>

    <form method="POST">

        <label>Booking ID:</label>

        <input type="number"
               name="search_booking_id"
               required>

        <label>Vehicle Registration Number:</label>

        <input type="text"
               name="search_registration_number"
               required>

        <button type="submit"
                name="search_booking"
                class="search-btn">

            Search Booking

        </button>

    </form>


    <?php if ($booking != null) { ?>

        <div class="details">

            <h3>Booking Details</h3>

            <p>
                <b>Booking ID:</b>
                <?php echo $booking['booking_id']; ?>
            </p>

            <p>
                <b>User Name:</b>
                <?php echo htmlspecialchars($booking['name']); ?>
            </p>

            <p>
                <b>EWU ID:</b>
                <?php echo htmlspecialchars($booking['ewu_id']); ?>
            </p>

            <p>
                <b>Vehicle Type:</b>
                <?php echo htmlspecialchars($booking['vehicle_type']); ?>
            </p>

            <p>
                <b>Registration Number:</b>
                <?php echo htmlspecialchars($booking['registration_number']); ?>
            </p>

            <p>
                <b>Zone:</b>
                <?php echo htmlspecialchars($booking['zone_name']); ?>
            </p>

            <p>
                <b>Slot Number:</b>
                <?php echo htmlspecialchars($booking['slot_number']); ?>
            </p>

            <p>
                <b>Booking Date:</b>
                <?php echo $booking['booking_date']; ?>
            </p>

            <p>
                <b>Start Time:</b>
                <?php echo date("h:i A", strtotime($booking['start_time'])); ?>
            </p>

            <p>
                <b>End Time:</b>
                <?php echo date("h:i A", strtotime($booking['end_time'])); ?>
            </p>

            <p>
                <b>Status:</b>
                <?php echo htmlspecialchars($booking['booking_status']); ?>
            </p>


            <?php if ($booking['booking_status'] == "Booked") { ?>

                <form method="POST">

                    <input type="hidden"
                           name="booking_id"
                           value="<?php echo $booking['booking_id']; ?>">

                    <input type="hidden"
                           name="registration_number"
                           value="<?php echo htmlspecialchars($booking['registration_number']); ?>">

                    <input type="hidden"
                           name="action"
                           value="entry">

                    <button type="submit" class="entry-btn">
                        Confirm Entry
                    </button>

                </form>

            <?php } ?>


            <?php if ($booking['booking_status'] == "Active" ||
                      $booking['booking_status'] == "Exit Pending") { ?>

                <form method="POST">

                    <input type="hidden"
                           name="booking_id"
                           value="<?php echo $booking['booking_id']; ?>">

                    <input type="hidden"
                           name="registration_number"
                           value="<?php echo htmlspecialchars($booking['registration_number']); ?>">

                    <input type="hidden"
                           name="action"
                           value="exit">

                    <button type="submit" class="exit-btn">
                        Confirm Exit
                    </button>

                </form>

            <?php } ?>

        </div>

    <?php } ?>


    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>

</html>
