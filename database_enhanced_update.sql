-- تحديث قاعدة بيانات SupportOps
-- تحديث SQLite schema للميزات الجديدة

-- إنشاء جدول device_types إذا لم يكن موجوداً
CREATE TABLE IF NOT EXISTS device_types (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type_name TEXT UNIQUE NOT NULL,
    display_name TEXT NOT NULL,
    models TEXT, -- JSON array of model names
    is_active INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- إنشاء فهارس لتحسين الأداء
CREATE INDEX IF NOT EXISTS idx_device_types_active ON device_types(is_active);
CREATE INDEX IF NOT EXISTS idx_device_types_name ON device_types(type_name);

-- إدراج البيانات الافتراضية لأنواع الأجهزة
INSERT OR IGNORE INTO device_types (type_name, display_name, models) VALUES
('laptop', 'حاسوب محمول', '["Dell Inspiron", "HP Pavilion", "Lenovo ThinkPad", "MacBook Air", "MacBook Pro", "ASUS ZenBook", "Acer Aspire", "MSI Gaming"]'),
('desktop', 'حاسوب مكتبي', '["Dell OptiPlex", "HP EliteDesk", "Lenovo ThinkCentre", "Custom Build", "iMac", "Mac Mini", "Gaming PC"]'),
('smartphone', 'هاتف ذكي', '["iPhone 14", "iPhone 15", "Samsung Galaxy S23", "Samsung Galaxy S24", "OnePlus 11", "Xiaomi 13", "Google Pixel 7", "Huawei P50"]'),
('tablet', 'تابلت', '["iPad Air", "iPad Pro", "Samsung Galaxy Tab", "Huawei MatePad", "Microsoft Surface", "Amazon Fire", "Lenovo Tab"]'),
('printer', 'طابعة', '["HP LaserJet", "Canon PIXMA", "Brother HL", "Epson EcoTank", "Xerox Phaser", "Kyocera ECOSYS"]'),
('router', 'راوتر', '["TP-Link Archer", "Netgear Nighthawk", "ASUS RT", "Linksys EA", "Huawei AX", "D-Link DIR"]'),
('monitor', 'شاشة', '["Dell UltraSharp", "LG UltraWide", "Samsung Smart", "ASUS ProArt", "Acer Predator", "BenQ"]'),
('keyboard', 'لوحة مفاتيح', '["Logitech MX", "Microsoft Surface", "Razer Huntsman", "Corsair K95", "Apple Magic", "Keychron"]'),
('mouse', 'ماوس', '["Logitech MX Master", "Microsoft Surface Mouse", "Razer DeathAdder", "Corsair Dark Core", "Apple Magic Mouse"]'),
('speaker', 'مكبر صوت', '["JBL Charge", "Bose SoundLink", "Sony SRS", "Harman Kardon", "Beats Pill", "UE Boom"]');

-- تحديث timestamps
UPDATE device_types SET updated_at = CURRENT_TIMESTAMP WHERE id > 0;