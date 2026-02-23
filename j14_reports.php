<?php
require_once "auth_check.php";
require_role([1, 2, 3]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reports & Analytics | Smart Business Management</title>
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
      <h1 class="text-3xl font-bold text-gray-800">Reports & Analytics</h1>
      <button id="exportBtn" class="bg-green-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-green-700">Export Report</button>
    </header>

    <div id="statusMsg" class="hidden mb-4 rounded-lg px-4 py-3 text-sm"></div>

    <section class="grid md:grid-cols-4 gap-6 mb-10">
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Sales</h3>
        <p id="totalSales" class="text-2xl font-bold text-blue-600 mt-2">₹0.00</p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Products</h3>
        <p id="totalProducts" class="text-2xl font-bold text-blue-600 mt-2">0</p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Total Customers</h3>
        <p id="totalCustomers" class="text-2xl font-bold text-blue-600 mt-2">0</p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl">
        <h3 class="text-sm text-gray-500">Current Month Sales</h3>
        <p id="monthlySales" class="text-2xl font-bold text-green-600 mt-2">₹0.00</p>
      </div>
    </section>

    <section class="grid md:grid-cols-2 gap-8 mb-8">
      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Sales Overview (Monthly)</h2>
        <canvas id="salesChart"></canvas>
      </div>

      <div class="bg-white p-6 rounded-xl shadow-md">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Top Selling Products</h2>
        <canvas id="topProductChart"></canvas>
      </div>
    </section>

    <section class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-xl font-semibold text-gray-700 mb-4">Recent Transactions</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200">
          <thead class="bg-blue-600 text-white">
            <tr>
              <th class="py-3 px-4 text-left">#</th>
              <th class="py-3 px-4 text-left">Customer</th>
              <th class="py-3 px-4 text-left">Products</th>
              <th class="py-3 px-4 text-left">Amount (₹)</th>
              <th class="py-3 px-4 text-left">Date</th>
            </tr>
          </thead>
          <tbody id="recentTable" class="text-gray-700"></tbody>
        </table>
      </div>
    </section>
  </main>

  <script>
    const API_URL = 'src/opration/reports/summary.php';
    const statusMsg = document.getElementById('statusMsg');
    const recentTable = document.getElementById('recentTable');
    const exportBtn = document.getElementById('exportBtn');
    let salesChart = null;
    let topProductChart = null;
    let latestRecentRows = [];

    function showMessage(message, isError = false) {
      statusMsg.textContent = message;
      statusMsg.className = `mb-4 rounded-lg px-4 py-3 text-sm ${isError ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'}`;
      statusMsg.classList.remove('hidden');
    }

    function hideMessage() {
      statusMsg.classList.add('hidden');
      statusMsg.textContent = '';
    }

    function money(value) {
      return `₹${Number(value || 0).toFixed(2)}`;
    }

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
      }[m]));
    }

    function renderRecent(rows) {
      if (!rows.length) {
        recentTable.innerHTML = '<tr class="border-t"><td colspan="5" class="py-4 px-4 text-center text-gray-500">No transactions yet.</td></tr>';
        return;
      }
      recentTable.innerHTML = rows.map((r, i) => `
        <tr class="border-t">
          <td class="py-3 px-4">${i + 1}</td>
          <td class="py-3 px-4">${escapeHtml(r.customer_name)}</td>
          <td class="py-3 px-4">${escapeHtml(r.product_names || '-')}</td>
          <td class="py-3 px-4">${money(r.grand_total)}</td>
          <td class="py-3 px-4">${(r.sale_date || '').slice(0, 19).replace('T', ' ')}</td>
        </tr>
      `).join('');
    }

    function renderCharts(monthly, topProducts) {
      const monthlyLabels = monthly.map(m => m.sale_month);
      const monthlyValues = monthly.map(m => Number(m.total || 0));

      if (salesChart) salesChart.destroy();
      const salesCtx = document.getElementById('salesChart').getContext('2d');
      salesChart = new Chart(salesCtx, {
        type: 'bar',
        data: {
          labels: monthlyLabels,
          datasets: [{
            label: 'Sales (₹)',
            data: monthlyValues,
            backgroundColor: '#2563EB'
          }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
      });

      const topLabels = topProducts.map(t => t.name);
      const topValues = topProducts.map(t => Number(t.qty || 0));

      if (topProductChart) topProductChart.destroy();
      const topCtx = document.getElementById('topProductChart').getContext('2d');
      topProductChart = new Chart(topCtx, {
        type: 'pie',
        data: {
          labels: topLabels,
          datasets: [{
            data: topValues,
            backgroundColor: ['#2563EB', '#22C55E', '#F59E0B', '#EF4444', '#14B8A6']
          }]
        },
        options: { responsive: true }
      });
    }

    async function loadReport() {
      hideMessage();
      const res = await fetch(API_URL);
      const payload = await res.json();
      if (!payload.success) {
        showMessage(payload.message || 'Failed to load report.', true);
        return;
      }

      const summary = payload.data.summary || {};
      const monthly = payload.data.monthly_sales || [];
      const topProducts = payload.data.top_products || [];
      const recent = payload.data.recent_transactions || [];

      document.getElementById('totalSales').textContent = money(summary.total_sales);
      document.getElementById('totalProducts').textContent = summary.total_products || 0;
      document.getElementById('totalCustomers').textContent = summary.total_customers || 0;
      document.getElementById('monthlySales').textContent = money(summary.monthly_sales);

      renderCharts(monthly, topProducts);
      renderRecent(recent);
      latestRecentRows = recent;
    }

    exportBtn.addEventListener('click', () => {
      if (!latestRecentRows.length) {
        showMessage('No report rows available for export.', true);
        return;
      }
      const header = ['Sale ID', 'Customer', 'Products', 'Amount', 'Date'];
      const csvRows = latestRecentRows.map(r => [
        r.id,
        `"${String(r.customer_name || '').replace(/"/g, '""')}"`,
        `"${String(r.product_names || '').replace(/"/g, '""')}"`,
        Number(r.grand_total || 0).toFixed(2),
        r.sale_date || ''
      ].join(','));
      const csv = [header.join(','), ...csvRows].join('\n');
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `sbmas_report_${new Date().toISOString().slice(0, 10)}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });

    loadReport();
  </script>

</body>
</html>
