<?php
require_once __DIR__ . "/../common/init.php";

require_method("GET");
require_roles_api([1, 2]);

$link = db_link();
$sql = "SELECT
            s.id,
            s.sale_date,
            s.grand_total,
            c.name AS customer_name,
            COALESCE(SUM(si.quantity), 0) AS total_qty,
            COALESCE(GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ', '), '') AS product_names
        FROM sales s
        INNER JOIN customers c ON c.id = s.customer_id
        LEFT JOIN sale_items si ON si.sale_id = s.id
        LEFT JOIN products p ON p.id = si.product_id
        GROUP BY s.id, s.sale_date, s.grand_total, c.name
        ORDER BY s.id DESC";
$result = mysqli_query($link, $sql);

if (!$result) {
    json_error("Failed to fetch sales.");
}

$sales = [];
while ($row = mysqli_fetch_assoc($result)) {
    $sales[] = $row;
}

json_ok("Sales fetched.", ["sales" => $sales]);

