
<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quanlydouong";

$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname
);

if ($conn->connect_error) {
    die("Loi ket noi: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
