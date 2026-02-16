<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();


$search  = trim($_GET['search'] ?? '');
$cat     = trim($_GET['category'] ?? '');
$quality = trim($_GET['quality'] ?? '');
$sort    = trim($_GET['sort'] ?? 'newest'); 


$sql = "
    SELECT 
        e.equipment_ID,
        e.category_ID,
        c.categoryname,
        e.equipmentname,
        e.brand,
        e.totalquantity,
        e.addquantity,
        e.availablequantity,
        e.qualitystatus,
        e.location,
        e.dateupdate
    FROM equipment e
    LEFT JOIN category c ON e.category_ID = c.category_ID
    WHERE 1=1
";

$params = [];
$types  = "";

// Search filter
if ($search !== '') {
    $sql .= " AND (e.equipmentname LIKE ? OR e.brand LIKE ? OR e.location LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= "sss";
}

// Category filter
if ($cat !== '') {
    $sql .= " AND e.category_ID = ? ";
    $params[] = $cat;
    $types .= "i";
}

// Quality filter
if ($quality !== '') {
    $sql .= " AND e.qualitystatus = ? ";
    $params[] = $quality;
    $types .= "s";
}

// Sorting
switch ($sort) {
    case 'name_asc':
        $sql .= " ORDER BY e.equipmentname ASC ";
        break;
    case 'name_desc':
        $sql .= " ORDER BY e.equipmentname DESC ";
        break;
    case 'avail_desc':
        $sql .= " ORDER BY e.availablequantity DESC ";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY e.dateupdate DESC ";
        break;
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();


$catRes = $conn->query("SELECT category_ID, categoryname FROM category ORDER BY categoryname ASC");


$stats = [
    'equipment_count' => 0,
    'total_qty' => 0,
    'available_qty' => 0,
];
$statsRes = $conn->query("
    SELECT 
        COUNT(*) AS equipment_count,
        COALESCE(SUM(totalquantity + addquantity), 0) AS total_qty,
        COALESCE(SUM(availablequantity), 0) AS available_qty
    FROM equipment
");
if ($statsRes && $statsRes->num_rows > 0) {
    $stats = $statsRes->fetch_assoc();
}

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function qualityBadgeClass($quality) {
    $q = strtolower(trim((string)$quality));
    if ($q === 'good' || $q === 'excellent') return 'text-bg-success';
    if ($q === 'fair' || $q === 'average') return 'text-bg-warning';
    if ($q === 'damaged' || $q === 'bad') return 'text-bg-danger';
    return 'text-bg-secondary';
}

function availabilityPill($avail) {
    $a = (int)$avail;
    if ($a <= 0) return ['text-bg-danger', 'Out'];
    if ($a <= 3) return ['text-bg-warning', 'Low'];
    return ['text-bg-success', 'In'];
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


    .page-wrap {
        background-color: rgba(0, 0, 0, 0.4);
        padding-bottom: 40px;
    }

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
            <div class="page-title h3 mb-1">Equipment</div>
            <div class="subtle">
                Welcome, <strong><?php echo h($_SESSION['username']); ?></strong> (Staff) — manage inventory & availability.
            </div>
        </div>

        <a class="btn btn-primary btn-icon" href="equipmentadd.php">
            <i class="bi bi-plus-circle"></i> Add Equipment
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Total Equipment Items</div>
                    <div class="stat-number"><?php echo (int)$stats['equipment_count']; ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Total Quantity (All)</div>
                    <div class="stat-number"><?php echo (int)$stats['total_qty']; ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Available Now</div>
                    <div class="stat-number"><?php echo (int)$stats['available_qty']; ?></div>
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
                           placeholder="Name / Brand / Location"
                           value="<?php echo h($search); ?>">
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        <?php if ($catRes): ?>
                            <?php while ($c = $catRes->fetch_assoc()): ?>
                                <option value="<?php echo (int)$c['category_ID']; ?>"
                                    <?php echo ((string)$cat === (string)$c['category_ID']) ? 'selected' : ''; ?>>
                                    <?php echo h($c['categoryname']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label">Quality</label>
                    <select name="quality" class="form-select">
                        <option value="">All</option>
                        <?php
                        $qualities = ['Excellent','Good','Fair','Damaged'];
                        foreach ($qualities as $q):
                        ?>
                            <option value="<?php echo h($q); ?>" <?php echo ($quality === $q) ? 'selected' : ''; ?>>
                                <?php echo h($q); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label class="form-label">Sort</label>
                    <select name="sort" class="form-select">
                        <option value="newest"    <?php echo ($sort==='newest')?'selected':''; ?>>Newest</option>
                        <option value="name_asc"  <?php echo ($sort==='name_asc')?'selected':''; ?>>Name A–Z</option>
                        <option value="name_desc" <?php echo ($sort==='name_desc')?'selected':''; ?>>Name Z–A</option>
                        <option value="avail_desc"<?php echo ($sort==='avail_desc')?'selected':''; ?>>Most Available</option>
                    </select>
                </div>

                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-dark btn-icon" type="submit">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                    <a class="btn btn-outline-secondary btn-icon" href="equipmentlist.php">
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
                <div class="h5 mb-0">Equipment List</div>
                <div class="subtle">Tip: Click Details to view full info.</div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="nowrap">#</th>
                            <th>Equipment</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th class="nowrap">Total</th>
                            <th class="nowrap">Available</th>
                            <th class="nowrap">Quality</th>
                            <th>Location</th>
                            <th class="nowrap">Updated</th>
                            <th class="nowrap text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        if ($result && $result->num_rows > 0):
                            while ($row = $result->fetch_assoc()):
                                $avail = (int)$row['availablequantity'];
                                [$availClass, $availLabel] = availabilityPill($avail);
                                $qualityClass = qualityBadgeClass($row['qualitystatus']);
                        ?>
                            <tr>
                                <td class="nowrap"><?php echo $i++; ?></td>

                                <td>
                                    <div class="fw-semibold"><?php echo h($row['equipmentname']); ?></div>
                                    <div class="subtle small">ID: <?php echo (int)$row['equipment_ID']; ?></div>
                                </td>

                                <td><?php echo h($row['categoryname'] ?? '—'); ?></td>
                                <td><?php echo h($row['brand']); ?></td>

                                <td class="nowrap">
                                    <?php echo (int)$row['totalquantity'] + (int)$row['addquantity']; ?>
                                </td>

                                <td class="nowrap">
                                    <span class="badge <?php echo $availClass; ?>">
                                        <?php echo $availLabel; ?>: <?php echo $avail; ?>
                                    </span>
                                </td>

                                <td class="nowrap">
                                    <span class="badge <?php echo $qualityClass; ?>">
                                        <?php echo h($row['qualitystatus']); ?>
                                    </span>
                                </td>

                                <td><?php echo h($row['location']); ?></td>

                                <td class="nowrap">
                                    <?php echo h($row['dateupdate']); ?>
                                </td>

                                <td class="text-center nowrap">
                                    <div class="btn-group" role="group">
                                        <a href="equipmentdetails.php?id=<?php echo (int)$row['equipment_ID']; ?>" class="btn btn-outline-info btn-sm btn-icon">
                                            <i class="bi bi-eye"></i> Details
                                        </a>
                                        <a href="equipmentupdate.php?id=<?php echo (int)$row['equipment_ID']; ?>" class="btn btn-outline-warning btn-sm btn-icon">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </a>
                                        <a href="equipmentdelete.php?id=<?php echo (int)$row['equipment_ID']; ?>"
                                           class="btn btn-outline-danger btn-sm btn-icon"
                                           onclick="return confirm('Delete this equipment? This action cannot be undone.');">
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
                                <td colspan="10" class="text-center py-5">
                                    <div class="fw-semibold">No equipment found.</div>
                                    <div class="subtle">Try adjusting your filters or add a new item.</div>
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