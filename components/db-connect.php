<?php
// Database connection – include it on every page that needs the database:
// require_once __DIR__ . '/db-connect.php';                  (from components/)
// require_once __DIR__ . '/components/db-connect.php';       (from the main folder)
// require_once __DIR__ . '/../components/db-connect.php';    (from admin/)

$hostname = "localhost";
$username = "root";
$password = "";              // XAMPP and WAMP: empty by default
$database = "leaf_and_pot";

try {
    $connect = mysqli_connect($hostname, $username, $password, $database);
    mysqli_set_charset($connect, "utf8mb4"); // special characters like € and ä
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
