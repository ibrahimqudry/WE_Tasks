<?php
session_start();
require_once __DIR__ . '/src/config.php';
require_login(['admin']);

// Fetch employee works
$works = $pdo->query('
    SELECT 
        ew.work_date, 
        u.employee_code AS emp_code,
        u.name AS emp_name,
        u.id AS emp_id,
        GROUP_CONCAT(CONCAT(w.category, ": ", w.item, " (", w.base_grade, ")") SEPARATOR "\n") AS items,
        SUM(w.base_grade) AS total_grade,
        (
            SELECT COALESCE(SUM(w2.base_grade),0)
            FROM employee_work ew2
            JOIN employee_work_items ewi2 ON ewi2.employee_work_id = ew2.id
            JOIN work_catalog w2 ON w2.id = ewi2.work_item_id
            WHERE ew2.employee_id = u.id
        ) AS cumulative_total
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
        sg.grade_date, 
        sup.employee_code AS sup_code,
        sup.name AS sup_name,
        emp.employee_code AS emp_code,
        emp.name AS emp_name,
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

// Set headers for Excel XML (SpreadsheetML) download
// Important: Use legacy Excel MIME + .xls extension to match XML content
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="we_tasks_export_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output Excel XML (SpreadsheetML)
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

// Styles
echo '<Styles>' . "\n";
echo '<Style ss:ID="Header">' . "\n";
echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
echo '<Font ss:Bold="1" ss:Color="#FFFFFF"/>' . "\n";
echo '<Interior ss:Color="#4CAF50" ss:Pattern="Solid"/>' . "\n";
echo '<Borders>' . "\n";
echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '</Borders>' . "\n";
echo '</Style>' . "\n";
echo '<Style ss:ID="Cell">' . "\n";
echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
echo '<Borders>' . "\n";
echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '</Borders>' . "\n";
echo '</Style>' . "\n";
echo '<Style ss:ID="Title">' . "\n";
echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
echo '<Font ss:Bold="1" ss:Size="14"/>' . "\n";
echo '<Interior ss:Color="#E0E0E0" ss:Pattern="Solid"/>' . "\n";
echo '</Style>' . "\n";
echo '<Style ss:ID="Bold">' . "\n";
echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
echo '<Font ss:Bold="1"/>' . "\n";
echo '<Borders>' . "\n";
echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
echo '</Borders>' . "\n";
echo '</Style>' . "\n";
echo '</Styles>' . "\n";

// Worksheet 1: الأعمال
echo '<Worksheet ss:Name="الأعمال">' . "\n";
echo '<Table>' . "\n";

// Title row
echo '<Row ss:Height="25">' . "\n";
echo '<Cell ss:StyleID="Title" ss:MergeAcross="5"><Data ss:Type="String">تقرير الأعمال والدرجات - WE Tasks</Data></Cell>' . "\n";
echo '</Row>' . "\n";
echo '<Row>' . "\n";
echo '<Cell ss:StyleID="Title" ss:MergeAcross="5"><Data ss:Type="String">تاريخ التصدير: ' . date('Y-m-d H:i:s') . '</Data></Cell>' . "\n";
echo '</Row>' . "\n";
echo '<Row></Row>' . "\n";

// Works table header
echo '<Row ss:Height="20">' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">التاريخ</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">رقم العامل</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">اسم الموظف</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">الأعمال المنجزة</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">إجمالي الدرجة</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">إجمالي تراكمي</Data></Cell>' . "\n";
echo '</Row>' . "\n";

// Works data
if (empty($works)) {
    echo '<Row>' . "\n";
    echo '<Cell ss:StyleID="Cell" ss:MergeAcross="5"><Data ss:Type="String">لا توجد أعمال مسجلة</Data></Cell>' . "\n";
    echo '</Row>' . "\n";
} else {
    foreach ($works as $w) {
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($w['work_date'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($w['emp_code'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($w['emp_name'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        $items = str_replace(["\n", "\r"], " | ", $w['items'] ?: 'لا توجد أعمال');
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($items, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Bold"><Data ss:Type="Number">' . (int)($w['total_grade'] ?? 0) . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Bold"><Data ss:Type="Number">' . (int)($w['cumulative_total'] ?? 0) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
    }
}

echo '<Row></Row>' . "\n";
echo '<Row></Row>' . "\n";

// Worksheet 2: التقييمات السلوكية
echo '</Table>' . "\n";
echo '</Worksheet>' . "\n";
echo '<Worksheet ss:Name="التقييمات السلوكية">' . "\n";
echo '<Table>' . "\n";

// Title row
echo '<Row ss:Height="25">' . "\n";
echo '<Cell ss:StyleID="Title" ss:MergeAcross="9"><Data ss:Type="String">التقييمات السلوكية من المشرفين</Data></Cell>' . "\n";
echo '</Row>' . "\n";
echo '<Row>' . "\n";
echo '<Cell ss:StyleID="Title" ss:MergeAcross="9"><Data ss:Type="String">تاريخ التصدير: ' . date('Y-m-d H:i:s') . '</Data></Cell>' . "\n";
echo '</Row>' . "\n";
echo '<Row></Row>' . "\n";

// Grades table header
echo '<Row ss:Height="20">' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">التاريخ</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">رقم المشرف</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">اسم المشرف</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">رقم الموظف</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">اسم الموظف</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">سرعة الاستجابة</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">السلوك والتعاون</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">المتابعة والمسؤولية</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">إجمالي</Data></Cell>' . "\n";
echo '<Cell ss:StyleID="Header"><Data ss:Type="String">إجمالي تراكمي</Data></Cell>' . "\n";
echo '</Row>' . "\n";

// Grades data
if (empty($grades)) {
    echo '<Row>' . "\n";
    echo '<Cell ss:StyleID="Cell" ss:MergeAcross="9"><Data ss:Type="String">لا توجد تقييمات سلوكية</Data></Cell>' . "\n";
    echo '</Row>' . "\n";
} else {
    foreach ($grades as $g) {
        echo '<Row>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($g['grade_date'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($g['sup_code'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($g['sup_name'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($g['emp_code'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . htmlspecialchars($g['emp_name'], ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . (int)$g['punctuality'] . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . (int)$g['teamwork'] . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Cell"><Data ss:Type="Number">' . (int)$g['communication'] . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Bold"><Data ss:Type="Number">' . (int)$g['total_grade'] . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Bold"><Data ss:Type="Number">' . (int)($g['cumulative_total'] ?? 0) . '</Data></Cell>' . "\n";
        echo '</Row>' . "\n";
    }
}

echo '</Table>' . "\n";
echo '</Worksheet>' . "\n";
echo '</Workbook>' . "\n";
