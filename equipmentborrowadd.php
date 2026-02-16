<?php
include 'includes/header.php';
include 'config/database.php';

// Function to escape output and prevent XSS (Cross-Site Scripting)
function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role']; 
$username = $_SESSION['username']; 
$conn = getDBConnection(); 

// Handle form submission for adding a new borrow record
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and fetch POST data
    $equipment_ID = (int)$_POST['equipment_ID'];  

 
    if (!isset($_SESSION['user_ID'])) {
        header("Location: login.php");
        exit();
    }
    $user_ID = (int)$_SESSION['user_ID'];

    $borrowdate = $_POST['borrowdate']; 
    
    // Validate the borrow date
    if (!empty($borrowdate) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $borrowdate)) {
        $borrowdate = date('Y-m-d', strtotime($borrowdate)); 
    } else {
        
        $borrowdate = '0000-00-00';
    }

    $quantityborrow = (int)$_POST['quantityborrow']; 
    $statusborrow = 'pending'; 
    $approvedby = 'waiting';   

    // Insert the new borrow record into the database
    $insert_sql = "
        INSERT INTO equipmentborrow (user_ID, equipment_ID, borrowdate, quantityborrow, statusborrow, approvedby) 
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmt_insert = $conn->prepare($insert_sql);

 
    $stmt_insert->bind_param(
        "iisiss",
        $user_ID,
        $equipment_ID,
        $borrowdate,
        $quantityborrow,
        $statusborrow,
        $approvedby
    );

    if ($stmt_insert->execute()) {
        $success = "Borrow record added successfully!";
        header("Location: equipmentborrowlist.php");
        exit();
    } else {
        $error = "Failed to add borrow record. Please try again.";
    }
}


$equipment_sql = "SELECT equipment_ID, equipmentname FROM equipment";
$equipment_result = $conn->query($equipment_sql);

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
            <div class="page-title h3 mb-1">Add Borrow Equipment Details</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please fill in the borrowing details below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentborrowlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <!-- Borrow Form for Students -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Borrow Equipment Details</div>
        </div>
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php elseif (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="equipmentborrowadd.php">
                <!-- User ID (from session) -->
                <div class="mb-3">
                    <label for="user_ID" class="form-label">User ID (Username)</label>


                    <input type="text" id="user_ID" class="form-control" value="<?php echo h($username); ?>" readonly>
                </div>

                <!-- Equipment Name (from equipment table) -->
                <div class="mb-3">
                    <label for="equipment_ID" class="form-label">Equipment Name</label>
                    <select name="equipment_ID" id="equipment_ID" class="form-control" required>
                        <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                            <option value="<?php echo $equipment['equipment_ID']; ?>">
                                <?php echo h($equipment['equipmentname']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Borrow Date -->
                <div class="mb-3">
                    <label for="borrowdate" class="form-label">Borrow Date</label>
                    <input type="date" name="borrowdate" id="borrowdate" class="form-control" required>
                </div>

                <!-- Quantity Borrowed -->
                <div class="mb-3">
                    <label for="quantityborrow" class="form-label">Quantity Borrowed</label>
                    <input type="number" name="quantityborrow" id="quantityborrow" class="form-control" required>
                </div>

                <!-- Hidden fields for student -->
                <input type="hidden" name="statusborrow" value="pending">
                <input type="hidden" name="approvedby" value="waiting">

                <!-- Submit Button -->
                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Add Borrow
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
