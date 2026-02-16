<?php
include 'includes/header.php';
include 'config/database.php';

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username']) || !in_array(($_SESSION['role'] ?? ''), ['staff', 'student'], true)) {
    header("Location: login.php");
    exit();
}

$isStaff = (($_SESSION['role'] ?? '') === 'staff');

$conn = getDBConnection();

/* ----------------------------
   Get equipment ID from URL
---------------------------- */
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $equipment_ID = (int)$_GET['id'];
} else {
    header("Location: equipmentlist.php");
    exit();
}

/* ----------------------------
   Fetch equipment + category name
---------------------------- */
$sql = "SELECT e.equipment_ID, e.equipmentname, e.brand, e.totalquantity, e.addquantity,
               e.availablequantity, e.qualitystatus, e.location,
               c.categoryname
        FROM equipment e
        LEFT JOIN category c ON e.category_ID = c.category_ID
        WHERE e.equipment_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $equipment_ID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $equipment = $result->fetch_assoc();
} else {
    $stmt->close();
    $conn->close();
    header("Location: equipmentlist.php");
    exit();
}

$stmt->close();

/* Calculations */
$totalStock = (int)$equipment['totalquantity'] + (int)$equipment['addquantity'];
$available  = (int)$equipment['availablequantity'];
$borrowed   = $totalStock - $available;
if ($borrowed < 0) $borrowed = 0;

$conn->close();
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
    .details-card-header { font-weight: bold; font-size: 1.5rem; }
    .container { background-color: rgba(255, 255, 255, 0.85); padding: 30px; border-radius: 16px; }
    .btn-icon { display:inline-flex; align-items:center; gap:8px; }
    .btn-icon i { font-size: 1.1rem; }
    .btn-outline-secondary { border-radius: 8px; }
    .card {
        border-radius: 16px;
        box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
    }
    .card-header {
        background-color: #003366;
        color: white;
    }
    .card-body { padding: 30px; }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Equipment Details</div>
            <div class="subtle">
                Viewing details for: <strong><?php echo h($equipment['equipmentname']); ?></strong>
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to Equipment List
        </a>
    </div>

    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Equipment Information</div>
        </div>

        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">Equipment Name</label>
                    <p class="mb-0"><?php echo h($equipment['equipmentname']); ?></p>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">Category</label>
                    <p class="mb-0"><?php echo h($equipment['categoryname'] ?? '—'); ?></p>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">Brand</label>
                    <p class="mb-0"><?php echo h($equipment['brand']); ?></p>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-bold">Location</label>
                    <p class="mb-0"><?php echo h($equipment['location']); ?></p>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Total Quantity</label>
                    <p class="mb-0"><?php echo (int)$equipment['totalquantity']; ?></p>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Additional Quantity</label>
                    <p class="mb-0"><?php echo (int)$equipment['addquantity']; ?></p>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Total Stock</label>
                    <p class="mb-0"><?php echo (int)$totalStock; ?></p>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Available Quantity</label>
                    <p class="mb-0"><?php echo (int)$available; ?></p>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Borrowed/Out</label>
                    <p class="mb-0"><?php echo (int)$borrowed; ?></p>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold">Quality Status</label>
                    <p class="mb-0"><?php echo h($equipment['qualitystatus']); ?></p>
                </div>
            </div>

            <div class="text-center mt-4">
                <?php if ($isStaff): ?>
                    <a class="btn btn-outline-warning btn-icon" href="equipmentupdate.php?id=<?php echo (int)$equipment_ID; ?>">
                        <i class="bi bi-pencil-square"></i> Edit Equipment
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
