<?php
include 'connection1.php';

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS library_db";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("library_db");

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL,
    email VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student', 'faculty') DEFAULT 'student',
    reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table users created successfully<br>";
} else {
    echo "Error creating table users: " . $conn->error . "<br>";
}

// Create categories table
$sql = "CREATE TABLE IF NOT EXISTS categories (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table categories created successfully<br>";
} else {
    echo "Error creating table categories: " . $conn->error . "<br>";
}

// Create books table
$sql = "CREATE TABLE IF NOT EXISTS books (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    category_id INT(6) UNSIGNED,
    isbn VARCHAR(20) UNIQUE,
    total_copies INT(6) NOT NULL DEFAULT 1,
    available_copies INT(6) NOT NULL DEFAULT 1,
    description TEXT,
    FOREIGN KEY (category_id) REFERENCES categories(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table books created successfully<br>";
} else {
    echo "Error creating table books: " . $conn->error . "<br>";
}

// Create reservations table
$sql = "CREATE TABLE IF NOT EXISTS reservations (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED,
    book_id INT(6) UNSIGNED,
    reservation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (book_id) REFERENCES books(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table reservations created successfully<br>";
} else {
    echo "Error creating table reservations: " . $conn->error . "<br>";
}

// Create returns table
$sql = "CREATE TABLE IF NOT EXISTS returns (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED,
    book_id INT(6) UNSIGNED,
    return_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    condition_status ENUM('good', 'damaged', 'lost') DEFAULT 'good',
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (book_id) REFERENCES books(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table returns created successfully<br>";
} else {
    echo "Error creating table returns: " . $conn->error . "<br>";
}

// Insert sample data
// Insert categories
$sql = "INSERT IGNORE INTO categories (name) VALUES 
('Fiction'), 
('Non-Fiction'), 
('Academic'), 
('Research'), 
('Reference')";

if ($conn->query($sql) === TRUE) {
    echo "Sample categories inserted successfully<br>";
} else {
    echo "Error inserting categories: " . $conn->error . "<br>";
}

// Insert sample books
$sql = "INSERT IGNORE INTO books (title, author, category_id, isbn, total_copies, available_copies, description) VALUES 
('The Great Gatsby', 'F. Scott Fitzgerald', 1, '978-0-7432-7356-5', 5, 5, 'A classic American novel'),
('Introduction to Algorithms', 'Cormen et al.', 3, '978-0-262-03384-8', 3, 3, 'Comprehensive textbook on algorithms'),
('Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 2, '978-0-06-231609-7', 4, 4, 'A book about the history of humankind')";

if ($conn->query($sql) === TRUE) {
    echo "Sample books inserted successfully<br>";
} else {
    echo "Error inserting books: " . $conn->error . "<br>";
}

// Insert sample user (admin)
$hashed_password = password_hash('21122112', PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO users (username, email, password, role) VALUES 
('admin', 'tekeba@gmail.com', '$hashed_password', 'admin')";

if ($conn->query($sql) === TRUE) {
    echo "Sample admin user inserted successfully<br>";
} else {
    echo "Error inserting admin user: " . $conn->error . "<br>";
}

$conn->close();
?>