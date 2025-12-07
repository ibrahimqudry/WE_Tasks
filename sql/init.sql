-- MySQL initialization script for WE Tasks
CREATE DATABASE IF NOT EXISTS we_tasks CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE we_tasks;

DROP TABLE IF EXISTS supervisor_grades;
DROP TABLE IF EXISTS employee_work_items;
DROP TABLE IF EXISTS employee_work;
DROP TABLE IF EXISTS work_catalog;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  role ENUM('employee','supervisor','admin') NOT NULL,
  username VARCHAR(64) NOT NULL UNIQUE,
  password VARCHAR(128) NOT NULL,
  supervisor_id INT NULL,
  CONSTRAINT fk_supervisor FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE work_catalog (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item VARCHAR(255) NOT NULL,
  category VARCHAR(128) NOT NULL,
  base_grade INT NOT NULL DEFAULT 10
);

CREATE TABLE employee_work (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  work_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_emp_work_user FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE employee_work_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_work_id INT NOT NULL,
  work_item_id INT NOT NULL,
  CONSTRAINT fk_ewi_work FOREIGN KEY (employee_work_id) REFERENCES employee_work(id) ON DELETE CASCADE,
  CONSTRAINT fk_ewi_item FOREIGN KEY (work_item_id) REFERENCES work_catalog(id) ON DELETE CASCADE
);

CREATE TABLE supervisor_grades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supervisor_id INT NOT NULL,
  employee_id INT NOT NULL,
  grade_date DATE NOT NULL,
  punctuality TINYINT NOT NULL,
  teamwork TINYINT NOT NULL,
  communication TINYINT NOT NULL,
  attitude TINYINT NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_grade_supervisor FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_grade_employee FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin user
INSERT INTO users (employee_code, name, role, username, password) VALUES
('ADMIN','Administrator','admin','admin','admin015');

-- Supervisors (Team Leads) - must be inserted first with random passwords
INSERT INTO users (employee_code, name, role, username, password) VALUES
('106964','محمد عبد الصبور عبده','supervisor','106964','we847'),
('106096','م روماني جوزيف محروس','supervisor','106096','we392'),
('114463','م مصطفى عادل مصطفى','supervisor','114463','we615'),
('106126','محمد احمد نور الدين','supervisor','106126','we728'),
('106125','أحمد محمد شكرى عبدالخالق','supervisor','106125','we534'),
('109259','م مصطفى رشاد علي','supervisor','109259','we961'),
('106961','م محمد سلامة محمد','supervisor','106961','we273');

-- Insert all employees first (without supervisor_id) with random passwords
INSERT INTO users (employee_code, name, role, username, password) VALUES
-- Employees under Supervisor 106964 (محمد عبد الصبور عبده)
('95261','عبد الحميد محمد محمود أحمد','employee','95261','we124'),
('109931','أحمد يوسف الصاوى عبد الصادق','employee','109931','we456'),
('110609','عماد أحمد رضوان محمد','employee','110609','we789'),
('83460','ياسر محمد الصادق حامد محمود','employee','83460','we234'),
('113197','طه عيد عبد الرازق محمد','employee','113197','we567'),
('103574','محمود محمد ربيع محمد','employee','103574','we890'),
('73778','سيد بدرى إسماعيل سالم','employee','73778','we345'),
('83327','صلاح محمد عبد العزيز عبد الصمد','employee','83327','we678'),
('83459','ماهر محمود طاهر أحمد','employee','83459','we901'),
-- Employees under Supervisor 106096 (م روماني جوزيف محروس)
('105530','احمد فاوی محمد امبابی','employee','105530','we112'),
('109925','احمد ابراهيم الدسوقى','employee','109925','we223'),
('103575','محمود سيد محمود بصری','employee','103575','we334'),
('110414','مصطفي فتحي سيد','employee','110414','we445'),
('83351','شاذلی منصور مرسی','employee','83351','we556'),
-- Employees under Supervisor 114463 (م مصطفى عادل مصطفى)
('83376','عبده محمود محمد','employee','83376','we667'),
('113198','احمد صالح عبد الله','employee','113198','we778'),
('104471','سعودی محمد عبد الهادي','employee','104471','we889'),
('111822','يوسف محمد سيد','employee','111822','we990'),
('103426','اشرف محمد عبد الهادي','employee','103426','we101'),
-- Employees under Supervisor 106126 (محمد احمد نور الدين)
('106122','محمود سيد أحمد على حسنين','employee','106122','we202'),
('109923','محمد صالح على أحمد','employee','109923','we303'),
('109930','حسين سعد الدين موسى فضل','employee','109930','we404'),
('106124','يوسف طلال محمد کمال الدين شحات','employee','106124','we505'),
('83321','إبراهيم فرح سعيد أحمد','employee','83321','we606'),
('106129','محمد دمرداش محمد أحمد','employee','106129','we707'),
-- Employees under Supervisor 106125 (أحمد محمد شكرى عبدالخالق)
('106123','محمد أحمد عبدالنبي أحمد','employee','106123','we808'),
('112087','محمود خلف الله محمد مرسی','employee','112087','we909'),
('106121','عبد العظيم کلشانی سیدی محمد','employee','106121','we010'),
('83318','محمد عبد الرازق زين العابدين مصطفى','employee','83318','we111'),
-- Employees under Supervisor 109259 (م مصطفى رشاد علي)
('109922','أحمد جداوی صدیق شندی','employee','109922','we212'),
('109927','محمد حجاج أبو الوفا عبد الله','employee','109927','we313'),
('83320','مصطفى محمد حسين عامر','employee','83320','we414'),
-- Employees under Supervisor 106961 (م محمد سلامة محمد)
('105408','يوسف شعبان عطية حسانين','employee','105408','we515'),
('106960','عادل عطا محمد على','employee','106960','we616'),
('109921','محمود فوزى عبدالله عطية الله','employee','109921','we717'),
('109932','ناصر أنور مرزوق بلال','employee','109932','we818'),
('109924','محمد إسماعيل عبد الحميد جبريل','employee','109924','we919');

-- Now update supervisor_id for each group
-- Employees under Supervisor 106964 (محمد عبد الصبور عبده)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='106964' LIMIT 1)
WHERE employee_code IN ('95261','109931','110609','83460','113197','103574','73778','83327','83459');

-- Employees under Supervisor 106096 (م روماني جوزيف محروس)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='106096' LIMIT 1)
WHERE employee_code IN ('105530','109925','103575','110414','83351');

-- Employees under Supervisor 114463 (م مصطفى عادل مصطفى)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='114463' LIMIT 1)
WHERE employee_code IN ('83376','113198','104471','111822','103426');

-- Employees under Supervisor 106126 (محمد احمد نور الدين)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='106126' LIMIT 1)
WHERE employee_code IN ('106122','109923','109930','106124','83321','106129');

-- Employees under Supervisor 106125 (أحمد محمد شكرى عبدالخالق)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='106125' LIMIT 1)
WHERE employee_code IN ('106123','112087','106121','83318');

-- Employees under Supervisor 109259 (م مصطفى رشاد علي)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='109259' LIMIT 1)
WHERE employee_code IN ('109922','109927','83320');

-- Employees under Supervisor 106961 (م محمد سلامة محمد)
UPDATE users SET supervisor_id = (SELECT id FROM users WHERE employee_code='106961' LIMIT 1)
WHERE employee_code IN ('105408','106960','109921','109932','109924');

-- Seed work catalog with all tasks from the task sheet
-- اعمال نحاس (Copper works)
INSERT INTO work_catalog (item, category, base_grade) VALUES
('اصلاح من (2-1) اعطال الشبكة الارضية النحاسية بالقياسات او التنمير وبدون اعمال لحامات','اعمال نحاس',6),
('اصلاح من (5-3) اعطال الشبكة الارضية النحاسية بالقياسات او التنمير وبدون اعمال لحامات','اعمال نحاس',10),
('تحديد وحصر أعطال الكوابل باستخدام اجهزة القياس والكابل Locator ما بين الكابينه والبكس وعمل علامه لتحديد العطل عن طريق الاسبرى او ال gis وارساله لرئيس القسم المختص','اعمال نحاس',4),
('عمل لحام حرارى سعة 10: 50 جوز شاملة اعمال الحفر + كونيكتور فقط )','اعمال نحاس',5),
('اغلاق وصله لحام حراری سعه 10 : 50 جوز شامله الحفر لاستخراج اللحامات','اعمال نحاس',4),
('عمل لحام حرارى سعة 100 200 جوز شاملة اعمال الحفر + كونيكتور فقط )','اعمال نحاس',7),
('اغلاق وصله لحام حراری سعه 100 : 200 جوز شامله الحفر لاستخراج اللحامات','اعمال نحاس',5),
('عمل لحام حرارى سعة 250 400 جوز شاملة اعمال الحفر + كونيكتور فقط )','اعمال نحاس',10),
('اغلاق وصله لحام حراری سعه 250 : 400 جوز شامله الحفر لاستخراج اللحامات','اعمال نحاس',6),
('انشاء او تغيير بكس سعة 10 : 30 شامله تدبيس الكونيكتور وتثبيت راس البكس شامله اعمال سحب الكربه من تحت البكس والخوصه واعمال الحفر','اعمال نحاس',7),
('انشاء او تغيير بكس سعة 50 : 200 شامله تدبيس الكونيكتور وتثبيت راس البكس شامله اعمال سحب الكربه من تحت البكس والخوصه واعمال الحفر','اعمال نحاس',8),
('تثبيت خوصة ( طلعه البكس ) بالمسامير والفيشر عن طريق الشنيور','اعمال نحاس',4),
('تغير الامشاط التالفه فى الكابينه النحاس + الامسان','اعمال نحاس',7),
('اختبار اعمال روتين تست عزل واستمراريه لخطوط النحاس رئيسي وثانوى','اعمال نحاس',5),
('اعمال تنمير','اعمال نحاس',6);

-- اعمال فايبر (Fiber works)
INSERT INTO work_catalog (item, category, base_grade) VALUES
('تجميع وتحديث بيانات ووضع وتعديل الشيتات داخل الباسيفات او ال MMR','اعمال فايبر',4),
('ترکیب دائره او برج محمول او تحول رقمى عن طريق تجربه المسار في السنترال والباسيف وتسليم عند العميل','اعمال فايبر',6),
('تبتيش وتوصيل Splitter على البورت شامل التوصيل من GPON الى main الى sub الى البوكس','اعمال فايبر',5),
('تزويد فرعات الفيبر لفك المتعذرات وجاهزيه محطات المحمول التحول الرقمى كباين الامسان وما يستجد من اعمال ( end to end )','اعمال فايبر',8),
('قياس وتحديد عطل البور لوسيس وإصلاح العطل للوحدات من تغيير بورت او تغییر باتش کورد او تنظيف الكابلر','اعمال فايبر',8),
('صيانه لل MMR','اعمال فايبر',7),
('صيانه الباسيف','اعمال فايبر',9),
('اصلاح عدد لحام فرعات الفيبر شامل اعمال التجهيز واللحامات','اعمال فايبر',8),
('اصلاح عطل او اكثر FTTH من ال GPON الى البوكس شامل التجربه','اعمال فايبر',7),
('اصلاح دوائر وابراج المحمول والتحول الرقمى وكبائن اميسان خارج الخدمة','اعمال فايبر',10),
('صيانه كبائن FTTH','اعمال فايبر',9),
('صياانه بوكسيات FTTH','اعمال فايبر',8),
('تسليم مواقع FTTS من طرف كابل او فرعات بالموقع','اعمال فايبر',7),
('استلام دوائر اتاحه ومواقع محمول من قطاع تنفيذ الشبكات','اعمال فايبر',7),
('استلام کابینه main شامل اعمال التجربه من ال GPON الى الى main ومن ال main حتى ال sub','اعمال فايبر',10),
('استلام بوكسيات ثانوی FTTH شامل التجربه من sub الى البوكس','اعمال فايبر',8),
('استلام وقياسات على اعمال الروتين تست واختبارات الخطوط من الشركة المنفذة فقد استمراريه ) بنسبة 100% من الفرعات لاعمال الصيانه ورفع الكفاءة','اعمال فايبر',10),
('استلام بوكسيات صواعد FTTH شامل التجربه وبالدور الواحد','اعمال فايبر',8);

-- اشرافية وادارية (Supervisory and administrative)
INSERT INTO work_catalog (item, category, base_grade) VALUES
('عمل المعاينات باشكالها','اشرافية وادارية',5),
('مأموريات لصرف المهمات واستخراج التصاريح','اشرافية وادارية',5),
('تخطيط اعمال تزويد الشبكه الثانويه لفك المتعزرات','اشرافية وادارية',7),
('الاشراف على اعمال المرافق الأخرى','اشرافية وادارية',5),
('الاشراف على اعمال سحب الكوابل من قبل الشركات','اشرافية وادارية',5),
('الاشراف على اعمال صيانة وتركيب غرف GRP','اشرافية وادارية',5),
('الاشراف على الاعمال المدنيه للشركات من اعمال الحفر ورمى كوابل ومعايرة وسحب في المواسير ووضع منسوب الرمل وشريط التحذير','اشرافية وادارية',6),
('إعداد مقايسات','اشرافية وادارية',8),
('مراجعة مستخلصات','اشرافية وادارية',10),
('مرور مع التفتيش','اشرافية وادارية',5);

-- درجات تخص تيم ليدر المجموعة (Team leader specific grades) - Only for supervisors
INSERT INTO work_catalog (item, category, base_grade) VALUES
('سرعة الاستجابة والالتزام بالتواجد اثناء فترات الازمات اتلافات - سرقات)','درجات تخص تيم ليدر المجموعة',10),
('السلوك الجيد والبناء والتعاون مع الزملاء بالقسم والدعم','درجات تخص تيم ليدر المجموعة',10),
('المتابعة والتنسيق والتفكير وتحمل المسؤولية لادارة عمليات اليوم','درجات تخص تيم ليدر المجموعة',10);

-- Done
