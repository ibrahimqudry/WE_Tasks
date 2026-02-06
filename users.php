<?php
session_start();
require_once __DIR__ . '/src/config.php';
require_login(['admin']);

$users = $pdo->query('SELECT id, employee_code, name, role, username, password FROM users ORDER BY role, name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>جدول المستخدمين</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body{font-family:Tahoma, Arial;background:#f6f7fb;padding:16px;max-width:1400px;margin:0 auto}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
    .filters{display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
    .filters input,.filters select{flex:1;min-width:200px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
    .filters label{font-weight:500;color:#374151;white-space:nowrap}
    .search-box{position:relative}
    .search-box input{padding-right:40px}
    .search-icon{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#6b7280;pointer-events:none}
    .count-badge{background:#eef2ff;color:#1e3a8a;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:500}
    table{width:100%;border-collapse:collapse;margin-top:8px;font-size:14px}
    th,td{border:1px solid #e5e7eb;padding:10px;text-align:right}
    th{background:#f3f4f6;font-weight:600;position:sticky;top:0;z-index:10}
    tbody tr{cursor:pointer;transition:background 0.2s}
    tbody tr:hover{background:#f9fafb}
    tbody tr.hidden{display:none}
    .no-results{text-align:center;padding:40px;color:#6b7280;font-size:16px}
    .role-badge{display:inline-block;padding:4px 8px;border-radius:4px;font-size:12px;font-weight:500}
    .role-employee{background:#dbeafe;color:#1e40af}
    .role-supervisor{background:#fef3c7;color:#92400e}
    .role-admin{background:#fce7f3;color:#9f1239}
    .nav a{color:#2563eb;text-decoration:none;font-size:14px}
    @media(max-width:768px){
      body{padding:8px}
      .card{padding:12px}
      .filters{flex-direction:column;align-items:stretch}
      .filters input,.filters select{min-width:100%}
      table{font-size:12px}
      th,td{padding:6px 4px}
    }
  </style>
</head>
<body>
  <div class="logo">
    <a href="index.php">
      <img src="assets/logo.png" alt="WE Logo" class="logo-image">
      <div class="logo-subtitle">نظام المهام والدرجات</div>
    </a>
  </div>
  <div class="nav"><a href="admin.php">عودة إلى لوحة المسؤول</a></div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px">
      <h3 style="margin:0">المستخدمون وكلمات المرور</h3>
      <div class="count-badge">
        <span id="resultCount"><?= count($users) ?></span> من <?= count($users) ?> مستخدم
      </div>
    </div>
    
    <div class="filters">
      <div class="search-box" style="flex:2;min-width:250px">
        <input type="text" id="searchInput" placeholder="🔍 ابحث بالاسم، الكود، أو اسم المستخدم..." autocomplete="off">
        <span class="search-icon">🔍</span>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        <label for="roleFilter">الدور:</label>
        <select id="roleFilter">
          <option value="">الكل</option>
          <option value="employee">موظف</option>
          <option value="supervisor">مشرف</option>
          <option value="admin">مسؤول</option>
        </select>
      </div>
      <button onclick="clearFilters()" style="padding:10px 16px;background:#6b7280;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px">
        مسح الفلاتر
      </button>
    </div>
    
    <div class="table-responsive">
    <table id="usersTable">
      <thead>
        <tr>
          <th>الكود</th>
          <th>الاسم</th>
          <th>الدور</th>
          <th>اسم المستخدم</th>
          <th>كلمة المرور</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($users as $u): ?>
          <tr data-code="<?= h(strtolower($u['employee_code'])) ?>" 
              data-name="<?= h(strtolower($u['name'])) ?>" 
              data-username="<?= h(strtolower($u['username'])) ?>" 
              data-role="<?= h($u['role']) ?>">
            <td><?= h($u['employee_code']) ?></td>
            <td><?= h($u['name']) ?></td>
            <td>
              <span class="role-badge role-<?= h($u['role']) ?>">
                <?= h($u['role'] === 'employee' ? 'موظف' : ($u['role'] === 'supervisor' ? 'مشرف' : 'مسؤول')) ?>
              </span>
            </td>
            <td><?= h($u['username']) ?></td>
            <td><code style="background:#f3f4f6;padding:2px 6px;border-radius:4px;font-family:monospace"><?= h($u['password']) ?></code></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div id="noResults" class="no-results hidden">لا توجد نتائج مطابقة للبحث</div>
    <p style="color:#6b7280;margin-top:16px;font-size:13px">ملاحظة أمنية: يُفضَّل استخدام كلمات مرور مُشفرة، لكن حسب الطلب يتم عرضها هنا.</p>
  </div>

  <script>
    const searchInput = document.getElementById('searchInput');
    const roleFilter = document.getElementById('roleFilter');
    const resultCount = document.getElementById('resultCount');
    const noResults = document.getElementById('noResults');
    const rows = document.querySelectorAll('#usersTable tbody tr');
    const totalUsers = rows.length;

    function filterTable() {
      const searchTerm = searchInput.value.toLowerCase().trim();
      const selectedRole = roleFilter.value;
      let visibleCount = 0;

      rows.forEach(row => {
        const code = row.getAttribute('data-code') || '';
        const name = row.getAttribute('data-name') || '';
        const username = row.getAttribute('data-username') || '';
        const role = row.getAttribute('data-role') || '';

        const matchesSearch = !searchTerm || 
          code.includes(searchTerm) || 
          name.includes(searchTerm) || 
          username.includes(searchTerm);

        const matchesRole = !selectedRole || role === selectedRole;

        if (matchesSearch && matchesRole) {
          row.classList.remove('hidden');
          visibleCount++;
        } else {
          row.classList.add('hidden');
        }
      });

      resultCount.textContent = visibleCount;
      
      if (visibleCount === 0) {
        noResults.classList.remove('hidden');
      } else {
        noResults.classList.add('hidden');
      }
    }

    function clearFilters() {
      searchInput.value = '';
      roleFilter.value = '';
      filterTable();
      searchInput.focus();
    }

    searchInput.addEventListener('input', filterTable);
    roleFilter.addEventListener('change', filterTable);
  </script>
</body>
</html>
