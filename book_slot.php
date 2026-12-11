
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];

// Only Student and Faculty can book
if (!in_array($role, ['Student', 'Faculty'])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";
$success = false;

// Get slot ID
$slot_id = isset($_GET['slot_id'])
    ? (int) $_GET['slot_id']
    : 0;

if ($slot_id <= 0) {
    die("Invalid parking slot.");
}

// Get slot and zone information
$slot_query = $conn->prepare(
    "SELECT ps.slot_id, ps.slot_number, ps.slot_status,
            ps.zone_id, pz.zone_name, pz.vehicle_type
     FROM parking_slots ps
     JOIN parking_zones pz ON ps.zone_id = pz.zone_id
     WHERE ps.slot_id = ?"
);

$slot_query->bind_param("i", $slot_id);
$slot_query->execute();

$slot_result = $slot_query->get_result();

if ($slot_result->num_rows == 0) {
    die("Parking slot not found.");
}

$slot = $slot_result->fetch_assoc();
$slot_query->close();

$vehicle_type = $slot['vehicle_type'];
$zone_id = (int) $slot['zone_id'];

// Get user's registered vehicles matching this zone
$vehicle_query = $conn->prepare(
    "SELECT vehicle_id, registration_number
     FROM vehicles
     WHERE user_id = ?
     AND vehicle_type = ?
     ORDER BY vehicle_id"
);

$vehicle_query->bind_param(
    "is",
    $user_id,
    $vehicle_type
);

$vehicle_query->execute();

$vehicle_result = $vehicle_query->get_result();

$vehicle_list = [];

while ($vehicle = $vehicle_result->fetch_assoc()) {
    $vehicle_list[] = $vehicle;
}

$vehicle_query->close();


// Process booking form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $vehicle_id = isset($_POST['vehicle_id'])
        ? (int) $_POST['vehicle_id']
        : 0;

    $booking_date = trim($_POST['booking_date'] ?? "");
    $start_time = trim($_POST['start_time'] ?? "");
    $duration = isset($_POST['duration'])
        ? (int) $_POST['duration']
        : 0;

    $transaction_started = false;

    try {

        // 1. Validate required information
        if ($vehicle_id <= 0 || empty($booking_date) || empty($start_time)) {
            throw new Exception("Please complete all booking information.");
        }

        // 2. Validate duration
        if (!in_array($duration, [2, 3, 4])) {
            throw new Exception("Booking duration must be 2, 3, or 4 hours.");
        }

        // 3. Validate date and time format
        $start = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $booking_date . ' ' . $start_time
        );

        $date_errors = DateTime::getLastErrors();

        if (
            !$start ||
            ($date_errors !== false &&
             ($date_errors['warning_count'] > 0 ||
              $date_errors['error_count'] > 0)) ||
            $start->format('Y-m-d H:i') != $booking_date . ' ' . $start_time
        ) {
            throw new Exception("Invalid booking date or time.");
        }

        // 4. Booking must start in the future
        $now = new DateTime();

        if ($start <= $now) {
            throw new Exception("Booking start time must be in the future.");
        }

        // 5. Booking can be made maximum 1 hour before start
        $booking_limit = (clone $start)->modify("-1 hour");

        if ($now < $booking_limit) {
            throw new Exception(
                "You can book only within 1 hour before starting time."
            );
        }

        // 6. Calculate booking end time
        $end = clone $start;
        $end->modify("+{$duration} hours");

        // This project stores booking_date, start_time and end_time
        // separately, so a booking cannot cross midnight.
        if ($end->format('Y-m-d') != $start->format('Y-m-d')) {
            throw new Exception(
                "Booking cannot continue after midnight. Please select an earlier start time."
            );
        }

        $booking_date = $start->format('Y-m-d');
        $booking_start = $start->format('H:i:s');
        $booking_end = $end->format('H:i:s');

        // 7. Begin transaction
        $conn->begin_transaction();
        $transaction_started = true;

        // 8. Lock the selected parking slot
        // This prevents simultaneous booking requests for the same slot.
        $lock_query = $conn->prepare(
            "SELECT slot_status
             FROM parking_slots
             WHERE slot_id = ?
             FOR UPDATE"
        );

        $lock_query->bind_param("i", $slot_id);
        $lock_query->execute();

        $lock_result = $lock_query->get_result();

        if ($lock_result->num_rows == 0) {
            $lock_query->close();
            throw new Exception("Parking slot not found.");
        }

        $locked_slot = $lock_result->fetch_assoc();
        $lock_query->close();

        // 9. Check current physical slot status
        if (
            in_array(
                $locked_slot['slot_status'],
                ['Unavailable', 'Occupied', 'Exit Pending']
            )
        ) {
            throw new Exception(
                "This parking slot is currently unavailable."
            );
        }

        // 10. Verify vehicle belongs to this user
        $vehicle_check = $conn->prepare(
            "SELECT vehicle_id
             FROM vehicles
             WHERE vehicle_id = ?
             AND user_id = ?
             AND vehicle_type = ?"
        );

        $vehicle_check->bind_param(
            "iis",
            $vehicle_id,
            $user_id,
            $vehicle_type
        );

        $vehicle_check->execute();

        $vehicle_check_result = $vehicle_check->get_result();

        if ($vehicle_check_result->num_rows == 0) {
            $vehicle_check->close();
            throw new Exception(
                "Invalid vehicle. Please select your own registered vehicle."
            );
        }

        $vehicle_check->close();

        // 11. Check whether user already has an active booking
        $active_query = $conn->prepare(
            "SELECT booking_id
             FROM bookings
             WHERE user_id = ?
             AND booking_status IN ('Booked', 'Active', 'Exit Pending')
             LIMIT 1"
        );

        $active_query->bind_param("i", $user_id);
        $active_query->execute();

        $active_result = $active_query->get_result();

        if ($active_result->num_rows > 0) {
            $active_query->close();

            throw new Exception(
                "You already have an active booking. Complete or cancel it before making another booking."
            );
        }

        $active_query->close();

        // 12. Check one booking per day per vehicle type
        $daily_query = $conn->prepare(
            "SELECT b.booking_id
             FROM bookings b
             JOIN vehicles v ON b.vehicle_id = v.vehicle_id
             WHERE b.user_id = ?
             AND b.booking_date = ?
             AND v.vehicle_type = ?
             AND b.booking_status IN ('Booked', 'Active', 'Exit Pending')
             LIMIT 1"
        );

        $daily_query->bind_param(
            "iss",
            $user_id,
            $booking_date,
            $vehicle_type
        );

        $daily_query->execute();

        $daily_result = $daily_query->get_result();

        if ($daily_result->num_rows > 0) {
            $daily_query->close();

            throw new Exception(
                "You can make only one booking per day for this vehicle type."
            );
        }

        $daily_query->close();

        // 13. Check overlapping bookings for the same slot
        //
        // Existing start_time < new end_time
        // AND existing end_time > new start_time
        //
        // These conditions detect every time overlap.

        $overlap_query = $conn->prepare(
            "SELECT booking_id
             FROM bookings
             WHERE slot_id = ?
             AND booking_date = ?
             AND booking_status IN ('Booked', 'Active', 'Exit Pending')
             AND start_time < ?
             AND end_time > ?
             LIMIT 1
             FOR UPDATE"
        );

        $overlap_query->bind_param(
            "isss",
            $slot_id,
            $booking_date,
            $booking_end,
            $booking_start
        );

        $overlap_query->execute();

        $overlap_result = $overlap_query->get_result();

        if ($overlap_result->num_rows > 0) {
            $overlap_query->close();

            throw new Exception(
                "This slot is already booked for the selected time. Please choose another time or slot."
            );
        }

        $overlap_query->close();

        // 14. Insert booking
        $insert_query = $conn->prepare(
            "INSERT INTO bookings
             (user_id, vehicle_id, slot_id, booking_date,
              start_time, end_time, booking_status)
             VALUES (?, ?, ?, ?, ?, ?, 'Booked')"
        );

        $insert_query->bind_param(
            "iiisss",
            $user_id,
            $vehicle_id,
            $slot_id,
            $booking_date,
            $booking_start,
            $booking_end
        );

        if (!$insert_query->execute()) {
            $insert_query->close();

            throw new Exception("Booking could not be completed.");
        }

        $insert_query->close();

        // 15. Save transaction
        $conn->commit();
        $transaction_started = false;

        $success = true;

        $message = "Booking successful! Your booking status is Booked.";

    } catch (Exception $e) {

        // Undo all database changes if something goes wrong
        if ($transaction_started) {
            $conn->rollback();
        }

        $message = $e->getMessage();
    }
}

?>

<!DOCTYPE html>
<html>
<head>

    <title>Book Parking Slot</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            padding: 20px;
        }

        .container {
            background: white;
            max-width: 500px;
            margin: 30px auto;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
            color: #333;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            box-sizing: border-box;
        }

        button, .back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            background: #007bff;
            color: white;
            text-decoration: none;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
            background: #fff3cd;
            color: #333;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .back {
            background: #555;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Book Parking Slot</h2>

    <p>
        <strong>Parking Zone:</strong>
        <?php echo htmlspecialchars($slot['zone_name']); ?>
    </p>

    <p>
        <strong>Slot Number:</strong>
        <?php echo htmlspecialchars($slot['slot_number']); ?>
    </p>

    <p>
        <strong>Vehicle Type:</strong>
        <?php echo htmlspecialchars($vehicle_type); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message <?php echo $success ? 'success' : ''; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <?php if (!$success && count($vehicle_list) > 0) { ?>

        <form method="POST" action="book_slot.php?slot_id=<?php echo $slot_id; ?>">

            <label>Select Vehicle</label>

            <select name="vehicle_id" required>

                <option value="">Select Vehicle</option>

                <?php foreach ($vehicle_list as $vehicle) { ?>

                    <option
                        value="<?php echo (int) $vehicle['vehicle_id']; ?>"
                        <?php
                        if (
                            isset($_POST['vehicle_id']) &&
                            (int) $_POST['vehicle_id'] == $vehicle['vehicle_id']
                        ) {
                            echo "selected";
                        }
                        ?>
                    >
                        <?php echo htmlspecialchars($vehicle['registration_number']); ?>
                    </option>

                <?php } ?>

            </select>


            <label>Booking Date</label>

            <input
                type="date"
                name="booking_date"
                min="<?php echo date('Y-m-d'); ?>"
                value="<?php echo htmlspecialchars($_POST['booking_date'] ?? date('Y-m-d')); ?>"
                required
            >


            <label>Start Time</label>

            <input
                type="time"
                name="start_time"
                value="<?php echo htmlspecialchars($_POST['start_time'] ?? ''); ?>"
                required
            >


            <label>Duration</label>

            <select name="duration" required>

                <option value="">Select Duration</option>

                <option value="2"
                    <?php echo (($_POST['duration'] ?? '') == '2') ? 'selected' : ''; ?>>
                    2 Hours
                </option>

                <option value="3"
                    <?php echo (($_POST['duration'] ?? '') == '3') ? 'selected' : ''; ?>>
                    3 Hours
                </option>

                <option value="4"
                    <?php echo (($_POST['duration'] ?? '') == '4') ? 'selected' : ''; ?>>
                    4 Hours
                </option>

            </select>


            <button type="submit">Confirm Booking</button>

        </form>

    <?php } elseif (!$success && count($vehicle_list) == 0) { ?>

        <p>
            You have no registered
            <?php echo htmlspecialchars($vehicle_type); ?>
            vehicle. Please register a vehicle first.
        </p>

    <?php } ?>


    <a
        href="parking_slots.php?zone_id=<?php echo $zone_id; ?>"
        class="back"
    >
        Back to Parking Slots
    </a>

    <?php if ($success) { ?>

        <a href="my_bookings.php" class="back">
            View My Bookings
        </a>

    <?php } ?>

</div>

</body>
</html>
