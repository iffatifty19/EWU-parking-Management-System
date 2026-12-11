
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

$allowed_roles = ['Admin', 'Student', 'Faculty', 'Guard'];

if (!in_array($role, $allowed_roles)) {
    header("Location: dashboard.php");
    exit();
}

$can_book = ($role == 'Student' || $role == 'Faculty');
$is_admin = ($role == 'Admin');

$today = date('Y-m-d');
$current_time = date('H:i:s');

$message = $_GET['message'] ?? '';
$message_type = $_GET['type'] ?? 'info';

// Get all parking zones
$zone_query = $conn->query(
    "SELECT * FROM parking_zones ORDER BY zone_id"
);

if (!$zone_query) {
    die("Unable to load parking zones.");
}

// Selected zone
$selected_zone = isset($_GET['zone_id'])
    ? intval($_GET['zone_id'])
    : 0;

$zone = null;

if ($selected_zone > 0) {
    $check_zone = $conn->prepare(
        "SELECT * FROM parking_zones WHERE zone_id = ?"
    );

    $check_zone->bind_param("i", $selected_zone);
    $check_zone->execute();

    $zone_result = $check_zone->get_result();

    if ($zone_result->num_rows == 0) {
        die("Invalid parking zone.");
    }

    $zone = $zone_result->fetch_assoc();
}

// Get slots
$slots = null;

if ($selected_zone > 0) {
    $slot_query = $conn->prepare(
        "SELECT * FROM parking_slots
         WHERE zone_id = ?
         ORDER BY slot_number"
    );

    $slot_query->bind_param("i", $selected_zone);
    $slot_query->execute();

    $slots = $slot_query->get_result();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Parking Slots</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2, h3 {
            text-align: center;
        }

        .zone-list {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .zone-card {
            background: #eaf2ff;
            padding: 25px;
            width: 250px;
            text-align: center;
            border-radius: 8px;
        }

        .zone-card a {
            text-decoration: none;
            color: #0056b3;
            font-weight: bold;
        }

        .slot-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 18px;
            margin: 15px 0;
            background: #fff;
        }

        .slot-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .status {
            padding: 6px 12px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 13px;
        }

        .available {
            background: #d4edda;
            color: #155724;
        }

        .booked {
            background: #fff3cd;
            color: #856404;
        }

        .occupied {
            background: #f8d7da;
            color: #721c24;
        }

        .exit-pending {
            background: #d1ecf1;
            color: #0c5460;
        }

        .unavailable {
            background: #e2e3e5;
            color: #383d41;
        }

        .schedule {
            background: #f7f9fc;
            padding: 12px;
            margin-top: 12px;
            border-radius: 6px;
        }

        .schedule-item {
            border-bottom: 1px solid #ddd;
            padding: 9px 0;
        }

        .schedule-item:last-child {
            border-bottom: none;
        }

        .book-btn, .action-btn {
            display: inline-block;
            border: none;
            padding: 9px 15px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 12px;
            cursor: pointer;
            font-size: 14px;
        }

        .book-btn {
            background: #007bff;
            color: white;
        }

        .unavailable-btn {
            background: #dc3545;
            color: white;
        }

        .available-btn {
            background: #28a745;
            color: white;
        }

        .cancel-btn {
            background: #dc3545;
            color: white;
            margin-left: 8px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #007bff;
        }

        .no-booking {
            color: #666;
            font-size: 14px;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        .info {
            background: #d1ecf1;
            color: #0c5460;
        }

        form {
            display: inline-block;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Available Parking Slots</h2>

    <?php if ($message != '') { ?>
        <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <?php if ($selected_zone == 0) { ?>

        <h3>Select Parking Zone</h3>

        <div class="zone-list">

            <?php while ($zone_row = $zone_query->fetch_assoc()) { ?>

                <div class="zone-card">

                    <h3>
                        <?php echo htmlspecialchars($zone_row['zone_name']); ?>
                    </h3>

                    <p>
                        Vehicle Type:
                        <?php echo htmlspecialchars($zone_row['vehicle_type']); ?>
                    </p>

                    <a href="parking_slots.php?zone_id=<?php
                        echo $zone_row['zone_id'];
                    ?>">
                        View Parking Slots
                    </a>

                </div>

            <?php } ?>

        </div>

    <?php } else { ?>

        <h3><?php echo htmlspecialchars($zone['zone_name']); ?></h3>

        <p>
            Vehicle Type:
            <?php echo htmlspecialchars($zone['vehicle_type']); ?>
        </p>

        <?php if ($slots->num_rows > 0) { ?>

            <?php while ($slot = $slots->fetch_assoc()) { ?>

                <?php
                // Get current and future bookings
                $booking_query = $conn->prepare(
                    "SELECT booking_id, booking_date,
                            start_time, end_time, booking_status
                     FROM bookings
                     WHERE slot_id = ?
                     AND booking_status IN
                         ('Booked', 'Active', 'Exit Pending')
                     AND (
                         booking_date > CURDATE()
                         OR (
                             booking_date = CURDATE()
                             AND end_time > CURTIME()
                         )
                     )
                     ORDER BY booking_date, start_time"
                );

                $booking_query->bind_param("i", $slot['slot_id']);
                $booking_query->execute();

                $booking_result = $booking_query->get_result();

                $status = "Available";
                $status_class = "available";

                // Physical slot status
                if ($slot['slot_status'] == "Unavailable") {
                    $status = "Unavailable";
                    $status_class = "unavailable";

                } elseif ($slot['slot_status'] == "Exit Pending") {
                    $status = "Exit Pending";
                    $status_class = "exit-pending";

                } elseif ($slot['slot_status'] == "Occupied") {
                    $status = "Occupied";
                    $status_class = "occupied";

                } else {
                    while ($booking = $booking_result->fetch_assoc()) {

                        if ($booking['booking_status'] == "Exit Pending") {
                            $status = "Exit Pending";
                            $status_class = "exit-pending";
                            break;

                        } elseif ($booking['booking_status'] == "Active") {
                            $status = "Occupied";
                            $status_class = "occupied";
                            break;

                        } elseif (
                            $booking['booking_status'] == "Booked"
                            && $booking['booking_date'] == $today
                            && $booking['start_time'] <= $current_time
                            && $booking['end_time'] > $current_time
                        ) {
                            $status = "Booked";
                            $status_class = "booked";

                        } elseif ($status == "Available") {
                            $status = "Booked";
                            $status_class = "booked";
                        }
                    }

                    $booking_result->data_seek(0);
                }
                ?>

                <div class="slot-card">

                    <div class="slot-header">

                        <h3>
                            Slot:
                            <?php echo htmlspecialchars($slot['slot_number']); ?>
                        </h3>

                        <span class="status <?php echo $status_class; ?>">
                            <?php echo htmlspecialchars($status); ?>
                        </span>

                    </div>

                    <div class="schedule">

                        <strong>Booking Schedule:</strong>

                        <?php if ($booking_result->num_rows > 0) { ?>

                            <?php while ($booking = $booking_result->fetch_assoc()) { ?>

                                <div class="schedule-item">

                                    <strong>
                                        <?php echo htmlspecialchars($booking['booking_status']); ?>
                                    </strong>

                                    <br>

                                    Date:
                                    <?php echo date(
                                        'd M Y',
                                        strtotime($booking['booking_date'])
                                    ); ?>

                                    <br>

                                    Start Time:
                                    <?php echo date(
                                        'h:i A',
                                        strtotime($booking['start_time'])
                                    ); ?>

                                    <br>

                                    End Time:
                                    <?php echo date(
                                        'h:i A',
                                        strtotime($booking['end_time'])
                                    ); ?>

                                    <?php if ($is_admin && $booking['booking_status'] == 'Booked') { ?>

                                        <form method="POST"
                                              action="admin_cancel_booking.php"
                                              onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                            <input type="hidden" name="booking_id"
                                                   value="<?php echo $booking['booking_id']; ?>">

                                            <input type="hidden" name="zone_id"
                                                   value="<?php echo $selected_zone; ?>">

                                            <button type="submit" class="action-btn cancel-btn">
                                                Cancel Booking
                                            </button>

                                        </form>

                                    <?php } ?>

                                </div>

                            <?php } ?>

                        <?php } else { ?>

                            <p class="no-booking">
                                No current or future booking.
                            </p>

                        <?php } ?>

                    </div>

                    <?php if ($is_admin) { ?>

                        <?php if ($slot['slot_status'] == 'Unavailable') { ?>

                            <form method="POST" action="update_slot_status.php"
                                  onsubmit="return confirm('Make this slot available?');">

                                <input type="hidden" name="slot_id"
                                       value="<?php echo $slot['slot_id']; ?>">

                                <input type="hidden" name="zone_id"
                                       value="<?php echo $selected_zone; ?>">

                                <input type="hidden" name="new_status" value="Available">

                                <button type="submit" class="action-btn available-btn">
                                    Make Available
                                </button>

                            </form>

                        <?php } else { ?>

                            <form method="POST" action="update_slot_status.php"
                                  onsubmit="return confirm('Make this slot unavailable?');">

                                <input type="hidden" name="slot_id"
                                       value="<?php echo $slot['slot_id']; ?>">

                                <input type="hidden" name="zone_id"
                                       value="<?php echo $selected_zone; ?>">

                                <input type="hidden" name="new_status" value="Unavailable">

                                <button type="submit" class="action-btn unavailable-btn">
                                    Mark Unavailable
                                </button>

                            </form>

                        <?php } ?>

                    <?php } ?>

                    <?php
                    // Only Student and Faculty can book
                    ?>

                    <?php
                    if (
                        $can_book &&
                        $status != "Unavailable" &&
                        $status != "Occupied" &&
                        $status != "Exit Pending"
                    ) {
                    ?>

                        <a class="book-btn"
                           href="book_slot.php?slot_id=<?php echo $slot['slot_id']; ?>">
                            Book This Slot
                        </a>

                    <?php } ?>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No parking slots found in this zone.</p>

        <?php } ?>

        <a class="back-btn" href="parking_slots.php">
            Back to Parking Zones
        </a>

    <?php } ?>

    <br>

    <a class="back-btn" href="dashboard.php">
        Back to Dashboard
    </a>

</div>

</body>
</html>
