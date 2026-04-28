<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

$department = $_GET['dept'] ?? '';
$service = $_GET['service'] ?? '';

$academic_books = $conn->query("SELECT b.*, c.name as category_name FROM books b JOIN categories c ON b.category_id = c.id WHERE c.name = 'Academic'");

$departments = [
    'cs' => 'Computer Science',
    'biology' => 'Biology',
    'science' => 'Natural Sciences',
    'engineering' => 'Engineering',
    'business' => 'Business and Economics',
    'humanities' => 'Humanities and Social Sciences',
    'health' => 'Health Sciences'
];

$services = [
    'writing' => 'Writing Center',
    'tutoring' => 'Tutoring Services',
    'career' => 'Career Services'
];

// Handle book reservation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reserve'])) {
    $book_id = $_POST['book_id'];
    $user_id = $_SESSION['user_id'];

    // Check if book is available
    $stmt = $conn->prepare("SELECT available_copies FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $book = $result->fetch_assoc();

    if ($book['available_copies'] > 0) {
        // Check if user already has a reservation for this book
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $user_id, $book_id);
        $stmt->execute();
        $existing = $stmt->get_result();

        if ($existing->num_rows == 0) {
            // Make reservation
            $stmt = $conn->prepare("INSERT INTO reservations (user_id, book_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $user_id, $book_id);
            if ($stmt->execute()) {
                // Decrease available copies
                $conn->query("UPDATE books SET available_copies = available_copies - 1 WHERE id = $book_id");
                echo "<script>showNotification('Reservation successful!', 'success');</script>";
            } else {
                echo "<script>showNotification('Error making reservation.', 'error');</script>";
            }
        } else {
            echo "<script>showNotification('You already have a pending reservation for this book.', 'warning');</script>";
        }
    } else {
        echo "<script>showNotification('Book not available.', 'error');</script>";
    }
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Resources</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Library Management System - Academic Resources</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="academic.php">Academic Resources</a>
            <a href="research.php">Research</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Academic Resources</h2>
        <?php if ($department && isset($departments[$department])): ?>
            <h3><?php echo $departments[$department]; ?> Resources</h3>
            <p>Explore academic materials for <?php echo $departments[$department]; ?>.</p>
        <?php elseif ($service && isset($services[$service])): ?>
            <h3><?php echo $services[$service]; ?></h3>
            <p>Access <?php echo $services[$service]; ?> resources and information.</p>
        <?php else: ?>
            <p>Access our comprehensive collection of academic books and resources.</p>
        <?php endif; ?>

        <h3>Academic Books</h3>
        <?php if ($academic_books->num_rows > 0) { ?>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Available Copies</th>
                    <th>Action</th>
                </tr>
                <?php while ($book = $academic_books->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $book['title']; ?></td>
                        <td><?php echo $book['author']; ?></td>
                        <td><?php echo $book['isbn']; ?></td>
                        <td><?php echo $book['available_copies']; ?></td>
                        <td>
                            <?php if ($book['available_copies'] > 0) { ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                    <button type="submit" name="reserve">Reserve</button>
                                </form>
                            <?php } else { ?>
                                Not Available
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p>No academic books available at the moment.</p>
        <?php } ?>

        <?php if ($department): ?>
            <p><a href="academic.php">← Back to All Academic Resources</a></p>
        <?php elseif ($service): ?>
            <p><a href="academic.php">← Back to Academic Portal</a></p>
        <?php endif; ?>
    </main>
        <a href="index.php">back to home</a>

</body>
</html>

<?php
$conn->close();
?>