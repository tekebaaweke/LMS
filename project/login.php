<?php
session_start();
include 'connection1.php';
include 'validation.php';

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_input = sanitize_input($_POST['username'] ?? '');
    $email_input = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate inputs
    $errors = process_login($username_input, $email_input, $password);

    if (empty($errors)) {
        // Allow user to provide either username or email (or both)
        $param1 = $username_input;
        $param2 = $email_input;
        if (empty($param2)) {
            $param2 = $param1;
        }
        if (empty($param1)) {
            $param1 = $param2;
        }

        $stmt = $conn->prepare("SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ?");
        if (!$stmt) {
            $errors[] = "Database error (prepare): " . $conn->error;
        } else {
            $stmt->bind_param("ss", $param1, $param2);
            if (!$stmt->execute()) {
                $errors[] = "Database error (execute): " . $stmt->error;
            } else {
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $stmt->bind_result($id, $db_username, $db_email, $db_password, $db_role);
                    $stmt->fetch();
                    if (password_verify($password, $db_password)) {
                        $_SESSION['user_id'] = $id;
                        $_SESSION['username'] = $db_username;
                        $_SESSION['role'] = $db_role;

                        if ($db_role === 'admin') {
                            header("Location: admin.php");
                        } else {
                            header("Location: index.php");
                        }
                        exit();
                    } else {
                        $errors[] = "Invalid password.";
                    }
                } else {
                    $errors[] = "User not found.";
                }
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
    <title>Login - Library Management System</title>
    <link rel="stylesheet" href="project.css">
    <style>
        .login-section {
            padding: 60px 0;
            background: linear-gradient(135deg, rgb(102, 126, 234) 0%, rgb(118, 75, 162) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-form {
            background: rgb(255, 255, 255);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }
        
        .login-form h2 {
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
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgb(225, 229, 233);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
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
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            color: rgb(102, 102, 102);
        }
        
        .register-link a {
            color: rgb(102, 126, 234);
            text-decoration: none;
            font-weight: 500;
        }
        
        .register-link a:hover {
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
        <section class="login-section">
            <div class="container">
                <div class="login-form">
                    <h2>Login to Library System</h2>

                    <?php if (!empty($errors)): ?>
                        <div class="error-messages">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                   <form action="login.php" method="POST">
                        <div class="form-group">
                            <label for="username">Username or Email:</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email (optional):</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="password">Password:</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn-primary">Login</button>
                    </form>

                    <p class="register-link">Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Library Management System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>