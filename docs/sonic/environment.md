# بيئة Sonic المحلية

تم استبدال الفحص المسبق القديم بهذه النتيجة المتحقق منها على Windows.

## الأدوات المتحقق منها

المسارات المضافة إلى PATH الخاص بالمستخدم:
- `C:\Users\Abdallah Obaid\AppData\Local\SonicRuntime\php`
- `C:\Users\Abdallah Obaid\AppData\Local\SonicRuntime\composer`
- `C:\Users\Abdallah Obaid\AppData\Local\SonicRuntime\mysql\bin`

| الأداة | الإصدار | ملاحظة |
| --- | --- | --- |
| PHP | 8.4.29 | على PATH |
| Composer | 2.11.4 | على PATH |
| MySQL | 8.4.13 | محلي، بلا خدمة Windows |
| Flutter/Dart | غير مثبت | مؤجل للمرحلة 3 |

قاعدة البيانات المحلية:
- المضيف: `127.0.0.1:3306`
- قواعد البيانات: `sonic` و`sonic_test`
- لا توجد خدمة MySQL مسجلة؛ التشغيل عبر السكربت المحلي.

لا توجد كلمات مرور في هذا المستند.

## الإعداد والتشغيل

1. بعد إعادة تشغيل الجهاز، افتح نافذة PowerShell جديدة حتى يُقرأ PATH المحدّث.
2. إن كانت قاعدة البيانات متوقفة، شغّل من مجلد SonicRuntime:

```powershell
Set-Location "C:\Users\Abdallah Obaid\AppData\Local\SonicRuntime"
.\start-db.ps1
```

3. شغّل أوامر backend عبر Artisan من مجلد backend:

```powershell
Set-Location "C:\Users\Abdallah Obaid\Documents\project sonic\backend"
php artisan migrate:status
php artisan test
```

4. Flutter مؤجل وغير مثبت حاليًا؛ يُستخدم في المرحلة 3.

## قرارات

- لا خدمة Windows: `start-db.ps1` هو نقطة تشغيل قاعدة البيانات المحلية بعد إعادة التشغيل.
- إعادة فتح PowerShell ضرورية لأن PATH الحالي لا يتحدث تلقائيًا.
