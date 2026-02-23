<?php
require_once "auth_check.php";
require_role([1]);
require_once "connection/connect.php";

$totalSales = 0.0;
$totalProducts = 0;
$totalCustomers = 0;
$monthlyRevenue = 0.0;
$monthlyLabels = [];
$monthlyValues = [];
$stockIn = 0;
$stockLow = 0;
$stockOut = 0;

$summarySql = "SELECT
    COALESCE((SELECT SUM(grand_total) FROM sales), 0) AS total_sales,
    COALESCE((SELECT COUNT(*) FROM products), 0) AS total_products,
    COALESCE((SELECT COUNT(*) FROM customers), 0) AS total_customers,
    COALESCE((SELECT SUM(grand_total) FROM sales WHERE DATE_FORMAT(sale_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')), 0) AS monthly_revenue";
$summaryRes = mysqli_query($link, $summarySql);
if ($summaryRes) {
    $summary = mysqli_fetch_assoc($summaryRes);
    $totalSales = (float) ($summary["total_sales"] ?? 0);
    $totalProducts = (int) ($summary["total_products"] ?? 0);
    $totalCustomers = (int) ($summary["total_customers"] ?? 0);
    $monthlyRevenue = (float) ($summary["monthly_revenue"] ?? 0);
}

$monthlySql = "SELECT DATE_FORMAT(sale_date, '%Y-%m') AS sale_month, COALESCE(SUM(grand_total), 0) AS total
               FROM sales
               GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
               ORDER BY sale_month DESC
               LIMIT 6";
$monthlyRes = mysqli_query($link, $monthlySql);
$monthlyRows = [];
if ($monthlyRes) {
    while ($row = mysqli_fetch_assoc($monthlyRes)) {
        $monthlyRows[] = $row;
    }
    $monthlyRows = array_reverse($monthlyRows);
}
foreach ($monthlyRows as $row) {
    $monthlyLabels[] = $row["sale_month"];
    $monthlyValues[] = (float) $row["total"];
}

$stockSql = "SELECT
    SUM(CASE WHEN stock > 10 THEN 1 ELSE 0 END) AS in_stock,
    SUM(CASE WHEN stock BETWEEN 1 AND 10 THEN 1 ELSE 0 END) AS low_stock,
    SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS out_stock
    FROM products";
$stockRes = mysqli_query($link, $stockSql);
if ($stockRes) {
    $stock = mysqli_fetch_assoc($stockRes);
    $stockIn = (int) ($stock["in_stock"] ?? 0);
    $stockLow = (int) ($stock["low_stock"] ?? 0);
    $stockOut = (int) ($stock["out_stock"] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard | Smart Business Management</title>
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
      <h1 class="text-3xl font-bold text-gray-800">Dashboard Overview</h1>
      <span class="text-gray-600">Welcome, <strong>Admin</strong></span>
    </header>

    <section class="grid md:grid-cols-4 gap-6 mb-10">
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Sales</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2">&#8377;<?= number_format($totalSales, 2) ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Products</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2"><?= $totalProducts ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Customers</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2"><?= $totalCustomers ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Monthly Revenue</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2">&#8377;<?= number_format($monthlyRevenue, 2) ?></p>
      </div>
    </section>

    <section class="grid md:grid-cols-2 gap-8">
      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Monthly Sales Trend</h2>
        <canvas id="salesChart"></canvas>
      </div>

      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Product Stock Overview</h2>
        <canvas id="stockChart"></canvas>
      </div>
    </section>
  </main>

  <script>
    const monthlyLabels = <?= json_encode($monthlyLabels) ?>;
    const monthlyValues = <?= json_encode($monthlyValues) ?>;
    const stockCounts = <?= json_encode([$stockIn, $stockLow, $stockOut]) ?>;

    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: monthlyLabels,
        datasets: [{
          label: 'Sales (\u20B9)',
          data: monthlyValues,
          borderColor: '#2563EB',
          backgroundColor: 'rgba(37,99,235,0.2)',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        scales: { y: { beginAtZero: true } }
      }
    });

    const stockCtx = document.getElementById('stockChart').getContext('2d');
    new Chart(stockCtx, {
      type: 'doughnut',
      data: {
        labels: ['In Stock', 'Low Stock', 'Out of Stock'],
        datasets: [{
          data: stockCounts,
          backgroundColor: ['#22C55E', '#FACC15', '#EF4444']
        }]
      },
      options: { responsive: true }
    });
  </script>

</body>
</html>
