<?php
session_start();
include 'validation.php';
require_auth();
include 'connection1.php';

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

$errors = [];
$success_message = '';

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';

    // Validate inputs
    $username_validation = validate_username($username);
    if (!$username_validation['valid']) {
        $errors[] = $username_validation['message'];
    }

    $email_validation = validate_email($email);
    if (!$email_validation['valid']) {
        $errors[] = $email_validation['message'];
    }

    // Check if username/email is already taken by another user
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->bind_param("ssi", $username, $email, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $username, $email, $user_id);
            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                $success_message = "Profile updated successfully!";
            } else {
                $errors[] = "Error updating profile.";
            }
            $stmt->close();
        }
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate current password
    if (empty($current_password)) {
        $errors[] = "Current password is required.";
    } elseif (!password_verify($current_password, $user['password'])) {
        $errors[] = "Current password is incorrect.";
    }

    // Validate new password
    $password_validation = validate_password_confirm($new_password, $confirm_password);
    if (!$password_validation['valid']) {
        $errors[] = $password_validation['message'];
    }

    if (empty($errors)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        if ($stmt->execute()) {
            $success_message = "Password changed successfully!";
        } else {
            $errors[] = "Error changing password.";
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
    <title>My Profile</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Library Management System - My Profile</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="my_reservations.php">My Reservations</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <?php display_errors($errors); ?>
        <?php if (!empty($success_message)) display_success($success_message); ?>

        <h2>My Profile</h2>

        <h3>Update Profile Information</h3>
        <form method="post">
            <label>Username:</label>
            <input type="text" name="username" value="<?php echo $user['username']; ?>" required><br><br>
            <label>Email:</label>
            <input type="email" name="email" value="<?php echo $user['email']; ?>" required><br><br>
            <button type="submit" name="update_profile">Update Profile</button>
        </form>

        <h3>Change Password</h3>
        <form method="post">
            <label>Current Password:</label>
            <input type="password" name="current_password" required><br><br>
            <label>New Password:</label>
            <input type="password" name="new_password" required><br><br>
            <label>Confirm New Password:</label>
            <input type="password" name="confirm_password" required><br><br>
            <button type="submit" name="change_password">Change Password</button>
        </form>
    </main>
    <a href="index.php">Back to Home</a>
</body>
</html>

<?php
$conn->close();
?>