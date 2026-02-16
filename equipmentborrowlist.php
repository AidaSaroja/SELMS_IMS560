<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $role == 'staff') {
    $borrow_id = $_POST['borrow_id'];
    $statusborrow = $_POST['statusborrow'];
    $approvedby = $_POST['approvedby'];

    $update_sql = "
        UPDATE equipmentborrow 
        SET statusborrow = ?, approvedby = ? 
        WHERE borrow_id = ?
    ";

    if ($stmt = $conn->prepare($update_sql)) {
        $stmt->bind_param("ssi", $statusborrow, $approvedby, $borrow_id);
        if ($stmt->execute()) {
            header("Location: equipmentborrowlist.php");
            exit();
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['delete'])) {
    $borrow_id = $_GET['delete'];

    $delete_sql = "DELETE FROM equipmentborrow WHERE borrow_id = ?";

    if ($stmt = $conn->prepare($delete_sql)) {
        $stmt->bind_param("i", $borrow_id);
        if ($stmt->execute()) {
            header("Location: equipmentborrowlist.php");
            exit();
        }
        $stmt->close();
    }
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
        e.equipmentname
    FROM equipmentborrow eb
    LEFT JOIN equipment e ON eb.equipment_ID = e.equipment_ID
    WHERE 1=1
";

$params = [];
$types  = "";

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $sql .= " AND (e.equipmentname LIKE ? OR eb.borrowdate LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

$sql .= " ORDER BY eb.borrowdate DESC ";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$stats = ['borrow_count' => 0];
$statsRes = $conn->query("SELECT COUNT(*) AS borrow_count FROM equipmentborrow");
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
.page-wrap {
    background-color: rgba(0, 0, 0, 0.4);
    padding-bottom: 40px;
}
.container {
    background-color: rgba(255, 255, 255, 0.85);
    padding: 30px;
    border-radius: 16px;
}
.page-title { color: #003366; }
.btn-outline-info, .btn-outline-warning, .btn-outline-danger {
    border-radius: 8px;
}
</style>

<div class="container page-wrap">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Borrow</div>
            <div class="subtle">
                Welcome, <strong><?php echo h($_SESSION['username']); ?></strong> (<?php echo h($role); ?>) — manage equipment borrowing records.
            </div>
        </div>

        <!-- ONLY CHANGE -->
        <?php if ($role == 'student'): ?>
        <a class="btn btn-primary btn-icon" href="equipmentborrowadd.php">
            <i class="bi bi-plus-circle"></i> Add New Borrow
        </a>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card card-soft shadow-sm">
                <div class="card-body">
                    <div class="subtle mb-1">Total Borrow Records</div>
                    <div class="stat-number"><?php echo (int)$stats['borrow_count']; ?></div>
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
                           placeholder="Equipment Name / Borrow Date"
                           value="<?php echo h($search); ?>">
                </div>

                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-dark btn-icon" type="submit">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                    <a class="btn btn-outline-secondary btn-icon" href="equipmentborrowlist.php">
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
                <div class="h5 mb-0">Borrow Records</div>
                <div class="subtle">Tip: Click Details to view full info.</div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="nowrap">#</th>
                            <th>Equipment Name</th>
                            <th>Borrow Date</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Approved By</th>
                            <th class="nowrap text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $i = 1;
                    if ($result && $result->num_rows > 0):
                        while ($row = $result->fetch_assoc()):
                            $borrowdate = h($row['borrowdate']);
                            if ($borrowdate == '0000-00-00') {
                                $borrowdate = 'Date not available';
                            } else {
                                $borrowdate = date('Y-m-d', strtotime($borrowdate));
                            }
                    ?>
                    <tr>
                        <td class="nowrap"><?php echo $i++; ?></td>
                        <td><?php echo h($row['equipmentname']); ?></td>
                        <td><?php echo $borrowdate; ?></td>
                        <td><?php echo h($row['quantityborrow']); ?></td>

                        <form method="POST" action="equipmentborrowlist.php">
                            <input type="hidden" name="borrow_id" value="<?php echo $row['borrow_id']; ?>">

                            <td>
                                <select name="statusborrow" class="form-control" <?php echo $role == 'staff' ? '' : 'disabled'; ?> required>
                                    <option value="pending" <?php echo $row['statusborrow'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $row['statusborrow'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $row['statusborrow'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </td>

                            <td>
                                <input type="text" name="approvedby" class="form-control"
                                       value="<?php echo h($row['approvedby']); ?>"
                                       <?php echo $role == 'staff' ? '' : 'disabled'; ?>
                                       required>
                            </td>

                            <td class="text-center nowrap">
                                <?php if ($role == 'staff'): ?>
                                    <button type="submit" class="btn btn-outline-warning btn-sm btn-icon">
                                        <i class="bi bi-pencil-square"></i> Update
                                    </button>
                                <?php endif; ?>

                                <?php if ($role == 'student'): ?>
                                    <a href="equipmentborrowlist.php?delete=<?php echo $row['borrow_id']; ?>"
                                       class="btn btn-outline-danger btn-sm btn-icon"
                                       onclick="return confirm('Delete this borrow record? This action cannot be undone.');">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                <?php endif; ?>

                                <a href="equipmentborrowdetails.php?id=<?php echo $row['borrow_id']; ?>"
                                   class="btn btn-outline-info btn-sm btn-icon">
                                   <i class="bi bi-eye"></i> Details
                                </a>
                            </td>
                        </form>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="fw-semibold">No borrow records found.</div>
                            <div class="subtle">Try adjusting your filters or add a new borrow record.</div>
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
