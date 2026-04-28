<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

$research_books = $conn->query("SELECT b.*, c.name as category_name FROM books b JOIN categories c ON b.category_id = c.id WHERE c.name = 'Research'");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Resources</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Library Management System - Research Resources</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="academic.php">Academic Resources</a>
            <a href="research.php">Research</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Research Resources</h2>
        <p>Access our research-oriented books and materials.</p>

        <h3>Research Books</h3>
        <?php if ($research_books->num_rows > 0) { ?>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Available Copies</th>
                </tr>
                <?php while ($book = $research_books->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $book['title']; ?></td>
                        <td><?php echo $book['author']; ?></td>
                        <td><?php echo $book['isbn']; ?></td>
                        <td><?php echo $book['available_copies']; ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p>No research books available at the moment.</p>
        <?php } ?>
    </main>
</body>
</html>

<?php
$conn->close();
?>