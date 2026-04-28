<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System - Home</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Welcome to Library Management System</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="my_reservations.php">My Reservations</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Hello, <?php echo $_SESSION['username']; ?>!</h2>
        <p>Welcome to the Library Management System. You can search for books, make reservations, and manage your account.</p>

        <h3>Quick Actions</h3>
        <ul>
            <li><a href="search_books.php">Search and Reserve Books</a></li>
            <li><a href="my_reservations.php">View My Reservations</a></li>
            <?php if ($_SESSION['role'] == 'admin') { ?>
            <li><a href="admin.php">Admin Panel</a></li>
            <?php } ?>
        </ul>
    </main>
    <a href="index.php">Back to Home</a>
</body>
</html>

<?php
$conn->close();
?>