<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

$categories = $conn->query("SELECT * FROM categories");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Categories</title>
    <link rel="stylesheet" href="project.css">
    <style>
        table,tr,th,td{
            border:1px solid black;
            border-collapse: collapse;
            padding:10px;
        }
        th{
            color: deeppink;
        }
    </style>
</head>
<body>
    <header>
        <h1>Library Management System - Categories</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="academic.php">Academic Resources</a>
            <a href="research.php">Research</a>
            <a href="category.php">Categories</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Book Categories</h2>
        <p>Explore books by category.</p>

        <table>
            <tr>
                <th>Category</th>
                <th>Number of Books</th>
            </tr>
            <?php while ($cat = $categories->fetch_assoc()) { 
                $count = $conn->query("SELECT COUNT(*) as count FROM books WHERE category_id = {$cat['id']}")->fetch_assoc()['count'];
            ?>
                <tr>
                    <td><a href="search_books.php?category=<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></a></td>
                    <td><?php echo $count; ?></td>
                </tr>
            <?php } ?>
        </table>
    </main>
</body>
</html>

<?php
$conn->close();
?>