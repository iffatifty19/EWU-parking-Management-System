
<?php
session_start();
include "db_conn.php";

$message = "";
$success = "";

if (isset($_POST['register'])) {

    // Collect form data
    $ewu_id = trim($_POST['ewu_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Vehicle information
    $vehicle_type = $_POST['vehicle_type'];
    $registration_number = trim($_POST['registration_number']);

    // 1. Validate role
    if ($role != "Student" && $role != "Faculty") {
        $message = "Invalid user role!";
    }

    // 2. Validate EWU ID format
    elseif (!preg_match('/^\d{4}-\d-\d{2}-\d{3}$/', $ewu_id)) {
        $message = "Invalid EWU ID format! Example: 2024-3-60-493";
    }

    // 3. Validate name
    elseif ($name == "") {
        $message = "Name is required!";
    }

    // 4. Validate Student email
    elseif (
        $role == "Student" &&
        $email !== $ewu_id . "@std.ewubd.edu"
    ) {
        $message = "Student email must be " .
                   $ewu_id . "@std.ewubd.edu";
    }

    // 5. Validate Faculty email
    elseif (
        $role == "Faculty" &&
        !preg_match('/^[a-zA-Z][a-zA-Z0-9._-]*@ewubd\.edu$/i', $email)
    ) {
        $message = "Invalid Faculty email! Example: nawab@ewubd.edu";
    }

    // 6. Validate vehicle type
    elseif (
        $vehicle_type != "Car" &&
        $vehicle_type != "Bike"
    ) {
        $message = "Please select a valid vehicle type!";
    }

    // 7. Validate vehicle registration number
    elseif ($registration_number == "") {
        $message = "Vehicle registration number is required!";
    }

    // 8. Password length validation
    elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long!";
    }

    // 9. Uppercase validation
    elseif (!preg_match('/[A-Z]/', $password)) {
        $message = "Password must contain at least one uppercase letter!";
    }

    // 10. Lowercase validation
    elseif (!preg_match('/[a-z]/', $password)) {
        $message = "Password must contain at least one lowercase letter!";
    }

    // 11. Number validation
    elseif (!preg_match('/[0-9]/', $password)) {
        $message = "Password must contain at least one number!";
    }

    // 12. Confirm password validation
    elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    }

    else {

        // 13. Check duplicate EWU ID or Email
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE ewu_id = ? OR email = ?"
        );

        $check->bind_param("ss", $ewu_id, $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "EWU ID or Email already exists!";

        } else {

            // 14. Hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // 15. Start transaction
            $conn->begin_transaction();

            try {

                // Insert user information
                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (ewu_id, name, email, password, role)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssss",
                    $ewu_id,
                    $name,
                    $email,
                    $hashed_password,
                    $role
                );

                $stmt->execute();

                // Get newly created user ID
                $user_id = $conn->insert_id;

                $stmt->close();

                // Insert one vehicle for this user
                $vehicle_stmt = $conn->prepare(
                    "INSERT INTO vehicles
                    (user_id, vehicle_type, registration_number)
                    VALUES (?, ?, ?)"
                );

                $vehicle_stmt->bind_param(
                    "iss",
                    $user_id,
                    $vehicle_type,
                    $registration_number
                );

                $vehicle_stmt->execute();

                $vehicle_stmt->close();

                // Save both records
                $conn->commit();

                $success = "Registration successful! You can now login.";

            } catch (Exception $e) {

                // Rollback both inserts if any operation fails
                $conn->rollback();

                if ($conn->errno == 1062) {
                    $message = "This vehicle registration number already exists!";
                } else {
                    $message = "Registration failed! Please try again.";
                }
            }
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>EWU Parking System - Registration</title>
</head>

<body>

    <h2>User Registration</h2>

    <?php if ($message != ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <?php if ($success != ""): ?>
        <p style="color:green;">
            <?php echo htmlspecialchars($success); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <label>EWU ID:</label><br>
        <input
            type="text"
            name="ewu_id"
            placeholder="2024-3-60-493"
            pattern="[0-9]{4}-[0-9]-[0-9]{2}-[0-9]{3}"
            title="Example: 2024-3-60-493"
            required
        >
        <br><br>

        <label>Name:</label><br>
        <input type="text" name="name" required>
        <br><br>

        <label>Email:</label><br>
        <input
            type="email"
            name="email"
            placeholder="Your EWU email"
            required
        >
        <br><br>

        <label>Password:</label><br>
        <input
            type="password"
            name="password"
            minlength="8"
            required
        >
        <br>

        <small>
            Minimum 8 characters, including uppercase,
            lowercase and number.
        </small>
        <br><br>

        <label>Confirm Password:</label><br>
        <input
            type="password"
            name="confirm_password"
            minlength="8"
            required
        >
        <br><br>

        <label>Role:</label><br>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="Student">Student</option>
            <option value="Faculty">Faculty</option>
        </select>
        <br><br>

        <h3>Vehicle Information</h3>

        <label>Vehicle Type:</label><br>
        <select name="vehicle_type" required>
            <option value="">Select Vehicle</option>
            <option value="Car">Car</option>
            <option value="Bike">Bike</option>
        </select>
        <br><br>

        <label>Vehicle Registration Number:</label><br>
        <input
            type="text"
            name="registration_number"
            placeholder="Enter vehicle registration number"
            required
        >
        <br><br>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login Here</a>
    </p>

</body>
</html>
