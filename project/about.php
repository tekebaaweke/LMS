<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

include 'connection1.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About the Library</title>
    <link rel="stylesheet" href="project.css">
</head>
<body>
    <header>
        <h1>Library Management System - About</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="search_books.php">Search Books</a>
            <a href="academic.php">Academic Resources</a>
            <a href="research.html">Research</a>
            <a href="news.php">News & Events</a>
            <a href="about.php">About</a>
            <a href="contact.php">Contact</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>About Our Library</h2>
        <p>The Mekdela Amba University Library is dedicated to providing comprehensive resources and services to support the academic and research needs of our students, faculty, and staff.</p>
        <p>Our mission is to foster a culture of learning and inquiry by offering access to a wide range of books, journals, digital resources, and research materials.</p>
        <p>We strive to create an environment that encourages intellectual growth and supports the university's commitment to excellence in education and research.</p>
        <p>The Library and Documentation Directorate at Mekdela Amba University plays a vital role in supporting the University’s core functions of teaching, learning, research, and community engagement. The Directorate is committed to providing comprehensive and efficient library services that meet the diverse academic and research needs of students, faculty, and researchers.

The University library is housed in two spacious and well-furnished buildings. The Main Library in Tuluawliya accommodates nearly 2500 users, while the second library in Mekanselam Campus facility has a capacity of approximately 2500 users at a time. Each library is equipped with designated Circulation, Reference, Periodicals, and Documentation sections to ensure effective and accessible services.

Currently, the University library holds a growing physical collection of over 42,000 books and documents, including more than 5,000 specialized documents. In addition to its physical resources, the library has built a robust digital collection consisting of:

Over 55,000 electronic books spanning various disciplines aligned with the University’s academic programs.
Approximately 1,200 electronic theses and dissertations, accessible to students and staff.
Furthermore, the digital library is integrated with the National Digital Library of Ethiopia and connected to several international digital library databases, providing the University community with extensive access to global scholarly resources.

To enhance user experience and service efficiency, the library has automated its operations. Through the Online Public Access Catalogue (OPAC) or Koha system, users can remotely search the library’s physical book collection and check the availability and status of resources from anywhere—be it their dormitory, office, or home.

Library circulation services are fully managed using the KOHA Integrated Library Management System, which facilitates book borrowing, return transactions, and real-time tracking of collection usage.

Through these continued advancements, the Library and Documentation Directorate at Mekdela Amba University remains committed to fostering academic excellence and a strong research culture.

LIBRARY OPENING HOURS:

Regular Time (Monday to Sunday)	8:15 A.M. – 6:00 AM. (24 Hours)
Semester Break (Monday to Sunday)	8:15 A.M. – 7:00 P.M.
Holidays	Closed
URL

To Access Digital Books, Electronic Journals, Electronic Thesis and Dissertation, use the following address:

Diglib.mkau.edu.et OR http://172.16.0.25:4000
To access physical books using Online Public Access Catalogue, use the following address:

http://172.16.0.26</p>
    </main>
                <a href="ho.html">Logout</a>

</body>
</html>

<?php
$conn->close();
?>