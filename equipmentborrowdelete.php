<?php
include 'config/database.php'; 


$conn = getDBConnection(); 


session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username']; 


$user_sql = "SELECT user_ID FROM user WHERE username = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("s", $username);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows > 0) {
    $user_row = $user_result->fetch_assoc();
    $user_ID = $user_row['user_ID']; 
} else {
    
    header("Location: equipmentborrowlist.php?message=User not found&messageType=danger");
    exit();
}

// Check if the 'id' parameter (borrow_id) is present in the URL
if (isset($_GET['id'])) {
    $borrow_id = $_GET['id'];

    // Prepare the DELETE SQL statement
    // Ensure that the logged-in user can only delete their own borrow record
    $sql = "DELETE FROM equipmentborrow WHERE borrow_id = ? AND user_ID = ?";

    // Prepare and bind
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $borrow_id, $user_ID);  // 'i' for integer (borrow_id and user_ID)

        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to the borrow list page with a success message
            header("Location: equipmentborrowlist.php?message=Borrow record deleted successfully&messageType=success");
            exit();
        } else {
            // Redirect with error message if the deletion failed
            header("Location: equipmentborrowlist.php?message=Error deleting borrow record&messageType=danger");
            exit();
        }
    } else {
        // If there is a problem with preparing the query
        header("Location: equipmentborrowlist.php?message=Database error&messageType=danger");
        exit();
    }
} else {
    // Redirect to borrow list page if 'id' is not provided
    header("Location: equipmentborrowlist.php?message=No borrow record ID specified&messageType=danger");
    exit();
}
?>