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

$conn = getDBConnection();

$role     = $_SESSION['role'];     
$user_ID_session = isset($_SESSION['user_ID']) ? (int)$_SESSION['user_ID'] : 0;


$return_ID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($return_ID <= 0) {
    die("Invalid return record.");
}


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
        u.username AS student_username
    FROM equipmentreturn er
    LEFT JOIN equipment e ON er.equipment_ID = e.equipment_ID
    LEFT JOIN user u ON er.user_ID = u.user_ID
    WHERE er.return_ID = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $return_ID);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("Record not found.");
}

$row = $result->fetch_assoc();


if ($role === 'student' && (int)$row['user_ID'] !== $user_ID_session) {
    die("Unauthorized.");
}


$returndate_display = '';
if (!empty($row['returndate'])) {
    $returndate_display = date('Y-m-d H:i:s', strtotime($row['returndate']));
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
    .page-title { font-weight: 800; letter-spacing: .3px; color: #003366; }
    .subtle { color: rgba(0,0,0,.55); }
    .card-soft { border: 0; border-radius: 16px; }
    .container { background-color: rgba(255, 255, 255, 0.85); padding: 30px; border-radius: 16px; }
    .details-card-header { font-weight: bold; font-size: 1.5rem; }

    .card {
        border-radius: 16px;
        box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
    }
    .card-header {
        background-color: #003366;
        color: white;
    }
    .card-body { padding: 30px; }

    .info-row { display:flex; gap:12px; padding:10px 0; border-bottom: 1px solid rgba(0,0,0,.08); }
    .info-label { width:180px; font-weight:700; color:#003366; }
    .info-value { flex:1; color:#111; }
</style>

<div class="container page-wrap">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <div class="page-title h3 mb-1">Return Record Details</div>
            <div class="subtle">
                Viewing details for record <strong>#<?php echo h($row['return_ID']); ?></strong>
            </div>
        </div>

        <a class="btn btn-primary" href="equipmentreturnlist.php">
            <i class="bi bi-arrow-left-circle"></i> Back to List
        </a>
    </div>

    <div class="card card-soft shadow-sm mb-4">
        <div class="card-header text-center">
            <div class="details-card-header">Return Record #<?php echo h($row['return_ID']); ?></div>
        </div>

        <div class="card-body">
            <div class="info-row">
                <div class="info-label">Student Username</div>
                <div class="info-value"><?php echo h($row['student_username']); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Equipment</div>
                <div class="info-value"><?php echo h($row['equipmentname']); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Return Date</div>
                <div class="info-value"><?php echo h($returndate_display); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Quantity Returned</div>
                <div class="info-value"><?php echo h($row['quantityreturn']); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Condition</div>
                <div class="info-value"><?php echo h($row['equipmentstatus']); ?></div>
            </div>

            <div class="info-row" style="border-bottom:none;">
                <div class="info-label">Approved By</div>
                <div class="info-value"><?php echo h($row['approvedby']); ?></div>
            </div>

            <!-- Student delete only -->
            <?php if ($role === 'student'): ?>
                <div class="mt-4">
                    <a href="equipmentreturndelete.php?id=<?php echo (int)$row['return_ID']; ?>"
                       class="btn btn-outline-danger"
                       onclick="return confirm('Delete this return record? This action cannot be undone.');">
                        <i class="bi bi-trash"></i> Delete
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
include 'includes/footer.php';
?>
