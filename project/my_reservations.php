<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

$user_id = $_SESSION['user_id'];

// Get user's reservations
$sql = "SELECT r.*, b.title, b.author FROM reservations r JOIN books b ON r.book_id = b.id WHERE r.user_id = ? ORDER BY r.reservation_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$reservations = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle return
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['return'])) {
    $reservation_id = $_POST['reservation_id'];
    $book_id = $_POST['book_id'];

    // Insert into returns table
    $stmt = $conn->prepare("INSERT INTO returns (user_id, book_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $book_id);
    if ($stmt->execute()) {
        // Update reservation status
        $conn->query("UPDATE reservations SET status = 'completed' WHERE id = $reservation_id");
        // Increase available copies
        $conn->query("UPDATE books SET available_copies = available_copies + 1 WHERE id = $book_id");
        echo "Book returned successfully!";
        // Refresh page
        header("Location: my_reservations.php");
        exit();
    } else {
        echo "Error returning book.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Library Management System</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="my_reservations.php">My Reservations</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>My Reservations</h2>
        <?php if (!empty($reservations)) { ?>
            <table>
                <tr>
                    <th>Book Title</th>
                    <th>Author</th>
                    <th>Reservation Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($reservations as $res) { ?>
                    <tr>
                        <td><?php echo $res['title']; ?></td>
                        <td><?php echo $res['author']; ?></td>
                        <td><?php echo $res['reservation_date']; ?></td>
                        <td><?php echo $res['status']; ?></td>
                        <td>
                            <?php if ($res['status'] == 'approved') { ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                    <input type="hidden" name="book_id" value="<?php echo $res['book_id']; ?>">
                                    <button type="submit" name="return">Return Book</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p>You have no reservations.</p>
        <?php } ?>
    </main>
</body>
</html>

<?php
$conn->close();
?>