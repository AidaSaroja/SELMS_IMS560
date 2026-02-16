<?php
include 'includes/header.php';
include 'config/database.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();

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

// Utility function to escape HTML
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

    .card {
        margin-bottom: 20px;
    }

    .card-body {
        text-align: center;
    }

    .card-footer {
        text-align: center;
        font-size: 1rem;
    }

    /* Pie chart size */
    #equipmentChart {
        width: 70% !important;
        max-width: 400px;
        height: auto !important;
        margin: 0 auto; /* Center the pie chart */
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
</style>

<div class="container">
    <div class="page-title mb-4">Staff Dashboard</div>
    

    <div class="stats-row">
        <div class="stats-card">
            <div class="subtle">Total Equipment Items</div>
            <div class="stat-number"><?php echo (int)$stats['equipment_count']; ?></div>
        </div>
        <div class="stats-card">
            <div class="subtle">Total Quantity</div>
            <div class="stat-number"><?php echo (int)$stats['total_qty']; ?></div>
        </div>
        <div class="stats-card">
            <div class="subtle">Available Now</div>
            <div class="stat-number"><?php echo (int)$stats['available_qty']; ?></div>
        </div>
    </div>


    <div class="mt-5">
        <h3 class="text-center">Equipment Availability</h3>
        <canvas id="equipmentChart"></canvas>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>

    var ctx = document.getElementById('equipmentChart').getContext('2d');
    var equipmentChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Total Equipment', 'Available Equipment'],
            datasets: [{
                label: 'Equipment Availability',
                data: [<?php echo (int)$stats['total_qty']; ?>, <?php echo (int)$stats['available_qty']; ?>],
                backgroundColor: ['#4caf50', '#ffeb3b'],
                borderColor: ['#388e3c', '#fbc02d'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(tooltipItem) {
                            return tooltipItem.label + ': ' + tooltipItem.raw;
                        }
                    }
                }
            }
        }
    });
    </script>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>