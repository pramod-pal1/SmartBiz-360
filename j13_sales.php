<?php
require_once "auth_check.php";
require_role([1, 2]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sales Management | Smart Business Management</title>
  <!-- <script src="https://cdn.tailwindcss.com"></script> -->
   <link rel="stylesheet" href="src/output.css">

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>

<body class="bg-gray-50 flex min-h-screen">

  <!-- Main Content -->
  <main class="flex-1 p-8 overflow-y-auto">
    <header class="flex justify-between items-center mb-8">
      <h1 class="text-3xl font-bold text-gray-800">Sales Management</h1>
      <button id="addSaleBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700">+ Record Sale</button>
    </header>
    <div id="statusMsg" class="hidden mb-4 rounded-lg px-4 py-3 text-sm"></div>

    <!-- Sales Form-->
    <div id="saleForm" class="hidden bg-white shadow-md rounded-xl p-6 mb-8">
      <h2 class="text-xl font-semibold text-blue-600 mb-4">Record a New Sale</h2>
      <form id="form" class="grid md:grid-cols-2 gap-6">
        <input type="hidden" id="saleId" value="">
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Customer</label>
          <select id="customerId" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"></select>
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Product</label>
          <select id="productId" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"></select>
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Quantity</label>
          <input type="number" id="quantity" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Price per Unit (₹)</label>
          <input type="number" step="0.01" id="price" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="md:col-span-2 flex justify-end space-x-3 mt-4">
          <button type="reset" id="cancelBtn" class="border border-gray-400 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-100">Cancel</button>
          <button type="submit" id="saveBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Sale</button>
        </div>
      </form>
    </div>

    <section class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-xl font-semibold text-gray-700 mb-4">Sales Records</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200">
          <thead class="bg-blue-600 text-white">
            <tr>
              <th class="py-3 px-4 text-left">#</th>
              <th class="py-3 px-4 text-left">Customer</th>
              <th class="py-3 px-4 text-left">Products</th>
              <th class="py-3 px-4 text-left">Quantity</th>
              <th class="py-3 px-4 text-left">Total (₹)</th>
              <th class="py-3 px-4 text-left">Date</th>
              <th class="py-3 px-4 text-center">Action</th>
            </tr>
          </thead>
          <tbody id="salesTable" class="text-gray-700"></tbody>
        </table>
      </div>
    </section>
  </main>

  <script>
    const API_BASE = 'src/opration/sales';
    const saleForm = document.getElementById('saleForm');
    const addBtn = document.getElementById('addSaleBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const form = document.getElementById('form');
    const table = document.getElementById('salesTable');
    const statusMsg = document.getElementById('statusMsg');
    const saveBtn = document.getElementById('saveBtn');
    const customerSelect = document.getElementById('customerId');
    const productSelect = document.getElementById('productId');
    const priceInput = document.getElementById('price');
    let productCache = [];

    function showMessage(message, isError = false) {
      statusMsg.textContent = message;
      statusMsg.className = `mb-4 rounded-lg px-4 py-3 text-sm ${isError ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'}`;
      statusMsg.classList.remove('hidden');
    }

    function clearMessage() {
      statusMsg.classList.add('hidden');
      statusMsg.textContent = '';
    }

    function resetForm() {
      form.reset();
      document.getElementById('saleId').value = '';
      saveBtn.textContent = 'Save Sale';
    }

    function formatDateTime(value) {
      if (!value) return '-';
      return value.replace('T', ' ').slice(0, 19);
    }

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
      }[m]));
    }

    async function loadOptions() {
      const res = await fetch(`${API_BASE}/options.php`);
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Failed to load form options.', true);
        return;
      }

      const customers = data.data.customers || [];
      productCache = data.data.products || [];

      customerSelect.innerHTML = '<option value="">Select Customer</option>' +
        customers.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');

      productSelect.innerHTML = '<option value="">Select Product</option>' +
        productCache.map(p => `<option value="${p.id}" data-price="${p.price}">${escapeHtml(p.name)} (Stock: ${p.stock})</option>`).join('');
    }

    function renderSalesRows(sales) {
      if (!sales.length) {
        table.innerHTML = '<tr class="border-t"><td colspan="7" class="py-4 px-4 text-center text-gray-500">No sales records found.</td></tr>';
        return;
      }
      table.innerHTML = sales.map((s, i) => `
        <tr class="border-t">
          <td class="py-3 px-4">${i + 1}</td>
          <td class="py-3 px-4">${escapeHtml(s.customer_name)}</td>
          <td class="py-3 px-4">${escapeHtml(s.product_names || '-')}</td>
          <td class="py-3 px-4">${s.total_qty}</td>
          <td class="py-3 px-4">₹${Number(s.grand_total).toFixed(2)}</td>
          <td class="py-3 px-4">${formatDateTime(s.sale_date)}</td>
          <td class="py-3 px-4 text-center space-x-2">
            <button data-action="edit" data-id="${s.id}" class="text-blue-600 hover:underline">Edit</button>
            <button data-action="delete" data-id="${s.id}" class="text-red-600 hover:underline">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    async function loadSales() {
      clearMessage();
      const res = await fetch(`${API_BASE}/list.php`);
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Failed to load sales.', true);
        return;
      }
      renderSalesRows(data.data.sales || []);
    }

    addBtn.addEventListener('click', () => saleForm.classList.toggle('hidden'));
    cancelBtn.addEventListener('click', () => {
      saleForm.classList.add('hidden');
      resetForm();
      clearMessage();
    });

    productSelect.addEventListener('change', () => {
      const selected = productCache.find(p => Number(p.id) === Number(productSelect.value));
      if (selected) {
        priceInput.value = selected.price;
      }
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearMessage();
      const payload = {
        id: Number(document.getElementById('saleId').value || 0),
        customer_id: Number(customerSelect.value || 0),
        product_id: Number(productSelect.value || 0),
        quantity: Number(document.getElementById('quantity').value || 0),
        unit_price: Number(priceInput.value || 0)
      };
      const endpoint = payload.id > 0 ? 'update.php' : 'create.php';
      const res = await fetch(`${API_BASE}/${endpoint}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Failed to save sale.', true);
        return;
      }

      showMessage(data.message || 'Sale saved.');
      resetForm();
      saleForm.classList.add('hidden');
      await Promise.all([loadSales(), loadOptions()]);
    });

    table.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;

      const id = Number(btn.dataset.id || 0);
      const action = btn.dataset.action;

      if (action === 'edit') {
        const res = await fetch(`${API_BASE}/get.php?id=${id}`);
        const data = await res.json();
        if (!data.success) {
          showMessage(data.message || 'Failed to fetch sale.', true);
          return;
        }
        const sale = data.data.sale;
        const firstItem = (data.data.items || [])[0];
        if (!firstItem) {
          showMessage('No sale item found for this sale.', true);
          return;
        }

        document.getElementById('saleId').value = sale.id;
        customerSelect.value = sale.customer_id;
        productSelect.value = firstItem.product_id;
        document.getElementById('quantity').value = firstItem.quantity;
        priceInput.value = firstItem.unit_price;
        saveBtn.textContent = 'Update Sale';
        saleForm.classList.remove('hidden');
      }

      if (action === 'delete') {
        if (!confirm('Delete this sale record? Stock will be restored.')) return;
        const res = await fetch(`${API_BASE}/delete.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (!data.success) {
          showMessage(data.message || 'Delete failed.', true);
          return;
        }
        showMessage(data.message || 'Sale deleted.');
        await Promise.all([loadSales(), loadOptions()]);
      }
    });

    (async () => {
      await loadOptions();
      await loadSales();
    })();
  </script>

</body>
</html>
