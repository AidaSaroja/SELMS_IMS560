<?php
include 'includes/header.php';
include 'config/database.php';

// Function to escape output and prevent XSS (Cross-Site Scripting)
function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

// For category dropdown
$categories = $conn->query("SELECT category_ID, categoryname FROM category ORDER BY categoryname ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form data
    $equipmentname   = trim($_POST['equipmentname']);
    $category_ID     = (int)$_POST['category_ID'];
    $brand           = trim($_POST['brand']);
    $totalquantity   = (int)$_POST['totalquantity'];
    $addquantity     = (int)$_POST['addquantity'];
    $qualitystatus   = trim($_POST['qualitystatus']);
    $location        = trim($_POST['location']);

    // Calculate the new total quantity including additional quantity
    $newTotalQuantity = $totalquantity + $addquantity;

    // Set initial availablequantity as the totalquantity
    $availablequantity = $newTotalQuantity;

    // Basic validation
    if (empty($equipmentname) || empty($brand) || empty($qualitystatus) || empty($location) || $totalquantity <= 0) {
        $error = "Please fill out all fields correctly.";
    } else {
        // Insert into the database
        $sql = "
            INSERT INTO equipment (equipmentname, category_ID, brand, totalquantity, addquantity, qualitystatus, location, availablequantity)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sisssssi", $equipmentname, $category_ID, $brand, $newTotalQuantity, $addquantity, $qualitystatus, $location, $availablequantity);
        if ($stmt->execute()) {
            $success = "Equipment added successfully!";
            // Redirect after success
            header("Location: equipmentlist.php");
            exit();
        } else {
            $error = "Failed to add equipment. Please try again.";
        }
    }
}

function updateAvailableQuantityOnBorrow($equipmentID, $quantityBorrowed) {
    global $conn;
    
    // Fetch the current total and available quantities
    $stmt = $conn->prepare("SELECT totalquantity, availablequantity FROM equipment WHERE equipment_ID = ?");
    $stmt->bind_param("i", $equipmentID);
    $stmt->execute();
    $stmt->bind_result($totalquantity, $availablequantity);
    $stmt->fetch();
    $stmt->close();

    // Update available quantity after borrowing
    $updatedAvailableQuantity = $availablequantity - $quantityBorrowed;

    // Update available quantity in the database
    $updateStmt = $conn->prepare("UPDATE equipment SET availablequantity = ? WHERE equipment_ID = ?");
    $updateStmt->bind_param("ii", $updatedAvailableQuantity, $equipmentID);
    $updateStmt->execute();
    $updateStmt->close();
}

// Function to update available quantity when returning
function updateAvailableQuantityOnReturn($equipmentID, $quantityReturned) {
    global $conn;
    
    // Fetch the current total and available quantities
    $stmt = $conn->prepare("SELECT totalquantity, availablequantity FROM equipment WHERE equipment_ID = ?");
    $stmt->bind_param("i", $equipmentID);
    $stmt->execute();
    $stmt->bind_result($totalquantity, $availablequantity);
    $stmt->fetch();
    $stmt->close();

    // Update available quantity after returning
    $updatedAvailableQuantity = $availablequantity + $quantityReturned;

    // Update available quantity in the database
    $updateStmt = $conn->prepare("UPDATE equipment SET availablequantity = ? WHERE equipment_ID = ?");
    $updateStmt->bind_param("ii", $updatedAvailableQuantity, $equipmentID);
    $updateStmt->execute();
    $updateStmt->close();
}

?>

<style>
    body {
        font-family: 'Roboto', sans-serif;
        background-image: url('bc2.jpeg'); 
        background-size: cover;
        background-position: center;
        color: white;
        margin: 0;
        padding: 0;
    }

    .page-wrap { padding: 22px 0 40px; }
    .page-title {
        font-weight: 800;
        letter-spacing: .3px;
        color: #003366; 
    }
    .subtle { color: rgba(0,0,0,.55); }
    .card-soft { border: 0; border-radius: 16px; }
    .form-control, .form-select { border-radius: 8px; }
    .btn-icon { display:inline-flex; align-items:center; gap:8px; }
    .btn-icon i { font-size: 1.1rem; }
    .alert { margin-top: 20px; }
    .container { background-color: rgba(255, 255, 255, 0.85); padding: 30px; border-radius: 16px; }

    .details-card-header { font-weight: bold; font-size: 1.5rem; }
    .stat-number { font-size: 1.6rem; font-weight: 800; }

    .btn-outline-secondary {
        border-radius: 8px;
    }

    .card {
        border-radius: 16px;
        box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
    }

    .card-header {
        background-color: #003366;
        color: white;
    }

    .card-body {
        padding: 30px;
    }

    .alert-success {
        background-color: #28a745;
        color: white;
    }

    .alert-danger {
        background-color: #dc3545;
        color: white;
    }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Add New Equipment</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please fill in the equipment details below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <!-- Add Equipment Form -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Equipment Details</div>
        </div>
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php elseif (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="equipmentadd.php">
                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="equipmentname">Equipment Name</label>
                        <input type="text" name="equipmentname" id="equipmentname" class="form-control" required value="<?php echo h($equipmentname ?? ''); ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="category_ID">Category</label>
                        <select name="category_ID" id="category_ID" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                                <option value="<?php echo (int)$category['category_ID']; ?>"
                                    <?php echo (isset($category_ID) && $category_ID == $category['category_ID']) ? 'selected' : ''; ?>>
                                    <?php echo h($category['categoryname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="brand">Brand</label>
                        <input type="text" name="brand" id="brand" class="form-control" required value="<?php echo h($brand ?? ''); ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="totalquantity">Total Quantity</label>
                        <input type="number" name="totalquantity" id="totalquantity" class="form-control" required min="1" value="<?php echo h($totalquantity ?? ''); ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="addquantity">Additional Quantity</label>
                        <input type="number" name="addquantity" id="addquantity" class="form-control" min="0" value="<?php echo h($addquantity ?? ''); ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="qualitystatus">Quality Status</label>
                        <select name="qualitystatus" id="qualitystatus" class="form-select" required>
                            <option value="Excellent" <?php echo (isset($qualitystatus) && $qualitystatus === 'Excellent') ? 'selected' : ''; ?>>Excellent</option>
                            <option value="Good" <?php echo (isset($qualitystatus) && $qualitystatus === 'Good') ? 'selected' : ''; ?>>Good</option>
                            <option value="Fair" <?php echo (isset($qualitystatus) && $qualitystatus === 'Fair') ? 'selected' : ''; ?>>Fair</option>
                            <option value="Damaged" <?php echo (isset($qualitystatus) && $qualitystatus === 'Damaged') ? 'selected' : ''; ?>>Damaged</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="location">Location</label>
                        <input type="text" name="location" id="location" class="form-control" required value="<?php echo h($location ?? ''); ?>">
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Add Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>