<?php
/**
 * Library Management System - Validation Functions
 * Comprehensive input validation and sanitization
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize input data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Validate email format
 */
function validate_email($email) {
    $email = sanitize_input($email);
    if (empty($email)) {
        return ['valid' => false, 'message' => 'Email is required'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['valid' => false, 'message' => 'Invalid email format'];
    }
    if (strlen($email) > 50) {
        return ['valid' => false, 'message' => 'Email too long (max 50 characters)'];
    }
    return ['valid' => true, 'data' => $email];
}

/**
 * Validate username
 */
function validate_username($username) {
    $username = sanitize_input($username);
    if (empty($username)) {
        return ['valid' => false, 'message' => 'Username is required'];
    }
    if (strlen($username) < 3) {
        return ['valid' => false, 'message' => 'Username must be at least 3 characters'];
    }
    if (strlen($username) > 30) {
        return ['valid' => false, 'message' => 'Username too long (max 30 characters)'];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['valid' => false, 'message' => 'Username can only contain letters, numbers, and underscores'];
    }
    return ['valid' => true, 'data' => $username];
}

/**
 * Validate password
 */
function validate_password($password) {
    if (empty($password)) {
        return ['valid' => false, 'message' => 'Password is required'];
    }
    if (strlen($password) < 6) {
        return ['valid' => false, 'message' => 'Password must be at least 6 characters'];
    }
    if (strlen($password) > 255) {
        return ['valid' => false, 'message' => 'Password too long'];
    }
    // Check for at least one letter and one number
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return ['valid' => false, 'message' => 'Password must contain at least one letter and one number'];
    }
    return ['valid' => true, 'data' => $password];
}

/**
 * Validate password confirmation
 */
function validate_password_confirm($password, $confirm_password) {
    $password_validation = validate_password($password);
    if (!$password_validation['valid']) {
        return $password_validation;
    }
    if ($password !== $confirm_password) {
        return ['valid' => false, 'message' => 'Passwords do not match'];
    }
    return ['valid' => true, 'data' => $password];
}

/**
 * Validate role
 */
function validate_role($role) {
    $valid_roles = ['admin', 'faculty', 'student'];
    if (empty($role)) {
        return ['valid' => true, 'data' => 'student']; // Default role
    }
    if (!in_array($role, $valid_roles)) {
        return ['valid' => false, 'message' => 'Invalid role selected'];
    }
    return ['valid' => true, 'data' => $role];
}

/**
 * Validate book title
 */
function validate_book_title($title) {
    $title = sanitize_input($title);
    if (empty($title)) {
        return ['valid' => false, 'message' => 'Book title is required'];
    }
    if (strlen($title) > 255) {
        return ['valid' => false, 'message' => 'Book title too long (max 255 characters)'];
    }
    return ['valid' => true, 'data' => $title];
}

/**
 * Validate author name
 */
function validate_author($author) {
    $author = sanitize_input($author);
    if (empty($author)) {
        return ['valid' => false, 'message' => 'Author name is required'];
    }
    if (strlen($author) > 100) {
        return ['valid' => false, 'message' => 'Author name too long (max 100 characters)'];
    }
    if (!preg_match('/^[a-zA-Z\s\-\.\'"]+$/', $author)) {
        return ['valid' => false, 'message' => 'Author name contains invalid characters'];
    }
    return ['valid' => true, 'data' => $author];
}

/**
 * Validate ISBN
 */
function validate_isbn($isbn) {
    $isbn = sanitize_input($isbn);
    if (empty($isbn)) {
        return ['valid' => true, 'data' => null]; // ISBN is optional
    }
    if (strlen($isbn) > 20) {
        return ['valid' => false, 'message' => 'ISBN too long (max 20 characters)'];
    }
    // Basic ISBN format validation (can be improved)
    if (!preg_match('/^[0-9\-X]+$/', $isbn)) {
        return ['valid' => false, 'message' => 'ISBN contains invalid characters'];
    }
    return ['valid' => true, 'data' => $isbn];
}

/**
 * Validate category ID
 */
function validate_category_id($category_id) {
    if (empty($category_id)) {
        return ['valid' => false, 'message' => 'Category is required'];
    }
    if (!is_numeric($category_id)) {
        return ['valid' => false, 'message' => 'Invalid category selected'];
    }
    return ['valid' => true, 'data' => (int)$category_id];
}

/**
 * Validate search term
 */
function validate_search_term($search_term) {
    $search_term = sanitize_input($search_term);
    if (empty($search_term)) {
        return ['valid' => false, 'message' => 'Search term is required'];
    }
    if (strlen($search_term) > 100) {
        return ['valid' => false, 'message' => 'Search term too long (max 100 characters)'];
    }
    return ['valid' => true, 'data' => $search_term];
}

/**
 * Validate integer ID
 */
function validate_id($id, $field_name = 'ID') {
    if (empty($id)) {
        return ['valid' => false, 'message' => $field_name . ' is required'];
    }
    if (!is_numeric($id) || $id <= 0) {
        return ['valid' => false, 'message' => 'Invalid ' . $field_name];
    }
    return ['valid' => true, 'data' => (int)$id];
}

/**
 * Validate reservation status
 */
function validate_reservation_status($status) {
    $valid_statuses = ['pending', 'approved', 'cancelled', 'active'];
    if (empty($status)) {
        return ['valid' => true, 'data' => 'pending']; // Default status
    }
    if (!in_array($status, $valid_statuses)) {
        return ['valid' => false, 'message' => 'Invalid reservation status'];
    }
    return ['valid' => true, 'data' => $status];
}

/**
 * Check if user is authenticated
 */
function require_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.html");
        exit();
    }
}

/**
 * Check if user is admin
 */
function require_admin() {
    require_auth();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: index.php");
        exit();
    }
}

/**
 * Display validation errors
 */
function display_errors($errors) {
    if (!empty($errors)) {
        echo '<div style="color: rgb(255, 0, 0); margin: 10px 0; padding: 10px; border: 1px solid rgb(255, 0, 0); background-color: rgb(255, 230, 230);">';
        echo '<strong>Validation Errors:</strong><ul>';
        foreach ($errors as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul></div>';
    }
}

/**
 * Display success message
 */
function display_success($message) {
    echo '<div style="color: rgb(0, 128, 0); margin: 10px 0; padding: 10px; border: 1px solid rgb(0, 128, 0); background-color: rgb(230, 255, 230);">';
    echo '<strong>Success:</strong> ' . htmlspecialchars($message);
    echo '</div>';
}

/**
 * Validate and process login form
 */
function process_login($username, $email, $password) {
    $errors = [];

    // Validate inputs
    // Require at least username or email
    if (empty($username) && empty($email)) {
        $errors[] = 'Username or email is required';
    }

    if (!empty($username)) {
        $username_validation = validate_username($username);
        if (!$username_validation['valid']) {
            $errors[] = $username_validation['message'];
        }
    }

    if (!empty($email)) {
        $email_validation = validate_email($email);
        if (!$email_validation['valid']) {
            $errors[] = $email_validation['message'];
        }
    }

    $password_validation = validate_password($password);
    if (!$password_validation['valid']) {
        $errors[] = $password_validation['message'];
    }

    return $errors;
}

/**
 * Validate and process registration form
 */
function process_registration($username, $email, $password, $confirm_password, $role = 'student') {
    $errors = [];

    // Validate inputs
    $username_validation = validate_username($username);
    if (!$username_validation['valid']) {
        $errors[] = $username_validation['message'];
    }

    $email_validation = validate_email($email);
    if (!$email_validation['valid']) {
        $errors[] = $email_validation['message'];
    }

    $password_validation = validate_password_confirm($password, $confirm_password);
    if (!$password_validation['valid']) {
        $errors[] = $password_validation['message'];
    }

    $role_validation = validate_role($role);
    if (!$role_validation['valid']) {
        $errors[] = $role_validation['message'];
    }

    return $errors;
}

/**
 * Validate and process book search
 */
function process_book_search($search_term, $category = '') {
    $errors = [];

    $search_validation = validate_search_term($search_term);
    if (!$search_validation['valid']) {
        $errors[] = $search_validation['message'];
    }

    if (!empty($category)) {
        $category_validation = validate_category_id($category);
        if (!$category_validation['valid']) {
            $errors[] = $category_validation['message'];
        }
    }

    return $errors;
}

/**
 * Validate and process book reservation
 */
function process_book_reservation($book_id) {
    $errors = [];

    $book_validation = validate_id($book_id, 'Book ID');
    if (!$book_validation['valid']) {
        $errors[] = $book_validation['message'];
    }

    return $errors;
}

/**
 * Check if username already exists in database
 */
function username_exists($username, $conn) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    if (!$stmt) {
        return false; // treat error as not existing to let caller handle DB errors
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

/**
 * Check if email already exists in database
 */
function email_exists($email, $conn) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if (!$stmt) {
        return false; // treat error as not existing to let caller handle DB errors
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

?>