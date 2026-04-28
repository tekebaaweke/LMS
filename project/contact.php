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
    <title>Library Contact Us</title>
    <link rel="stylesheet" href="style1.css">
</head>

<body>
    <header>
        <h1>Library Management System - Contact</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="academic.php">Academic Resources</a>
            <a href="research.php">Research</a>
            <a href="news.php">News & Events</a>
            <a href="contact.php">Contact</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

<section id="contact">
    <div class="contact1">

        <h2>Contact Library</h2>

        <p>Email: <strong>library@mau.edu.et</strong></p>
        <p>Phone: +251-112-345-678</p>
        <p>Address: Mekdela Amba University, Main Campus, Ethiopia</p>

    </div>
</section>

<!-- ============ LOCATION ============ -->
<section class="location">
    <h2>Library Location</h2>
    <p>Mekdela Amba University, Main Campus – Library</p>
</section>

</body>
</html>

<?php
$conn->close();
?>