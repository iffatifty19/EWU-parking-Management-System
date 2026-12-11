
<?php
session_start();
include "db_conn.php";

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

// Add new vehicle
if ($_SERVER['REQUEST_METHOD'] == "POST" &&
    isset($_POST['add_vehicle'])) {

    $vehicle_type = $_POST['vehicle_type'];
    $registration_number = strtoupper(
        trim($_POST['registration_number'])
    );

    if (!in_array($vehicle_type, ['Car', 'Bike'])) {

        $message = "Invalid vehicle type.";

    }
    elseif ($registration_number == "") {

        $message = "Please enter vehicle registration number.";

    }
    else {

        // Check duplicate registration number
        $check_query = $conn->prepare(
            "SELECT vehicle_id
             FROM vehicles
             WHERE registration_number = ?"
        );

        $check_query->bind_param("s", $registration_number);
        $check_query->execute();

        $check_result = $check_query->get_result();

        if ($check_result->num_rows > 0) {

            $message = "This vehicle is already registered.";

        }
        else {

            // Insert vehicle
            $insert_query = $conn->prepare(
                "INSERT INTO vehicles
                 (user_id, vehicle_type, registration_number)
                 VALUES (?, ?, ?)"
            );

            $insert_query->bind_param(
                "iss",
                $user_id,
                $vehicle_type,
                $registration_number
            );

            if ($insert_query->execute()) {

                $message = "Vehicle registered successfully!";

            }
            else {

                $message = "Failed to register vehicle.";

            }
        }
    }
}


// Get user's registered vehicles
$vehicle_query = $conn->prepare(
    "SELECT *
     FROM vehicles
     WHERE user_id = ?
     ORDER BY vehicle_id DESC"
);

$vehicle_query->bind_param("i", $user_id);
$vehicle_query->execute();

$vehicles = $vehicle_query->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>My Vehicles</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            background: white;
            max-width: 700px;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            color: #333;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            margin-top: 15px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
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

        .message {
            background: #e2e3e5;
            padding: 10px;
            margin-top: 15px;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            background: #555;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>My Vehicles</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <h3>Register New Vehicle</h3>

    <form method="POST">

        <label>Vehicle Type:</label>

        <select name="vehicle_type" required>

            <option value="">Select Vehicle Type</option>
            <option value="Car">Car</option>
            <option value="Bike">Bike</option>

        </select>


        <label>Registration Number:</label>

        <input type="text"
               name="registration_number"
               placeholder="Enter vehicle registration number"
               maxlength="50"
               required>


        <button type="submit" name="add_vehicle">
            Add Vehicle
        </button>

    </form>


    <h3>Registered Vehicles</h3>

    <?php if ($vehicles->num_rows > 0) { ?>

        <table>

            <tr>
                <th>Vehicle ID</th>
                <th>Vehicle Type</th>
                <th>Registration Number</th>
            </tr>

            <?php while ($vehicle = $vehicles->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $vehicle['vehicle_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($vehicle['vehicle_type']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($vehicle['registration_number']); ?>
                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>No vehicle registered yet.</p>

    <?php } ?>


    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
