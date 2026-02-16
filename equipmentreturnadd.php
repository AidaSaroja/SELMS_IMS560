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

$username = $_SESSION['username']; 

if (!isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit();
}
$user_ID_session = (int)$_SESSION['user_ID'];

$conn = getDBConnection(); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and fetch POST data
    $equipment_ID = (int)($_POST['equipment_ID'] ?? 0); 

    $user_ID = $user_ID_session;

    $returndate = $_POST['returndate'] ?? '';  
    
    // Validate the return date
    if (!empty($returndate) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $returndate)) {
        $returndate = date('Y-m-d', strtotime($returndate)); 
    } else {
        
        $returndate = '0000-00-00';
    }

    $quantityreturn  = (int)($_POST['quantityreturn'] ?? 0); 
    $equipmentstatus = $_POST['equipmentstatus'] ?? '';      
    $approvedby      = 'waiting';                            

    // Insert the new return record into the database
    $insert_sql = "
        INSERT INTO equipmentreturn (user_ID, equipment_ID, returndate, quantityreturn, equipmentstatus, approvedby) 
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmt_insert = $conn->prepare($insert_sql);

    $stmt_insert->bind_param(
        "iisiss",
        $user_ID,
        $equipment_ID,
        $returndate,
        $quantityreturn,
        $equipmentstatus,
        $approvedby
    );

    if ($stmt_insert->execute()) {
        $success = "Return record added successfully!";
        header("Location: equipmentreturnlist.php");
        exit();
    } else {
        $error = "Failed to add return record. Please try again.";
    }
}

// Fetch all equipment options for dropdown (only equipment borrowed by the student)
$equipment_sql = "
    SELECT DISTINCT e.equipment_ID, e.equipmentname
    FROM equipment e
    INNER JOIN equipmentborrow eb ON e.equipment_ID = eb.equipment_ID
    WHERE eb.user_ID = ? AND eb.statusborrow = 'approved'
";
$stmt = $conn->prepare($equipment_sql);


$stmt->bind_param("i", $user_ID_session);
$stmt->execute();
$equipment_result = $stmt->get_result();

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
            <div class="page-title h3 mb-1">Return Equipment Details</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please fill in the return details below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentreturnlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <!-- Return Form for Students -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Return Equipment Details</div>
        </div>
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php elseif (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="equipmentreturnadd.php">
                <!-- User ID (from session) -->
                <div class="mb-3">
                    <label for="user_ID" class="form-label">User ID (Username)</label>

                    <input type="text" id="user_ID" class="form-control" value="<?php echo h($username); ?>" readonly>
                </div>

<!-- Equipment Name (from equipment table) -->
<div class="mb-3">
    <label class="form-label" for="equipment_ID">Equipment Name</label>
    <select name="equipment_ID" id="equipment_ID" class="form-select" required>
        <option value="">Select Equipment</option>

        <?php
        if ($equipment_result && $equipment_result->num_rows > 0): 
            while ($equipment = $equipment_result->fetch_assoc()): ?>
                <option value="<?php echo (int)$equipment['equipment_ID']; ?>"
                    <?php echo (isset($equipment_ID) && (int)$equipment_ID == (int)$equipment['equipment_ID']) ? 'selected' : ''; ?>>
                    <?php echo h($equipment['equipmentname']); ?>
                </option>
            <?php endwhile; ?>
        <?php else: ?>
            <option value="">No equipment available</option>
        <?php endif; ?>
    </select>
</div>
                <!-- Return Date -->
                <div class="mb-3">
                    <label for="returndate" class="form-label">Return Date</label>
                    <input type="date" name="returndate" id="returndate" class="form-control" required>
                </div>

                <!-- Quantity Returned -->
                <div class="mb-3">
                    <label for="quantityreturn" class="form-label">Quantity Returned</label>
                    <input type="number" name="quantityreturn" id="quantityreturn" class="form-control" required>
                </div>

                <!-- Equipment Status (Good or Bad) -->
                <div class="mb-3">
                    <label for="equipmentstatus" class="form-label">Condition of the Equipment</label>
                    <select name="equipmentstatus" id="equipmentstatus" class="form-control" required>
                        <option value="">Select Condition</option>
                        <option value="good">Good</option>
                        <option value="bad">Bad</option>
                    </select>
                </div>

                <!-- Hidden fields for student -->
                <input type="hidden" name="approvedby" value="waiting">

                <!-- Submit Button -->
                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Add Return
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
