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

// Fetch the current category details
$sql = "SELECT category_ID, categoryname, categorydescription FROM category WHERE category_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $category_ID);
$stmt->execute();
$result = $stmt->get_result();

// Check if the category exists
if ($result->num_rows > 0) {
    $category = $result->fetch_assoc();
} else {
    header("Location: categorylist.php");
    exit();
}

$stmt->close();

$categoryname = $categorydescription = "";
$categoryname_err = $categorydescription_err = "";

// Form submission handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $categoryname = trim($_POST['categoryname']);
    $categorydescription = trim($_POST['categorydescription']);

    // Validate input
    if (empty($categoryname)) {
        $categoryname_err = "Please enter a category name.";
    }

    if (empty($categorydescription)) {
        $categorydescription_err = "Please enter a category description.";
    }

    if (empty($categoryname_err) && empty($categorydescription_err)) {
        $sql = "UPDATE category SET categoryname = ?, categorydescription = ? WHERE category_ID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $categoryname, $categorydescription, $category_ID);

        if ($stmt->execute()) {
            $success = "Category updated successfully!";
            // Redirect after success
            header("Location: categorydetails.php?id=" . $category_ID);
            exit();
        } else {
            $error = "Failed to update category. Please try again.";
        }

        $stmt->close();
    }

    $conn->close();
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
            <div class="page-title h3 mb-1">Edit Category</div>
            <div class="subtle">
                <strong><?php echo h($_SESSION['username']); ?></strong>, please modify the category details below.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="categorylist.php?id=<?php echo (int)$category['category_ID']; ?>">
            <i class="bi bi-arrow-left-circle"></i> Back to Category
        </a>
    </div>

    <!-- Edit Category Form -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Category Information</div>
        </div>
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php elseif (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="categoryupdate.php?id=<?php echo (int)$category['category_ID']; ?>">
                <div class="row mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="categoryname">Category Name</label>
                        <input type="text" name="categoryname" id="categoryname" class="form-control" required value="<?php echo h($category['categoryname']); ?>">
                        <span class="text-danger"><?php echo $categoryname_err; ?></span>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-12">
                        <label class="form-label" for="categorydescription">Category Description</label>
                        <textarea name="categorydescription" id="categorydescription" class="form-control" required rows="4"><?php echo h($category['categorydescription']); ?></textarea>
                        <span class="text-danger"><?php echo $categorydescription_err; ?></span>
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-icon">
                        <i class="bi bi-check-circle"></i> Update Category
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