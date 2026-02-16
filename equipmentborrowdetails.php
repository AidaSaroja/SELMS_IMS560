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
$borrow_id = $_GET['id']; 
$username = $_SESSION['username']; 
$conn = getDBConnection(); 


$sql = "
    SELECT 
        eb.borrow_id,
        eb.user_ID,
        eb.equipment_ID,
        eb.borrowdate,
        eb.quantityborrow,
        eb.statusborrow,
        eb.approvedby,
        e.equipmentname,
        u.username
    FROM equipmentborrow eb
    LEFT JOIN equipment e ON eb.equipment_ID = e.equipment_ID
    LEFT JOIN user u ON eb.user_ID = u.user_ID  -- Correct table name here
    WHERE eb.borrow_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $borrow_id);
$stmt->execute();
$result = $stmt->get_result();


if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
} else {
    die("Record not found.");
}

// Handle form submission for updating the borrow record
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and fetch POST data
    $equipment_ID = $_POST['equipment_ID'];  
    $user_ID = $_POST['user_ID'];            


    $borrowdate = $_POST['borrowdate'];  


    $borrowdate = date('Y-m-d', strtotime($borrowdate)); 

    $quantityborrow = $_POST['quantityborrow']; 
    $statusborrow = $_POST['statusborrow'] ?? 'pending'; 
    $approvedby = $_POST['approvedby'] ?? 'waiting';     

    // Update the record in the database
    $update_sql = "
        UPDATE equipmentborrow 
        SET equipment_ID = ?, user_ID = ?, borrowdate = ?, quantityborrow = ?, statusborrow = ?, approvedby = ?
        WHERE borrow_id = ?
    ";

    // Correct bind_param with the correct number of parameters and types
    $stmt_update = $conn->prepare($update_sql);
    $stmt_update->bind_param("ssisssi", $equipment_ID, $user_ID, $borrowdate, $quantityborrow, $statusborrow, $approvedby, $borrow_id);

    if ($stmt_update->execute()) {
        $success = "Borrow record updated successfully!";
        header("Location: equipmentborrowlist.php");
        exit();
    } else {
        $error = "Failed to update borrow record. Please try again.";
    }
}

// Fetch all equipment options for dropdown
$equipment_sql = "SELECT equipment_ID, equipmentname FROM equipment";
$equipment_result = $conn->query($equipment_sql);

// Fetch all users for dropdown
$user_sql = "SELECT user_ID, username FROM user";  // Correct table name here
$user_result = $conn->query($user_sql);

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
            <div class="page-title h3 mb-1">Update Borrow Equipment Details</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please fill in the details below to update the borrow record.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentborrowlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <!-- Update Form for Borrow Record -->
    <?php if ($role == 'student' || $role == 'staff'): ?>
        <div class="card card-soft shadow-sm mb-4">
            <div class="card-header text-center">
                <div class="details-card-header">Update Borrow Record #<?php echo h($row['borrow_id']); ?></div>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php elseif (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" action="equipmentborrowupdate.php?id=<?php echo (int)$row['borrow_id']; ?>">
                    <!-- User ID (dropdown for selecting username) -->
                    <div class="mb-3">
                        <label for="user_ID" class="form-label">User</label>
                        <select name="user_ID" id="user_ID" class="form-control" required>
                            <?php while ($user = $user_result->fetch_assoc()): ?>
                                <option value="<?php echo $user['user_ID']; ?>" <?php echo ($user['user_ID'] == $row['user_ID']) ? 'selected' : ''; ?>>
                                    <?php echo h($user['username']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Equipment Name -->
                    <div class="mb-3">
                        <label for="equipment_ID" class="form-label">Equipment</label>
                        <select name="equipment_ID" id="equipment_ID" class="form-control" required>
                            <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                                <option value="<?php echo $equipment['equipment_ID']; ?>" <?php echo ($equipment['equipment_ID'] == $row['equipment_ID']) ? 'selected' : ''; ?>>
                                    <?php echo h($equipment['equipmentname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Borrow Date -->
                    <div class="mb-3">
                        <label for="borrowdate" class="form-label">Borrow Date</label>
                        <!-- Staff should not be able to edit this field -->
                        <input type="date" name="borrowdate" id="borrowdate" class="form-control" value="<?php echo h($row['borrowdate']); ?>" <?php echo ($role == 'staff') ? 'readonly' : ''; ?> required>
                    </div>

                    <!-- Quantity Borrowed -->
                    <div class="mb-3">
                        <label for="quantityborrow" class="form-label">Quantity Borrowed</label>
                        <input type="number" name="quantityborrow" id="quantityborrow" class="form-control" value="<?php echo h($row['quantityborrow']); ?>" required>
                    </div>

                    <!-- Status and Approved By (for staff or student) -->
                    <?php if ($role == 'staff'): ?>
                        <div class="mb-3">
                            <label for="statusborrow" class="form-label">Status</label>
                            <select name="statusborrow" id="statusborrow" class="form-control" required>
                                <option value="pending" <?php echo $row['statusborrow'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $row['statusborrow'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $row['statusborrow'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="approvedby" class="form-label">Approved By</label>
                            <input type="text" name="approvedby" id="approvedby" class="form-control" value="<?php echo h($row['approvedby']); ?>" required>
                        </div>
                    <?php else: ?>
                        <!-- Hidden fields for student -->
                        <input type="hidden" name="statusborrow" value="pending">
                        <input type="hidden" name="approvedby" value="waiting">
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>