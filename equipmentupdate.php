<?php
ob_start();

include 'includes/header.php';
include 'config/database.php';

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

/* ----------------------------
   Build safe URL paths
---------------------------- */
$basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
if ($basePath === '') { $basePath = '/'; }

/* ----------------------------
   Get equipment ID from URL
---------------------------- */
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $equipment_ID = (int)$_GET['id'];
} else {
    header("Location: {$basePath}/equipmentlist.php");
    exit();
}

/* Safe URLs */
$detailsUrl = $basePath . "/equipmentdetails.php?id=" . (int)$equipment_ID;
$updateUrl  = $basePath . "/equipmentupdate.php?id=" . (int)$equipment_ID;

/* ----------------------------
   Fetch equipment details
---------------------------- */
$sql = "SELECT equipment_ID, equipmentname, category_ID, brand, totalquantity, addquantity, qualitystatus, location, availablequantity
        FROM equipment
        WHERE equipment_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $equipment_ID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $equipment = $result->fetch_assoc();
} else {
    $stmt->close();
    header("Location: {$basePath}/equipmentlist.php");
    exit();
}
$stmt->close();

/* ----------------------------
   Fetch categories for dropdown
---------------------------- */
$categories = [];
$catRes = $conn->query("SELECT category_ID, categoryname FROM category ORDER BY categoryname ASC");
if ($catRes) {
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

/* ----------------------------
   Initialize form values (default from DB)
---------------------------- */
$equipmentname  = $equipment['equipmentname'];
$category_ID    = (int)$equipment['category_ID'];
$brand          = $equipment['brand'];
$totalquantity  = (int)$equipment['totalquantity'];
$addquantity    = (int)$equipment['addquantity'];
$qualitystatus  = $equipment['qualitystatus'];
$location       = $equipment['location'];

/* ----------------------------
   Errors
---------------------------- */
$equipmentname_err = $category_ID_err = $brand_err = $location_err = $totalquantity_err = $addquantity_err = $qualitystatus_err = "";

/* ----------------------------
   Handle POST (update)
---------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $equipmentname = trim($_POST['equipmentname'] ?? "");
    $category_ID   = (int)($_POST['category_ID'] ?? 0);
    $brand         = trim($_POST['brand'] ?? "");
    $totalquantity = (int)($_POST['totalquantity'] ?? 0);
    $addquantity   = (int)($_POST['addquantity'] ?? 0);
    $qualitystatus = trim($_POST['qualitystatus'] ?? "");
    $location      = trim($_POST['location'] ?? "");

    // Validate
    if ($equipmentname === "") {
        $equipmentname_err = "Please enter equipment name.";
    }

    if ($category_ID <= 0) {
        $category_ID_err = "Please select a category.";
    } else {
        $validCategory = false;
        foreach ($categories as $c) {
            if ((int)$c['category_ID'] === $category_ID) {
                $validCategory = true;
                break;
            }
        }
        if (!$validCategory) {
            $category_ID_err = "Selected category is invalid.";
        }
    }

    if ($brand === "") {
        $brand_err = "Please enter the brand.";
    }

    if ($location === "") {
        $location_err = "Please enter location.";
    }

    if ($totalquantity <= 0) {
        $totalquantity_err = "Total quantity must be greater than 0.";
    }

    if ($addquantity < 0) {
        $addquantity_err = "Additional quantity cannot be negative.";
    }

    $allowedStatus = ["Excellent", "Good", "Fair", "Damaged"];
    if (!in_array($qualitystatus, $allowedStatus, true)) {
        $qualitystatus_err = "Please select a valid quality status.";
    }

    // Update if no errors
    if (
        $equipmentname_err === "" &&
        $category_ID_err === "" &&
        $brand_err === "" &&
        $location_err === "" &&
        $totalquantity_err === "" &&
        $addquantity_err === "" &&
        $qualitystatus_err === ""
    ) {
        $sql = "UPDATE equipment
                SET equipmentname = ?,
                    category_ID = ?,
                    brand = ?,
                    totalquantity = ?,
                    addquantity = ?,
                    qualitystatus = ?,
                    location = ?
                WHERE equipment_ID = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sisiissi",
            $equipmentname,
            $category_ID,
            $brand,
            $totalquantity,
            $addquantity,
            $qualitystatus,
            $location,
            $equipment_ID
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: " . $detailsUrl);
            exit();
        } else {
            $error = "Failed to update equipment. Please try again.";
        }

        $stmt->close();
    }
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

    .alert-success { background-color: #28a745; color: white; }
    .alert-danger { background-color: #dc3545; color: white; }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Edit Equipment</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please modify the equipment details below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="<?php echo h($detailsUrl); ?>">
            <i class="bi bi-arrow-left-circle"></i> Back to Equipment Details
        </a>
    </div>

    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Equipment Information</div>
        </div>

        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo h($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="<?php echo h($updateUrl); ?>">
                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="equipmentname">Equipment Name</label>
                        <input type="text" name="equipmentname" id="equipmentname" class="form-control" required value="<?php echo h($equipmentname); ?>">
                        <span class="text-danger"><?php echo h($equipmentname_err); ?></span>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="category_ID">Category</label>
                        <select name="category_ID" id="category_ID" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['category_ID']; ?>"
                                    <?php echo ((int)$cat['category_ID'] === (int)$category_ID) ? 'selected' : ''; ?>>
                                    <?php echo h($cat['categoryname']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-danger"><?php echo h($category_ID_err); ?></span>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="brand">Brand</label>
                        <input type="text" name="brand" id="brand" class="form-control" required value="<?php echo h($brand); ?>">
                        <span class="text-danger"><?php echo h($brand_err); ?></span>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="totalquantity">Total Quantity</label>
                        <input type="number" name="totalquantity" id="totalquantity" class="form-control" required value="<?php echo h($totalquantity); ?>">
                        <span class="text-danger"><?php echo h($totalquantity_err); ?></span>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="addquantity">Additional Quantity</label>
                        <input type="number" name="addquantity" id="addquantity" class="form-control" value="<?php echo h($addquantity); ?>">
                        <span class="text-danger"><?php echo h($addquantity_err); ?></span>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="location">Location</label>
                        <input type="text" name="location" id="location" class="form-control" required value="<?php echo h($location); ?>">
                        <span class="text-danger"><?php echo h($location_err); ?></span>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="qualitystatus">Quality Status</label>
                        <select name="qualitystatus" id="qualitystatus" class="form-select" required>
                            <?php
                            $statuses = ["Excellent", "Good", "Fair", "Damaged"];
                            foreach ($statuses as $st) {
                                $selected = ($qualitystatus === $st) ? 'selected' : '';
                                echo '<option value="' . h($st) . '" ' . $selected . '>' . h($st) . '</option>';
                            }
                            ?>
                        </select>
                        <span class="text-danger"><?php echo h($qualitystatus_err); ?></span>
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Update Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
ob_end_flush();
?>
