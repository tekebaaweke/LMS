<?php
session_start();
include 'validation.php';
require_admin();
include 'connection1.php';

// Ensure `added_by` column exists on books (compatible check)
$colCheck = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'added_by'");
if ($colCheck) {
    $row = $colCheck->fetch_assoc();
    if (empty($row) || intval($row['cnt']) === 0) {
        $conn->query("ALTER TABLE books ADD COLUMN added_by INT(10) UNSIGNED DEFAULT 0");
    }
}

$errors = [];
$success_message = '';

// Handle approve reservation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['approve'])) {
    $reservation_id = $_POST['reservation_id'] ?? '';

    $reservation_validation = validate_id($reservation_id, 'Reservation ID');
    if (!$reservation_validation['valid']) {
        $errors[] = $reservation_validation['message'];
    } else {
        $conn->query("UPDATE reservations SET status = 'approved' WHERE id = $reservation_id");
        $success_message = "Reservation approved!";
    }
}

// Handle quick add by title (minimal fields)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['quick_add'])) {
    $quick_title = trim($_POST['quick_title'] ?? '');
    if ($quick_title === '') {
        $errors[] = 'Title is required for quick add.';
    } else {
        // sensible defaults
        $q_author = 'Unknown';
        // default to Academic category if exists
        $default_cat = 3;
        $q_isbn = '';
        $q_total = 1;

        // If ISBN is empty, insert a NULL literal so the unique index isn't violated
        if ($q_isbn === '') {
            $stmt = $conn->prepare("INSERT INTO books (title, author, category_id, isbn, total_copies, available_copies) VALUES (?, ?, ?, NULL, ?, ?)");
            $stmt->bind_param("ssiii", $quick_title, $q_author, $default_cat, $q_total, $q_total);
        } else {
            $stmt = $conn->prepare("INSERT INTO books (title, author, category_id, isbn, total_copies, available_copies) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisii", $quick_title, $q_author, $default_cat, $q_isbn, $q_total, $q_total);
        }

        if ($stmt) {
            if ($stmt->execute()) {
                $success_message = "Book added (quick) successfully!";
            } else {
                $errors[] = "Error adding book (quick): " . htmlspecialchars($stmt->error, ENT_QUOTES);
            }
            $stmt->close();
        } else {
            $errors[] = "Database error preparing statement: " . htmlspecialchars($conn->error, ENT_QUOTES);
        }
    }
}

// Handle add book
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_book'])) {
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $isbn = $_POST['isbn'] ?? '';
    $total_copies = $_POST['total_copies'] ?? '';

    // Validate book inputs
    $title_validation = validate_book_title($title);
    if (!$title_validation['valid']) {
        $errors[] = $title_validation['message'];
    }

    $author_validation = validate_author($author);
    if (!$author_validation['valid']) {
        $errors[] = $author_validation['message'];
    }

    $category_validation = validate_category_id($category_id);
    if (!$category_validation['valid']) {
        $errors[] = $category_validation['message'];
    }

    $isbn_validation = validate_isbn($isbn);
    if (!$isbn_validation['valid']) {
        $errors[] = $isbn_validation['message'];
    }

    if (empty($total_copies) || !is_numeric($total_copies) || $total_copies <= 0) {
        $errors[] = "Total copies must be a positive number";
    }

    if (empty($errors)) {
        $added_by = $_SESSION['user_id'] ?? 0;
        $stmt = $conn->prepare("INSERT INTO books (title, author, category_id, isbn, total_copies, available_copies, added_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisiii", $title, $author, $category_id, $isbn, $total_copies, $total_copies, $added_by);
        if ($stmt->execute()) {
            $success_message = "Book added successfully!";
        } else {
            $errors[] = "Error adding book.";
        }
        $stmt->close();
    }
}

// Get pending reservations
$pending_reservations = $conn->query("SELECT r.*, u.username, b.title FROM reservations r JOIN users u ON r.user_id = u.id JOIN books b ON r.book_id = b.id WHERE r.status = 'pending'");

// Get all books
$books = $conn->query("SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id");

// Get categories
$categories = $conn->query("SELECT * FROM categories");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>    <a href="academic.php">Logout</a>


    <main>
        <?php display_errors($errors); ?>
        <?php if (!empty($success_message)) display_success($success_message); ?>

        <h2>Pending Reservations</h2>
        <?php if ($pending_reservations->num_rows > 0) { ?>
            <table>
                <tr>
                    <th>User</th>
                    <th>Book</th>
                    <th>Reservation Date</th>
                    <th>Action</th>
                </tr>
                <?php while ($res = $pending_reservations->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $res['username']; ?></td>
                        <td><?php echo $res['title']; ?></td>
                        <td><?php echo $res['reservation_date']; ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                <button type="submit" name="approve">Approve</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p>No pending reservations.</p>
        <?php } ?>

        <h2>Add New Book</h2>
        <h3>Quick Add (Title only)</h3>
        <form method="post" style="margin-bottom:12px;">
            <input type="text" name="quick_title" placeholder="Book title" required>
            <button type="submit" name="quick_add">Quick Add</button>
        </form>
        <form method="post">
            <input type="text" name="title" placeholder="Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <select name="category_id" required>
                <option value="">Select Category</option>
                <?php while ($cat = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                <?php } ?>
            </select>
            <input type="text" name="isbn" placeholder="ISBN" required>
            <input type="number" name="total_copies" placeholder="Total Copies" min="1" required>
            <button type="submit" name="add_book">Add Book</button>
        </form>

        <h2>All Books</h2>
        <table>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>Category</th>
                <th>ISBN</th>
                <th>Total Copies</th>
                <th>Available Copies</th>
            </tr>
            <?php while ($book = $books->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $book['title']; ?></td>
                    <td><?php echo $book['author']; ?></td>
                    <td><?php echo $book['category_name']; ?></td>
                    <td><?php echo $book['isbn']; ?></td>
                    <td><?php echo $book['total_copies']; ?></td>
                    <td><?php echo $book['available_copies']; ?></td>
                </tr>
            <?php } ?>
        </table>
    </main>
    <a href="academic.php">Logout</a>

</body>
</html>

<?php
$conn->close();
?>