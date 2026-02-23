<?php
require_once "auth_check.php";
require_role([1, 2]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Products & Inventory | Smart Business Management</title>
  <!-- <script src="https://cdn.tailwindcss.com"></script> -->
   <link rel="stylesheet" href="src/output.css">

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>

<body class="bg-gray-50 flex min-h-screen">

  <!--Main Content -->
  <main class="flex-1 p-8 overflow-y-auto">
    <header class="flex justify-between items-center mb-8">
      <h1 class="text-3xl font-bold text-gray-800">Product & Inventory Management</h1>
      <button id="addProductBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700">+ Add Product</button>
    </header>
    <div id="statusMsg" class="hidden mb-4 rounded-lg px-4 py-3 text-sm"></div>

    <!--Product Form-->
    <div id="productForm" class="hidden bg-white shadow-md rounded-xl p-6 mb-8">
      <h2 class="text-xl font-semibold text-blue-600 mb-4">Add / Update Product</h2>
      <form id="form" class="grid md:grid-cols-2 gap-6">
        <input type="hidden" id="productId" value="">
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Product Name</label>
          <input type="text" id="productName" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Category</label>
          <input type="text" id="category" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Price (₹)</label>
          <input type="number" id="price" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Stock Quantity</label>
          <input type="number" id="stock" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="md:col-span-2 flex justify-end space-x-3 mt-4">
          <button type="reset" id="cancelBtn" class="border border-gray-400 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-100">Cancel</button>
          <button type="submit" id="saveBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Product</button>
        </div>
      </form>
    </div>

    <!--Product Table -->
    <section class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-xl font-semibold text-gray-700 mb-4">Product List</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200">
          <thead class="bg-blue-600 text-white">
            <tr>
              <th class="py-3 px-4 text-left">#</th>
              <th class="py-3 px-4 text-left">Product Name</th>
              <th class="py-3 px-4 text-left">Category</th>
              <th class="py-3 px-4 text-left">Price (₹)</th>
              <th class="py-3 px-4 text-left">Stock</th>
              <th class="py-3 px-4 text-center">Action</th>
            </tr>
          </thead>
          <tbody id="productTable" class="text-gray-700"></tbody>
        </table>
      </div>
    </section>
  </main>

  <script>
    const API_BASE = 'src/opration/products';
    const formContainer = document.getElementById('productForm');
    const addBtn = document.getElementById('addProductBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const form = document.getElementById('form');
    const table = document.getElementById('productTable');
    const saveBtn = document.getElementById('saveBtn');
    const statusMsg = document.getElementById('statusMsg');

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
      }[m]));
    }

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
      document.getElementById('productId').value = '';
      saveBtn.textContent = 'Save Product';
    }

    function renderRows(products) {
      if (!products.length) {
        table.innerHTML = '<tr class="border-t"><td colspan="6" class="py-4 px-4 text-center text-gray-500">No products found.</td></tr>';
        return;
      }
      table.innerHTML = products.map((p, i) => `
        <tr class="border-t">
          <td class="py-3 px-4">${i + 1}</td>
          <td class="py-3 px-4">${escapeHtml(p.name)}</td>
          <td class="py-3 px-4">${escapeHtml(p.category)}</td>
          <td class="py-3 px-4">₹${Number(p.price).toFixed(2)}</td>
          <td class="py-3 px-4">${p.stock}</td>
          <td class="py-3 px-4 text-center space-x-2">
            <button data-action="edit" data-id="${p.id}" class="text-blue-600 hover:underline">Edit</button>
            <button data-action="delete" data-id="${p.id}" class="text-red-600 hover:underline">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    async function loadProducts() {
      clearMessage();
      const res = await fetch(`${API_BASE}/list.php`);
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Failed to load products.', true);
        return;
      }
      renderRows(data.data.products || []);
    }

    addBtn.addEventListener('click', () => {
      formContainer.classList.toggle('hidden');
    });
    cancelBtn.addEventListener('click', () => {
      formContainer.classList.add('hidden');
      resetForm();
      clearMessage();
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearMessage();
      const payload = {
        id: Number(document.getElementById('productId').value || 0),
        name: document.getElementById('productName').value.trim(),
        category: document.getElementById('category').value.trim(),
        price: Number(document.getElementById('price').value || 0),
        stock: Number(document.getElementById('stock').value || 0)
      };

      const endpoint = payload.id > 0 ? 'update.php' : 'create.php';
      const res = await fetch(`${API_BASE}/${endpoint}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Request failed.', true);
        return;
      }

      showMessage(data.message || 'Saved.');
      resetForm();
      formContainer.classList.add('hidden');
      await loadProducts();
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
          showMessage(data.message || 'Failed to fetch product.', true);
          return;
        }
        const p = data.data.product;
        document.getElementById('productId').value = p.id;
        document.getElementById('productName').value = p.name;
        document.getElementById('category').value = p.category;
        document.getElementById('price').value = p.price;
        document.getElementById('stock').value = p.stock;
        saveBtn.textContent = 'Update Product';
        formContainer.classList.remove('hidden');
      }

      if (action === 'delete') {
        if (!confirm('Delete this product?')) return;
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
        showMessage(data.message || 'Deleted.');
        await loadProducts();
      }
    });

    loadProducts();
  </script>

</body>
</html>
