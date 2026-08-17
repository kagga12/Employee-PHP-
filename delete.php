
<?php

include "db.php";


/* =========================
   Check Employee ID
========================= */

if (
    !isset($_GET["id"]) ||
    !is_numeric($_GET["id"])
) {

    header("Location: index.php");
    exit;

}


$id = (int) $_GET["id"];


/* =========================
   Delete Employee
========================= */

$stmt = $conn->prepare(
    "DELETE FROM employees
     WHERE id = ?"
);


if (!$stmt) {

    die("Database error.");

}


$stmt->bind_param(
    "i",
    $id
);


if ($stmt->execute()) {

    /* Employee deleted successfully */

    $stmt->close();
    $conn->close();

    header("Location: index.php?deleted=1");
    exit;

}


/* =========================
   Delete Failed
========================= */

$error = $stmt->error;

$stmt->close();
$conn->close();


die(
    "Unable to delete employee. Please try again."
);

?>

