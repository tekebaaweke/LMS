<?php
session_start();
include 'validation.php';
require_admin();
include 'connection1.php';

$errors = [];
$success = '';

// Force-return an issued book (move to book_returns)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['force_return'])) {
    $id = intval($_POST['issued_id'] ?? 0);
    if (!$id) { $errors[] = 'Invalid issued id'; }
    else {
        // fetch issued
        $sel = $conn->prepare("SELECT user_name, book_title, book_type, issued_date, due_date FROM issued_books WHERE id = ?");
        $sel->bind_param('i', $id);
        $sel->execute();
        $sel->bind_result($user_name, $book_title, $book_type, $issued_date, $due_date);
        if (!$sel->fetch()) { $errors[] = 'Issued record not found'; $sel->close(); }
        else {
            $sel->close();
            // lookup ids
            $user_id = 0; $book_id = 0;
            $u = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            if ($u) { $u->bind_param('s', $user_name); $u->execute(); $u->bind_result($uid); if ($u->fetch()) $user_id = intval($uid); $u->close(); }
            $b = $conn->prepare("SELECT id FROM books WHERE title = ? LIMIT 1");
            if ($b) { $b->bind_param('s', $book_title); $b->execute(); $b->bind_result($bid); if ($b->fetch()) $book_id = intval($bid); $b->close(); }

            $ins = $conn->prepare("INSERT INTO book_returns (user_id, book_id, user_name, book_title, book_type, issued_date, due_date, return_date) VALUES (?,?,?,?,?,?,?,NOW())");
            $ins->bind_param('iisssss', $user_id, $book_id, $user_name, $book_title, $book_type, $issued_date, $due_date);
            if ($ins->execute()) {
                $ins->close();
                $del = $conn->prepare("DELETE FROM issued_books WHERE id = ?");
                $del->bind_param('i', $id);
                $del->execute();
                $del->close();
                $success = 'Returned and recorded.';
            } else { $errors[] = 'Failed to record return.'; }
        }
    }
}

// Update condition status on a return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_condition'])) {
    $rid = intval($_POST['return_id'] ?? 0);
    $cond = $_POST['condition_status'] ?? 'good';
    if (!in_array($cond, ['good','damaged','lost'])) $errors[] = 'Invalid condition';
    else {
        $stmt = $conn->prepare("UPDATE book_returns SET condition_status = ? WHERE id = ?");
        $stmt->bind_param('si', $cond, $rid);
        if ($stmt->execute()) $success = 'Condition updated.'; else $errors[] = 'Update failed.';
        $stmt->close();
    }
}

// Fetch issued and returns
$issued = $conn->query("SELECT * FROM issued_books ORDER BY id DESC");
$returns = $conn->query("SELECT * FROM book_returns ORDER BY return_date DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Book Return - Admin</title>
    <link rel="stylesheet" href="project.css">
    <style>
        .container{max-width:1100px;margin:24px auto;padding:0 16px}
        table{width:100%;border-collapse:collapse;margin-bottom:18px}
        th,td{padding:8px;border:1px solid #ddd;text-align:left}
        .btn{padding:6px 10px;border-radius:6px;background:#0073e6;color:#fff;border:none;cursor:pointer}
        .muted{color:#666;font-size:0.9em}
        form.inline{display:inline}
    </style>
</head>
<body>
    <div class="container">
        <h1>Book Return - Admin</h1>
        <p class="muted">Welcome <?php echo htmlspecialchars($_SESSION['username']); ?> — manage returns here.</p>
        <?php if (!empty($errors)) { echo '<div class="error-messages"><ul>'; foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; echo '</ul></div>'; } ?>
        <?php if ($success) { echo '<div class="success">'.htmlspecialchars($success).'</div>'; } ?>

        <h2>Issued Books</h2>
        <?php if ($issued && $issued->num_rows) { ?>
            <table>
                <thead><tr><th>#</th><th>User</th><th>Book</th><th>Type</th><th>Issued</th><th>Due</th><th>Action</th></tr></thead>
                <tbody>
                <?php while ($r = $issued->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['book_title']); ?></td>
                        <td><?php echo htmlspecialchars($r['book_type']); ?></td>
                        <td><?php echo htmlspecialchars($r['issued_date']); ?></td>
                        <td><?php echo htmlspecialchars($r['due_date']); ?></td>
                        <td>
                            <form method="post" class="inline">
                                <input type="hidden" name="issued_id" value="<?php echo $r['id']; ?>">
                                <button class="btn" name="force_return" type="submit">Force Return</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } else { echo '<p>No issued books.</p>'; } ?>

        <h2>Return Records</h2>
        <?php if ($returns && $returns->num_rows) { ?>
            <table>
                <thead><tr><th>ID</th><th>User</th><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Condition</th><th>Action</th></tr></thead>
                <tbody>
                <?php while ($rr = $returns->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo $rr['id']; ?></td>
                        <td><?php echo htmlspecialchars($rr['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($rr['book_title']); ?></td>
                        <td><?php echo htmlspecialchars($rr['issued_date']); ?></td>
                        <td><?php echo htmlspecialchars($rr['due_date']); ?></td>
                        <td><?php echo htmlspecialchars($rr['return_date']); ?></td>
                        <td><?php echo htmlspecialchars($rr['condition_status']); ?></td>
                        <td>
                            <form method="post" class="inline">
                                <input type="hidden" name="return_id" value="<?php echo $rr['id']; ?>">
                                <select name="condition_status">
                                    <option value="good" <?php echo ($rr['condition_status']=='good')?'selected':''; ?>>good</option>
                                    <option value="damaged" <?php echo ($rr['condition_status']=='damaged')?'selected':''; ?>>damaged</option>
                                    <option value="lost" <?php echo ($rr['condition_status']=='lost')?'selected':''; ?>>lost</option>
                                </select>
                                <button class="btn" name="update_condition" type="submit">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } else { echo '<p>No returns yet.</p>'; } ?>

    </div>
</body>
</html>
