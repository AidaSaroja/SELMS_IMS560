<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

$role     = $_SESSION['role'];   
$username = $_SESSION['username'];

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

$user_ID_session = isset($_SESSION['user_ID']) ? (int)$_SESSION['user_ID'] : 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'staff') {
    $return_ID  = (int)($_POST['return_ID'] ?? 0);
    $approvedby = trim($_POST['approvedby'] ?? '');

    if ($approvedby === '') {
        $approvedby = $username;
    }

    if ($return_ID > 0) {
        $update_sql = "UPDATE equipmentreturn SET approvedby = ? WHERE return_ID = ?";
        $stmt_u = $conn->prepare($update_sql);
        $stmt_u->bind_param("si", $approvedby, $return_ID);

        if ($stmt_u->execute()) {
            header("Location: equipmentreturnlist.php");
            exit();
        } else {
            $error = "Failed to update approved by.";
        }
        $stmt_u->close();
    } else {
        $error = "Invalid return record.";
    }
}

/* =========================
   Fetch records + search
   ========================= */
$sql = "
    SELECT
        er.return_ID,
        er.user_ID,
        er.equipment_ID,
        er.returndate,
        er.quantityreturn,
        er.equipmentstatus,
        er.approvedby,
        e.equipmentname
    FROM equipmentreturn er
    LEFT JOIN equipment e ON er.equipment_ID = e.equipment_ID
    WHERE 1=1
";

$params = [];
$types  = "";


if ($role === 'student') {
    $sql .= " AND er.user_ID = ? ";
    $params[] = $user_ID_session;
    $types .= "i";
}

// Search
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $sql .= " AND (e.equipmentname LIKE ? OR er.returndate LIKE ? OR er.approvedby LIKE ? OR er.equipmentstatus LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "ssss";
}

$sql .= " ORDER BY er.returndate DESC ";

$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare failed: " . $conn->error);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();


$stats = ['return_count' => 0];

if ($role === 'student') {
    $statsStmt = $conn->prepare("SELECT COUNT(*) AS return_count FROM equipmentreturn WHERE user_ID = ?");
    $statsStmt->bind_param("i", $user_ID_session);
    $statsStmt->execute();
    $statsRes = $statsStmt->get_result();
    if ($statsRes && $statsRes->num_rows > 0) $stats = $statsRes->fetch_assoc();
    $statsStmt->close();
} else {
    $statsRes = $conn->query("SELECT COUNT(*) AS return_count FROM equipmentreturn");
    if ($statsRes && $statsRes->num_rows > 0) $stats = $statsRes->fetch_assoc();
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
    .page-wrap { padding: 22px 0 40px; background-color: rgba(0, 0, 0, 0.4); }
    .page-title { font-weight: 800; letter-spacing: .3px; color: #003366; }
    .subtle { color: rgba(0,0,0,.55); }
    .card-soft { border: 0; border-radius: 16px; }
    .stat-number { font-size: 1.6rem; font-weight: 800; }
    .table thead th { white-space: nowrap; }
    .nowrap { white-space: nowrap; }
    .btn-icon { display:inline-flex; align-items:center; gap:8px; }
    .container { background-color: rgba(255, 255, 255, 0.85); padding: 30px; border-radius: 16px; }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Return</div>
            <div class="subtle">
                Welcome, <strong><?php echo h($_SESSION['username']); ?></strong> (<?php echo h($role); ?>) — manage equipment returning records.
            </div>
        </div>

        <?php if ($role === 'student'): ?>
            <a class="btn btn-primary btn-icon" href="equipmentreturnadd.php">
                <i class="bi bi-plus-circle"></i> Add New Return
            </a>
        <?php endif; ?>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo h($error); ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Total Return Records</div>
                    <div class="stat-number"><?php echo (int)$stats['return_count']; ?></div>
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
                           placeholder="Equipment / Date / Approved By / Condition"
                           value="<?php echo h($search); ?>">
                </div>

                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-dark btn-icon" type="submit">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                    <a class="btn btn-outline-secondary btn-icon" href="equipmentreturnlist.php">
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
                <div class="h5 mb-0">Return Records</div>
                <div class="subtle">Tip: Click Details to view full info.</div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="nowrap">#</th>
                            <th>Equipment Name</th>
                            <th>Return Date</th>
                            <th>Quantity</th>
                            <th>Condition</th>
                            <th>Approved By</th>
                            <th class="nowrap text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $i = 1;
                    if ($result && $result->num_rows > 0):
                        while ($row = $result->fetch_assoc()):
                            $rid = (int)$row['return_ID'];
                    ?>
                        <tr>
                            <td class="nowrap"><?php echo $i++; ?></td>
                            <td><?php echo h($row['equipmentname']); ?></td>
                            <td><?php echo h($row['returndate']); ?></td>
                            <td><?php echo h($row['quantityreturn']); ?></td>

                            <!-- Condition from user -->
                            <td><?php echo h($row['equipmentstatus']); ?></td>

                            <?php if ($role === 'staff'): ?>
                                <td style="min-width:180px;">
                                    <form method="POST" action="equipmentreturnlist.php" class="d-flex gap-2">
                                        <input type="hidden" name="return_ID" value="<?php echo $rid; ?>">
                                        <input type="text" name="approvedby" class="form-control"
                                               value="<?php echo h($row['approvedby']); ?>" required>
                                        <button type="submit" class="btn btn-outline-warning btn-sm btn-icon">
                                            <i class="bi bi-pencil-square"></i> Update
                                        </button>
                                    </form>
                                </td>

                                <td class="text-center nowrap">
                                    <a href="equipmentreturndetails.php?id=<?php echo $rid; ?>"
                                       class="btn btn-outline-info btn-sm btn-icon">
                                        <i class="bi bi-eye"></i> Details
                                    </a>
                                </td>

                            <?php else: ?>
                                <td><?php echo h($row['approvedby']); ?></td>

                                <td class="text-center nowrap">
                                    <a href="equipmentreturndetails.php?id=<?php echo $rid; ?>"
                                       class="btn btn-outline-info btn-sm btn-icon">
                                        <i class="bi bi-eye"></i> Details
                                    </a>

                                    <a href="equipmentreturndelete.php?id=<?php echo $rid; ?>"
                                       class="btn btn-outline-danger btn-sm btn-icon"
                                       onclick="return confirm('Delete this return record? This action cannot be undone.');">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="fw-semibold">No return records found.</div>
                                <div class="subtle">Try adjusting your filters or add a new return record.</div>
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
