
<?php

/* =========================
   Database Configuration
========================= */

$host = "localhost";
$username = "root";
$password = "";
$database = "hrms_profile";


/* =========================
   Create Database Connection
========================= */

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);


/* =========================
   Check Connection
========================= */

if ($conn->connect_error) {

    die(
        "Database connection failed. Please check your database settings."
    );

}


/* =========================
   Character Encoding
========================= */

$conn->set_charset("utf8mb4");

?>

