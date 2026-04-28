# Library Management System

This is a web-based Library Management System built with PHP and MySQL.

## Features

- User registration and login
- Book search and reservation
- User profile management
- Admin panel for managing books and reservations
- Academic and research resources
- News and events
- Contact information

## Setup Instructions

1. **Database Setup:**
   - Ensure MySQL is running (via MAMP or similar).
   - Run the `create_db.php` script to create the database and tables.
     - Open `http://localhost/project/create_db.php` in your browser, or run via command line if PHP is configured.

2. **File Structure:**
   - Place all files in your web server's document root (e.g., `htdocs/project`).
   - Ensure `connection1.php` has the correct database credentials.

3. **Access the System:**
   - Start with `login.html` for login.
   - Register new users via `register.php`.
   - Admin login: username `admin`, password `21122112`, email `tekeba@gmail.com`.

## Database Schema

- **users**: User accounts
- **categories**: Book categories
- **books**: Book inventory
- **reservations**: Book reservations
- **returns**: Book returns

## Technologies Used

- PHP
- MySQL
- HTML/CSS/JavaScript

## Notes

- Passwords are hashed using PHP's `password_hash()`.
- Sessions are used for user authentication.
- Admin can approve reservations and add books.