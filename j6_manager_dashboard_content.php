<?php
require_once "auth_check.php";
require_role([2]);
require_once "connection/connect.php";

$monthlySales = 0.0;
$productsInStock = 0;
$activeCustomers = 0;
$monthlyLabels = [];
$monthlyValues = [];
$categoryLabels = [];
$categoryValues = [];

$cardSql = "SELECT
    COALESCE((SELECT SUM(grand_total) FROM sales WHERE DATE_FORMAT(sale_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')), 0) AS monthly_sales,
    COALESCE((SELECT COUNT(*) FROM products WHERE stock > 0), 0) AS products_in_stock,
    COALESCE((SELECT COUNT(DISTINCT customer_id) FROM sales), 0) AS active_customers";
$cardRes = mysqli_query($link, $cardSql);
if ($cardRes) {
    $card = mysqli_fetch_assoc($cardRes);
    $monthlySales = (float) ($card["monthly_sales"] ?? 0);
    $productsInStock = (int) ($card["products_in_stock"] ?? 0);
    $activeCustomers = (int) ($card["active_customers"] ?? 0);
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

$categorySql = "SELECT category, COALESCE(SUM(stock), 0) AS total_stock
                FROM products
                GROUP BY category
                ORDER BY total_stock DESC
                LIMIT 5";
$categoryRes = mysqli_query($link, $categorySql);
if ($categoryRes) {
    while ($row = mysqli_fetch_assoc($categoryRes)) {
        $categoryLabels[] = $row["category"] !== "" ? $row["category"] : "Uncategorized";
        $categoryValues[] = (int) $row["total_stock"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Manager Dashboard | Smart Business Management</title>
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
      <h1 class="text-3xl font-bold text-gray-800">Welcome, Manager</h1>
      <span class="text-gray-600">Role: Manager</span>
    </header>

    <section class="grid md:grid-cols-3 gap-6 mb-10">
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Sales (This Month)</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2">&#8377;<?= number_format($monthlySales, 2) ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Products in Stock</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2"><?= $productsInStock ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Active Customers</h3>
        <p class="text-2xl font-bold text-blue-600 mt-2"><?= $activeCustomers ?></p>
      </div>
    </section>

    <section class="grid md:grid-cols-2 gap-8">
      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Monthly Sales Overview</h2>
        <canvas id="salesChart"></canvas>
      </div>
      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Stock Distribution By Category</h2>
        <canvas id="stockChart"></canvas>
      </div>
    </section>
  </main>

  <script>
    const monthlyLabels = <?= json_encode($monthlyLabels) ?>;
    const monthlyValues = <?= json_encode($monthlyValues) ?>;
    const categoryLabels = <?= json_encode($categoryLabels) ?>;
    const categoryValues = <?= json_encode($categoryValues) ?>;

    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: monthlyLabels,
        datasets: [{
          label: 'Sales (\u20B9)',
          data: monthlyValues,
          borderColor: '#2563EB',
          fill: true,
          backgroundColor: 'rgba(37,99,235,0.2)',
          tension: 0.4
        }]
      },
      options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    const stockCtx = document.getElementById('stockChart').getContext('2d');
    new Chart(stockCtx, {
      type: 'doughnut',
      data: {
        labels: categoryLabels,
        datasets: [{
          data: categoryValues,
          backgroundColor: ['#2563EB', '#22C55E', '#F59E0B', '#EF4444', '#14B8A6']
        }]
      },
      options: { responsive: true }
    });
  </script>

</body>
</html>
