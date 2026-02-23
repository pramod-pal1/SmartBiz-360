<?php
require_once "auth_check.php";
require_role([1]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>User Management | SBMAS</title>
<link rel="stylesheet" href="src/output.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Poppins', sans-serif; }
</style>
</head>

<body class="bg-gray-100 p-10">

<h1 class="text-3xl font-bold text-blue-700 text-center mb-8">
    User Management (Admin)
</h1>

<div id="statusMsg" class="hidden mb-4 rounded-lg px-4 py-3 text-sm"></div>

<div class="bg-white p-6 rounded-xl shadow-xl mb-6">
    <h2 class="text-xl font-semibold text-blue-700 mb-4">Add / Update User</h2>
    <form id="userForm" class="grid md:grid-cols-2 gap-4">
        <input type="hidden" id="userId" value="">
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Name</label>
            <input id="name" type="text" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Email</label>
            <input id="email" type="email" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Phone</label>
            <input id="phone" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Address</label>
            <input id="address" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Role</label>
            <select id="roleId" required class="w-full border border-gray-300 rounded-lg px-3 py-2"></select>
        </div>
        <div>
            <label class="block text-gray-700 font-semibold mb-2">Password</label>
            <input id="password" type="password" class="w-full border border-gray-300 rounded-lg px-3 py-2" placeholder="Required for new user">
        </div>
        <div class="md:col-span-2 flex justify-end gap-3 mt-2">
            <button type="button" id="cancelBtn" class="border border-gray-400 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-100">Cancel</button>
            <button type="submit" id="saveBtn" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save User</button>
        </div>
    </form>
</div>

<div class="bg-white p-6 rounded-xl shadow-xl overflow-x-auto">
    <table class="w-full border border-gray-300">
        <thead class="bg-blue-600 text-white">
            <tr>
                <th class="py-3 px-4">ID</th>
                <th class="py-3 px-4">Name</th>
                <th class="py-3 px-4">Email</th>
                <th class="py-3 px-4">Phone</th>
                <th class="py-3 px-4">Address</th>
                <th class="py-3 px-4">Role</th>
                <th class="py-3 px-4 text-center">Action</th>
            </tr>
        </thead>
        <tbody id="userTable"></tbody>
    </table>
</div>

<script>
const API_BASE = 'src/opration/users';
const userForm = document.getElementById('userForm');
const userTable = document.getElementById('userTable');
const statusMsg = document.getElementById('statusMsg');
const saveBtn = document.getElementById('saveBtn');

function showMessage(message, isError = false) {
    statusMsg.textContent = message;
    statusMsg.className = `mb-4 rounded-lg px-4 py-3 text-sm ${isError ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'}`;
    statusMsg.classList.remove('hidden');
}

function hideMessage() {
    statusMsg.classList.add('hidden');
    statusMsg.textContent = '';
}

function escapeHtml(text) {
    return String(text ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[m]));
}

function resetForm() {
    userForm.reset();
    document.getElementById('userId').value = '';
    saveBtn.textContent = 'Save User';
    document.getElementById('password').placeholder = 'Required for new user';
}

async function loadRoles() {
    const res = await fetch(`${API_BASE}/roles.php`);
    const data = await res.json();
    if (!data.success) {
        showMessage(data.message || 'Unable to load roles.', true);
        return;
    }
    const roleSelect = document.getElementById('roleId');
    roleSelect.innerHTML = '<option value="">Select Role</option>' + (data.data.roles || [])
        .map(r => `<option value="${r.id}">${escapeHtml(r.role_name)}</option>`).join('');
}

function renderUsers(users) {
    if (!users.length) {
        userTable.innerHTML = '<tr class="border-t"><td colspan="7" class="py-4 px-4 text-center text-gray-500">No users found.</td></tr>';
        return;
    }
    userTable.innerHTML = users.map(u => `
        <tr class="border-t">
            <td class="py-3 px-4">${u.id}</td>
            <td class="py-3 px-4">${escapeHtml(u.name)}</td>
            <td class="py-3 px-4">${escapeHtml(u.email)}</td>
            <td class="py-3 px-4">${escapeHtml(u.phone || '-')}</td>
            <td class="py-3 px-4">${escapeHtml(u.address || '-')}</td>
            <td class="py-3 px-4">${escapeHtml(u.role_name || `Role ${u.role_id}`)}</td>
            <td class="py-3 px-4 text-center space-x-2">
                <button data-action="edit" data-id="${u.id}" class="text-blue-600 font-semibold hover:underline">Edit</button>
                <button data-action="delete" data-id="${u.id}" class="text-red-600 font-semibold hover:underline">Delete</button>
            </td>
        </tr>
    `).join('');
}

async function loadUsers() {
    hideMessage();
    const res = await fetch(`${API_BASE}/list.php`);
    const data = await res.json();
    if (!data.success) {
        showMessage(data.message || 'Unable to load users.', true);
        return;
    }
    renderUsers(data.data.users || []);
}

userForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMessage();

    const id = Number(document.getElementById('userId').value || 0);
    const payload = {
        id,
        name: document.getElementById('name').value.trim(),
        email: document.getElementById('email').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        address: document.getElementById('address').value.trim(),
        role_id: Number(document.getElementById('roleId').value || 0),
        password: document.getElementById('password').value
    };

    if (!id && !payload.password) {
        showMessage('Password is required while creating new user.', true);
        return;
    }

    const endpoint = id > 0 ? 'update.php' : 'create.php';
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

    showMessage(data.message || 'Saved successfully.');
    resetForm();
    await loadUsers();
});

document.getElementById('cancelBtn').addEventListener('click', () => {
    resetForm();
    hideMessage();
});

userTable.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;
    const id = Number(btn.dataset.id || 0);
    const action = btn.dataset.action;

    if (action === 'edit') {
        const res = await fetch(`${API_BASE}/get.php?id=${id}`);
        const data = await res.json();
        if (!data.success) {
            showMessage(data.message || 'Unable to fetch user.', true);
            return;
        }
        const user = data.data.user;
        document.getElementById('userId').value = user.id;
        document.getElementById('name').value = user.name || '';
        document.getElementById('email').value = user.email || '';
        document.getElementById('phone').value = user.phone || '';
        document.getElementById('address').value = user.address || '';
        document.getElementById('roleId').value = user.role_id || '';
        document.getElementById('password').value = '';
        document.getElementById('password').placeholder = 'Optional: set only if changing password';
        saveBtn.textContent = 'Update User';
    }

    if (action === 'delete') {
        if (!confirm('Delete this user?')) return;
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
        showMessage(data.message || 'Deleted successfully.');
        await loadUsers();
    }
});

(async () => {
    await loadRoles();
    await loadUsers();
})();
</script>

</body>
</html>
