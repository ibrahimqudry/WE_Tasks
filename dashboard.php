<?php
session_start();
require_once __DIR__ . '/src/config.php';
require_login();

$role = $_SESSION['role'];
$name = $_SESSION['name'];
$code = $_SESSION['employee_code'];
$user_id = $_SESSION['user_id'];

// Handle employee work submission
$emp_success = '';
if ($role === 'employee' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['work_date'])) {
    $work_date = $_POST['work_date'] ?: date('Y-m-d');
    $items = $_POST['work_items'] ?? [];
    if (!$items) {
        $emp_success = 'يرجى اختيار الأعمال المنجزة';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO employee_work (employee_id, work_date) VALUES (?, ?)');
            $stmt->execute([$user_id, $work_date]);
            $ew_id = (int)$pdo->lastInsertId();
            $link = $pdo->prepare('INSERT INTO employee_work_items (employee_work_id, work_item_id) VALUES (?, ?)');
            foreach ($items as $item_id) {
                $link->execute([$ew_id, (int)$item_id]);
            }
            $pdo->commit();
            $emp_success = 'تم حفظ الأعمال بنجاح';
        } catch (Exception $e) {
            $pdo->rollBack();
            $emp_success = 'حدث خطأ أثناء الحفظ: ' . h($e->getMessage());
        }
    }
}

// Handle supervisor grading submission
$sup_success = '';
if ($role === 'supervisor' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_date'])) {
    $grade_date = $_POST['grade_date'] ?: date('Y-m-d');
    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $punctuality = (int)($_POST['punctuality'] ?? 0);
    $teamwork = (int)($_POST['teamwork'] ?? 0);
    $communication = (int)($_POST['communication'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    if (!$employee_id) {
        $sup_success = 'يرجى اختيار الموظف';
    } else {
        $stmt = $pdo->prepare('INSERT INTO supervisor_grades (supervisor_id, employee_id, grade_date, punctuality, teamwork, communication, attitude, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user_id, $employee_id, $grade_date, $punctuality, $teamwork, $communication, 0, $notes]);
        $sup_success = 'تم حفظ التقييم السلوكي';
    }
}

// Fetch work catalog for employee multi-select (exclude team leader specific grades)
$work_items = [];
if ($role === 'employee') {
    $work_items = $pdo->query("SELECT id, item, category, base_grade FROM work_catalog WHERE category != 'درجات تخص تيم ليدر المجموعة' ORDER BY category, item")->fetchAll();
}

// Fetch supervised team
$team = [];
if ($role === 'supervisor') {
    $stmt = $pdo->prepare('SELECT id, name, employee_code FROM users WHERE supervisor_id = ? AND role = "employee" ORDER BY name');
    $stmt->execute([$user_id]);
    $team = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>لوحة التحكم</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    body{font-family:Tahoma, Arial;background:#f6f7fb;padding:16px;max-width:1400px;margin:0 auto}
    .top{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
    .badge{background:#eef2ff;color:#1e3a8a;padding:6px 10px;border-radius:999px;font-size:13px}
    .grid{display:grid;grid-template-columns:1fr;gap:16px;margin-top:16px}
    @media(min-width:900px){.grid{grid-template-columns:1fr 1fr}}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
    .title{font-size:18px;margin-bottom:10px;font-weight:600}
    label{display:block;margin-top:8px;margin-bottom:6px;font-weight:500}
    input,select,textarea{width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
    .muti{height:180px;min-height:180px}
    .btn{margin-top:10px;padding:10px 14px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;transition:background 0.2s}
    .btn:hover{background:#1d4ed8}
    .success{color:#065f46;background:#d1fae5;padding:8px;border-radius:8px;margin:8px 0}
    .warn{color:#b45309;background:#fef3c7;padding:8px;border-radius:8px;margin:8px 0}
    .nav{margin-top:8px}
    .nav a{color:#2563eb;text-decoration:none;margin-left:8px;font-size:14px}
    @media(max-width:640px){
      body{padding:8px}
      .card{padding:12px}
      .title{font-size:16px}
      .muti{height:150px;min-height:150px}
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
    <div>
      <div class="badge" style="font-size:16px;padding:10px 16px;margin-bottom:8px">
        <strong>الاسم:</strong> <?= h($name) ?> | <strong>رقم العامل:</strong> <?= h($code) ?>
      </div>
      <div class="badge">الدور: <?= h($role === 'employee' ? 'موظف' : ($role === 'supervisor' ? 'مشرف' : 'مسؤول')) ?></div>
    </div>
    <div class="nav">
      <?php if ($role === 'admin'): ?>
        <a href="admin.php">لوحة المسؤول</a> | 
      <?php endif; ?>
      <a href="logout.php">خروج</a>
    </div>
  </div>

  <div class="grid">
    <?php if ($role === 'employee'): ?>
    <div class="card">
      <div class="title">نموذج تسجيل أعمال الموظف</div>
      <div style="background:#f3f4f6;padding:12px;border-radius:8px;margin-bottom:16px">
        <strong>الاسم:</strong> <?= h($name) ?><br>
        <strong>رقم العامل:</strong> <?= h($code) ?>
      </div>
      <?php if($emp_success): ?><div class="success"><?= h($emp_success) ?></div><?php endif; ?>
      <form method="post">
        <label>التاريخ</label>
        <input type="date" name="work_date" value="<?= date('Y-m-d') ?>" required>
        <label>الأعمال المنجزة حسب الفئة (اختيار متعدد)</label>
        <?php 
          $current_category = '';
          $isFirstCategory = true;
          foreach($work_items as $wi): 
            if ($current_category !== $wi['category']):
              if ($current_category !== ''): ?>
                </select>
              <?php endif; ?>
              <label style="margin-top:12px"><?= h($wi['category']) ?></label>
              <select class="muti" name="work_items[]" multiple <?= $isFirstCategory ? 'required' : '' ?> size="15">
              <?php 
              $current_category = $wi['category'];
              $isFirstCategory = false;
            endif;
          ?>
            <option value="<?= (int)$wi['id'] ?>" title="<?= h($wi['item']) ?>"><?= h($wi['item']) ?></option>
          <?php endforeach; ?>
          <?php if ($current_category !== ''): ?>
            </select>
          <?php endif; ?>
        <div style="margin-top:8px;font-size:12px;color:#6b7280">
          💡 اضغط Ctrl (Windows) أو Cmd (Mac) للاختيار المتعدد
        </div>
        <button class="btn" type="submit" style="margin-top:12px">حفظ الأعمال</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($role === 'supervisor'): ?>
    <div class="card">
      <div class="title">تقييم سلوكي للموظفين</div>
      <div style="background:#f3f4f6;padding:12px;border-radius:8px;margin-bottom:16px">
        <strong>الاسم:</strong> <?= h($name) ?><br>
        <strong>رقم المشرف:</strong> <?= h($code) ?>
      </div>
      <?php if($sup_success): ?><div class="success"><?= h($sup_success) ?></div><?php endif; ?>
      <?php if(empty($team)): ?><div class="warn">لا توجد قائمة فريق مرتبطة بك حتى الآن.</div><?php endif; ?>
      <form method="post">
        <label>التاريخ</label>
        <input type="date" name="grade_date" value="<?= date('Y-m-d') ?>" required>
        <label>الموظف من فريقك</label>
        <select name="employee_id" required>
          <option value="">— اختر الموظف —</option>
          <?php foreach($team as $m): ?>
            <option value="<?= (int)$m['id'] ?>"><?= h($m['name']) ?> (<?= h($m['employee_code']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <div style="margin-top:16px;padding:12px;background:#fef3c7;border-radius:8px">
          <strong>التقييمات السلوكية (1-10):</strong>
        </div>
        <label>سرعة الاستجابة والالتزام بالتواجد أثناء فترات الأزمات (1-10)</label>
        <input type="number" name="punctuality" min="1" max="10" value="8" required>
        <label>السلوك الجيد والبناء والتعاون مع الزملاء (1-10)</label>
        <input type="number" name="teamwork" min="1" max="10" value="8" required>
        <label>المتابعة والتنسيق والتفكير وتحمل المسؤولية (1-10)</label>
        <input type="number" name="communication" min="1" max="10" value="8" required>
        <label>ملاحظات</label>
        <textarea name="notes" rows="3" placeholder="ملاحظات اختيارية"></textarea>
        <button class="btn" type="submit">حفظ التقييم</button>
      </form>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="title">سجل أحدث الإدخالات</div>
      <?php if ($role === 'employee'): ?>
        <?php
        $rows = $pdo->prepare('SELECT ew.id, ew.work_date, GROUP_CONCAT(CONCAT(ws.category, ": ", ws.item, " (", ws.base_grade, ")") SEPARATOR "|||") AS items FROM employee_work ew JOIN employee_work_items ewi ON ewi.employee_work_id = ew.id JOIN work_catalog ws ON ws.id = ewi.work_item_id WHERE ew.employee_id = ? GROUP BY ew.id ORDER BY ew.work_date DESC, ew.id DESC LIMIT 10');
        $rows->execute([$user_id]);
        $list = $rows->fetchAll();
        ?>
        <?php if(empty($list)): ?>
          <div class="warn">لا توجد مدخلات حتى الآن.</div>
        <?php else: ?>
          <?php foreach($list as $r): ?>
            <div style="margin-bottom:16px;padding:12px;background:#f9fafb;border-radius:8px;border-right:3px solid #2563eb">
              <div style="font-weight:bold;margin-bottom:8px;color:#1e3a8a"><?= h($r['work_date']) ?></div>
              <ul style="margin:0;padding-right:20px;list-style-type:disc">
                <?php 
                $items = explode('|||', $r['items']);
                foreach($items as $item): 
                  if(trim($item)):
                ?>
                  <li style="margin-bottom:4px;line-height:1.6"><?= h(trim($item)) ?></li>
                <?php 
                  endif;
                endforeach; 
                ?>
              </ul>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php else: ?>
        <?php
        $rows = $pdo->prepare('SELECT sg.grade_date, u.name AS emp_name, sg.punctuality, sg.teamwork, sg.communication, sg.attitude FROM supervisor_grades sg JOIN users u ON u.id = sg.employee_id WHERE sg.supervisor_id = ? ORDER BY sg.grade_date DESC, sg.id DESC LIMIT 10');
        $rows->execute([$user_id]);
        $list = $rows->fetchAll();
        ?>
        <?php if(empty($list)): ?>
          <div class="warn">لا توجد تقييمات حديثة.</div>
        <?php else: ?>
          <ul>
          <?php foreach($list as $r): ?>
            <li><?= h($r['grade_date']) ?> — <?= h($r['emp_name']) ?> | P:<?= (int)$r['punctuality'] ?> T:<?= (int)$r['teamwork'] ?> C:<?= (int)$r['communication'] ?> A:<?= (int)$r['attitude'] ?></li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
