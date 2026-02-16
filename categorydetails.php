<?php
include 'includes/header.php';
include 'config/database.php';


function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

// Get the category ID from the URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $category_ID = (int)$_GET['id'];
} else {
    header("Location: categorylist.php");
    exit();
}

// Fetch category details from the database
$sql = "SELECT category_ID, categoryname, categorydescription, dateadded FROM category WHERE category_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $category_ID);
$stmt->execute();
$result = $stmt->get_result();

// Check if category exists
if ($result->num_rows > 0) {
    $category = $result->fetch_assoc();
} else {
    header("Location: categorylist.php");
    exit();
}

$stmt->close();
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
    .card-body {
        padding: 30px;
    }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Category Details</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, here are the details for the selected category.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="categorylist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to Categories
        </a>
    </div>

    <!-- Category Details -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Category Information</div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label">Category Name</label>
                    <p><?php echo h($category['categoryname']); ?></p>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Category Description</label>
                    <p><?php echo h($category['categorydescription']); ?></p>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label">Date Added</label>
                    <p><?php echo h($category['dateadded']); ?></p>
                </div>
            </div>

            <div class="text-center mt-4">
                <a class="btn btn-outline-warning btn-icon" href="categoryupdate.php?id=<?php echo (int)$category['category_ID']; ?>">
                    <i class="bi bi-pencil-square"></i> Edit Category
                </a>
                <a class="btn btn-outline-danger btn-icon" href="categorydelete.php?id=<?php echo (int)$category['category_ID']; ?>"
                   onclick="return confirm('Are you sure you want to delete this category? This action cannot be undone.');">
                    <i class="bi bi-trash"></i> Delete Category
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>