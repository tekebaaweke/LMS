<?php
// guidelines.php
// Simple form to request/download guidelines.pdf and log requests to DB

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = 'root';
$dbName = 'library_db';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    $dbError = true;
} else {
    $dbError = false;
    $create = "CREATE TABLE IF NOT EXISTS guidelines_requests (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        message TEXT,
        ip VARCHAR(45),
        request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($create);
}

$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (!$name || !$email) {
        $error = 'Name and email are required.';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        if (!$dbError) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt = $conn->prepare('INSERT INTO guidelines_requests (name,email,message,ip) VALUES (?,?,?,?)');
            $stmt->bind_param('ssss', $name, $email, $message, $ip);
            if ($stmt->execute()) {
                $success = true;
            } else {
                $error = 'Failed to save request to database.';
            }
            $stmt->close();
        } else {
            // DB unavailable — still treat as success but do not store
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Download Guidelines - MAU Library</title>
    <link rel="stylesheet" href="project.css">
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#f7f9fb;color:#222;padding:20px}
        .card{max-width:760px;margin:20px auto;background:#fff;padding:18px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,0.06)}
        label{display:block;margin-bottom:6px;font-weight:600}
        input[type=text], input[type=email], textarea{width:100%;padding:8px;border:1px solid #d0d7de;border-radius:4px;margin-bottom:10px}
        .btn{display:inline-block;padding:8px 12px;background:#0073e6;color:#fff;border:none;border-radius:6px;cursor:pointer}
        .note{font-size:0.95em;color:#444}
        .success{background:#e6ffed;border:1px solid #8fe6a7;padding:10px;border-radius:6px;margin-bottom:10px}
        .error{background:#ffecec;border:1px solid #f1a1a1;padding:10px;border-radius:6px;margin-bottom:10px}
        iframe{width:100%;height:600px;border:1px solid #e6edf3;border-radius:6px}
    </style>
</head>
<body>
    <div class="card">
        <h2>Admission Guidelines (PDF)</h2>
        <p style="margin-top:8px;"><a href="acadamic.html" class="btn btn-secondary">&larr; Back to Home</a></p>
        <p class="note">You may download the guidelines PDF below. Optionally, fill the form so we can record your request (name and email required).</p>

        <?php if ($error): ?>
            <div class="error"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success">Thank you. Your request was recorded. You can download the file below.</div>
        <?php endif; ?>

        <form method="post" novalidate>
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" required value="<?=htmlspecialchars($_POST['name'] ?? '')?>">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?=htmlspecialchars($_POST['email'] ?? '')?>">

            <label for="message">Message (optional)</label>
            <textarea id="message" name="message" rows="3"><?=htmlspecialchars($_POST['message'] ?? '')?></textarea>

            <div style="display:flex;gap:8px;align-items:center;margin-top:6px">
                <button class="btn" type="submit">Request & Download</button>
                <a class="btn" href="guidelines.pdf" download style="background:#28a745">Direct Download</a>
            </div>
        </form>

        <hr style="margin:18px 0">

        <h3>Preview</h3>
        <p class="note">Embedded preview of <strong>guidelines.pdf</strong> (if your browser supports PDF viewing).</p>
        <iframe src="guidelines.pdf"></iframe>

    </div>
    <?php if (!$dbError) $conn->close(); ?>

</body>
</html>





