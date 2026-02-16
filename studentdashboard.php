<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student' || !isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

$stats = [
    'borrow_count' => 0,
    'return_count' => 0,
];

$borrowStatsRes = $conn->query("
SELECT COUNT(*) AS borrow_count 
FROM equipmentborrow 
WHERE user_ID = (
    SELECT user_ID FROM user WHERE username = '{$_SESSION['username']}'
)
");

if ($borrowStatsRes && $borrowStatsRes->num_rows > 0) {
    $stats['borrow_count'] = $borrowStatsRes->fetch_assoc()['borrow_count'];
}

$returnStatsRes = $conn->query("
SELECT COUNT(*) AS return_count 
FROM equipmentreturn 
WHERE user_ID = (
    SELECT user_ID FROM user WHERE username = '{$_SESSION['username']}'
)
");

if ($returnStatsRes && $returnStatsRes->num_rows > 0) {
    $stats['return_count'] = $returnStatsRes->fetch_assoc()['return_count'];
}

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

?>

<style>
    body {
        font-family: 'Roboto', sans-serif;
        background-color: #f7f7f7;
        color: #333;
        margin: 0;
        padding: 0;
    }

    .container {
        background-color: #ffffff;
        padding: 30px;
        border-radius: 10px;
        max-width: 900px;
        margin: 50px auto;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .page-title {
        font-weight: bold;
        font-size: 2rem;
        color: #003366;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: bold;
    }

    .subtle {
        color: #888;
    }

    .stats-row {
        display: flex;
        justify-content: space-between;
        gap: 20px;
    }

    .stats-card {
        flex: 1;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    .chart-container {
        margin-top: 40px;
        text-align: center;
    }
</style>

<div class="container">
    <div class="page-title mb-4">Student Dashboard</div>
    
    <div class="stats-row">
        <div class="stats-card">
            <div class="subtle">Total Equipment Borrowed</div>
            <div class="stat-number"><?php echo (int)$stats['borrow_count']; ?></div>
        </div>
        <div class="stats-card">
            <div class="subtle">Total Equipment Returned</div>
            <div class="stat-number"><?php echo (int)$stats['return_count']; ?></div>
        </div>
    </div>

    <div class="chart-container">
        <h3>Borrow vs Return Records</h3>
        <canvas id="borrowReturnChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    var ctx = document.getElementById('borrowReturnChart').getContext('2d');
    var borrowReturnChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Borrowed', 'Returned'],
            datasets: [{
                label: 'Number of Items',
                data: [<?php echo (int)$stats['borrow_count']; ?>, <?php echo (int)$stats['return_count']; ?>],
                backgroundColor: ['#4caf50', '#ffeb3b'],
                borderColor: ['#388e3c', '#fbc02d'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

<?php
$conn->close();
include 'includes/footer.php';
?>
