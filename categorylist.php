<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

/**
 * Filters (GET)
 */
$search  = trim($_GET['search'] ?? '');

/**
 * Build dynamic query (prepared)
 */
$sql = "
    SELECT 
        c.category_ID,
        c.categoryname,
        c.categorydescription,
        c.dateadded
    FROM category c
    WHERE 1=1
";

$params = [];
$types  = "";

// Search filter
if ($search !== '') {
    $sql .= " AND (c.categoryname LIKE ? OR c.categorydescription LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like; $params[] = $like;
    $types .= "ss";
}

$sql .= " ORDER BY c.categoryname ASC ";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

/**
 * Quick stats (simple + fast)
 * Note: uses category table fields as-is.
 */
$stats = [
    'category_count' => 0,
];
$statsRes = $conn->query("SELECT COUNT(*) AS category_count FROM category");
if ($statsRes && $statsRes->num_rows > 0) {
    $stats = $statsRes->fetch_assoc();
}

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

?>

<style>
    body {
        font-family: 'Roboto', sans-serif;
        background-image: url('bc2.jpeg');
        background-size: cover;
        background-position: center;
        height: 100vh;
        color: white;
        margin: 0;
        padding: 0;
    }

    .page-wrap { padding: 22px 0 40px; }
    .page-title { font-weight: 800; letter-spacing: .3px; }
    .subtle { color: rgba(0,0,0,.55); }
    .card-soft { border: 0; border-radius: 16px; }
    .stat-number { font-size: 1.6rem; font-weight: 800; }
    .table thead th { white-space: nowrap; }
    .nowrap { white-space: nowrap; }
    .btn-icon { display:inline-flex; align-items:center; gap:8px; }
    .btn-icon i { font-size: 1.1rem; }

    /* Darken the background slightly */
    .page-wrap {
        background-color: rgba(0, 0, 0, 0.4);
        padding-bottom: 40px;
    }

    /* Semi-transparent container */
    .container {
        background-color: rgba(255, 255, 255, 0.85);
        padding: 30px;
        border-radius: 16px;
    }

    .page-title {
        color: #003366;
    }

    .btn-outline-info, .btn-outline-warning, .btn-outline-danger {
        border-radius: 8px;
    }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Categories</div>
            <div class="subtle">
                Welcome, <strong><?php echo h($_SESSION['username']); ?></strong> (Staff) — manage equipment categories.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="categoryadd.php">
            <i class="bi bi-plus-circle"></i> Add Category
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Total Categories</div>
                    <div class="stat-number"><?php echo (int)$stats['category_count']; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card card-soft shadow-sm mb-4">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET" action="">
                <div class="col-12 col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Category Name / Description"
                           value="<?php echo h($search); ?>">
                </div>

                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-dark btn-icon" type="submit">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                    <a class="btn btn-outline-secondary btn-icon" href="categorylist.php">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card card-soft shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="h5 mb-0">Category List</div>
                <div class="subtle">Tip: Click Details to view full info.</div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="nowrap">#</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th class="nowrap">Date Added</th>
                            <th class="nowrap text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        if ($result && $result->num_rows > 0):
                            while ($row = $result->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="nowrap"><?php echo $i++; ?></td>

                                <td>
                                    <div class="fw-semibold"><?php echo h($row['categoryname']); ?></div>
                                </td>

                                <td><?php echo h($row['categorydescription']); ?></td>

                                <td class="nowrap">
                                    <?php echo h($row['dateadded']); ?>
                                </td>

                                <td class="text-center nowrap">
                                    <div class="btn-group" role="group">
                                        <a href="categorydetails.php?id=<?php echo (int)$row['category_ID']; ?>" class="btn btn-outline-info btn-sm btn-icon">
                                            <i class="bi bi-eye"></i> Details
                                        </a>
                                        <a href="categoryupdate.php?id=<?php echo (int)$row['category_ID']; ?>" class="btn btn-outline-warning btn-sm btn-icon">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </a>
                                        <a href="categorydelete.php?id=<?php echo (int)$row['category_ID']; ?>"
                                           class="btn btn-outline-danger btn-sm btn-icon"
                                           onclick="return confirm('Delete this category? This action cannot be undone.');">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="fw-semibold">No categories found.</div>
                                    <div class="subtle">Try adjusting your filters or add a new category.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
include 'includes/footer.php';
?>