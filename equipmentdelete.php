<?php
include 'config/database.php'; 

$conn = getDBConnection(); 


if (isset($_GET['id'])) {
    $equipment_ID = $_GET['id'];

    // Prepare the DELETE SQL statement
    $sql = "DELETE FROM equipment WHERE equipment_ID = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $equipment_ID);  
        
        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to the equipment list page with a success message
            header("Location: equipmentlist.php?message=Equipment deleted successfully&messageType=success");
            exit();
        } else {
            // Redirect with error message if the deletion failed
            header("Location: equipmentlist.php?message=Error deleting equipment&messageType=danger");
            exit();
        }
    } else {
        // If there is a problem with preparing the query
        header("Location: equipmentlist.php?message=Database error&messageType=danger");
        exit();
    }
} else {
    // Redirect to equipment list page if 'id' is not provided
    header("Location: equipmentlist.php?message=No equipment ID specified&messageType=danger");
    exit();
}
?>