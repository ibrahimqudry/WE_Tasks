<?php
session_start();
require_once __DIR__ . '/src/config.php';
require_login(['admin']);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'wipe') {
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $pdo->exec('TRUNCATE TABLE supervisor_grades');
            $pdo->exec('TRUNCATE TABLE employee_work_items');
            $pdo->exec('TRUNCATE TABLE employee_work');
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            $message = 'تم حذف جميع سجلات الأعمال والتقييمات';
        } catch (Exception $e) {
            $message = 'تعذر الحذف: ' . h($e->getMessage());
        }
    }
}

// Fetch employee works with grades
$works = $pdo->query('
    SELECT 
        ew.id, 
        ew.work_date, 
        u.name AS emp_name,
        u.employee_code AS emp_code,
        u.id AS emp_id,
        GROUP_CONCAT(CONCAT(w.category, ": ", w.item, " (", w.base_grade, ")") SEPARATOR "|||") AS items,
        SUM(w.base_grade) AS total_grade,
        (
            SELECT COALESCE(SUM(w2.base_grade),0)
            FROM employee_work ew2
            JOIN employee_work_items ewi2 ON ewi2.employee_work_id = ew2.id
            JOIN work_catalog w2 ON w2.id = ewi2.work_item_id
            WHERE ew2.employee_id = u.id
        ) AS cumulative_grade
    FROM employee_work ew 
    JOIN users u ON u.id = ew.employee_id 
    LEFT JOIN employee_work_items ewi ON ewi.employee_work_id = ew.id 
    LEFT JOIN work_catalog w ON w.id = ewi.work_item_id 
    GROUP BY ew.id 
    ORDER BY ew.work_date DESC, ew.id DESC
')->fetchAll();

// Fetch supervisor grades
$grades = $pdo->query('
    SELECT 
        sg.id, 
        sg.grade_date, 
        sup.name AS sup_name,
        sup.employee_code AS sup_code,
        emp.name AS emp_name,
        emp.employee_code AS emp_code,
        emp.id AS emp_id,
        sg.punctuality, 
        sg.teamwork, 
        sg.communication, 
        (sg.punctuality + sg.teamwork + sg.communication) AS total_grade,
        (
            SELECT COALESCE(SUM(sg2.punctuality + sg2.teamwork + sg2.communication), 0)
            FROM supervisor_grades sg2
            WHERE sg2.employee_id = emp.id
        ) AS cumulative_total
    FROM supervisor_grades sg 
    JOIN users sup ON sup.id = sg.supervisor_id 
    JOIN users emp ON emp.id = sg.employee_id 
    ORDER BY sg.grade_date DESC, sg.id DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>لوحة المسؤول</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body{font-family:Tahoma, Arial;background:#f6f7fb;padding:16px;max-width:1600px;margin:0 auto}
    .top{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin-top:12px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
    table{width:100%;border-collapse:collapse;font-size:14px}
    th,td{border:1px solid #e5e7eb;padding:10px;text-align:right}
    th{background:#f3f4f6;font-weight:600}
    .btn{padding:8px 12px;background:#dc2626;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;transition:background 0.2s}
    .btn:hover{background:#b91c1c}
    .link{padding:8px 12px;background:#2563eb;color:#fff;border:none;border-radius:8px;text-decoration:none;display:inline-block;font-size:14px;transition:background 0.2s}
    .link:hover{background:#1d4ed8}
    .msg{margin-top:8px;color:#065f46;background:#d1fae5;padding:8px;border-radius:8px}
    @media(max-width:768px){
      body{padding:8px}
      .card{padding:12px}
      table{font-size:12px}
      th,td{padding:6px 4px}
      .btn,.link{font-size:12px;padding:6px 10px}
    }
  </style>
</head>
<body>
  <div class="logo">
    <a href="index.php">
      <div class="logo-text">WE</div>
      <div class="logo-subtitle">نظام المهام والدرجات</div>
    </a>
  </div>
  <div class="top">
    <div>لوحة المسؤول</div>
    <div>
      <a class="link" href="users.php">جدول المستخدمين وكلمات المرور</a>
      <a class="link" href="logout.php">خروج</a>
    </div>
  </div>
  <?php if($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>

  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
      <h3>جميع الأعمال المسجلة مع الدرجات</h3>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="export.php" class="link" style="background:#059669">📊 تصدير إلى Excel</a>
        <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف كل السجلات؟ هذا الإجراء لا يمكن التراجع عنه!');" style="margin:0">
          <input type="hidden" name="action" value="wipe">
          <button class="btn btn-danger" type="submit">🗑️ حذف كل الجداول</button>
        </form>
      </div>
    </div>
    <div class="table-responsive" style="margin-top:16px">
    <table>
      <thead>
        <tr>
          <th>التاريخ</th>
          <th>رقم العامل</th>
          <th>اسم الموظف</th>
          <th>الأعمال المنجزة</th>
          <th>إجمالي الدرجة</th>
          <th>إجمالي تراكمي</th>
        </tr>
      </thead>
      <tbody>
        <?php if(empty($works)): ?>
          <tr>
            <td colspan="5" style="text-align:center;color:#6b7280">لا توجد أعمال مسجلة حتى الآن</td>
          </tr>
        <?php else: ?>
          <?php foreach($works as $w): ?>
            <tr>
              <td><?= h($w['work_date']) ?></td>
              <td><?= h($w['emp_code']) ?></td>
              <td><?= h($w['emp_name']) ?></td>
              <td style="max-width:500px;padding:12px">
                <?php if($w['items']): ?>
                  <ul style="margin:0;padding-right:20px;list-style-type:disc;line-height:1.8">
                    <?php 
                    $items = explode('|||', $w['items']);
                    foreach($items as $item): 
                      if(trim($item)):
                    ?>
                      <li style="margin-bottom:4px"><?= h(trim($item)) ?></li>
                    <?php 
                      endif;
                    endforeach; 
                    ?>
                  </ul>
                <?php else: ?>
                  <span style="color:#6b7280">لا توجد أعمال</span>
                <?php endif; ?>
              </td>
              <td style="text-align:center;font-weight:bold;font-size:16px;color:#1e3a8a"><?= (int)($w['total_grade'] ?? 0) ?></td>
              <td style="text-align:center;font-weight:bold;font-size:16px;color:#065f46"><?= (int)($w['cumulative_grade'] ?? 0) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="card">
    <h3>جميع التقييمات السلوكية</h3>
    <div class="table-responsive" style="margin-top:16px">
    <table>
      <thead>
        <tr>
          <th>التاريخ</th>
          <th>رقم المشرف</th>
          <th>اسم المشرف</th>
          <th>رقم الموظف</th>
          <th>اسم الموظف</th>
          <th>سرعة الاستجابة</th>
          <th>السلوك والتعاون</th>
          <th>المتابعة والمسؤولية</th>
          <th>إجمالي</th>
          <th>إجمالي تراكمي</th>
        </tr>
      </thead>
      <tbody>
        <?php if(empty($grades)): ?>
          <tr>
            <td colspan="9" style="text-align:center;color:#6b7280">لا توجد تقييمات سلوكية حتى الآن</td>
          </tr>
        <?php else: ?>
          <?php foreach($grades as $g): ?>
            <tr>
              <td><?= h($g['grade_date']) ?></td>
              <td><?= h($g['sup_code']) ?></td>
              <td><?= h($g['sup_name']) ?></td>
              <td><?= h($g['emp_code']) ?></td>
              <td><?= h($g['emp_name']) ?></td>
              <td style="text-align:center"><?= (int)$g['punctuality'] ?></td>
              <td style="text-align:center"><?= (int)$g['teamwork'] ?></td>
              <td style="text-align:center"><?= (int)$g['communication'] ?></td>
              <td style="text-align:center;font-weight:bold"><?= (int)$g['total_grade'] ?></td>
              <td style="text-align:center;font-weight:bold;color:#065f46"><?= (int)($g['cumulative_total'] ?? 0) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</body>
</html>
