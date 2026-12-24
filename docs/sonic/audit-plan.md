# خطة إصلاح Sonic

## سجل التنفيذ

الجدول التالي يسجل التنفيذ الفعلي حتى هذه النقطة. الأسماء المقترحة في جداول التخطيط أدناه تبقى مرجعًا للنطاق الأصلي.

| المنجز | موضع التنفيذ والتحقق |
| --- | --- |
| حجز دفعة معلقة واحدة وإلغاء الطلب أو انتهاء صلاحيته ورد المخزون والكوبون مرة واحدة | `PaymentService` و`routes/console.php` و`PaymentsTest`، الترحيلان 000001 و000002 |
| حساب المال والمسافة من الخادم وساعات العمل وحدود الكوبونات | `Money` و`VendorAvailability` و`PricingService` و`CheckoutService`، الترحيل 000003 |
| حضور السائقين ومهلة العرض والتوزيع على موجات | `DriverAssignmentService` و`routes/console.php`، الترحيل 000004 |
| ضبط حقول الموديلات وتوحيد أرقام الهواتف وتقييد بيانات الاستجابة | `app/Models` و`Phone` و`app/Http/Resources`، الترحيل 000005 |
| توحيد الأخطاء واللغة والصفحات ومسارات Flutter والجلسات والأجهزة | `bootstrap/app.php` و`SetLocale` و`ApiPage` و`routes/api.php` و`MobileController` و`ApiContractTest` و`MobileTest`، الترحيل 000006 |
| عقود التكامل دون تشغيل مزوّد | `app/Contracts` و`config/services.php` و`config/sonic.php`، راجع [متطلبات النشر](release.md) |

انتهت مرحلة API على PHP 8.4.29 بنجاح 285 اختبارًا و4809 تحققات في MySQL المعزول. سجّل SQLite عدد 285 اختبارًا و4807 تحققات مع تخطّي اختبار قفل MySQL وحده. هذه نتائج المرحلة قبل تفكيك المتحكّمات. كل الترحيلات المذكورة أعلاه للاختبار المعزول فقط حتى اعتماد النشر.

### ختام التنفيذ المحلي

| الفحص النهائي | النتيجة |
| --- | --- |
| SQLite في الذاكرة | 295 ناجحًا من 296 و4854 تحققًا. تخطّي اختبار تنافس اتصالي MySQL فقط |
| MySQL 8.4.13 المعزول | 296 ناجحًا من 296 و4856 تحققًا، بما فيها قفل الصفوف |
| Pint | نجاح فحص التطبيق والإعدادات والتمهيد والترحيلات والمسارات والاختبارات والترجمات |
| OpenAPI | تطابقت طرق HTTP ومسارات العمليات الـ66 وحماية Sanctum مع مجموعة مسارات الاختبار |


- يعرض [عقد Flutter](openapi.yaml) العمليات والحقول وتفويض الوصول. طابقت أسماء المسارات وطرق HTTP ومجموعات Sanctum مع Laravel في وضع الاختبار. ترد قيود ربط المزوّدين في [دليل الإصدار](release.md).
- توحّد `Order::visibleTo` ملكية الطلبات والتتبع، وتفصل `app/Services/Panel` القراءة والكتابة عن المتحكمات الثمانية. جُمعت صلاحياتها في `PanelContext` و`app/Policies/Panel`، والتحقق في `app/Http/Requests/Panel` بعد فحص الملكية. أضيف 21 FormRequest لمسارات API. انخفض عدد ملفات المتحكمات التي تستعمل `DB::` مباشرة من 34 إلى صفر من أصل 50. انتقل استيراد المنتجات إلى `ProductImport`.
- يقيس `QueryBudgetTest` القوائم وإجماليات السائق في بيانات الاختبار. سجل استعلامًا للكوبونات واثنين للعروض واستعلامًا واحدًا لإجماليات اليوم والشهر والسنة مجتمعة. يحتاج تقييم الفهارس إلى أحجام حقيقية وخطط تنفيذ ممثلة للحمل.
- يوحّد `OrderStage` انتقالات المورّد والسائق. يؤجل `OrderNotificationStored` و`QueueOrderPush` إرسال الإشعارات الخارجية لما بعد الاعتماد. يتأكد `NotificationsTest` من عدم الإرسال عند التراجع أو التكرار.
- ينشئ `ProductWriter` المنتج ومتغيره الأول معًا. تدعم اللوحة الأرقام العربية والبحث والفرز والتنقل والتأكيد عبر `NormalizeNumbers` و`public/sonic.js` و`public/sonic.css`. تبقى تجربة لوحة المفاتيح وقارئ الشاشة على الأجهزة الحقيقية بند تحقق يدوي.
- يستخدم `MediaService` و`BlurHash` الجدول القائم ويضيف الترحيل `2026_12_20_000007_add_media_blurhash.php` المعاينة. يختبر `MediaTest` التحويل والتحقق والملكية بلا اتصال خارجي.
- توجد اختبارات `CartServiceTest` و`CheckoutServiceTest` و`PricingServiceTest` و`DistanceServiceTest` في `tests/Unit`. تستخدم الثلاثة الأولى قاعدة اختبار معزولة للتحقق من السلوك الفعلي.

### فحص التسليم

- أعادت نسخة Graphify 0.9.131 بناء الرسم عبر `graphify update . --force`. سجّل ملف الحالة `full_clean=true` مع 2595 عقدة و7318 علاقة و202 مجتمع. تطابقت معرّفات المجتمعات مع قائمة التسميات المقترحة وأسماء المجتمعات الـ58 المعروضة في التقرير. ظهر تعريف واحد لكل من User وVendor في مجلد الموديلات. لم يُستخدم مزود لغوي لاعتماد التسميات.
- نجحت اختبارات التغليف الأربعة وفحص صياغة JavaScript. يحتوي `dist/sonic-backend.zip` على 392 ملفًا من backend فقط. تحقّق الفحص من سلامة ZIP ومن تطابق البايتات وقائمة السماح واستبعاد ملفات التشغيل والأسرار المعروفة. وثائق المستودع منفصلة عن حزمة المصدر.
- ما زال فحص Gitleaks لسجل Git والأرشيف مطلوبًا قبل التوزيع. الأداة غير مثبتة محليًا. لا توجد ترحيلات مطبّقة على قاعدة فعلية ضمن هذا العمل.

## نطاق التدقيق الأصلي

ترتيب المراحل يتبع القسم 10 من التقرير. المسارات من `backend/` إلا ما يبدأ بـ `/` فمن جذر المستودع. الخدمات في `app/Services/` والمتحكمات في `app/Http/Controllers/` والاختبارات في `tests/Feature/` بامتداد `.php`. أسماء الترحيلات المقترحة في `database/migrations/`، ولا يُعدّل ترحيل منشور.

## 1. الحماية وبيئة الاختبار

| البند | الملفات والتغيير | الترحيل | التحقق |
| --- | --- | --- | --- |
| H-11 | `phpunit.xml` و`tests/bootstrap.php` لعزل الإعدادات والمفتاح، و`/.github/workflows/sonic.yml` لتشغيل SQLite وMySQL 8.4 | لا يوجد | المجموعة كاملة، `SchemaConstraintsTest` و`CheckoutTest` وقفل بين اتصالين |
| C-03 السجلات | `OtpService.php` و`config/logging.php` و`.env.example` لمنع كتابة الرموز وضبط افتراضيات النشر | لا يوجد | `OtpServiceTest` و`OtpTest` و`PasswordTest` و`RegisterTest` |
| C-03 التسليم | `/.gitignore` و`.gitignore` و`/.githooks/pre-commit` و`/scripts/package.py` وملف CI، وفصل تعليمات التدوير في `/docs/sonic/release.md` | لا يوجد | `/scripts/test_package.py` وفحص الأرشيف وGitleaks |

تشغيل مرجعي في نسخة بلا أسرار على PHP 8.4.29 وSQLite بالذاكرة أعطى 263 اختبارًا و1629 تحققًا و128 خطأ لغياب مفتاح التطبيق. الكاش القديم يسجل 150 مشكلة. وجدنا ملفات التشغيل والسجل محليًا، ولم يتوفر الأرشيف السابق للتحقق منه. لا تُفتح أسرار البيئة ولا تُغيّر في هذا العمل.

## 2. التشغيل

| البند | الملفات والتغيير | الترحيل | التحقق |
| --- | --- | --- | --- |
| تكرار الدفع، منفّذ | `PaymentService.php` يعيد الدفعة المعلّقة بعد قفل الطلب والتحقق من الملكية والمبلغ والمزوّد. يبقى توقيع الرابط في `Api/PaymentController.php` | `2026_12_20_000001_add_pending_payment_guard.php` يرفض التكرارات القديمة دون تعديلها. اختُبر على قواعد معزولة فقط | `PaymentsTest` للتكرار وتاريخ الدفعات ورفض التكرارات السابقة والملكية |
| C-01، عُزلت المحاكاة وبقي ربط المزوّد | `Api/PaymentController.php` و`config/sonic.php` و`routes/api.php` لفصل المحاكاة عن البيئة واعتماد طريقة دفع الإنتاج والتحقق من إشعار المزوّد بعد اختياره | يحدّد بعد اعتماد طريقة الدفع | `PaymentsTest` و`SonicJourneyTest` مع التزامن ورفض التأكيد غير الموثوق |
| C-02 | `OtpService.php` و`app/Contracts/SmsSender.php` و`app/Providers/AppServiceProvider.php` لرسالة قابلة للملء التلقائي | لا يوجد | `OtpServiceTest` و`RegisterTest` و`PasswordTest` مع فشل الإرسال والمهلة |
| C-04 وH-02 | `CheckoutService.php` و`OrderStatusService.php` و`Api/OrderController.php` و`PaymentService.php` و`routes/console.php` للإلغاء وانتهاء المهلة ورد المخزون والكوبون مرة واحدة | `2026_12_20_000002_add_order_expiry_and_cancellation.php` | `PaymentsTest` و`OrderStatusTest` و`CheckoutTest` مع سباق السداد |
| C-05، منفّذ | `app/Console/Commands/CreateAdmin.php` يسمح في الإنتاج بالأمر `php artisan sonic:create-admin --force` مع تأكيد تفاعلي، إدخال مخفي وكلمة مرور من 12 محرفًا على الأقل بحروف كبيرة وصغيرة وأرقام ورموز. يحمي قفل الدور شرط أول مسؤول، ويشمل الفحص المحذوف مؤقتًا | لا يوجد | `CreateAdminTest` |
| M-01، منفّذ | `app/Http/Middleware/RejectDisabledAccount.php` يتحقق من الحالة الحالية والتوثيق، و`Admin/UserController.php` يلغي توكنات الحساب عند تعطيله أو حذفه | لا يوجد | `SuspensionTest` و`adminUserPanelTest` و`FoundationTest` و`PasswordTest` |

## 3. تجهيز API لتطبيق Flutter

تُثبّت اختبارات العقد أولًا لحماية عملاء v1. توثَّق أسماء الحقول وأنواعها والصلاحيات والتغييرات في `/docs/sonic/openapi.yaml`. المسارات أدناه تحت `/api/v1`.

| البند | الملفات والتغيير | الترحيل | التحقق |
| --- | --- | --- | --- |
| H-06 والسلة | `app/Support/Money.php` و`PricingService.php` و`CartService.php` و`CheckoutService.php` و`Api/ProductController.php` و`Api/FavoriteController.php` لتوحيد المال والتحقق من ظهور المنتج | لا يوجد | `PricingTest` و`CartTest` و`FavoritesTest` و`ProductsTest` |
| الموديلات | `app/Models/{Category,Driver,Order,OrderDetail,Product,ProductVariation,Vendor}.php` لتحديد `$fillable` بدل `$guarded = []`. إضافة `$casts` أو `casts()` للأنواع المنطقية والأرقام والأسعار في Category وProduct وProductVariation. اختبار `$hidden` المكافئ لـ`#[Hidden]` الموجود في User وOtp دون تكراره | لا يوجد | `CatalogModelsTest` و`OrderModelsTest` و`FoundationTest` و`OtpServiceTest` للكتابة والتسلسل وإخفاء الأسرار |
| تنظيف المسارات | `routes/api.php` لتجميع `auth:sanctum` و`RejectDisabledAccount` مع الاحتفاظ بتوقيع الدفع. قيد رقمي للتاجر والمنتج وعنصر السلة والعنوان، وUUID للإشعار. نقل `GET /me` إلى `Api/ProfileController.php` وتوحيد الأدوار مع `Api/AuthController.php` | لا يوجد | `AuthTest` و`FoundationTest` و`SuspensionTest` و`OwnershipTest` و`NotificationsTest` و`PaymentsTest` |
| H-07 وH-08 | `app/Providers/AppServiceProvider.php` لحدود المصادقة والشراء و`Retry-After`. دعم ترويسة `Idempotency-Key` في `Api/CheckoutController.php` بالتوافق مع `idempotency_key` الحالي ورفض تعارضهما. ضبط `config/{cors,sanctum}.php` وجلسات الأجهزة وتنظيف المنتهي في `routes/console.php` | لا يوجد | `CheckoutTest` و`AuthTest` و`SessionsTest` |
| H-12 وM-12 | إكمال `withExceptions` في `bootstrap/app.php` لمسارات API فقط، حتى بلا ترويسة Accept. أخطاء 401 و403 و404 و422 و429 و500 بحقول `code,message,errors,request_id` دون كشف استثناءات أو تغيير استجابات اللوحة | لا يوجد | `ApiContractTest` و`OwnershipTest` و`DashboardTest` |
| اللغة | `app/Http/Middleware/SetLocale.php` مع `routes/api.php` و`lang/{ar,en}/api.php` لاختيار العربية أو الإنجليزية عبر `Accept-Language` ومراعاة الأولوية واللغة الافتراضية | لا يوجد | `ApiLocaleTest` للرسائل والحقول وتتابع الطلبات بلغات مختلفة |
| API Resources | `app/Http/Resources/{User,Vendor,Category,Product,Variation,Cart,Order,Address,Offer,Notification,Tracking}Resource.php` بقوائم حقول صريحة، مع سعر المنتج ومخزونه وخصائص المتغيرات والمفضلة | لا يوجد | `ApiContractTest` و`ProductsTest` و`ProfileTest` و`TrackingTest` |
| Pagination | `Api/{Order,Favorite,Notification,DriverReport,Address}Controller.php` لترتيب ثابت وحد أقصى لـ`per_page` وبيانات الصفحات. مراجعة صفحات المنتجات والمتاجر والحفاظ على شجرة التصنيفات عند ترقيم الجذور | لا يوجد | `ApiPaginationTest` و`CategoriesTest` مع صفحات فارغة ومنع تسرب موارد مستخدم آخر |
| H-10 | `app/Support/Phone.php` و`Api/{Register,Auth,Otp,Password,Address,Contact}Controller.php` لتطبيع الهاتف وحصر التعارضات قبل فرض التفرد | `2026_12_20_000005_add_normalized_mobile.php` | `RegisterTest` و`AuthTest` و`AddressesTest` |
| H-09 | `Api/RatingController.php` و`app/Models/Product.php` لتحديث المجاميع داخل معاملة | لا يوجد | `FeedbackTest` و`ProductsTest` |
| واجهة الزائر | `routes/api.php` و`Api/{Home,Config,Page,Offer,Coupon}Controller.php` لمسارات `GET /home` و`/config` و`/pages/{slug}` وعرض العروض العامة فقط دون كشف كوبونات خاصة أو إعدادات حساسة | لا يوجد | `HomeTest` و`OffersTest` و`CouponsTest` و`ApiContractTest` |
| السلة والطلبات | `Api/{Cart,Order,Tracking}Controller.php` و`CartService.php` لتفريغ السلة عبر `DELETE /cart` ودمج سلة الزائر، وربط `POST /orders/{order}/cancel` بمنطق المرحلة 2، ودعم ETag للتتبع قبل تقييم البث الحي | لا يوجد إضافي | `CartTest` و`PaymentsTest` و`TrackingTest` و`OwnershipTest` |
| الإشعارات والحساب | `Api/{Notification,Device,Profile}Controller.php` و`routes/api.php` لعداد غير المقروء و`PATCH /notifications/read-all` وتسجيل وإلغاء أجهزة FCM عبر `POST/DELETE /devices` وعقد موحّد لحذف الحساب عبر `DELETE /account`. لا حذف نهائي دون قرار | `2026_12_20_000006_create_device_tokens.php` | `NotificationsTest` و`DeviceTest` و`ProfileTest` مع عزل حسابات الأجهزة |
| عقد الصور | `app/Http/Resources/{Product,Variation,Vendor,Category,User}Resource.php` لتحديد حقول الصور والشعار والصورة الشخصية والبدائل عند غيابها قبل توصيل التخزين في المرحلة 4 | لا يوجد إضافي | `MediaTest` و`ApiContractTest` |

## 4. الوسائط والمتاجر وتجربة الاستخدام

| البند | الملفات والتغيير | الترحيل | التحقق |
| --- | --- | --- | --- |
| F-01 | `MediaService.php` و`config/filesystems.php` و`Api/ProductController.php` للصور وWebP وBlurHash | `2026_12_20_000007_add_media_blurhash.php` | `MediaTest` |
| F-02 | `app/Jobs/SendPush.php` لإرسال التنبيهات بعد نجاح المعاملة ومعالجة الأجهزة غير الصالحة وفق عقد المرحلة 3 | لا يوجد إضافي | `NotificationsTest` و`DeviceTest` |
| الكتالوج | `Vendor/{Product,Variation}Controller.php` و`Api/ProductController.php` و`resources/views/vendor/{products,variations}/form.blade.php` للسعر والمخزون والخصائص | لا يوجد | `vendorProductPanelTest` و`vendorVariationPanelTest` و`ProductsTest` |
| H-01 | `DriverAssignmentService.php` و`Api/DriverLocationController.php` و`app/Jobs/RetryAssignment.php` للتوزيع بموجات ومهلة | `2026_12_20_000004_add_driver_presence_and_offer_expiry.php` | `DriverAssignmentTest` و`DriverOrdersTest` |
| H-03 وH-04 | `VendorAvailability.php` و`DistanceService.php` و`CartService.php` و`PricingService.php` و`CheckoutService.php` للتحقق من الدوام والمدى واحتساب الرسوم | لا يوجد | `CartTest` و`PricingTest` و`CheckoutTest` |
| H-05 | `CouponService.php` و`Api/CouponController.php` و`Vendor/CouponController.php` لحدود الاستخدام وحساب الشحن على الخادم | `2026_12_20_000003_add_coupon_limits.php` | `CouponsTest` و`vendorCouponPanelTest` |
| U-01 إلى U-09 | `public/sonic.css` و`resources/views/layouts/dashboard.blade.php` و`public/sonic.js` للتباين والتنقل والتفاعل | لا يوجد | `DashboardNavigationTest` و`DashboardTest` وفحص RTL ولوحة المفاتيح |

### ختام المرحلة 4 بعد استقرار منطق العمل الحرج

1. تثبيت تغطية `tests/Unit/{Cart,Checkout,Distance,Pricing}ServiceTest.php` للأسعار والتقريب والخصومات والمسافات، واختبارات الخدمات التي تعتمد على قاعدة بيانات في `tests/Feature/`.
2. تفكيك المتحكمات الثمانية `Vendor/{Offer,Variation,Coupon,SubVendor,Product,Ad}Controller.php` و`Admin/{Vendor,Attribute}Controller.php` تدريجيًا. توحيد سياق اللوحة في `app/Http/Controllers/Concerns/HandlesVendorPanelContext.php` ونقل التحقق إلى `app/Http/Requests/` والسياسات إلى `app/Policies/`. تشغيل اختبار اللوحة المناظر لكل متحكم و`OwnershipTest`.
3. نقل استعلامات `DB::` ومنطق العمل من المتحكمات إلى `app/Services/` ونطاقات Eloquent مع الحفاظ على ربط الملكية داخل قاعدة البيانات. قياس استعلامات `CouponService.php` و`OfferService.php` و`Api/DriverReportController.php` قبل اقتراح فهارس. توحيد الحالات في `app/Enums/` وترحيل الإشعارات إلى `app/{Events,Listeners,Jobs}/` بعد اعتماد المعاملة.
4. بعد انتهاء إعادة الهيكلة فقط، تنفيذ `graphify full_clean` ومراجعة التسميات المعلقة وتطابق ترقيم المجتمعات وازدواج عقد User وVendor، ومقارنة عدد المتحكمات التي تعتمد مباشرة على قاعدة البيانات قبل التغيير وبعده.

بعد كل دفعة تُشغّل اختبارات الملفات المتأثرة و`pint --test` عليها. المجموعة الكاملة على SQLite وMySQL في نهاية كل مرحلة. تستمر ضمانات الملكية و404 وCSRF وRTL وإمكانية الوصول وإعادة الطلب والأقفال. يُطلب قرار قبل اختيار مزود خارجي أو تنفيذ تغيير بيانات غير قابل للعكس.
