
<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] != "Admin") {
    header("Location: dashboard.php");
    exit();
}

$message = "";

// Update user information
if ($_SERVER['REQUEST_METHOD'] == "POST" &&
    isset($_POST['update_user'])) {

    $user_id = intval($_POST['user_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);

    if ($name == "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid name and email.";

    }
    else {

        $update_query = $conn->prepare(
            "UPDATE users
             SET name = ?, email = ?
             WHERE user_id = ?"
        );

        $update_query->bind_param(
            "ssi",
            $name,
            $email,
            $user_id
        );

        if ($update_query->execute()) {
            $message = "User information updated successfully.";
        }
        else {
            $message = "Failed to update user information.";
        }
    }
}


// Delete user account
if ($_SERVER['REQUEST_METHOD'] == "POST" &&
    isset($_POST['delete_user'])) {

    $user_id = intval($_POST['user_id']);

    // Admin cannot delete own account
    if ($user_id == $_SESSION['user_id']) {

        $message = "You cannot delete your own account.";

    }
    else {

        // Check user exists
        $check_user = $conn->prepare(
            "SELECT user_id FROM users WHERE user_id = ?"
        );

        $check_user->bind_param("i", $user_id);
        $check_user->execute();

        $user_result = $check_user->get_result();

        if ($user_result->num_rows == 0) {

            $message = "User not found.";

        }
        else {

            // Check booking history
            $booking_check = $conn->prepare(
                "SELECT booking_id
                 FROM bookings
                 WHERE user_id = ?
                 LIMIT 1"
            );

            $booking_check->bind_param("i", $user_id);
            $booking_check->execute();

            $booking_result = $booking_check->get_result();

            // Check registered vehicles
            $vehicle_check = $conn->prepare(
                "SELECT vehicle_id
                 FROM vehicles
                 WHERE user_id = ?
                 LIMIT 1"
            );

            $vehicle_check->bind_param("i", $user_id);
            $vehicle_check->execute();

            $vehicle_result = $vehicle_check->get_result();

            if ($booking_result->num_rows > 0 ||
                $vehicle_result->num_rows > 0) {

                $message = "Cannot delete this account because it has booking or vehicle records.";

            }
            else {

                $delete_query = $conn->prepare(
                    "DELETE FROM users WHERE user_id = ?"
                );

                $delete_query->bind_param("i", $user_id);

                if ($delete_query->execute()) {
                    $message = "User account deleted successfully.";
                }
                else {
                    $message = "Failed to delete user account.";
                }
            }
        }
    }
}


// Get all users
$user_query = $conn->query(
    "SELECT user_id, ewu_id, name, email, role
     FROM users
     ORDER BY user_id DESC"
);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Manage Users</title>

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

        input {
            padding: 7px;
            width: 130px;
        }

        button {
            padding: 8px 12px;
            border: none;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            margin: 3px;
        }

        .update-btn {
            background: green;
        }

        .delete-btn {
            background: #dc3545;
        }

        .message {
            background: #e2e3e5;
            padding: 12px;
            margin-top: 15px;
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

    <h2>Manage Users</h2>

    <p>
        Admin:
        <?php echo htmlspecialchars($_SESSION['name']); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>


    <table>

        <tr>
            <th>User ID</th>
            <th>EWU ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Action</th>
        </tr>

        <?php while ($user = $user_query->fetch_assoc()) { ?>

            <tr>

                <td>
                    <?php echo $user['user_id']; ?>
                </td>

                <td>
                    <?php echo htmlspecialchars($user['ewu_id']); ?>
                </td>

                <td>

                    <form method="POST">

                        <input type="hidden"
                               name="user_id"
                               value="<?php echo $user['user_id']; ?>">

                        <input type="text"
                               name="name"
                               value="<?php echo htmlspecialchars($user['name']); ?>"
                               required>

                </td>

                <td>

                        <input type="email"
                               name="email"
                               value="<?php echo htmlspecialchars($user['email']); ?>"
                               required>

                </td>

                <td>
                    <?php echo htmlspecialchars($user['role']); ?>
                </td>

                <td>

                        <button type="submit"
                                name="update_user"
                                class="update-btn">
                            Update
                        </button>

                    </form>


                    <?php if ($user['user_id'] != $_SESSION['user_id']) { ?>

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this account?');">

                            <input type="hidden"
                                   name="user_id"
                                   value="<?php echo $user['user_id']; ?>">

                            <button type="submit"
                                    name="delete_user"
                                    class="delete-btn">
                                Delete
                            </button>

                        </form>

                    <?php } else { ?>

                        Current Admin

                    <?php } ?>

                </td>

            </tr>

        <?php } ?>

    </table>


    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>
