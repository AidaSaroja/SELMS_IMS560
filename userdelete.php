<?php
include 'config/database.php'; 


$conn = getDBConnection();

// Check if the 'username' parameter is present in the URL
if (isset($_GET['username'])) {
    $username = $_GET['username'];

    // Prepare the DELETE SQL statement
    $sql = "DELETE FROM user WHERE username = ?";

    // Prepare and bind
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $username);  // 's' for string type
        
        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to user details page with a success message
            header("Location: userdetails.php?message=Account deleted successfully&messageType=success");
            exit();
        } else {
            // Redirect with error message if the deletion failed
            header("Location: userdetails.php?message=Error deleting account&messageType=danger");
            exit();
        }
    } else {
        // If there is a problem with preparing the query
        header("Location: userdetails.php?message=Database error&messageType=danger");
        exit();
    }
} else {
    // Redirect to user details page if 'username' is not provided
    header("Location: userdetails.php?message=No username specified&messageType=danger");
    exit();
}
?>