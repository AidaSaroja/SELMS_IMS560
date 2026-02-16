<?php
include 'includes/header.php';
include 'config/database.php';

// Escape output
function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

$role     = $_SESSION['role'];       // 'student' or 'staff'
$username = $_SESSION['username'];

// ✅ return_ID must be int + validated
$return_ID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($return_ID <= 0) {
    die("Invalid return record.");
}

// Fetch return record
$sql = "
    SELECT 
        er.return_ID,
        er.user_ID,
        er.equipment_ID,
        er.returndate,
        er.quantityreturn,
        er.equipmentstatus,
        er.approvedby,
        e.equipmentname,
        u.username
    FROM equipmentreturn er
    LEFT JOIN equipment e ON er.equipment_ID = e.equipment_ID
    LEFT JOIN user u ON er.user_ID = u.user_ID
    WHERE er.return_ID = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $return_ID);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
} else {
    die("Record not found.");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($role === 'staff') {
        $equipment_ID    = (int)$row['equipment_ID'];
        $user_ID         = (int)$row['user_ID'];
        $returndate_db   = $row['returndate'];
        $quantityreturn  = (int)$row['quantityreturn'];

        $equipmentstatus = $row['equipmentstatus'];

        $approvedby = isset($_POST['approvedby']) ? trim($_POST['approvedby']) : $row['approvedby'];
        if ($approvedby === '') {
            $approvedby = $username;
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

        $equipment_ID    = isset($_POST['equipment_ID']) ? (int)$_POST['equipment_ID'] : (int)$row['equipment_ID'];
        $quantityreturn  = isset($_POST['quantityreturn']) ? (int)$_POST['quantityreturn'] : (int)$row['quantityreturn'];

        $equipmentstatus = isset($_POST['equipmentstatus']) ? $_POST['equipmentstatus'] : $row['equipmentstatus'];
        $allowedCond = ['good', 'bad'];
        if (!in_array($equipmentstatus, $allowedCond, true)) {
            $equipmentstatus = 'good';
        }

        // Date input (YYYY-MM-DD) -> store as datetime
        $returndate = $_POST['returndate'] ?? '';
        if (!empty($returndate) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $returndate)) {
            $returndate_db = date('Y-m-d', strtotime($returndate)) . " 00:00:00";
        } else {
            $returndate_db = "0000-00-00 00:00:00";
        }

        // After student edits, approval resets
        $approvedby = 'waiting';
    }

    $update_sql = "
        UPDATE equipmentreturn
        SET equipment_ID = ?, user_ID = ?, returndate = ?, quantityreturn = ?, equipmentstatus = ?, approvedby = ?
        WHERE return_ID = ?
    ";

    $stmt_update = $conn->prepare($update_sql);

    // i i s i s s i  => "iisissi"
    $stmt_update->bind_param(
        "iisissi",
        $equipment_ID,
        $user_ID,
        $returndate_db,
        $quantityreturn,
        $equipmentstatus,
        $approvedby,
        $return_ID
    );

    if ($stmt_update->execute()) {
        header("Location: equipmentreturnlist.php");
        exit();
    } else {
        $error = "Failed to update return record. Please try again.";
    }
}

// Fetch equipment list for student dropdown
$equipment_sql = "SELECT equipment_ID, equipmentname FROM equipment";
$equipment_result = $conn->query($equipment_sql);


$returndate_only = '';
if (!empty($row['returndate'])) {
    $returndate_only = date('Y-m-d', strtotime($row['returndate']));
}
?>


<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Update Return Equipment Details</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, update the return record below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentreturnlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Update Return Record #<?php echo h($row['return_ID']); ?></div>
        </div>

        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo h($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="equipmentreturnupdate.php?id=<?php echo (int)$row['return_ID']; ?>">

                <div class="mb-3">
                    <label class="form-label">User (Username)</label>
                    <input type="text" class="form-control" value="<?php echo h($row['username']); ?>" readonly>
                </div>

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

                <div class="mb-3">
                    <label for="returndate" class="form-label">Return Date</label>
                    <input type="date" name="returndate" id="returndate" class="form-control"
                           value="<?php echo h($returndate_only); ?>"
                           <?php echo ($role === 'staff') ? 'readonly' : ''; ?>
                           required>
                </div>

                <div class="mb-3">
                    <label for="quantityreturn" class="form-label">Quantity Returned</label>
                    <input type="number" name="quantityreturn" id="quantityreturn" class="form-control"
                           value="<?php echo h($row['quantityreturn']); ?>"
                           <?php echo ($role === 'staff') ? 'readonly' : ''; ?>
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Condition of the Equipment</label>

                    <?php if ($role === 'student'): ?>
                        <select name="equipmentstatus" class="form-control" required>
                            <option value="good" <?php echo ($row['equipmentstatus'] === 'good') ? 'selected' : ''; ?>>Good</option>
                            <option value="bad"  <?php echo ($row['equipmentstatus'] === 'bad')  ? 'selected' : ''; ?>>Bad</option>
                        </select>
                    <?php else: ?>
            
                        <input type="text" class="form-control" value="<?php echo h($row['equipmentstatus']); ?>" readonly>
                    <?php endif; ?>
                </div>

                <?php if ($role === 'staff'): ?>
                    <div class="mb-3">
                        <label for="approvedby" class="form-label">Approved By</label>
                        <input type="text" name="approvedby" id="approvedby" class="form-control"
                               value="<?php echo h($row['approvedby']); ?>" required>
                    </div>
                <?php endif; ?>

                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Update Return Record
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
