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

// Mark notification as read
if (isset($_GET['read'])) {

    $notification_id = intval($_GET['read']);

    $stmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE notification_id = ?
        AND user_id = ?
    ");

    $stmt->bind_param("ii", $notification_id, $user_id);
    $stmt->execute();

    header("Location: notifications.php");
    exit();
}

// Get user's notifications
$stmt = $conn->prepare("
    SELECT notification_id, booking_id, message, created_at, is_read
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Notifications</title>
    <style>
        body {
            font-family: Arial;
            background: #f2f4f7;
            padding: 30px;
        }
        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        .notification {
            padding: 15px;
            margin: 12px 0;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        .unread {
            background: #eaf3ff;
        }
        .read {
            background: #f7f7f7;
        }
        .date {
            color: gray;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>My Notifications</h2>

    <?php if ($notifications->num_rows > 0) { ?>

        <?php while ($row = $notifications->fetch_assoc()) { ?>

            <div class="notification <?php echo $row['is_read'] ? 'read' : 'unread'; ?>">

                <p>
                    <?php echo htmlspecialchars($row['message']); ?>
                </p>

                <p class="date">
                    <?php echo htmlspecialchars($row['created_at']); ?>
                </p>

                <?php if (!$row['is_read']) { ?>
                    <a href="notifications.php?read=<?php echo $row['notification_id']; ?>">
                        Mark as Read
                    </a>
                <?php } else { ?>
                    <span>Read</span>
                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <p>No notifications available.</p>

    <?php } ?>

    <br>
    <a href="dashboard.php">Back to Dashboard</a>
</div>

</body>
</html>