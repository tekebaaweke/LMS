<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

// Ensure legacy `returns` table exists (some pages expect this name)
$createLegacyReturns = "CREATE TABLE IF NOT EXISTS `returns` (
    id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(10) UNSIGNED DEFAULT NULL,
    book_id INT(10) UNSIGNED DEFAULT NULL,
    return_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    condition_status ENUM('good','damaged','lost') DEFAULT 'good'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($createLegacyReturns);

// Get user statistics
$user_id = $_SESSION['user_id'];
$sql_stats = "SELECT
    (SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'approved') as active_reservations,
    (SELECT COUNT(*) FROM returns WHERE user_id = ? AND return_date >= CURDATE()) as recent_returns";

$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mekdela Amba University Library Management System</title>
    <link rel="stylesheet" href="project.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .dashboard-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .dashboard-card h3 {
            color: #004080;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #0073e6;
            margin: 10px 0;
        }

        .quick-links {
            background: #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .quick-links h3 {
            color: #004080;
            margin-bottom: 15px;
        }

        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .link-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            text-decoration: none;
            color: #0073e6;
            transition: all 0.3s;
        }

        .link-card:hover {
            background: #0073e6;
            color: white;
            text-decoration: none;
        }

        .welcome-section {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: linear-gradient(135deg, #004080, #0073e6);
            color: white;
            border-radius: 10px;
        }

        .welcome-section h2 {
            margin-bottom: 10px;
            font-size: 2.2em;
        }

        .welcome-section p {
            font-size: 1.1em;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <img src="imges/download.jpg" alt="MAU Logo">
            <h1>MEKDELA AMBA UNIVERSITY ONLINE LIBRARY MANAGEMENT SYSTEM</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="search_books.php">Search Books</a></li>
                <li><a href="my_reservations.php">My Reservations</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="profile.php">Profile</a></li>
                <?php if ($_SESSION['role'] == 'admin') { ?>
                <li><a href="admin.php">Admin Panel</a></li>
                <?php } ?>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="welcome-section">
        <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
        <p>Access your digital library resources and manage your account</p>
    </div>

    <section class="dashboard-grid">
        <div class="dashboard-card">
            <h3>Active Reservations</h3>
            <div class="stat-number"><?php echo $stats['active_reservations']; ?></div>
            <p>Books currently reserved</p>
        </div>

        <div class="dashboard-card">
            <h3>Recent Returns</h3>
            <div class="stat-number"><?php echo $stats['recent_returns']; ?></div>
            <p>Books returned this month</p>
        </div>

        <div class="dashboard-card">
            <h3>Library Access</h3>
            <div class="stat-number">24/7</div>
            <p>Always available</p>
        </div>
    </section>

    <div class="quick-links">
        <h3>Quick Actions</h3>
        <div class="links-grid">
            <a href="search_books.php" class="link-card">
                <h4>🔍 Search Books</h4>
                <p>Find and reserve books from our collection</p>
            </a>
            <a href="my_reservations.php" class="link-card">
                <h4>📚 My Reservations</h4>
                <p>View and manage your book reservations</p>
            </a>
            <a href="category.php" class="link-card">
                <h4>📂 Browse Categories</h4>
                <p>Explore books by subject area</p>
            </a>
            <a href="academic.php" class="link-card">
                <h4>🎓 Academic Resources</h4>
                <p>Access department-specific materials</p>
            </a>
            <?php if ($_SESSION['role'] == 'admin') { ?>
            <a href="admin.php" class="link-card">
                <h4>⚙️ Admin Panel</h4>
                <p>Manage library system</p>
            </a>
            <?php } ?>
            <a href="profile.php" class="link-card">
                <h4>👤 My Profile</h4>
                <p>Update your account information</p>
            </a>
        </div>
    </div>

    <section style="text-align: center; margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
        <h3>Need Help?</h3>
        <p>Visit our <a href="about.php">About page</a> to learn more about the library system or <a href="contact.php">contact us</a> for support.</p>
    </section>

    <script src="project.js"></script>
</body>
</html>

<?php
$conn->close();
?>