<?php
// تحديث جدول المعرفة لإضافة الحقول المفقودة
session_start();
require_once __DIR__ . '/config/db.php';

try {
    echo "تحديث جدول المعرفة...\n";
    
    // إضافة الحقول المفقودة
    $statements = [
        "ALTER TABLE knowledge ADD COLUMN keywords TEXT",
        "ALTER TABLE knowledge ADD COLUMN difficulty TEXT DEFAULT 'medium'",
        "ALTER TABLE knowledge ADD COLUMN estimated_time INTEGER DEFAULT 30",
        "ALTER TABLE knowledge ADD COLUMN view_count INTEGER DEFAULT 0"
    ];
    
    foreach ($statements as $sql) {
        try {
            $pdo->exec($sql);
            echo "✓ نجح: $sql\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'duplicate column name') === false) {
                echo "⚠️ تحذير: $sql - " . $e->getMessage() . "\n";
            } else {
                echo "✓ الحقل موجود مسبقاً\n";
            }
        }
    }
    
    // إضافة بيانات تجريبية للقاعدة المعرفة
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM knowledge");
    $stmt->execute();
    $count = $stmt->fetch()['count'];
    
    if ($count < 10) {
        echo "إضافة مقالات تجريبية...\n";
        $sample_articles = [
            [
                'title' => 'تركيب بطاريات الطاقة الشمسية خطوة بخطوة',
                'content' => "دليل شامل لتركيب بطاريات الطاقة الشمسية:\n\n1. اختيار الموقع المناسب\n2. تحضير المعدات والأدوات\n3. تركيب البطارية\n4. توصيل الكابلات\n5. اختبار النظام\n\nالنصائح المهمة:\n- تأكد من قراءة دليل المصنع\n- استخدم أدوات الحماية\n- تجنب القرب من مصادر الحرارة",
                'category' => 'تركيب',
                'tags' => 'بطارية,طاقة شمسية,تركيب',
                'keywords' => 'تركيب بطارية,طاقة شمسية,نظام طاقة',
                'difficulty' => 'intermediate',
                'estimated_time' => 90
            ],
            [
                'title' => 'تشخيص مشاكل العواكس وحلولها',
                'content' => "أشهر مشاكل العواكس وحلولها:\n\n1. لا يشتغل العاكس\n- فحص الكابلات\n- التأكد من وجود التيار\n\n2. أصوات غير طبيعية\n- فحص التهوية\n- تنظيف المراوح\n\n3. أضواء تحذيرية\n- فحص أخطاء النظام\n- مراجعة دليل الأخطاء",
                'category' => 'صيانة',
                'tags' => 'عاكس,مشاكل,تشخيص',
                'keywords' => 'عاكس,مشاكل,أخطاء',
                'difficulty' => 'advanced',
                'estimated_time' => 45
            ],
            [
                'title' => 'عناية الألواح الشمسية ونظافتها',
                'content' => "خطوات تنظيف الألواح الشمسية:\n\n1. اقطع التيار\n2. استخدم ماء فاتر\n3. استخدم فرشاة ناعمة\n4. اشطف جيداً\n5. اجفف بقطعة قماش نظيفة\n\nتوقيت التنظيف:\n- شهرياً في المناطق المغبرة\n- موسمياً في المناطق العادية",
                'category' => 'صيانة',
                'tags' => 'ألواح,تنظيف,عناية',
                'keywords' => 'ألواح شمسية,تنظيف,صيانة',
                'difficulty' => 'beginner',
                'estimated_time' => 20
            ],
            [
                'title' => 'حساب احتياجات الطاقة للمنزل',
                'content' => "طريقة حساب احتياجات الطاقة:\n\n1. قائمة بالأجهزة الكهربائية\n2. استهلاك كل جهاز\n3. عدد ساعات التشغيل\n4. حساب الاستهلاك اليومي\n5. إضافة احتياطي 25%\n\nمثال:\n- إنارة: 200 واط × 8 ساعات = 1600 واط.ساعة\n- تلفاز: 100 واط × 4 ساعات = 400 واط.ساعة\n- ثلاجة: 150 واط × 24 ساعة = 3600 واط.ساعة",
                'category' => 'حسابات',
                'tags' => 'حسابات,طاقة,احتياجات',
                'keywords' => 'حساب طاقة,احتياجات,استهلاك',
                'difficulty' => 'intermediate',
                'estimated_time' => 60
            ],
            [
                'title' => 'إعداد نظام مراقبة عن بُعد',
                'content' => "خطوات إعداد نظام المراقبة:\n\n1. توصيل أجهزة المراقبة\n2. إعداد تطبيق الهاتف\n3. ربط بالشبكة المحلية\n4. اختبار الاتصال\n5. ضبط الإشعارات\n\nالمزايا:\n- مراقبة الأداء\n- إشعارات الأخطاء\n- متابعة الإنتاج",
                'category' => 'تقنية',
                'tags' => 'مراقبة,تطبيق,تطبيق هاتف',
                'keywords' => 'مراقبة,بعيد,تطبيق',
                'difficulty' => 'advanced',
                'estimated_time' => 75
            ],
            [
                'title' => 'صيانة دورية لنظام الطاقة الشمسية',
                'content' => "قائمة فحص شهرية:\n\nالبطاريات:\n- فحص مستوى الماء\n- قياس الجهد\n- فحص الاتصالات\n\nالألواح:\n- فحص الأضرار\n- تنظيف الألواح\n- فحص التوصيلات\n\nالعواكس:\n- فحص التهوية\n- فحص المراوح\n- قياس الجهد والتيار\n\nالفحص السنوي:\n- اختبار شامل لجميع المكونات\n- تحديث البرمجيات\n- فحص الضمان",
                'category' => 'صيانة',
                'tags' => 'صيانة,فحص,دورية',
                'keywords' => 'صيانة,فحص,دورية',
                'difficulty' => 'intermediate',
                'estimated_time' => 120
            ],
            [
                'title' => 'اختيار أفضل أنواع البطاريات',
                'content' => "مقارنة أنواع البطاريات:\n\nالبطاريات الرصاصية:\n- أقل تكلفة\n- سهولة الصيانة\n- عمر افتراضي 5-7 سنوات\n\nالبطاريات الليثيوم:\n- تكلفة أعلى\n- عمر أطول (10-15 سنة)\n- كفاءة أعلى\n\nالعوامل المؤثرة:\n- الميزانية المتاحة\n- متطلبات الاستخدام\n- توفر الصيانة\n- درجة حرارة المكان",
                'category' => 'اختيار',
                'tags' => 'بطاريات,اختيار,مقارنة',
                'keywords' => 'بطاريات,اختيار,مقارنة',
                'difficulty' => 'beginner',
                'estimated_time' => 40
            ]
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO knowledge (title, content, category, tags, keywords, difficulty, estimated_time, author, is_published, view_count) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 0)
        ");
        
        foreach ($sample_articles as $article) {
            $stmt->execute([
                $article['title'], $article['content'], $article['category'], 
                $article['tags'], $article['keywords'], $article['difficulty'], 
                $article['estimated_time'], 'admin'
            ]);
            
            $rowId = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO knowledge_fts (rowid, title, content, tags) VALUES (?, ?, ?, ?)")
                ->execute([$rowId, $article['title'], $article['content'], $article['tags']]);
        }
        echo "تم إضافة " . count($sample_articles) . " مقالة تجريبية!\n";
    }
    
} catch (Exception $e) {
    echo "❌ خطأ: " . $e->getMessage() . "\n";
}
?>