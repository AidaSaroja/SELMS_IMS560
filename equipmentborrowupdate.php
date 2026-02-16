<?php
include 'includes/header.php';
include 'config/database.php';


function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

$role     = $_SESSION['role'];       
$username = $_SESSION['username'];


$borrow_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($borrow_id <= 0) {
    die("Invalid borrow record.");
}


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
    LEFT JOIN user u ON eb.user_ID = u.user_ID  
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

    // --- Decide update behavior based on role ---
    if ($role === 'staff') {
        $equipment_ID    = (int)$row['equipment_ID'];
        $user_ID         = (int)$row['user_ID'];
        $borrowdate      = $row['borrowdate'];
        $quantityborrow  = (int)$row['quantityborrow'];

        $statusborrow = isset($_POST['statusborrow']) ? $_POST['statusborrow'] : $row['statusborrow'];
        $approvedby   = isset($_POST['approvedby']) ? trim($_POST['approvedby']) : $row['approvedby'];

        // Optional: basic whitelist for status
        $allowedStatus = ['pending', 'approved', 'rejected'];
        if (!in_array($statusborrow, $allowedStatus, true)) {
            $statusborrow = 'pending';
        }

        if ($approvedby === '') {
            $approvedby = $username; // default to staff username if empty
        }

    } else {
        if (!isset($_SESSION['user_ID'])) {
            header("Location: login.php");
            exit();
        }

        $user_ID = (int)$_SESSION['user_ID'];


        if ($user_ID !== (int)$row['user_ID']) {
            die("Unauthorized.");
        }

        $equipment_ID   = isset($_POST['equipment_ID']) ? (int)$_POST['equipment_ID'] : (int)$row['equipment_ID'];
        $borrowdate     = isset($_POST['borrowdate']) ? $_POST['borrowdate'] : $row['borrowdate'];
        $quantityborrow = isset($_POST['quantityborrow']) ? (int)$_POST['quantityborrow'] : (int)$row['quantityborrow'];

        if (!empty($borrowdate) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $borrowdate)) {
            $borrowdate = date('Y-m-d', strtotime($borrowdate));
        } else {
            $borrowdate = '0000-00-00';
        }

        // Student always pending/waiting after edit
        $statusborrow = 'pending';
        $approvedby   = 'waiting';
    }

    // Update the record in the database
    $update_sql = "
        UPDATE equipmentborrow 
        SET equipment_ID = ?, user_ID = ?, borrowdate = ?, quantityborrow = ?, statusborrow = ?, approvedby = ? 
        WHERE borrow_id = ?
    ";

    $stmt_update = $conn->prepare($update_sql);


    $stmt_update->bind_param(
        "iisissi",
        $equipment_ID,
        $user_ID,
        $borrowdate,
        $quantityborrow,
        $statusborrow,
        $approvedby,
        $borrow_id
    );

    if ($stmt_update->execute()) {
        header("Location: equipmentborrowlist.php");
        exit();
    } else {
        $error = "Failed to update borrow record. Please try again.";
    }
}

// Fetch all equipment options for dropdown (for student form)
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

    .card {
        border-radius: 16px;
        box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
    }

    .card-header {
        background-color: #003366;
        color: white;
    }

    .card-body { padding: 30px; }

    .alert-success { background-color: #28a745; color: white; }
    .alert-danger  { background-color: #dc3545; color: white; }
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

    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Update Borrow Record #<?php echo h($row['borrow_id']); ?></div>
        </div>

        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo h($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="equipmentborrowupdate.php?id=<?php echo (int)$row['borrow_id']; ?>">

                <div class="mb-3">
                    <label class="form-label">User (Username)</label>
                    <input type="text" class="form-control" value="<?php echo h($row['username']); ?>" readonly>
                </div>

                <!-- Equipment -->
                <div class="mb-3">
                    <label for="equipment_ID" class="form-label">Equipment</label>

                    <?php if ($role === 'student'): ?>
                        <select name="equipment_ID" id="equipment_ID" class="form-control" required>
                            <?php while ($equipment = $equipment_result->fetch_assoc()): ?>
                                <option value="<?php echo (int)$equipment['equipment_ID']; ?>"
                                    <?php echo ((int)$equipment['equipment_ID'] === (int)$row['equipment_ID']) ? 'selected' : ''; ?>>
                                    <?php echo h($equipment['equipmentname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control" value="<?php echo h($row['equipmentname']); ?>" readonly>
                    <?php endif; ?>
                </div>

                <!-- Borrow Date -->
                <div class="mb-3">
                    <label for="borrowdate" class="form-label">Borrow Date</label>
                    <input type="date" name="borrowdate" id="borrowdate" class="form-control"
                           value="<?php echo h($row['borrowdate']); ?>"
                           <?php echo ($role === 'staff') ? 'readonly' : ''; ?>
                           required>
                </div>

                <!-- Quantity Borrowed -->
                <div class="mb-3">
                    <label for="quantityborrow" class="form-label">Quantity Borrowed</label>
                    <input type="number" name="quantityborrow" id="quantityborrow" class="form-control"
                           value="<?php echo h($row['quantityborrow']); ?>"
                           <?php echo ($role === 'staff') ? 'readonly' : ''; ?>
                           required>
                </div>

                <!-- Staff approval section -->
                <?php if ($role === 'staff'): ?>
                    <div class="mb-3">
                        <label for="statusborrow" class="form-label">Status</label>
                        <select name="statusborrow" id="statusborrow" class="form-control" required>
                            <option value="pending"  <?php echo ($row['statusborrow'] === 'pending')  ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo ($row['statusborrow'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo ($row['statusborrow'] === 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="approvedby" class="form-label">Approved By</label>
                        <input type="text" name="approvedby" id="approvedby" class="form-control"
                               value="<?php echo h($row['approvedby']); ?>" required>
                    </div>
                <?php endif; ?>

                <!-- Submit Button -->
                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Update Borrow Record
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
