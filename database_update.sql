-- تحديث قاعدة البيانات لإضافة الميزات الجديدة
-- SupportOps Database Update

-- إنشاء جدول أنواع الأجهزة والموديلات
CREATE TABLE IF NOT EXISTS device_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type_name TEXT NOT NULL UNIQUE,
    display_name TEXT NOT NULL,
    models JSON NOT NULL DEFAULT '[]',
    is_active INTEGER DEFAULT 1,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

-- إضافة فهرس للبحث السريع
CREATE INDEX IF NOT EXISTS idx_device_types_type_name ON device_types(type_name);

-- إدراج البيانات الافتراضية لأنواع الأجهزة
INSERT OR IGNORE INTO device_types (type_name, display_name, models) VALUES 
('battery', 'بطارية', '["US3000", "US2000", "US5000", "OPzS", "OPzV", "Gel", "AGM"]'),
('inverter', 'عاكس', '["GW5048", "GW6048", "GW8048", "GW10048", "SMS", "AXpert"]'),
('panel', 'لوح شمسي', '["Mono 300W", "Poly 250W", "Bifacial", "Thin Film"]'),
('controller', 'وحدة تحكم', '["PWM", "MPPT", "MPPT-Tr", "Victron SmartSolar"]'),
('charger', 'شاحن', '["AC Charger", "DC Charger", "MPPT Charger"]'),
('monitoring', 'نظام مراقبة', '["EM24", "BMV", "VictronConnect", "Solar Monitor"]'),
('cable', 'كابل', '["DC Cable", "AC Cable", "Ground Cable", "Communication Cable"]'),
('connector', 'موصل', '["MC4", "Anderson", "Ring Terminal", "Spade Terminal"]'),
('other', 'أخرى', '["إكسسوارات", "قطع غيار", "معدات مساعدة"]');

-- تحديث جدول settings لإضافة إعدادات جديدة
INSERT OR REPLACE INTO settings (key, value, description) VALUES 
('enable_audio_recording', '1', 'تفعيل التسجيل الصوتي'),
('enable_camera_capture', '1', 'تفعيل التصوير بالكاميرا'),
('max_file_size', '10485760', 'الحد الأقصى لحجم الملف بالبايت (10MB)'),
('audio_quality', 'high', 'جودة التسجيل الصوني (low, medium, high)');

-- إضافة عمود audio_recording لجدول tickets إذا لم يكن موجود
-- (في قاعدة البيانات الفعلية، استخدم ALTER TABLE tickets ADD COLUMN audio_recording TEXT;)

-- إضافة عمود image_capture لجدول tickets لالتقاط الصور
-- (في قاعدة البيانات الفعلية، استخدم ALTER TABLE tickets ADD COLUMN image_capture TEXT;)

-- إنشاء جدول للتسجيلات الصوتية (اختياري للنسخ المتقدمة)
CREATE TABLE IF NOT EXISTS audio_recordings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER,
    filename TEXT NOT NULL,
    duration INTEGER, -- بالثواني
    file_size INTEGER, -- بالبايت
    format TEXT DEFAULT 'webm',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
);

-- إنشاء جدول للصور الملتقطة (اختياري للنسخ المتقدمة)
CREATE TABLE IF NOT EXISTS captured_images (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER,
    filename TEXT NOT NULL,
    width INTEGER,
    height INTEGER,
    file_size INTEGER, -- بالبايت
    format TEXT DEFAULT 'jpeg',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
);

-- إنشاء فهارس للجداول الجديدة
CREATE INDEX IF NOT EXISTS idx_audio_recordings_ticket_id ON audio_recordings(ticket_id);
CREATE INDEX IF NOT EXISTS idx_captured_images_ticket_id ON captured_images(ticket_id);

-- إدراج بيانات افتراضية للموديلات الشائعة
UPDATE device_types SET models = '["US3000C", "US3000", "US2000C", "US2000", "US5000", "OPzS-200", "OPzS-300", "OPzV-250", "GEL-100", "AGM-150"]' WHERE type_name = 'battery';
UPDATE device_types SET models = '["GW5048XN", "GW6048XS", "GW8048XP", "GW10048", "SMS-5000", "AXpert VM III", "Axpert VM III Plus"]' WHERE type_name = 'inverter';
UPDATE device_types SET models = '["Mono 300W", "Mono 350W", "Poly 250W", "Poly 300W", "Bifacial 400W", "Thin Film"]' WHERE type_name = 'panel';