<?php
require_once "auth_check.php";
require_role([3]);
require_once "connection/connect.php";

$orderCount = 0;
$totalSales = 0.0;
$lastTransaction = "-";
$monthlyLabels = [];
$monthlyValues = [];

$cardSql = "SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(grand_total), 0) AS total_sales,
        MAX(sale_date) AS last_transaction
     FROM sales";
$cardRes = mysqli_query($link, $cardSql);
$card = mysqli_fetch_assoc($cardRes);
if ($card) {
    $orderCount = (int) ($card["total_orders"] ?? 0);
    $totalSales = (float) ($card["total_sales"] ?? 0);
    $lastTransaction = $card["last_transaction"] ? date("Y-m-d", strtotime($card["last_transaction"])) : "-";
}

$trendSql = "SELECT DATE_FORMAT(sale_date, '%Y-%m') AS sale_month, COALESCE(SUM(grand_total), 0) AS total
             FROM sales
             GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
             ORDER BY sale_month DESC
             LIMIT 6";
$trendRes = mysqli_query($link, $trendSql);
$trendRows = [];
while ($row = mysqli_fetch_assoc($trendRes)) {
    $trendRows[] = $row;
}
$trendRows = array_reverse($trendRows);

foreach ($trendRows as $row) {
    $monthlyLabels[] = $row["sale_month"];
    $monthlyValues[] = (float) $row["total"];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>User Dashboard | Smart Business Management</title>
    <link rel="stylesheet" href="src/output.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>

<body class="bg-gray-50 flex min-h-screen">
    <main class="flex-1 p-8 overflow-y-auto">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Welcome</h1>
            <span class="text-gray-600">Role: Employee</span>
        </header>

        <section class="grid md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white shadow-md p-6 rounded-xl">
                <h3 class="text-sm text-gray-500">Total Orders</h3>
                <p class="text-2xl font-bold text-blue-600 mt-2"><?= $orderCount ?></p>
            </div>
            <div class="bg-white shadow-md p-6 rounded-xl">
                <h3 class="text-sm text-gray-500">Total Sales</h3>
                <p class="text-2xl font-bold text-blue-600 mt-2">&#8377;<?= number_format($totalSales, 2) ?></p>
            </div>
            <div class="bg-white shadow-md p-6 rounded-xl">
                <h3 class="text-sm text-gray-500">Last Transaction</h3>
                <p class="text-2xl font-bold text-blue-600 mt-2"><?= htmlspecialchars($lastTransaction) ?></p>
            </div>
        </section>

        <section class="bg-white p-6 rounded-xl shadow-md">
            <h2 class="text-xl font-semibold text-gray-700 mb-4">Monthly Sales Trend</h2>
            <canvas id="spendingChart"></canvas>
        </section>
    </main>

    <script>
        const labels = <?= json_encode($monthlyLabels) ?>;
        const values = <?= json_encode($monthlyValues) ?>;

        const ctx = document.getElementById('spendingChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Sales (\u20B9)',
                    data: values,
                    backgroundColor: '#2563EB'
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });
    </script>
</body>

</html>
