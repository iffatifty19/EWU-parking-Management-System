
<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include "update_booking_status.php";
$role = $_SESSION['role'];
$name = $_SESSION['name'];
$ewu_id = $_SESSION['ewu_id'];

?>

<!DOCTYPE html>
<html>
<head>

    <title>EWU Parking Dashboard</title>

    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
            margin: 30px;
        }

        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h1 {
            color: #174ea6;
        }

        .menu {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .menu a {
            background: #174ea6;
            color: white;
            padding: 15px 20px;
            text-decoration: none;
            border-radius: 5px;
        }

        .logout {
            background: #dc3545 !important;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>EWU Parking Management System</h1>

    <h2>
        Welcome, <?php echo htmlspecialchars($name); ?>
    </h2>

    <p>
        User ID:
        <?php echo htmlspecialchars($ewu_id); ?>
    </p>

    <p>
        Role:
        <?php echo htmlspecialchars($role); ?>
    </p>


    <?php if ($role == "Admin") { ?>

    <h2>Admin Dashboard</h2>

    <div class="menu">

        <a href="manage_users.php">Manage Users</a>

        <a href="manage_bookings.php">Manage Bookings</a>

        <a href="parking_slots.php">Parking Slots</a>

    </div>

  <?php  } elseif ($role == "Student") { ?>

        <h2>Student Dashboard</h2>

        <div class="menu">

            <a href="parking_slots.php">Available Parking Slots</a>

            <a href="my_bookings.php">My Bookings</a>

            <a href="vehicles.php">My Vehicles</a>

            <a href="profile.php">My Profile</a>

        </div>


    <?php } elseif ($role == "Faculty") { ?>

        <h2>Faculty Dashboard</h2>

        <div class="menu">

            <a href="parking_slots.php">Available Parking Slots</a>

            <a href="my_bookings.php">My Bookings</a>

            <a href="vehicles.php">My Vehicles</a>

            <a href="profile.php">My Profile</a>

        </div>


    <?php } elseif ($role == "Guard") { ?>

        <h2>Guard Dashboard</h2>

        <div class="menu">

            <a href="today_bookings.php">Today's Bookings</a>

            <a href="entry_exit.php">Verify Booking</a>

            <a href="entry_exit.php">Manage Entry/Exit</a>

            <a href="parking_slots.php">Parking Status</a>

        </div>

    <?php } else { ?>

        <h2>Invalid User Role!</h2>

    <?php } ?>


    <br><br>

    <a class="logout" href="logout.php"
       style="color:white; padding:12px; text-decoration:none;">
        Logout
    </a>

</div>

</body>
</html>
