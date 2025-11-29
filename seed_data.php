<?php
// seed_data.php - سكريبت توليد بيانات وهمية يمنية للنظام
require_once __DIR__ . '/config/database.php';

// زيادة وقت التنفيذ لتجنب الانقطاع
set_time_limit(300);

echo "<h1>بدء توليد البيانات الوهمية... 🚀</h1>";

try {
    $pdo = getDatabaseConnection();
    
    // ==========================================
    // 1. بيانات المصدر (Yemeni Data Source)
    // ==========================================
    
    $firstNames = [
        'محمد', 'أحمد', 'علي', 'صالح', 'عبدالله', 'عمر', 'يحيى', 'إبراهيم', 'يوسف', 'حمزة',
        'خالد', 'سعيد', 'ناصر', 'فهد', 'سلطان', 'عبدالرحمن', 'عبدالملك', 'حسين', 'حسن', 'عمار',
        'ياسر', 'وليد', 'ماجد', 'سامي', 'فؤاد', 'نبيل', 'توفيق', 'مراد', 'جمال', 'كمال',
        'مروان', 'أيمن', 'صادق', 'عادل', 'عبده', 'قاسم', 'محمود', 'مصطفى', 'هاشم', 'وضاح',
        'أسامة', 'بسام', 'جلال', 'حاتم', 'رامي', 'زياد', 'طارق', 'عصام', 'غسان', 'لؤي'
    ];

    $lastNames = [
        'العمري', 'اليوسفي', 'العولقي', 'اليافعي', 'الصنعاني', 'العدني', 'التعزي', 'الحضرمي', 'البيضاني', 'المهلا',
        'الشميري', 'القدسي', 'الرياشي', 'الهمداني', 'الحيمي', 'الحبيشي', 'المقطري', 'الذبحاني', 'الشرعبي', 'العريقي',
        'الزبيدي', 'العطاس', 'بافقيه', 'بن لادن', 'الاحمر', 'الارياني', 'المؤيد', 'الشامي', 'الوزير', 'المتوكل',
        'الجوفي', 'المأربي', 'الصبيحي', 'الكثيري', 'المهري', 'السقطري', 'الحدي', 'الضالعي', 'الردفاني', 'الجابري',
        'العوبثاني', 'بايزيد', 'العماد', 'الحكيمي', 'نعمان', 'ثابت', 'قاسم', 'سعيد', 'ناجي', 'غانم'
    ];

    $cities = [
        'صنعاء', 'عدن', 'تعز', 'الحديدة', 'إب', 'المكلا', 'ذمار', 'عمران', 'صعدة', 'حجة',
        'البيضاء', 'عتق', 'سيئون', 'مأرب', 'الغيضة', 'زنجبار', 'الحوطة', 'يريم', 'زبيد', 'الشحر'
    ];

    $streets = [
        'شارع الستين', 'شارع السبعين', 'شارع حدة', 'شارع الزبيري', 'شارع تعز', 'شارع المطار', 'حي الأصبحي', 'حي الصافية',
        'كريتر', 'المنصورة', 'الشيخ عثمان', 'المعلا', 'التواهي', 'خور مكسر', 'دار سعد', 'البريقة',
        'شارع جمال', 'حوض الأشراف', 'المسبح', 'وادي القاضي', 'عصيفرة', 'بير باشا', 'صينة', 'المرور'
    ];

    $notes = [
        'عميل مميز ودفعاته منتظمة.', 'يحتاج لمتابعة دورية.', 'لديه نظام طاقة شمسية كبير.', 'يفضل التواصل عبر واتساب.',
        'يسكن في منطقة نائية.', 'صاحب مزرعة.', 'مدير شركة تجارية.', 'مهندس سابق.', 'دقيق جداً في المواعيد.', 'عميل جديد.'
    ];

    // ==========================================
    // 2. إضافة 50 عميل (Clients)
    // ==========================================
    
    echo "<h3>👤 جاري إضافة 50 عميل...</h3>";
    
    $stmt = $pdo->prepare("INSERT INTO clients (name, phone, email, address, city, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $clientIds = [];

    for ($i = 0; $i < 50; $i++) {
        $name = $firstNames[array_rand($firstNames)] . ' ' . $lastNames[array_rand($lastNames)];
        // توليد رقم يمني حقيقي (77, 73, 71, 70)
        $prefixes = ['77', '73', '71', '70'];
        $phone = '+967' . $prefixes[array_rand($prefixes)] . rand(1000000, 9999999);
        $email = 'user' . rand(1000, 9999) . '@example.com';
        $city = $cities[array_rand($cities)];
        $address = $streets[array_rand($streets)] . '، ' . $city;
        $note = $notes[array_rand($notes)];

        $stmt->execute([$name, $phone, $email, $address, $city, $note]);
        $clientIds[] = $pdo->lastInsertId();
    }
    echo "✅ تم إضافة العملاء بنجاح.<br>";

    // ==========================================
    // 3. إضافة 100 أصل (Assets)
    // ==========================================
    
    echo "<h3>🔋 جاري إضافة 100 أصل...</h3>";
    
    $assetTypes = ['battery', 'inverter', 'panel'];
    $brands = [
        'battery' => ['Pylontech', 'Narada', 'Shoto', 'Longi', 'Vision'],
        'inverter' => ['Voltronic', 'Growatt', 'Deye', 'Must', 'Phocos'],
        'panel' => ['Jinko', 'Longi', 'Trina', 'Canadian Solar', 'JA Solar']
    ];
    $models = [
        'battery' => ['US2000', 'US3000', 'Gell 200Ah', 'Tubular 150Ah', 'Lithium 100Ah'],
        'inverter' => ['Axpert 5KW', 'VM III 3KW', 'SUN-8K', 'PV1800', 'AnyGrid'],
        'panel' => ['Tiger 450W', 'Hi-MO 540W', 'Vertex 550W', 'KuMax 400W', 'DeepBlue 460W']
    ];

    $stmt = $pdo->prepare("INSERT INTO assets (client_id, type, brand, model, serial_number, capacity, qty, status, installation_date, warranty_end) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $assetIds = []; // للاستخدام إذا احتجنا

    for ($i = 0; $i < 100; $i++) {
        $clientId = $clientIds[array_rand($clientIds)];
        $type = $assetTypes[array_rand($assetTypes)];
        $brand = $brands[$type][array_rand($brands[$type])];
        $model = $models[$type][array_rand($models[$type])];
        $serial = strtoupper(substr(md5(uniqid()), 0, 12));
        $capacity = ($type == 'panel') ? rand(300, 600) . 'W' : (($type == 'battery') ? rand(100, 200) . 'Ah' : rand(3, 10) . 'KW');
        $qty = rand(1, 12);
        $status = ['active', 'active', 'active', 'maintenance', 'inactive'][rand(0, 4)]; // ترجيح النشط
        
        $installDate = date('Y-m-d', strtotime('-' . rand(1, 1000) . ' days'));
        $warrantyEnd = date('Y-m-d', strtotime($installDate . ' + ' . rand(1, 5) . ' years'));

        $stmt->execute([$clientId, $type, $brand, $model, $serial, $capacity, $qty, $status, $installDate, $warrantyEnd]);
    }
    echo "✅ تم إضافة الأصول بنجاح.<br>";

    // ==========================================
    // 4. إضافة 50 تذكرة (Tickets)
    // ==========================================
    
    echo "<h3>🎫 جاري إضافة 50 تذكرة...</h3>";
    
    // جلب مستخدمين لتعيين التذاكر لهم
    $users = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($users)) $users = [1]; // Fallback to ID 1 if empty

    $problems = [
        'انقطاع التيار المفاجئ', 'البطارية لا تشحن بالكامل', 'صوت مزعج من العاكس', 'خطأ Error 04 في الشاشة',
        'الألواح تحتاج تنظيف وصيانة', 'ضعف في الأداء وقت الظهيرة', 'رائحة حرق من الأسلاك', 'تحديث النظام',
        'استبدال بطاريات تالفة', 'تركيب منظومة جديدة'
    ];
    
    $statuses = ['open', 'in_progress', 'pending', 'resolved', 'closed'];
    $priorities = ['low', 'medium', 'high', 'urgent'];

    $stmt = $pdo->prepare("INSERT INTO tickets (ticket_number, client_id, subject, description, status, priority, assigned_to, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    for ($i = 0; $i < 50; $i++) {
        $clientId = $clientIds[array_rand($clientIds)];
        $ticketNum = 'TKT-' . date('ym') . '-' . str_pad($i + 1000, 4, '0', STR_PAD_LEFT);
        $subject = $problems[array_rand($problems)];
        $desc = "العميل يشتكي من " . $subject . ". يرجى الفحص واتخاذ اللازم.\nملاحظة: " . $notes[array_rand($notes)];
        $status = $statuses[array_rand($statuses)];
        $priority = $priorities[array_rand($priorities)];
        $assignedTo = $users[array_rand($users)];
        $createdBy = $users[array_rand($users)];
        $createdAt = date('Y-m-d H:i:s', strtotime('-' . rand(0, 30) . ' days'));

        $stmt->execute([$ticketNum, $clientId, $subject, $desc, $status, $priority, $assignedTo, $createdBy, $createdAt]);
    }
    echo "✅ تم إضافة التذاكر بنجاح.<br>";

    // ==========================================
    // 5. إضافة 100 مقال معرفة (Knowledge Base)
    // ==========================================
    
    echo "<h3>📚 جاري إضافة 100 مقال معرفة...</h3>";
    
    $kbCategories = ['battery_troubleshooting', 'inverter_errors', 'maintenance', 'installation', 'general'];
    $kbTitles = [
        'كيفية التعامل مع الكبرتة في البطاريات', 'شرح رموز أخطاء انفرتر فولترونيك', 'الطريقة الصحيحة لتنظيف الألواح',
        'حساب زاوية الميل المناسبة لليمن', 'الفرق بين بطاريات الجل والتيوبلار', 'حل مشكلة Error 09',
        'صيانة القواطع الكهربائية', 'توصيل البطاريات توالي وتوازي', 'برمجة الانفرتر لنظام 48 فولت',
        'أسباب ارتفاع حرارة الأسلاك'
    ];
    
    $stmt = $pdo->prepare("INSERT INTO knowledge_base (title, content, category, is_public, created_by, created_at) VALUES (?, ?, ?, 1, 1, ?)");

    for ($i = 0; $i < 100; $i++) {
        $baseTitle = $kbTitles[array_rand($kbTitles)];
        $title = $baseTitle . " - الجزء " . ($i + 1);
        $category = $kbCategories[array_rand($kbCategories)];
        $content = "
            <h3>مقدمة</h3>
            <p>هذا نص تجريبي لمقال يشرح تفاصيل $baseTitle. يعتبر هذا الموضوع مهماً جداً في أنظمة الطاقة الشمسية.</p>
            <h4>الخطوات:</h4>
            <ul>
                <li>تأكد من فصل التيار.</li>
                <li>افحص التوصيلات جيداً.</li>
                <li>راجع دليل المستخدم الخاص بالجهاز.</li>
            </ul>
            <p>للمزيد من المعلومات تواصل مع القسم الفني.</p>
        ";
        $createdAt = date('Y-m-d H:i:s', strtotime('-' . rand(0, 365) . ' days'));

        $stmt->execute([$title, $content, $category, $createdAt]);
    }
    echo "✅ تم إضافة مقالات المعرفة بنجاح.<br>";

    echo "<hr><h1>🎉 تمت العملية بنجاح!</h1>";
    echo "<p>يمكنك الآن حذف ملف <code>seed_data.php</code> أو الاحتفاظ به للتجارب المستقبلية.</p>";
    echo "<a href='index.php' style='background:blue;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>الذهاب للوحة التحكم</a>";

} catch (Exception $e) {
    echo "<h1 style='color:red'>❌ حدث خطأ:</h1>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}
?>