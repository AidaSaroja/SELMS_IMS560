<?php
include 'config/database.php'; 


$conn = getDBConnection(); 

// Check if the 'id' parameter is present in the URL
if (isset($_GET['id'])) {
    $category_ID = $_GET['id'];

    // Prepare the DELETE SQL statement
    $sql = "DELETE FROM category WHERE category_ID = ?";

    // Prepare and bind
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $category_ID);  
        
        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to the category list page with a success message
            header("Location: categorylist.php?message=Category deleted successfully&messageType=success");
            exit();
        } else {
            // Redirect with error message if the deletion failed
            header("Location: categorylist.php?message=Error deleting category&messageType=danger");
            exit();
        }
    } else {
        // If there is a problem with preparing the query
        header("Location: categorylist.php?message=Database error&messageType=danger");
        exit();
    }
} else {
    // Redirect to category list page if 'id' is not provided
    header("Location: categorylist.php?message=No category ID specified&messageType=danger");
    exit();
}
?>