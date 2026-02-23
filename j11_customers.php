<?php
require_once "auth_check.php";
require_role([1, 2]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customer Management | Smart Business Management</title>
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
      <h1 class="text-3xl font-bold text-gray-800">Customer Management</h1>
      <button id="addCustomerBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700">+ Add Customer</button>
    </header>
    <div id="statusMsg" class="hidden mb-4 rounded-lg px-4 py-3 text-sm"></div>

    <!--Customer Form-->
    <div id="customerForm" class="hidden bg-white shadow-md rounded-xl p-6 mb-8">
      <h2 class="text-xl font-semibold text-blue-600 mb-4">Add / Update Customer</h2>
      <form id="form" class="grid md:grid-cols-2 gap-6">
        <input type="hidden" id="customerId" value="">
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Full Name</label>
          <input type="text" id="name" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Email</label>
          <input type="email" id="email" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Phone</label>
          <input type="text" id="phone" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-gray-700 font-semibold mb-2">Address</label>
          <input type="text" id="address" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="md:col-span-2 flex justify-end space-x-3 mt-4">
          <button type="reset" id="cancelBtn" class="border border-gray-400 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-100">Cancel</button>
          <button type="submit" id="saveBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Customer</button>
        </div>
      </form>
    </div>

    <!-- Customer Table -->
    <section class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-xl font-semibold text-gray-700 mb-4">Customer List</h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200">
          <thead class="bg-blue-600 text-white">
            <tr>
              <th class="py-3 px-4 text-left">#</th>
              <th class="py-3 px-4 text-left">Name</th>
              <th class="py-3 px-4 text-left">Email</th>
              <th class="py-3 px-4 text-left">Phone</th>
              <th class="py-3 px-4 text-left">Address</th>
              <th class="py-3 px-4 text-center">Action</th>
            </tr>
          </thead>
          <tbody id="customerTable" class="text-gray-700"></tbody>
        </table>
      </div>
    </section>
  </main>

  <script>
    const API_BASE = 'src/opration/customers';
    const customerForm = document.getElementById('customerForm');
    const addBtn = document.getElementById('addCustomerBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const form = document.getElementById('form');
    const statusMsg = document.getElementById('statusMsg');
    const table = document.getElementById('customerTable');
    const saveBtn = document.getElementById('saveBtn');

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
      document.getElementById('customerId').value = '';
      saveBtn.textContent = 'Save Customer';
    }

    function renderRows(customers) {
      if (!customers.length) {
        table.innerHTML = '<tr class="border-t"><td colspan="6" class="py-4 px-4 text-center text-gray-500">No customers found.</td></tr>';
        return;
      }
      table.innerHTML = customers.map((c, i) => `
        <tr class="border-t">
          <td class="py-3 px-4">${i + 1}</td>
          <td class="py-3 px-4">${escapeHtml(c.name)}</td>
          <td class="py-3 px-4">${escapeHtml(c.email)}</td>
          <td class="py-3 px-4">${escapeHtml(c.phone)}</td>
          <td class="py-3 px-4">${escapeHtml(c.address)}</td>
          <td class="py-3 px-4 text-center space-x-2">
            <button data-action="edit" data-id="${c.id}" class="text-blue-600 hover:underline">Edit</button>
            <button data-action="delete" data-id="${c.id}" class="text-red-600 hover:underline">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    function escapeHtml(text) {
      return String(text ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
      }[m]));
    }

    async function loadCustomers() {
      clearMessage();
      const res = await fetch(`${API_BASE}/list.php`);
      const data = await res.json();
      if (!data.success) {
        showMessage(data.message || 'Failed to load customers.', true);
        return;
      }
      renderRows(data.data.customers || []);
    }

    addBtn.addEventListener('click', () => customerForm.classList.toggle('hidden'));
    cancelBtn.addEventListener('click', () => {
      customerForm.classList.add('hidden');
      resetForm();
      clearMessage();
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearMessage();
      const payload = {
        id: Number(document.getElementById('customerId').value || 0),
        name: document.getElementById('name').value.trim(),
        email: document.getElementById('email').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        address: document.getElementById('address').value.trim()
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
      customerForm.classList.add('hidden');
      await loadCustomers();
    });

    table.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;
      const id = Number(btn.dataset.id || 0);
      const action = btn.dataset.action;

      if (action === 'edit') {
        clearMessage();
        const res = await fetch(`${API_BASE}/get.php?id=${id}`);
        const data = await res.json();
        if (!data.success) {
          showMessage(data.message || 'Failed to fetch customer.', true);
          return;
        }
        const c = data.data.customer;
        document.getElementById('customerId').value = c.id;
        document.getElementById('name').value = c.name;
        document.getElementById('email').value = c.email;
        document.getElementById('phone').value = c.phone;
        document.getElementById('address').value = c.address;
        saveBtn.textContent = 'Update Customer';
        customerForm.classList.remove('hidden');
      }

      if (action === 'delete') {
        if (!confirm('Delete this customer?')) return;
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
        await loadCustomers();
      }
    });

    loadCustomers();
  </script>

</body>
</html>
