<?php
session_start();
// Helpful during debugging; remove or set to 0 in production
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include 'connection1.php';
include 'validation.php';

$errors = [];
$username = $email = $role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = sanitize_input($_POST['role'] ?? '');

    // Validate input values
    $errors = process_registration($username, $email, $password, $confirm_password, $role);

    // Check uniqueness (username/email)
    if (empty($errors)) {
        $u_exists = username_exists($username, $conn);
        if ($u_exists === true) {
            $errors[] = 'Username already exists.';
        } elseif ($u_exists === false && $conn->errno) {
            // username_exists returned false due to prepare error - surface DB error
            $errors[] = 'Database error while checking username.';
        }

        $e_exists = email_exists($email, $conn);
        if ($e_exists === true) {
            $errors[] = 'Email already exists.';
        } elseif ($e_exists === false && $conn->errno) {
            $errors[] = 'Database error while checking email.';
        }
    }

    // If everything valid, insert user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        if (!$stmt) {
            $errors[] = 'Database error (prepare): ' . $conn->error;
        } else {
            $stmt->bind_param('ssss', $username, $email, $hashed_password, $role);
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Registration successful. Please login.';
                header('Location: login.php');
                exit;
            } else {
                $errors[] = 'Registration failed: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Library Management System</title>
    <link rel="stylesheet" href="project.css">
    <style>
        /* keep the same styling as before, minimal changes */
        .register-section { padding: 60px 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; }
        .register-form { background:#fff; padding:40px; border-radius:12px; max-width:520px; width:100%; box-shadow:0 10px 30px rgba(0,0,0,0.08); }
        .error-messages { background:#fff0f0; border:1px solid #ffcccc; color:#cc6666; padding:12px; border-radius:8px; margin-bottom:16px; }
    </style>
</head>
<body>
    <main>
        <section class="register-section">
            <div class="register-form">
                <h2>Register for Library Access</h2>

                <?php if (!empty($errors)): ?>
                    <div class="error-messages">
                        <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" novalidate>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" required value="<?php echo htmlspecialchars($username); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($email); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input id="confirm_password" name="confirm_password" type="password" required>
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="student" <?php echo ($role === 'student') ? 'selected' : ''; ?>>Student</option>
                            <option value="faculty" <?php echo ($role === 'faculty') ? 'selected' : ''; ?>>Faculty</option>
                            <option value="admin" <?php echo ($role === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary">Register</button>
                </form>

                <p style="margin-top:12px">Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </section>
    </main>
</body>
</html>

<?php
session_start();
include 'connection1.php';
include 'validation.php';

// Initialize variables
$errors = [];
$username = $email = $password = $confirm_password = $role = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitize_input($_POST['role']);

    // Validate inputs using process_registration function
    $errors = process_registration($username, $email, $password, $confirm_password, $role);

    // Additional validation for uniqueness
    if (empty($errors)) {
        if (username_exists($username, $conn)) {
            $errors[] = "Username already exists";
        }
        if (email_exists($email, $conn)) {
            $errors[] = "Email already exists";
        }
    }

    // If no errors, insert user
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            $errors[] = "Database error (prepare): " . $conn->error;
        } else {
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
            if ($stmt->execute()) {
                $_SESSION['success'] = "Registration successful! Please login.";
                header("Location: login.php");
                exit();
            } else {
                $errors[] = "Registration failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Library Management System</title>
    <link rel="stylesheet" href="project.css">
    <style>
        .register-section {
            padding: 60px 0;
            background: linear-gradient(135deg, rgb(102, 126, 234) 0%, rgb(118, 75, 162) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .register-form {
            background: rgb(255, 255, 255);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }
        
        .register-form h2 {
            text-align: center;
            color: rgb(51, 51, 51);
            margin-bottom: 30px;
            font-size: 2.5em;
            font-weight: 300;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: rgb(85, 85, 85);
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgb(225, 229, 233);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: rgb(102, 126, 234);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, rgb(102, 126, 234) 0%, rgb(118, 75, 162) 100%);
            color: rgb(255, 255, 255);
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        .error-messages {
            background: rgb(255, 238, 238);
            border: 1px solid rgb(255, 204, 204);
            color: rgb(204, 102, 102);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .error-messages ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <div class="logo">
                    <h1>Library Management System</h1>
                </div>
                <ul class="nav-menu">
                    <li><a href="ho.html">Home</a></li>
                    <li><a href="catagory.html">Categories</a></li>
                    <li><a href="research.html">Research</a></li>
                    <li><a href="acadamic.html">Academic</a></li>
                    <li><a href="about.html">About</a></li>
                    <li><a href="contact.html">Contact</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
                <div class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="register-section">
            <div class="container">
                <div class="register-form">
                    <h2>Register for Library Access</h2>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="error-messages">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">
                        <div class="form-group">
                            <label for="username">Username:</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="password">Password:</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password:</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>

                        <div class="form-group">
                            <label for="role">Role:</label>
                            <select id="role" name="role" required>
                                <option value="">Select Role</option>
                                <option value="student" <?php echo ($role == 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="faculty" <?php echo ($role == 'faculty') ? 'selected' : ''; ?>>Faculty</option>
                                <option value="admin" <?php echo ($role == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-primary">Register</button>
                    </form>

                    <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Library Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="project.js"></script>
</body>
</html>

