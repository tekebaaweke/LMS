<?php
session_start();
include 'validation.php';
require_auth();
include 'connection1.php';

// Ensure `added_by` column exists on books (compatibility check)
$colCheck = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'added_by'");
if ($colCheck) {
    $row = $colCheck->fetch_assoc();
    if (empty($row) || intval($row['cnt']) === 0) {
        $conn->query("ALTER TABLE books ADD COLUMN added_by INT(10) UNSIGNED DEFAULT 0");
    }
}

$search_results = [];
$selected_category = $_GET['category'] ?? '';
$errors = [];
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])) {
    $search_term = $_POST['search_term'] ?? '';
    $category = $_POST['category'] ?? $selected_category;

    // Validate search inputs
    $errors = process_book_search($search_term, $category);

    if (empty($errors)) {
        $sql = "SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
        $params = ["%{$search_term}%", "%{$search_term}%", "%{$search_term}%"];

        if (!empty($category)) {
            $sql .= " AND b.category_id = ?";
            $params[] = $category;
        }

        // prioritize admin-added books (added_by != 0) first, then by title
        $sql .= " ORDER BY (b.added_by <> 0) DESC, b.title ASC";

        $stmt = $conn->prepare($sql);
        // bind all params as strings (safe for LIKE and category id)
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $search_results = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reserve'])) {
    $book_id = $_POST['book_id'] ?? '';

    // Validate reservation inputs
    $errors = process_book_reservation($book_id);

    if (empty($errors)) {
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
                    $success_message = "Reservation successful!";
                } else {
                    $errors[] = "Error making reservation.";
                }
            } else {
                $errors[] = "You already have a pending reservation for this book.";
            }
        } else {
            $errors[] = "Book not available.";
        }
        $stmt->close();
    }
}

// Get categories for dropdown
$categories = $conn->query("SELECT * FROM categories");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books</title>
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
        <h2>Search Books</h2>

        <?php display_errors($errors); ?>
        <?php if (!empty($success_message)) display_success($success_message); ?>

        <form method="post">
            <input type="text" name="search_term" placeholder="Search by title, author, or ISBN" required value="<?php echo htmlspecialchars($_POST['search_term'] ?? ''); ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php while ($cat = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo ($selected_category == $cat['id']) ? 'selected' : ''; ?>><?php echo $cat['name']; ?></option>
                <?php } ?>
            </select>
            <button type="submit" name="search">Search</button>
        </form>

        <?php if (!empty($search_results)) { ?>
            <h3>Search Results</h3>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th>Available Copies</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($search_results as $book) { ?>
                    <tr>
                        <td><?php echo $book['title']; ?></td>
                        <td><?php echo $book['author']; ?></td>
                        <td><?php echo $book['category_name']; ?></td>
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
        <?php } ?>
    </main>
    <a href="ho.html"> back to home</a>
</body>
</html>

<?php
$conn->close();
?>