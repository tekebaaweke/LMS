<?php
// Simple server-backed book issue/return demo
header('X-Content-Type-Options: nosniff');
// use shared connection file
include_once 'connection1.php';
if (!isset($conn) || $conn->connect_error) {
    if (php_sapi_name() !== 'cli') {
        http_response_code(500);
        echo json_encode(['error' => 'DB connection failed']);
    }
    exit;
}

// Ensure table exists
$create = "CREATE TABLE IF NOT EXISTS issued_books (
    id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(150) NOT NULL,
    book_title VARCHAR(255) NOT NULL,
    book_type VARCHAR(100) DEFAULT NULL,
    issued_date DATE,
    due_date DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($create);

// Create returns table for storing return records
$createReturns = "CREATE TABLE IF NOT EXISTS book_returns (
    id INT(10) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(10) UNSIGNED DEFAULT 0,
    book_id INT(10) UNSIGNED DEFAULT 0,
    user_name VARCHAR(150) NOT NULL,
    book_title VARCHAR(255) NOT NULL,
    book_type VARCHAR(100) DEFAULT NULL,
    issued_date DATE,
    due_date DATE,
    return_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    condition_status ENUM('good','damaged','lost') DEFAULT 'good'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($createReturns);

$action = $_REQUEST['action'] ?? '';

// API responses
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $res = $conn->query("SELECT * FROM issued_books ORDER BY id DESC");
    $out = [];
    while ($row = $res->fetch_assoc()) {
        $out[] = $row;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'issue') {
    $user = trim($_POST['user'] ?? '');
    $book = trim($_POST['book'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $issued = $_POST['issuedDate'] ?? date('Y-m-d');
    $due = $_POST['dueDate'] ?? date('Y-m-d', strtotime('+14 days'));
    if (!$user || !$book) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }
    $stmt = $conn->prepare("INSERT INTO issued_books (user_name, book_title, book_type, issued_date, due_date) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sssss', $user, $book, $type, $issued, $due);
    $ok = $stmt->execute();
    if (!$ok) { http_response_code(500); echo json_encode(['error' => 'Insert failed']); }
    else { echo json_encode(['success' => true, 'id' => $stmt->insert_id]); }
    $stmt->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'return') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }
    // fetch the issued record
    $sel = $conn->prepare("SELECT user_name, book_title, book_type, issued_date, due_date FROM issued_books WHERE id = ?");
    $sel->bind_param('i', $id);
    $sel->execute();
    $sel->bind_result($user_name, $book_title, $book_type, $issued_date, $due_date);
    if (!$sel->fetch()) {
        $sel->close();
        http_response_code(404);
        echo json_encode(['error' => 'Issued item not found']);
        exit;
    }
    $sel->close();

    // look up user_id and book_id if possible
    $user_id = 0; $book_id = 0;
    $u = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($u) { $u->bind_param('s', $user_name); $u->execute(); $u->bind_result($uid); if ($u->fetch()) $user_id = intval($uid); $u->close(); }
    $b = $conn->prepare("SELECT id FROM books WHERE title = ? LIMIT 1");
    if ($b) { $b->bind_param('s', $book_title); $b->execute(); $b->bind_result($bid); if ($b->fetch()) $book_id = intval($bid); $b->close(); }

    // insert into returns table (store ids and names)
    $ins = $conn->prepare("INSERT INTO book_returns (user_id, book_id, user_name, book_title, book_type, issued_date, due_date, return_date) VALUES (?,?,?,?,?,?,?,NOW())");
    if ($ins) {
        $ins->bind_param('iisssss', $user_id, $book_id, $user_name, $book_title, $book_type, $issued_date, $due_date);
        $ins_ok = $ins->execute();
        $ins_id = $ins->insert_id;
        $ins->close();
    } else {
        $ins_ok = false;
    }

    // delete issued record
    $del = $conn->prepare("DELETE FROM issued_books WHERE id = ?");
    $del->bind_param('i', $id);
    $del_ok = $del->execute();
    $del->close();

    if (!$del_ok) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to remove issued record']);
        exit;
    }

    if (!$ins_ok) {
        // return inserted? record failed but issued removed; inform client
        echo json_encode(['success' => true, 'note' => 'Returned but return-record insert failed']);
        exit;
    }

    echo json_encode(['success' => true, 'return_id' => $ins_id]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'clear') {
    $conn->query("TRUNCATE TABLE issued_books");
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'demo') {
    $conn->query("TRUNCATE TABLE issued_books");
    $stmt = $conn->prepare("INSERT INTO issued_books (user_name, book_title, book_type, issued_date, due_date) VALUES (?,?,?,?,?)");
    $d1 = '2026-01-01'; $d1due = '2026-01-15';
    $d2 = '2026-01-05'; $d2due = '2026-01-19';
    $stmt->bind_param('sssss', $a, $b, $c, $d, $e);
    $a='Alice'; $b='Introduction to Algorithms'; $c='Programming'; $d=$d1; $e=$d1due; $stmt->execute();
    $a='Bob'; $b='Database Systems'; $c='Computer Science'; $d=$d2; $e=$d2due; $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true]);
    exit;
}

// Serve the HTML UI below (non-API)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Book Return - MAU Demo (Server)</title>
    <link rel="stylesheet" href="project.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .container { max-width:1000px; margin:24px auto; padding:0 16px; }
        .book-form { background:rgb(255,255,255); padding:14px; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
        .form-group{ margin-bottom:10px; }
        .form-group input[type=text]{ width:100%; padding:8px; border-radius:4px; border:1px solid rgb(204,204,204); }
        .form-actions{ display:flex; gap:8px; flex-wrap:wrap; }
        .books-table{ width:100%; border-collapse:collapse; margin-top:12px; }
        .books-table th,.books-table td{ padding:8px; border:1px solid rgb(238,238,238); text-align:left; }
        .no-data{ text-align:center; color:rgb(120,120,120); }
        .btn{ padding:8px 10px; border-radius:6px; cursor:pointer; border:none; background:rgb(0,123,255); color:rgb(255,255,255); }
        .btn.secondary{ background:rgb(108,117,125); }
        #user-panel{ display:none; position:fixed; right:20px; top:90px; width:340px; background:rgb(255,255,255); border:1px solid rgb(230,230,230); box-shadow:0 8px 24px rgba(0,0,0,0.12); padding:12px; border-radius:8px; z-index:1200; }
        .small{ font-size:0.9em; color:rgb(90,90,90); }
    </style>
</head>
<body>
    <main class="container">
        <h2><i class="fas fa-book"></i> Issue / Return (Server-backed Demo)</h2>
        <p class="small">This version stores issued records on the server in MySQL.</p>

        <form id="mylibraryform" class="book-form" autocomplete="off">
            <div class="form-group"><label for="userName">User Name *</label><input id="userName" name="user" type="text" required></div>
            <div class="form-group"><label for="bookName">Book Title *</label><input id="bookName" name="book" type="text" required></div>
            <div class="form-group"><label for="bookType">Book Type</label><input id="bookType" name="type" type="text"></div>
            <div class="form-actions">
                <button type="submit" class="btn"><i class="fas fa-plus-circle"></i> Issue Book</button>
                <button type="button" id="clear-form" class="btn secondary">Clear</button>
                <button type="button" id="demo-data" class="btn secondary">Load Demo</button>
                <button type="button" id="clear-all" class="btn secondary">Clear All</button>
                <button type="button" id="export-data" class="btn secondary">Export</button>
                <button type="button" id="print-table" class="btn secondary">Print</button>
            </div>
        </form>

        <div style="display:flex;gap:12px;margin-top:12px;"><div style="background:rgb(250,250,250);padding:10px;border-radius:6px;min-width:110px;text-align:center;"><strong>Total</strong><div id="total-books">0</div></div><div style="background:rgb(250,250,250);padding:10px;border-radius:6px;min-width:110px;text-align:center;"><strong>Active Users</strong><div id="active-users">0</div></div><div style="background:rgb(250,250,250);padding:10px;border-radius:6px;min-width:110px;text-align:center;"><strong>Overdue</strong><div id="overdue-books">0</div></div></div>

        <div id="user-panel"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;"><strong id="user-panel-title">User Books</strong><button id="user-panel-close" class="btn secondary" style="padding:4px 8px;">Close</button></div><div id="user-books-list" style="max-height:360px;overflow:auto;"></div></div>

        <div class="table-container">
            <table class="books-table"><thead><tr><th>#</th><th>Date</th><th>User</th><th>Book</th><th>Type</th><th>Due</th><th>Action</th></tr></thead>
            <tbody id="table-body"><tr><td colspan="7" class="no-data">No books currently issued</td></tr></tbody></table>
        </div>
    </main>

    <script>
    (function(){
        const api = 'book-return.php';
        const $ = id => document.getElementById(id);

        function formatDateISO(d){ const dt = new Date(d); return dt.toISOString().slice(0,10); }
        function formatDisplay(d){ const dt = new Date(d); return dt.toLocaleDateString(); }

        async function list(){ const res = await fetch(api+'?action=list'); if(!res.ok) return []; return res.json(); }
        async function issue(form){ const data = new FormData(form); const res = await fetch(api+'?action=issue',{ method:'POST', body:data }); return res.json(); }
        async function doReturn(id){ const fd = new FormData(); fd.append('id', id); const res = await fetch(api+'?action=return',{ method:'POST', body:fd }); return res.json(); }
        async function callClear(){ const res = await fetch(api+'?action=clear',{ method:'POST' }); return res.json(); }
        async function callDemo(){ const res = await fetch(api+'?action=demo',{ method:'POST' }); return res.json(); }

        async function render(){ const data = await list(); const tbody = $('table-body'); tbody.innerHTML=''; if(!data.length) tbody.innerHTML='<tr><td colspan="7" class="no-data">No books currently issued</td></tr>'; else { data.forEach((item,idx)=>{ const tr=document.createElement('tr'); tr.innerHTML=`<td>${idx+1}</td><td>${formatDisplay(item.issued_date||item.issued_date)}</td><td><button class="user-link" data-user="${encodeURIComponent(item.user_name)}" style="background:none;border:none;color:inherit;cursor:pointer;text-decoration:underline">${item.user_name}</button></td><td>${item.book_title}</td><td>${item.book_type||''}</td><td>${formatDisplay(item.due_date||item.due_date)}</td><td><button data-id="${item.id}" class="btn secondary return-btn">Return</button></td>`; tbody.appendChild(tr); }); }
            $('total-books').textContent = (await list()).length;
            const users = new Set((await list()).map(i=>i.user_name)); $('active-users').textContent = users.size;
            const today = new Date(); const overdue = (await list()).filter(i=> new Date(i.due_date) < today).length; $('overdue-books').textContent = overdue;
        }

        $('mylibraryform').addEventListener('submit', async function(e){ e.preventDefault(); const user=$('userName').value.trim(); const book=$('bookName').value.trim(); const type=$('bookType').value.trim(); if(!user||!book){ alert('User and Book are required'); return; } const issued=new Date(); const due=new Date(issued); due.setDate(due.getDate()+14); const form=this; const fd=new FormData(); fd.append('user', user); fd.append('book', book); fd.append('type', type); fd.append('issuedDate', formatDateISO(issued)); fd.append('dueDate', formatDateISO(due)); await fetch(api+'?action=issue',{ method:'POST', body:fd }); form.reset(); render(); });

        $('clear-form').addEventListener('click', ()=> $('mylibraryform').reset());
        $('clear-all').addEventListener('click', async ()=>{ if(confirm('Clear all records on server?')){ await callClear(); render(); }});
        $('demo-data').addEventListener('click', async ()=>{ await callDemo(); render(); });
        $('export-data').addEventListener('click', async ()=>{ const data = await list(); const blob = new Blob([JSON.stringify(data,null,2)],{type:'application/json'}); const url = URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url; a.download='issued-books.json'; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url); });
        $('print-table').addEventListener('click', ()=> window.print());

        document.addEventListener('click', async function(e){ if(e.target.matches('.return-btn')){ const id=e.target.dataset.id; if(!confirm('Mark this book as returned?')) return; await doReturn(id); render(); } if(e.target.matches('.user-link')){ const user = decodeURIComponent(e.target.dataset.user||''); if(user) showUserPanel(user); } });

        $('user-panel-close').addEventListener('click', ()=> $('user-panel').style.display='none');
        async function showUserPanel(user){ const panel=$('user-panel'), list=$('user-books-list'); const data=await list(); const userBooks=data.filter(d=>d.user_name===user); $('user-panel-title').textContent = user + "'s Books"; list.innerHTML=''; if(!userBooks.length) list.innerHTML='<div class="no-data">No books for this user</div>'; else userBooks.forEach(b=>{ const div=document.createElement('div'); div.innerHTML=`<div><strong>${b.book_title}</strong></div><div class="small">Issued: ${formatDisplay(b.issued_date)} • Due: ${formatDisplay(b.due_date)}</div><div style="margin-top:6px;"><button data-id="${b.id}" class="btn secondary panel-return">Return</button></div>`; list.appendChild(div); }); list.querySelectorAll('.panel-return').forEach(btn=> btn.addEventListener('click', async function(){ const id=this.dataset.id; if(!confirm('Return this book for '+user+'?')) return; await doReturn(id); render(); showUserPanel(user); })); panel.style.display='block'; }

        // initial
        render();
    })();
    </script>

  <center>  <a href="academic.php">back to home</a></center>

</body>
</html>