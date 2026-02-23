<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2, 3]);

$link = db_link();

$summarySql = "SELECT
    COALESCE((SELECT SUM(grand_total) FROM sales), 0) AS total_sales,
    COALESCE((SELECT COUNT(*) FROM products), 0) AS total_products,
    COALESCE((SELECT COUNT(*) FROM customers), 0) AS total_customers,
    COALESCE((SELECT SUM(grand_total) FROM sales WHERE DATE_FORMAT(sale_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')), 0) AS monthly_sales";
$summaryRes = mysqli_query($link, $summarySql);

if (!$summaryRes) {
    json_error("Failed to load summary.");
}
$summary = mysqli_fetch_assoc($summaryRes);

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
}
$monthlyRows = array_reverse($monthlyRows);

$topSql = "SELECT p.name, COALESCE(SUM(si.quantity), 0) AS qty
           FROM sale_items si
           INNER JOIN products p ON p.id = si.product_id
           GROUP BY p.id, p.name
           ORDER BY qty DESC
           LIMIT 5";
$topRes = mysqli_query($link, $topSql);
$topRows = [];
if ($topRes) {
    while ($row = mysqli_fetch_assoc($topRes)) {
        $topRows[] = $row;
    }
}

$recentSql = "SELECT
                s.id,
                c.name AS customer_name,
                COALESCE(GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ', '), '') AS product_names,
                s.grand_total,
                s.sale_date
              FROM sales s
              INNER JOIN customers c ON c.id = s.customer_id
              LEFT JOIN sale_items si ON si.sale_id = s.id
              LEFT JOIN products p ON p.id = si.product_id
              GROUP BY s.id, c.name, s.grand_total, s.sale_date
              ORDER BY s.sale_date DESC, s.id DESC
              LIMIT 10";
$recentRes = mysqli_query($link, $recentSql);
$recentRows = [];
if ($recentRes) {
    while ($row = mysqli_fetch_assoc($recentRes)) {
        $recentRows[] = $row;
    }
}

json_ok("Report data fetched.", [
    "summary" => $summary,
    "monthly_sales" => $monthlyRows,
    "top_products" => $topRows,
    "recent_transactions" => $recentRows
]);

