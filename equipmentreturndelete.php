<?php
session_start();
include 'config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'] ?? 'student';


if ($role !== 'student') {
    header("Location: equipmentreturnlist.php?message=Unauthorized action&messageType=danger");
    exit();
}


if (!isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit();
}

$user_ID = (int)$_SESSION['user_ID'];

$conn = getDBConnection();


$return_ID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($return_ID <= 0) {
    header("Location: equipmentreturnlist.php?message=No return record ID specified&messageType=danger");
    exit();
}


$sql = "DELETE FROM equipmentreturn WHERE return_ID = ? AND user_ID = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    header("Location: equipmentreturnlist.php?message=Database error&messageType=danger");
    exit();
}

$stmt->bind_param("ii", $return_ID, $user_ID);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header("Location: equipmentreturnlist.php?message=Return record deleted successfully&messageType=success");
        exit();
    } else {
        // record not found OR not owned by this student
        header("Location: equipmentreturnlist.php?message=Cannot delete this record&messageType=danger");
        exit();
    }
} else {
    header("Location: equipmentreturnlist.php?message=Error deleting return record&messageType=danger");
    exit();
}
?>
