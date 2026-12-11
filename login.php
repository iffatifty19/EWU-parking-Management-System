
<?php
session_start();
include "db_conn.php";

$message = "";

if (isset($_POST['login'])) {

    $ewu_id = trim($_POST['ewu_id']);
    $password = $_POST['password'];

    if (empty($ewu_id) || empty($password)) {

        $message = "Please enter your ID and Password!";

    } else {

        // Find user by EWU ID / Admin ID / Guard ID
        $stmt = $conn->prepare(
            "SELECT * FROM users WHERE ewu_id = ? LIMIT 1"
        );

        $stmt->bind_param("s", $ewu_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            // Check hashed password or old plain-text password
            $password_valid = password_verify(
                $password,
                $user['password']
            );

            $is_plain_text = false;

            if (!$password_valid &&
                hash_equals($user['password'], $password)) {

                $password_valid = true;
                $is_plain_text = true;
            }

            if ($password_valid) {

                // Convert old plain-text password into a hash
                if ($is_plain_text) {

                    $new_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $update = $conn->prepare(
                        "UPDATE users SET password = ? WHERE user_id = ?"
                    );

                    $update->bind_param(
                        "si",
                        $new_hash,
                        $user['user_id']
                    );

                    $update->execute();
                    $update->close();
                }

                // Regenerate session ID
                session_regenerate_id(true);

                // Store user information in session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['ewu_id'] = $user['ewu_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                // Redirect to common dashboard
                header("Location: dashboard.php");
                exit();

            } else {

                $message = "Incorrect Password!";
            }

        } else {

            $message = "User ID not found!";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - EWU Parking Management System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f2f4f7;
        }

        .login-container {
            width: 380px;
            max-width: 90%;
            margin: 100px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #173b63;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 11px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #173b63;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #245584;
        }

        .message {
            text-align: center;
            color: red;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .register-link a {
            color: #173b63;
            text-decoration: none;
            font-weight: bold;
        }
    </style>

</head>

<body>

    <div class="login-container">

        <h2>EWU Parking Management System</h2>

        <p class="subtitle">Login to Your Account</p>

        <?php if (!empty($message)) { ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <label>EWU ID / Admin ID / Guard ID</label>

            <input
                type="text"
                name="ewu_id"
                placeholder="Enter your ID"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit" name="login">
                Login
            </button>

        </form>

        <div class="register-link">
            Don't have an account?
            <a href="register.php">Register</a>
        </div>

    </div>

</body>
</html>
