<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['Student', 'Faculty'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "";

$stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($name == "" || $email == "") {
        $message = "Name and Email are required.";
        $message_type = "error";
    } else {

        if ($password != "") {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?"
            );
            $stmt->bind_param("sssi", $name, $email, $hashed_password, $user_id);

        } else {
            $stmt = $conn->prepare(
                "UPDATE users SET name = ?, email = ? WHERE user_id = ?"
            );
            $stmt->bind_param("ssi", $name, $email, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['name'] = $name;
            $message = "Profile updated successfully.";
            $message_type = "success";

            $user['name'] = $name;
            $user['email'] = $email;
        } else {
            $message = "Email may already be used.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
    <style>
        body {
            font-family: Arial;
            background: #f2f4f7;
            padding: 30px;
        }
        .container {
            width: 400px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }
        button {
            background: #1769aa;
            color: white;
            padding: 10px 18px;
            border: none;
            cursor: pointer;
        }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <h2>My Profile</h2>

    <?php if ($message != "") { ?>
        <p class="<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <form method="POST">
        <label>Name</label>
        <input type="text" name="name"
               value="<?php echo htmlspecialchars($user['name']); ?>" required>

        <label>Email</label>
        <input type="email" name="email"
               value="<?php echo htmlspecialchars($user['email']); ?>" required>

        <label>New Password</label>
        <input type="password" name="password"
               placeholder="Leave blank to keep current password">

        <button type="submit">Update Profile</button>
    </form>

    <br>
    <a href="dashboard.php">Back to Dashboard</a>
</div>

</body>
</html>