# مرجع مشروع «معلم» — Mo3alem

آخر مراجعة: **2026-12-26**. هذا مرجع عملي للتاسكات القادمة، مبني على الكود الحالي في مساحة العمل، بما فيه تعديلات المستخدم غير المحفوظة في Git، وعلى معلومات Laravel Boost ومخطط قاعدة البيانات المحلية. عند اختلافه مع الكود الأحدث، يُراجع الكود وتُحدّث الفقرة المعنية.

## البداية في أي تاسك

1. اقرأ [AGENTS.md](AGENTS.md) ثم هذا الملف، وافحص `git status` قبل التعديل؛ توجد أعمال جارية يجب الحفاظ عليها.
2. حدّد الجزء المطلوب من خريطة الملفات أدناه، واقرأ الملفات المجاورة والاختبارات المرتبطة به.
3. فعّل المهارة المناسبة من [.agents/skills](.agents/skills)، واستخدم Boost `search-docs` قبل تغيير الكود و`database-schema` قبل تعديل البنية.
4. نفّذ التغيير ضمن الأنماط الحالية، وشغّل الاختبارات المتأثرة. عند تعديل PHP شغّل `vendor/bin/pint --dirty --format agent` مع الانتباه إلى الملفات التي كان المستخدم يعدّلها مسبقًا.
5. حدّث هذا المرجع عندما يتغير السلوك أو توزيع المسؤوليات أو أوامر التشغيل المهمة. لا تعتبر ملاحظات المراجعة أدناه طلبًا لإصلاح تلقائي خارج نطاق التاسك.

## المنتج والبنية العامة

«معلم» منصة عربية RTL لأدوات المعلم. الصفحة الرئيسية دليل لسبع أدوات مع البحث والتصفية وروابط منصات تعليمية وأسئلة شائعة. توجد مساحة للمعلم وموارده وصفوفه وطلابه، ولوحة إدارة للمستخدمين والمحتوى والإعلانات والإحصائيات.

- التطبيق Laravel تقليدي: Controllers + Form Requests + Services/Actions + Eloquent + Blade، مع JavaScript بوحدات ES وتفاعل `fetch`.
- لا توجد واجهة React/Vue أو Livewire ضمن بنية التطبيق الحالية.
- [routes/web.php](routes/web.php): الصفحات العامة، عمليات أدوات JSON ضمن جلسة الويب، لوحة المعلم، ولوحة الإدارة.
- [routes/api.php](routes/api.php): API خارجي محدود ومُصدّر بالإصدار `v1` لإنشاء الحسابات.
- [bootstrap/app.php](bootstrap/app.php): تسجيل المسارات، aliases للـ middleware، ومعالجة الاستثناءات وطلبات JSON.
- [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php): حدود الطلبات المسماة وربط بيانات الفوتر.
- [config/resource_limits.php](config/resource_limits.php): معظم حدود الموارد المحفوظة.
- [README.md](README.md) ما زال README الافتراضي لـ Laravel؛ هذا الملف هو المرجع الخاص بالمشروع.

## التقنيات المثبتة وقت المراجعة

| الجزء | التقنية |
| --- | --- |
| PHP / Laravel | PHP 8.3 بحسب Boost، Laravel 13.23.0 |
| المصادقة | Fortify 1.37.3، Socialite 5.29.0، Sanctum 4.3.3 |
| قاعدة البيانات المحلية | MySQL؛ اختبارات PHP مهيأة لـ SQLite في الذاكرة |
| الواجهة | Blade، Tailwind CSS 4.3.3، Vite 8 ضمن قيد package.json، JavaScript ES modules |
| ملفات الطلاب | PhpSpreadsheet ضمن قيد `^5.13` |
| تسجيل الشاشة | `mediabunny` ضمن قيد `^1.66.5` وواجهات المتصفح |
| توليد QR | `BaconQrCode` مستخدمة في `QrCodeRenderer` |
| الاختبارات والتنسيق | Pest 4.7.5، PHPUnit 12.5.30، Pint 1.30.0، Node test runner |

المراجع: [composer.json](composer.json)، [composer.lock](composer.lock)، [package.json](package.json)، [package-lock.json](package-lock.json)، [vite.config.js](vite.config.js). أرقام القيود ليست دائمًا النسخ المثبتة؛ استخدم Boost وملفات lock عند الحاجة لإصدار دقيق.

## الصفحات والأدوات: أين يبدأ التعديل؟

جميع Controllers صفحات الأدوات موجودة في [app/Http/Controllers/Site](app/Http/Controllers/Site)، وقوالبها في [resources/views/public/tools](resources/views/public/tools).

| الميزة | المسار / اسم route | الملفات الرئيسية |
| --- | --- | --- |
| الصفحة الرئيسية | `/` — `home` | `Site/HomeController.php`، [public/home.blade.php](resources/views/public/home.blade.php)، [home/index.js](resources/js/home/index.js) |
| عجلة الأسماء | `/tools/wheel` — `tools.wheel` | `Site/WheelController.php`، [wheel.blade.php](resources/views/public/tools/wheel.blade.php)، [wheel/index.js](resources/js/wheel/index.js) |
| QR | `/tools/qr` — `tools.qr` | `Site/QrToolController.php`، [qr-tool.js](resources/js/qr-tool.js)، [qr-downloads.js](resources/js/qr-downloads.js) |
| الشهادات | `/tools/certificates` — `tools.certificates` | `Site/CertificateToolController.php`، [certificate-tool.js](resources/js/certificate-tool.js) |
| اختصار الروابط | `/tools/short-url` — `tools.short-url` | `Site/ShortUrlToolController.php`، [short-links.js](resources/js/short-links.js) |
| السبورة الذكية | `/tools/smart-board` — `tools.smart-board` | `Site/SmartBoardToolController.php`، [smart-board](resources/js/smart-board) |
| مدرب الطباعة | `/tools/typing-trainer` — `tools.typing-trainer` | `Site/TypingTrainerController.php`، [typing-trainer](resources/js/typing-trainer) |
| تسجيل الشاشة والمونتاج | `/tools/screen-recorder` — `tools.screen-recorder` | `Site/ScreenRecorderToolController.php`، [screen-recorder](resources/js/screen-recorder) |
| لوحة المعلم والموارد | `/dashboard?section=...` — `dashboard` | [DashboardController.php](app/Http/Controllers/DashboardController.php)، [users/dashboard.blade.php](resources/views/users/dashboard.blade.php) |
| الصفوف والطلاب | `/teacher/classrooms` — `teacher.classrooms.*` | [Controllers/Teacher](app/Http/Controllers/Teacher)، [views/teacher](resources/views/teacher)، [teacher-classrooms.js](resources/js/teacher-classrooms.js) |
| الحساب الشخصي | `/profile` — `profile.edit` | [users/profile/edit.blade.php](resources/views/users/profile/edit.blade.php)، Actions الخاصة بـ Fortify |
| الإدارة | `/admin` — `admin.*` | [Controllers/Admin](app/Http/Controllers/Admin)، [views/admin](resources/views/admin) |

أقسام لوحة المعلم الحالية: `competitions`, `lists`, `links`, `qr`, `certificates`, `boards`. القسم الافتراضي المسابقات، مع بحث وفرز وتقسيم إلى صفحات من 12 موردًا.

روابط فتح الموارد داخل أدواتها تستخدم query parameters: العجلة `competition` أو `wheel` ومعها `copy`؛ QR يستخدم `qr`؛ الشهادات `certificate`؛ السبورة `board`. تحميل الموارد المسجلة يمر بصلاحية المالك. الروابط القديمة إلى الرئيسية وفيها `wheel` أو `competition` تتحول إلى صفحة العجلة.

## الدخول والأدوار والصلاحيات

- [User.php](app/Models/User.php) يطبق `MustVerifyEmail` ويستخدم `SoftDeletes`. الأدوار في [UserRole.php](app/UserRole.php): `User`, `Teacher`, `Admin`؛ الحالة `Active` أو `Suspended`.
- الدور الافتراضي الحالي **Teacher**. توجد migrations بتاريخ 2026-12-24 لتغيير الافتراضي وتحويل المستخدمين القدامى إلى معلمين؛ بقاء enum `User` لا يعني أنه الدور الافتراضي.
- [FortifyServiceProvider.php](app/Providers/FortifyServiceProvider.php) يخصص التحقق عند الدخول، تحديث وقت الدخول، الإحصائيات، الواجهات وحدود المحاولات.
- [config/fortify.php](config/fortify.php) يفعّل التسجيل والتحقق من البريد وتحديث الملف وكلمة المرور. **استرجاع كلمة المرور العام و2FA وPasskeys غير مفعّلة في features**، حتى لو وجدت ملفات أو إعدادات لها.
- التسجيل المباشر في [CreateNewUser.php](app/Actions/Fortify/CreateNewUser.php) ينشئ معلمًا ويعيّن `email_verified_at` مباشرة؛ لا تفترض أن كل حساب جديد ينتظر رسالة تحقق.
- الدخول الاجتماعي الحالي **Google فقط**: [SocialAuthenticationController.php](app/Http/Controllers/Auth/SocialAuthenticationController.php)، [AuthenticateSocialUser.php](app/Actions/AuthenticateSocialUser.php)، [config/services.php](config/services.php). يعالج ربط الحساب بالبريد والهوية الاجتماعية والحسابات غير المتاحة.
- دعوة المعلم مسار مستقل يستخدم Password broker لتعيين كلمة المرور: [TeacherInvitationService.php](app/Services/TeacherInvitationService.php)، [Auth/TeacherInvitationController.php](app/Http/Controllers/Auth/TeacherInvitationController.php)، [TeacherInvitation.php](app/Notifications/TeacherInvitation.php).
- مجموعات الحساب المحمية تمر بـ `auth`, `active`, `password.changed`؛ الإدارة تضيف `admin` والصفوف تضيف `teacher`.
- الحساب الذي يحمل `must_change_password` يُحوّل إلى الملف الشخصي؛ طلبات JSON تتلقى `409` و`password_change_required`.
- [Policies](app/Policies) تتحقق من الدور والحالة والملكية والتحقق من البريد حسب العملية. غياب `verified` عن مجموعة route لا يعني غياب الشرط؛ قد يكون في Policy أو Form Request.
- سياسات الموارد لا تمنح المدير تلقائيًا ملكية موارد الآخرين؛ إدارة الموارد لها Controllers خاصة. الصفوف والطلاب مخصصون لدور Teacher وفق سياساتهم.

## الصفوف والطلاب ومساحة العمل

- [Classroom.php](app/Models/Classroom.php) و[Student.php](app/Models/Student.php) يتبعان معلمًا عبر `teacher_id` ويستخدمان soft delete.
- العلاقة بينهما many-to-many عبر `classroom_student` الذي يحمل أيضًا `teacher_id`. الطالب يمكن أن يرتبط بأكثر من صف لنفس المعلم.
- إزالة طالب من صف في [ClassroomStudentController.php](app/Http/Controllers/Teacher/ClassroomStudentController.php) تفصل العلاقة؛ حذف الطالب نفسه عملية منفصلة في `StudentController`.
- [StudentImportService.php](app/Services/StudentImportService.php) يستورد CSV أو XLSX، العمود الأول والورقة الأولى، حتى 2000 اسم. يتجاوز عنوان العمود `name` أو `الاسم` في الصف الأول، ويتحقق من UTF-8 وطول الاسم ويرفض خلايا الصيغ. ينشئ سجلات طلاب ويربطها بالصف داخل transaction؛ لا تفترض أنه يدمج الطلاب الموجودين بالاسم.
- [StudentImportRequest.php](app/Http/Requests/Teacher/StudentImportRequest.php) يحدد امتدادات CSV/XLSX وحجمًا أقصى 2048 كيلوبايت.
- [ClassroomRosterService.php](app/Services/Teacher/ClassroomRosterService.php) يعيد الطلاب أو الأسماء بترتيب الاسم ثم المعرّف بعد فحص الصلاحية؛ endpoint: `teacher.classrooms.roster`.
- درج مساحة المعلم المشترك: [teacher-workspace-drawer.blade.php](resources/views/components/public/teacher-workspace-drawer.blade.php) و[teacher-workspace.js](resources/js/common/teacher-workspace.js).
- الدرج يستخدم أحداث `workspace:classroom-selected` و`workspace:works-opened` لتوصيل الصف أو المسابقات بالعجلة؛ هذه عقود تفاعل يجب مراعاتها عند تعديل أحد الطرفين.

## العجلة والقوائم والمسابقات

هذه ثلاث حالات مترابطة: مسودة عجلة محلية، قائمة أسماء محفوظة، ومسابقة محفوظة بمشاركين ونتائج.

- [SavedWheelService.php](app/Services/SavedWheelService.php) يدير قوائم الأسماء، حدودها وإضافة الأسماء وحذفها واستعادة القائمة.
- [CompetitionService.php](app/Services/CompetitionService.php) ينشئ المسابقة من صف أو أسماء مباشرة أو قائمة موجودة أو قائمة جديدة.
- القائمة: `saved_wheels` + `saved_wheel_names`. المسابقة: `competitions` + `competition_participants` + `competition_results`.
- الأسماء والنتائج مطبّعة في جداول منفصلة؛ [SavedWheel.php](app/Models/SavedWheel.php) و[Competition.php](app/Models/Competition.php) يقدمان accessors وعمليات توافق مثل `names` و`results`. لا تعِد تخزينها في أعمدة JSON قديمة حُذفت بالمهاجرات.
- النتائج تحتفظ بـ `name_snapshot` وترتيب الجولة وربط المشارك، بما يسمح ببقاء السجل عند تغير المشاركين النشطين.
- `sync_source_list` يسمح بمزامنة أسماء القائمة الجديدة أثناء مسودة المسابقة. عند وجود نتائج تتحول إلى `active` وتتوقف هذه المزامنة؛ القائمة الموجودة أصلًا ليست مزامنة تلقائيًا.
- الحفظ يستخدم `version` وفحص التعارض داخل transactions؛ التعارض يعاد عادةً `409` من Controller. حافظ على إرسال الإصدار وعرض رسالة التعارض في الواجهة.
- [WheelNameNormalizer.php](app/Services/WheelNameNormalizer.php) ينظف الفراغات ويزيل التكرار دون حساسية لحالة الأحرف، ويحافظ على القيم غير النصية حتى يرفضها validation.
- الواجهة تقابل ذلك في [wheel/names.js](resources/js/wheel/names.js)، والاختيار في [wheel/selection.js](resources/js/wheel/selection.js)، وإدارة التجربة والحفظ والاستيراد في `wheel/index.js`.
- مفتاح المسودة المحلية الحالي `nard-wheel-draft-v1`؛ الاسم قديم لكنه مستخدم فعليًا. تغيير أسماء مفاتيح التخزين يحتاج مراعاة المسودات الموجودة.
- واجهة العجلة مساحة عمل بارتفاع الشاشة دون تمرير الصفحة. ابتداءً من عرض 1024px تظهر الأسماء والعجلة ولوحة النتائج/الإعدادات في ثلاثة أعمدة؛ يتمرر محتوى القوائم الطويلة داخل لوحاته. تحت ذلك تظهر أزرار تنقّل بين العجلة والأسماء والنتائج، مع تمرير داخلي عند قِصر الشاشة. تبويبا النتائج والإعدادات يدعمان لوحة المفاتيح، وحجم العجلة يتبع المساحة المتاحة فعلًا باستخدام CSS container units.
- الزائر يرى توضيح المسودة المحلية ونافذة تسجيل الدخول عند طلب حفظ المسابقة. المعلم يصل إلى الصفوف و«مسابقاتي» مباشرة من لوحة الأسماء. زر حفظ المسابقة المفتوحة يفرّغ الحفظ التلقائي المعلّق؛ إنشاء المسابقة الجديدة يبقى للمسودة غير المحفوظة. يُعرض رابط تفعيل البريد للحساب غير الموثق.
- روابط الدخول وإنشاء الحساب من العجلة تمر عبر `tools.wheel.auth` لحفظ وجهة الرجوع في الجلسة؛ بعد نجاح الدخول أو التسجيل يعود المستخدم إلى العجلة. وجهات الدخول الافتراضية من باقي الموقع تبقى كما هي.
- يُحفظ سجل السحب عند إبقاء الفائز كما عند حذفه. تُقفل إضافة الأسماء وتحديدها أثناء التدوير والاستيراد وقرار الفائز؛ ونافذة الفائز تبقى مرئية في ملء الشاشة مع حصر تنقّل Tab داخل أزرارها.
- فحص الواجهة الفعلي في [tests/js/wheel-browser.test.js](tests/js/wheel-browser.test.js) يستخدم Playwright من بيئة الاختبار دون إضافته لاعتماديات التطبيق. `PLAYWRIGHT_MODULE_PATH` يحدد مسار الحزمة إذا لم تكن في `node_modules`، و`BROWSER_EXECUTABLE_PATH` يحدد Chromium (الافتراضي قناة Edge)، و`WHEEL_TEST_URL` يحدد رابط العجلة. تشغيله: `node --test tests/js/wheel-browser.test.js`. لضم حالات المعلم والمسابقة: بعد بناء Vite، شغّل `HomeWheelExperienceTest.php` مع `WHEEL_BROWSER_FIXTURES=1` ثم اختبار المتصفح مع `WHEEL_TEST_TEACHERS=1`. هذه الحالات تستخدم HTML مولّدًا من قاعدة اختبار مع API وهمي للقراءة؛ لا تنشئ حسابات في قاعدة المستخدم. الصور والـ fixtures داخل `storage/framework/testing/wheel`.
- توجد Controllers لتبادل JSON في جذر Controllers، وأخرى لصفحات التفاصيل وإدارة الأسماء داخل [Controllers/User](app/Http/Controllers/User)؛ راجع الاثنين عندما يتغير سلوك المورد.

## بقية الأدوات

### QR

- `QrCode` يدعم `static` و`dynamic` وأنواع المحتوى `url`, `text`, `wifi` وفق [QrCodeMode.php](app/QrCodeMode.php) و[QrContentType.php](app/QrContentType.php).
- [QrPayloadBuilder.php](app/Services/QrPayloadBuilder.php) و[QrContentResolver.php](app/Services/QrContentResolver.php) يبنيان المحتوى؛ [QrCodeRenderer.php](app/Services/QrCodeRenderer.php) يرسم SVG؛ [QrCodeService.php](app/Services/QrCodeService.php) يدير الحفظ والتعديل والشعار.
- معاينة عامة عبر `POST /tools/qr/render`؛ الموارد المحفوظة عبر `/qr-codes`. الرمز الديناميكي يمر بـ `/q/{public_code}` مع الحالة والصلاحية وإحصائيات المسح.
- [QrTemplate.php](app/Models/QrTemplate.php) يحدد الإطار والأبعاد وموضع QR. قالب محفوظ سابقًا قد يستعاد للعرض حتى لو صار غير نشط أو soft-deleted.
- مسودة المتصفح `muallem-qr-draft-v1`؛ تنزيل SVG/PNG في الواجهة.
- أداة QR تعمل بوضع `immersive` داخل `qrStudio` مع هيدر `tool-brand` مشترك، حفظ وتنزيل ثابتين وقائمة «رمز جديد / رموزي / ملء الشاشة». لا تظهر عناصر الموقع أو الإعلانات أو البطاقات التسويقية؛ لم يعد Controller يستعلم عن الإعلانات.
- على الحاسوب: شريط أقسام يمينًا، إعدادات قابلة للتمرير، ومعاينة تتكيف مع المساحة. دون 1024px يبدأ المحرر بالمحتوى، ويتنقل شريط سفلي ثابت بين المحتوى والمظهر والشعار والإطار والمعاينة. التمرير محصور داخل اللوحات، مع مراعاة `100dvh` والمساحة الآمنة للهاتف، وحوارات داخل جذر ملء الشاشة.
- المعاينة مؤجلة 450ms؛ الطلب السابق يُلغى عند تغير المدخلات، والاستجابات القديمة تُتجاهل، ولا يتكرر الطلب عند حدث `change` لنفس المدخلات. الخطأ يمسح المعاينة القديمة ويسمح بإعادة المحاولة. التحقق من المدخلات قبل التنزيل يعيد المستخدم إلى القسم المعني. الأيقونات تستخدم `setupBoardIcons` المحلي مثل الشهادات.
- فحوص المتصفح في [qr-browser.test.js](tests/js/qr-browser.test.js). لتوليد صفحة الرمز المحفوظ من قاعدة الاختبار، شغّل `QrToolExperienceTest.php` مع `QR_BROWSER_FIXTURES=1` بعد بناء Vite، ثم `node --test tests/js/qr-browser.test.js` مع `PLAYWRIGHT_MODULE_PATH` عند الحاجة. `QR_TEST_URL` يضبط الرابط؛ الصور والتنزيلات في `storage/framework/testing/qr`.
- تحقق تحسين QR بتاريخ 2026-12-26: نجحت **44 تجربة Pest و393 assertion** في `QrToolExperienceTest`, `QrCodeTest`, `ToolPageHeaderTest`, `HomePageTest`، و**73 اختبار JavaScript**، وبناء Vite وPint. نجحت **13 تجربة Chromium** للأداة على سبعة مقاسات من 320×568 إلى 1920×1080 تشمل الوضع الأفقي، والتخصيص والتنزيل واستعادة المسودة والتحقق والديناميكي والشبكة وإعادة المحاولة وملء الشاشة وتجاهل الردود القديمة وفتح المحفوظ. نجح كذلك فحص تطابق الهيدر مع العجلة والشهادات والسبورة على 320 و844 و1366px. روجعت صور الواجهة وPNG الناتج بصريًا؛ لم يُشغّل كامل اختبار PHP أو متصفحات أخرى.

### الشهادات

- صفحة الشهادات مساحة عمل مستقلة عبر `layouts.app` مع `immersive=true` و`fullWidth=true`؛ لا تحمل حملات إعلانية ولا تعرض هيدر الموقع أو الفوتر أو عنوان الصفحة العام. تتبع الثيم الفاتح والبنفسجي للعجلة والسبورة، مع شريط ثابت للحفظ والمعاينة والتصدير والعودة للرئيسية.
- هوية الشريط مختصرة مثل العجلة: الشعار و«الأدوات / إنشاء الشهادات» بسطر واحد. اسم التصميم وتعديله وحالة الحفظ في شريط هادئ أسفل التصميم. تُمنع `::before` و`::after` بقواعد `!important` فقط للأيقونات التي رُسمت محليًا (`data-board-icon`) داخل الشهادات، لأن CSS الخاص بـ Font Awesome خارج طبقات Tailwind قد يعيد إظهار الأيقونة الخطية بجانب SVG.
- تحقق تبسيط الهوية وإصلاح الأيقونات: نجحت `CertificateToolExperienceTest` و`ToolPageHeaderTest` (**14 اختبارًا، 224 assertion**) والبناء وPint؛ ونجحت **9 تجارب متصفح متأثرة** تشمل المقاسات السبعة، فتح الشهادة المحفوظة، وحقن CSS خارجي يحاكي أيقونات Font Awesome للتأكد من عدم تكرار الأيقونات الثابتة والمضافة وتغيّر أيقونة ملء الشاشة. أصبحت مجموعة المتصفح 20 تجربة، ولم تُعد المجموعة كاملة لهذا الإصلاح.
- تبويبات الطلاب والقوالب وإضافة النص والطبقات بجانب التصميم على الحاسوب؛ على الهاتف ينتقل التنقل إلى أسفل الشاشة وتُمرّر مساحة العمل داخليًا مع بقاء الإجراءات ظاهرة. الوضع الأفقي القصير يستخدم أعمدة مضغوطة. ملء الشاشة يستهدف `certificateStudio` كاملًا، بما فيه نوافذ الاستيراد والتصدير. واجهة الطلاب في `certificate-recipients.blade.php` ونوافذها في `certificate-batch-dialogs.blade.php` كي لا تُخفى الحوارات عند تبديل التبويب.
- [CertificateService.php](app/Services/CertificateService.php) و[Certificate.php](app/Models/Certificate.php) يديران التصميم والعنوان والقالب والخلفية والإصدار.
- [CertificateTemplate.php](app/Models/CertificateTemplate.php) للقوالب، مع الحفاظ على إمكانية فتح قالب مستخدم سابقًا بعد تعطيله أو حذفه منطقيًا.
- التصميم والمعاينة والطباعة والمسودات المحلية في [certificate-tool.js](resources/js/certificate-tool.js). ملفات الخلفية المخصصة محفوظة على disk خاص وتُقدّم عبر Controller مصرح.
- تدعم الأداة وضعًا فرديًا وآخر جماعيًا: اسم مفرد أو لصق أسماء (اسم في كل سطر) أو استيراد صف مع بحث وصفحات ومعاينة وتأكيد، باستخدام [classrooms.js](resources/js/smart-board/classrooms.js) ومساري `teacher.classrooms.index` و`teacher.classrooms.roster` وصلاحياتهما الحالية. لا يعدّل الاستيراد الصف الأصلي، ولا تُدمج أسماء الطلاب المتطابقة.
- [certificate-recipients.js](resources/js/certificate-recipients.js) يدير الطلاب والتحديد والبحث والتنقل بين المعاينات والتصدير والإلغاء. [certificate-data.js](resources/js/certificate-data.js) يعرّف المتغيّر النصي `{{student_name}}`؛ يبقى المتغيّر في التصميم المحفوظ ويُستبدل عند المعاينة والتصدير فقط. يمكن تحويل النص المحدد إلى متغيّر أو إضافة مربع اسم جديد، وتُصغّر الأسماء الطويلة تلقائيًا؛ يُمنع التصدير إذا لم يتسع مربع الاسم حتى عند الحد الأدنى.
- [certificate-downloads.js](resources/js/certificate-downloads.js) يُنشئ PNG عالي الدقة وPDF من صفحة A4 لكل طالب، مع اتجاه أفقي/عمودي بحسب التصميم. التصدير الجماعي يجمع الملفات في ZIP بأسماء عربية مرقمة تمنع التصادم. PDF صورة نقطية تحافظ على تشكيل العربية والخطوط، بدقة مستهدفة 300 dpi؛ لا يحتوي نصًا قابلًا للتحرير. تُنشأ الملفات بالتتابع داخل المتصفح دون إرسال صور الشهادات للخادم أو إضافة dependencies.
- الحدود: 2000 اسم، 150 حرفًا للاسم، 200 شهادة لكل دفعة تصدير، وحماية لحجم الأرشيف عند 250 MiB؛ القوائم الأكبر تُصدّر على دفعات بتغيير الطلاب المحددين. حد التصاميم المحفوظة في الحساب بقي 5، وهو مستقل عن عدد الشهادات المصدّرة.
- مسودات الشهادات مفصولة حسب الحساب والوثيقة: `muallem-certificate-draft-v1:{draftScope}:{id|new}`، مع ترحيل المسودة القديمة واستعادة مسودة الضيف عند الانتقال للدخول. قائمة الطلاب والتحديد يُحفظان محليًا فقط ولا يُضافان إلى تصميم الحساب. الاسم الفردي يُحفظ في `design.student_name` ويُستعاد عند فتح الشهادة من الحساب، بينما يبقى متغيّر النص ليُعاد استخدام التصميم مع صف آخر.
- الخط الافتراضي الجديد RB محلي، وأيقونات المحرر تستعمل renderer السبورة المحلي مع مسارات إضافية؛ التصاميم السابقة تحتفظ بخطوطها. الاحتواء يراعي عرض وارتفاع مساحة العمل، والواجهة تعرض حالة الحفظ على الهاتف وتمنع اختصارات تحرير التصميم أثناء فتح الحوارات.

### الروابط المختصرة

- صفحة الأداة تستخدم `immersive=true` مع `shortLinkStudio` وهيدر `tool-brand` المشترك، ورابط «روابطي» وملء الشاشة. أُزيلت إعلانات الصفحة واستعلاماتها من `ShortUrlToolController`؛ مساحة العمل تُمرّر داخليًا ويبقى الهيدر ثابتًا. النموذج يبدأ بالرابط الطويل، ثم الاختيار التلقائي أو المخصص، وخيارات الانتهاء المطوية. الخط RB المحلي وأيقونات SVG من renderer السبورة مع مسارات إضافية خاصة بالأداة.
- النتيجة تعرض النسخ والمشاركة الأصلية عندما يدعمها المتصفح، وتنزيل/تخصيص QR والإدارة. نوافذ تعديل المقطع وQR تستخدم `dialog` الأصلي لحصر التركيز وإغلاق Escape؛ خطأ تعديل المقطع يظهر داخل نافذته. رفض الحافظة يترك الرابط قابلًا للتحديد والنسخ اليدوي. يتحدث `short_link` في عنوان الصفحة بعد الإنشاء لتُفتح النتيجة عند إعادة التحميل، ويُزال عند بدء رابط جديد.
- مسودة الانتقال لتسجيل الدخول في `sessionStorage` تحفظ الرابط والمقطع وتاريخ الانتهاء. «اختصار رابط جديد» يمسح الحقول ويعيد الوضع التلقائي ويغلق الخيارات. طلبات معاينة QR تتجاهل الردود القديمة وتُلغى معايناتها المؤجلة عند الانتقال إلى نتيجة جديدة.
- [ShortLinkService.php](app/Services/ShortLinkService.php) يدير الوجهة و`slug` والحالة والانتهاء وتصميم QR و`version`.
- التحويل العام `/short/{slug}` في [ShortLinkRedirectController.php](app/Http/Controllers/ShortLinkRedirectController.php)؛ تفاصيل المالك `/dashboard/links/{shortLink}`.
- سجلات `short_link_daily_stats` تحفظ الزيارات اليومية، وإجمالي وفريد الزيارات في `short_links`؛ عمليات الإنشاء والتعديل وQR تتطلب بريدًا موثقًا.
- تحقق تحسين 2026-12-26: نجحت **52 تجربة Pest و359 assertion** في `ShortUrlToolExperienceTest`, `ShortLinkTest`, `ToolPageHeaderTest`, `HomePageTest`، وPint وبناء Vite. نجحت **13 تجربة Chromium** في [short-link-browser.test.js](tests/js/short-link-browser.test.js)، تشمل سبعة مقاسات من 320×568 إلى 1920×1080 والوضع الأفقي، الإنشاء وإعادة المحاولة ورفض الحافظة، المقطع المخصص وحصر التركيز، استعادة المسودة والانتهاء بعد الدخول، تنزيل PNG/SVG، المشاركة وملء الشاشة والحساب غير الموثق، دون أخطاء JavaScript. روجعت صور الديسكتوب والهاتف ونافذة QR بصريًا؛ التنزيل يظهر أولًا على الهاتف وزر الإغلاق يبقى ظاهرًا أثناء التمرير. تُولّد fixtures من قاعدة الاختبار بتشغيل `ShortUrlToolExperienceTest` مع `SHORT_LINK_BROWSER_FIXTURES=1` بعد البناء، ثم يشغّل ملف المتصفح مع `PLAYWRIGHT_MODULE_PATH` المتاح و`SHORT_LINK_TEST_URL` اختياريًا. طلبات إنشاء/تعديل المتصفح تستخدم ردودًا اختبارية، بينما تغطي Pest العمليات الحقيقية؛ لا تُنشأ روابط في قاعدة المستخدم. لم تتغير dependencies أو schema ولم يُشغّل كامل الاختبارات.

### السبورة الذكية

- روابط الدخول وإنشاء الحساب من السبورة تستخدم `tools.smart-board.auth` لحفظ وجهة العودة في الجلسة؛ يعود المستخدم إلى السبورة بعد نجاح الدخول أو التسجيل، حتى بعد محاولة دخول فاشلة أو الانتقال من الدخول إلى إنشاء الحساب. يغطي ذلك `SmartBoardAuthenticationTest`.
- [smart-board/state.js](resources/js/smart-board/state.js) يعرّف الحالة والعناصر وتطبيعها؛ `index.js` للتفاعل، `storage.js` للمسودات في IndexedDB، `image.js` لمعالجة الصور.
- أُزيل استيراد القوائم المحفوظة **من السبورة فقط**؛ بقية ميزة القوائم ما زالت موجودة لحذفها لاحقًا. [classrooms.js](resources/js/smart-board/classrooms.js) يستخدم مساري الصفوف الحاليين `teacher.classrooms.index` و`teacher.classrooms.roster`، مع بحث وتقسيم صفحات ومعاينة وتأكيد قبل الاستيراد. يضيف نشاط اختيار طالب أو مجموعات، أو يملأ أسماء النشاط المفتوح حتى الضغط على «تطبيق». تُنسخ أسماء الطلاب دون تعديل الصف الأصلي، وتُحفظ الأسماء المتطابقة لطلاب مختلفين.
- شريط السبورة يجمع الاسم القابل للتعديل وحالة الحفظ والملفات والتنظيف والمساعدة في قائمة الخيارات، وله زر استيراد صف مباشر؛ أُزيل الاسم والحالة من الهيدر والنص الإرشادي فوق اللوحة. دليل البداية لا يفتح تلقائيًا. يدعم `P` للرسم و`V` للتحريك، والنقر المزدوج لإعدادات الأداة، ووضع عرض مع زر خروج قابل للمس. شريط التحديد خارج مساحة الرسم ليبقى واضحًا عند التصغير.
- [viewport.js](resources/js/smart-board/viewport.js) يملأ العرض والارتفاع المتاحين في الوضع التلقائي «ملء مساحة الشاشة»، ويحافظ على النسب الثابتة عند اختيار 16:9 أو 4:3. السبورة تمتد حتى حواف المساحة تحت الهيدر مع تحكم تكبير وشريط أدوات عائمين دون حجز صفوف لهما. يدعم التكبير حتى 200% وتمرير المساحة المكبرة دون تغيير إحداثيات الأدوات المحفوظة. القياس يعتمد حدود الحاوية المستقلة عن أشرطة التمرير، مع احتواء تجاوز اللوحة المحوّلة وجدولة `ResizeObserver` عبر `requestAnimationFrame` لتثبيت العرض. وضع العرض يملأ الشاشة ويعيد التمرير للصفر دون تمرير تلقائي عند نقل التركيز.
- الواجهة تستخدم `100dvh` وتعيد ترتيب أشرطة التحكم للشاشات الصغيرة. الخط العربي RB والأيقونات في [icons.js](resources/js/smart-board/icons.js) محلية ولا تعتمد على تحميل الخطوط والأيقونات الخارجية.
- تحقق توسيع المساحة وثبات العرض: نجحت **13 تجربة Pest و158 assertion** (`SmartBoardToolExperienceTest`, `ToolPageHeaderTest`)، و**73 اختبار JavaScript**، و**10 تجارب متصفح للسبورة** تشمل ملء المساحة وثبات إطارات العرض وحفظ إحداثيات العناصر عبر سبعة مقاسات، مع فحص 16:9 عند 1913×900 دون أشرطة تمرير أو أخطاء JavaScript. نجح أيضًا اختبار هوية الأدوات الثلاث وتعديل اسم السبورة من قائمة الخيارات على ثلاثة عروض. روجعت صور الهاتف والحاسوب ووضع العرض، ونجح بناء Vite وPint؛ لم يُشغّل كامل Pest suite أو سيناريوهات استيراد المعلم لهذا التعديل.
- العناصر الحالية تشمل النص والساعة والتقويم والمؤقت ووقف الوقت وإشارة المرور والنقاط والنرد والاختيار العشوائي والمجموعات والصورة والتضمين وQR والاستطلاع.
- [ValidSmartBoardState.php](app/Rules/ValidSmartBoardState.php) يتحقق من الحالة على الخادم؛ [SmartBoardService.php](app/Services/SmartBoardService.php) للحفظ، و`SmartBoardAssetController` للأصول الخاصة.
- التحقق يقبل أداة `calendar` الموجودة في السبورة الافتراضية؛ كان غيابها من الأنواع المقبولة يمنع حفظ السبورة الافتراضية.
- الاستطلاع المشترك منفصل عن حفظ السبورة: [SmartBoardSessionService.php](app/Services/SmartBoardSessionService.php) و`smart_board_sessions` و`smart_board_poll_responses`.
- يمكن إنشاء جلسة دون تسجيل دخول؛ لها رمز عام من 6 محارف وصلاحية ساعتين، وإدارة عبر المالك المسجل أو `X-Smart-Board-Token`. مسار الانضمام `/board/join/{public_code}`.
- الرد يحدّث اختيار المشارك ضمن الاستطلاع نفسه بدل تكرار مشاركته. تحديث النتائج في الواجهة مرتبط بزر التحديث وفق الاختبارات الحالية؛ لا تفترض وجود WebSockets.

### مدرب الطباعة

- العربية والإنجليزية؛ المحتوى يأتي من [TypingLesson.php](app/Models/TypingLesson.php) و[TypingLessonPassage.php](app/Models/TypingLessonPassage.php)، مع التفعيل والترتيب و`content_version` للمقاطع.
- `Site/TypingTrainerController` يرسل الدروس والمقاطع النشطة إلى `typingTrainerConfig`؛ الإدارة تعدلها عبر `Admin/TypingLessonController` و`Admin/TypingLessonPassageController`.
- ملفات `typing-trainer/content.js`, `state.js`, `index.js` تتولى لوحة المفاتيح والمقاييس والتقدم. التقدم وتفضيلات الصوت محلية في `localStorage`، وليست سجل نتائج مستخدم على الخادم.

### تسجيل الشاشة والمونتاج

- أداة محلية داخل المتصفح؛ لا يوجد نموذج Eloquent لمشاريع التسجيل أو مسار رفع تسجيلات ضمن routes الحالية.
- `capture.js`: التقاط الشاشة والكاميرا والصوت؛ `state.js`: المشروع والمقاطع والتعديلات والتاريخ والترجمة؛ `renderer.js`: معاينة الصورة والصوت؛ `export.js`: تصدير WebM وتحويل MP4 بحسب الدعم.
- `storage.js` يستخدم IndexedDB للبيانات وOPFS للملفات؛ `mediabunny` في مسار التصدير. الإمكانات تعتمد على دعم المتصفح والأذونات، ويجب اختبارها في المتصفح عند تعديل الالتقاط أو التصدير.
- الاستوديو يعمل بوضع تركيز `immersive` بهيدر `tool-brand` مشترك، وشريط مستقل لاسم المشروع وحالة الحفظ، وأزرار حفظ وتصدير وتسجيل، وقائمة مشروع فارغ جديد وملء الشاشة ودليل الاختصارات. الألوان فاتحة وبنفسجية، والخط RB والأيقونات SVG محلية عبر `screen-recorder/icons.js`. تخصيص الواجهة في `resources/css/screen-recorder-studio.css`، مستورد من `app.css` ومحصور داخل الأداة.
- أُزيل حاجب الهاتف: شريط قابل للتمرير ينتقل بين مكتبة الأدوات والخصائص والمعاينة، مع خط زمني مستقل. الكاميرا والاستيراد والمونتاج متاحة بحسب دعم المتصفح؛ عند غياب `getDisplayMedia` يُعطّل خيارا تسجيل الشاشة ويُختار تسجيل الكاميرا. تغيير نسبة الأبعاد يغيّر أبعاد canvas الفعلية، وزر ملاءمة الخط الزمني يعرض المشروع كاملًا.
- واجهة البداية تتكيّف مع ارتفاع حاوية المعاينة عبر container queries لإبقاء أزرار التسجيل والاستيراد ظاهرة دون قص؛ ملاءمة الفيديو تحسب المساحة بعد الحشوات. أضيف فحص حدود محتوى البداية والفيديو ومقاسا 1600×720 و1920×800 إلى اختبارات التخطيط.
- التسجيل يعرض معاينة حيّة صامتة للشاشة والكاميرا وحالة التوقف المؤقت، ويقفل تحرير المشروع أثناء الالتقاط أو الاستيراد أو التصدير. تسجيل الكاميرا وحدها يُضاف لمسار الشاشة بمساحة كاملة؛ تسجيلها مع الشاشة يبقى مسار كاميرا مستقلًا. تُحرّر الأجهزة عند النهاية والفشل، وتُحفظ المسارات السليمة مع تنبيه عند فشل مسار آخر. طلب معاينة الميكروفون المتأخر يُلغى منطقيًا عند إغلاق النافذة، وتُوقف مساراته عند وصول الرد.
- الحفظ التلقائي والصريح وسجل الاستعادة تمر عبر طابور كتابة واحد لمنع تداخل النسخ. لا ينتقل «مشروع فارغ جديد» إذا فشل حفظ المشروع الحالي. «مشاريعي» يعرض المشاريع المحفوظة على المتصفح والجهاز نفسه؛ الحفظ ليس مزامنة حساب أو نسخة محمولة. الاختصارات لا تغيّر المونتاج أثناء الكتابة أو فتح الحوارات؛ `Ctrl+S` للحفظ والأسهم للتنقل إطارًا واحدًا.
- صوت الفيديو المستورد يدخل في مكساج المعاينة والتصدير مع الكتم ومستوى الصوت. قراءة مدة الوسائط تستخدم `mediabunny` حتى لملفات WebM التي لا تعطي مدة محدودة في عنصر video؛ الملفات التالفة أو الأطول من ساعة تُرفض. التصدير المحلي يعمل بالزمن الحقيقي إلى WebM، ثم تحويل اختياري إلى MP4 بحسب المرمّز؛ يُطلب إبقاء النافذة ظاهرة. مسار صامت يحافظ على تدفق الترميز للمشاريع دون صوت، وتنزيل WebM يحتفظ ببياناته قبل حذف الملف المؤقت. Escape وإغلاق حوار التصدير يلغيان العملية. لا توجد dependencies أو تغييرات schema جديدة.
- فحوص المتصفح في [screen-recorder-browser.test.js](tests/js/screen-recorder-browser.test.js)، وتشغّل بـ `node --test tests/js/screen-recorder-browser.test.js` مع `PLAYWRIGHT_MODULE_PATH` عند الحاجة و`RECORDER_TEST_URL` اختياريًا. الصور والملفات المصدّرة تحت `storage/framework/testing/screen-recorder`. الالتقاط في الاختبارات يستعمل canvas ومسارات صوت صامتة بدل الوصول لأجهزة المستخدم؛ بقية MediaRecorder والتخزين والتصدير تعمل فعليًا في Chromium.
- تحقق تحسين 2026-12-26: نجحت **16 تجربة Pest و117 assertion** (`ScreenRecorderToolExperienceTest`, `ToolPageHeaderTest`)، و**76 اختبار JavaScript**، وPint وبناء Vite. تغطي مجموعة المتصفح **17 سيناريو**: المقاسات السبعة والوصول لكل مسارات الخط الزمني، النص ولونه، القص والتقسيم والتراجع والحفظ وإعادة الفتح، الاختصارات وملء الشاشة، تنزيل WebM وMP4 وفحص المدة والأبعاد، استيراد WebM ورفض التالف، فشل الحفظ، التسجيل والتوقف المؤقت والعلامات وتحرير الأجهزة، رفض الإذن، الكاميرا وحدها، وفشل وجهة التصدير وإعادة المحاولة. نجحت السيناريوهات مع إعادة الفحوص المتأثرة بعد الإصلاحات؛ روجعت صور الهاتف والحاسوب والمونتاج ونافذة التسجيل. لم تُختبر أجهزة فعلية أو متصفحات أخرى ولم يُشغّل كامل Pest suite.

## خريطة البيانات والتخزين

| المجال | الجداول الرئيسية |
| --- | --- |
| الحسابات والربط | `users`, `api_clients`, `external_user_links`, `personal_access_tokens` |
| المعلم | `classrooms`, `students`, `classroom_student` |
| العجلة | `saved_wheels`, `saved_wheel_names`, `competitions`, `competition_participants`, `competition_results` |
| QR والروابط | `qr_codes`, `qr_templates`, `qr_code_daily_stats`, `short_links`, `short_link_daily_stats` |
| الشهادات | `certificates`, `certificate_templates` |
| السبورة | `smart_boards`, `smart_board_assets`, `smart_board_sessions`, `smart_board_poll_responses` |
| الطباعة | `typing_lessons`, `typing_lesson_passages` |
| الإدارة والقياس | `ad_campaigns`, `ad_daily_stats`, `daily_metrics`, `unique_metric_events`, `seo_settings`, `site_settings`, `admin_audit_logs` |

جداول Laravel للبنية التحتية تشمل sessions/cache/jobs/migrations/password reset tokens. كثير من الموارد تستخدم soft delete؛ الاستعادة والعدّ وحدود الاستخدام تحتاج مراعاة ذلك.

[config/filesystems.php](config/filesystems.php): disk `local` في `storage/app/private`؛ `public` في `storage/app/public` ويرتبط بـ `public/storage`. شعارات المستخدم في `qr-logos`، وخلفياته في `certificate-backgrounds`، وأصول السبورة في `smart-boards/{id}` على `local`؛ لا تحولها إلى روابط عامة عند إعادة تصميم الواجهة.

هناك ثلاث طبقات مختلفة للحفظ: MySQL لموارد الحساب، وملفات Laravel للصور المرفوعة، وlocalStorage/IndexedDB/OPFS لمسودات وأعمال المتصفح. لا تعني المسودة المحلية وجود نسخة في حساب المستخدم.

## الحدود الحالية

| المورد | الحد |
| --- | --- |
| القوائم المحفوظة | 5 |
| الأسماء في القائمة | 2000 |
| QR محفوظ | 5 |
| روابط مختصرة | 100 |
| شهادات محفوظة | 5 |
| سبورات محفوظة | 20 |
| عناصر السبورة | 40 |
| حجم حالة السبورة | 524288 بايت |
| أصول السبورة | 10 |
| مسابقات المستخدم | 100 داخل `CompetitionService` |
| أسماء المسابقة | 2000 داخل خدمة المسابقات والتحقق |

الأرقام الأولى من `config/resource_limits.php`. حدود عدد الموارد تختلف عن rate limits اليومية/الدقيقة في `AppServiceProvider`؛ عند تغيير حد راجع الخادم وconfig المرسل للواجهة والاختبارات.

## الإدارة والإعلانات وSEO والتكامل

- الإدارة تشمل الحسابات والمعلمين ودعواتهم، القوائم، الإعلانات، قوالب QR والشهادات، دروس الطباعة ومقاطعها، عملاء API، الإحصائيات، الفوتر، SEO وسجل الإدارة.
- [AdminAuditService.php](app/Services/AdminAuditService.php) يسجل الإجراءات وقيم قبل/بعد والسياق؛ استخدمه باتساق مع الإجراءات المجاورة.
- [AdCampaignSelector.php](app/Services/AdCampaignSelector.php) يختار الحملة بوزنها بعد فلترة الأهلية والموضع والوقت. المواضع: أعلى/جانبي/أسفل؛ [campaigns/tracking.js](resources/js/campaigns/tracking.js) يتابع الظهور والنقرات.
- [MetricService.php](app/Services/MetricService.php) يعد الأحداث اليومية، ويمنع تكرار الأحداث الفريدة عبر `unique_metric_events`؛ [VisitorIdentity.php](app/Services/VisitorIdentity.php) لهوية الزائر.
- [SeoPage.php](app/SeoPage.php) مصدر تعريف الصفحات العامة وdefaults؛ [SeoManager.php](app/Services/SeoManager.php) يقرأ إعداداتها مع cache لمدة 300 ثانية. sitemap وrobots لهما Controllers مستقلان.
- [SiteSettingsManager.php](app/Services/SiteSettingsManager.php) و[FooterComposer.php](app/View/Composers/FooterComposer.php) يجهزان روابط الفوتر مع cache؛ تغييرات الإدارة تحتاج إبطال cache المناسب.
- API الخارجي الوحيد المعرّف في `routes/api.php`: `POST /api/v1/users`؛ يمر بـ Sanctum ثم `trusted-api-client` وحد طلبات خاص.
- [EnsureTrustedApiClient.php](app/Http/Middleware/EnsureTrustedApiClient.php) يتحقق من العميل النشط وصلاحية التوكن وIP المسموح. [ProvisionApiUser.php](app/Actions/ProvisionApiUser.php) يربط `external_id` بالعميل ويمنع إنشاء حساب متكرر لنفس الربط.
- الحساب الجديد من API يحصل على كلمة مرور مؤقتة تُعاد مرة واحدة و`must_change_password=true`؛ لا تحفظ كلمات المرور أو التوكنات في هذا المرجع أو السجلات.
- [ApiResponse.php](app/Http/Responses/ApiResponse.php) و[ApiExceptionResponse.php](app/Http/Responses/ApiExceptionResponse.php) يعرفان استجابة API ذات `success/message/data/errors/code/request_id`. لا تفترض أن كل JSON في routes الويب له هذا الغلاف.

## الواجهة المشتركة

- [layouts/app.blade.php](resources/views/layouts/app.blade.php) القشرة العامة: RTL، SEO، Vite، الهيدر والفوتر. `fullWidth` يوسع المحتوى و`immersive` يخفي الهيدر والفوتر وزر الرجوع للأعلى.
- [layouts/public.blade.php](resources/views/layouts/public.blade.php) يبني على `app`؛ [layouts/panel.blade.php](resources/views/layouts/panel.blade.php) مشترك للمعلم والإدارة، ولهما تعريفات تنقل منفصلة في `teacher` و`admin`. المصادقة في `layouts/auth`.
- العجلة والسبورة والشهادات وQR والروابط المختصرة ومسجل الشاشة تستخدم حاليًا `immersive=true`؛ بقية الأدوات تستخدم القالب العام المعتاد.
- العجلة والشهادات والسبورة وQR والروابط المختصرة تشترك في [tool-brand.blade.php](resources/views/components/public/tool-brand.blade.php) لمنطقة الشعار في الهيدر، بحسب تصميم العجلة: رابط الرئيسية، شعار 44px على الحاسوب و32px دون 1024px، وخط Tajawal مع «الأدوات / اسم الأداة» وفاصل وحدود ومسافات مشتركة. يُخفى النص دون 640px مثل العجلة. إعدادات عنوان السبورة وحفظها مستقلة عن هذا المكوّن؛ عنوان الشهادات الدلالي يبقى متاحًا لقارئات الشاشة.
- على التابلت حتى عرض 1023px تنتقل إجراءات السبورة إلى سطر ثانٍ؛ اسم السبورة وحالة الحفظ متاحان داخل قائمة الخيارات. تحقق توحيد الهوية في `ToolPageHeaderTest` والأداة في ملفات `SmartBoardToolExperienceTest`, `CertificateToolExperienceTest`, `HomeWheelExperienceTest` نجح: **42 اختبارًا و532 assertion**، مع بناء Vite وPint. اختبار المتصفح في `certificate-browser.test.js` يقارن التنسيقات الفعلية للأدوات الثلاث على 320 و844 و1366px ويختبر تعديل اسم السبورة داخل قائمة الخيارات؛ يبقى فحص تكرار الأيقونات مستقلًا.
- المكونات القابلة لإعادة الاستخدام في [components/public](resources/views/components/public): `site-header`, `site-footer`, `tool-page-header`, `advertisement`, `teacher-workspace-drawer`. إدارة أسماء الموارد لها [names-manager.blade.php](resources/views/components/user/names-manager.blade.php).
- [resources/js/app.js](resources/js/app.js) يحمل الوحدات شرطيًا بناءً على IDs و`data-*`. تغيير HTML أو نقل عناصر config قد يعطل تحميل الأداة حتى لو بقيت ملفات JavaScript كما هي.
- [resources/css/app.css](resources/css/app.css) يجمع Tailwind والتنسيقات المخصصة. الخط العربي العام Tajawal، مع ملفات RB محلية وخطوط إضافية للشهادات. توجد اعتمادات خارجية للخطوط وFont Awesome وGoogle Tag Manager في القوالب.
- عدّل المصادر في `resources`، ثم ابنِ عبر Vite عند الحاجة؛ `public/build` ناتج بناء وموجود بالفعل ضمن تغييرات Git الحالية.

## التشغيل والاختبارات

الأوامر من جذر المشروع، بعد توفر البيئة والاعتمادات:

```powershell
composer run dev
npm run dev
npm run build
php artisan route:list --except-vendor --no-interaction
php artisan test --compact tests/Feature/HomePageTest.php
npm run test:js
vendor/bin/pint --dirty --format agent
```

`composer run dev` يشغل خادم Laravel وqueue listener وVite. `composer run setup` يثبت الاعتمادات ويولد المفتاح ويشغل migrations والبناء؛ لا تستخدمه كأمر فحص عادي لبيئة موجودة. استخدم Boost `get-absolute-url` قبل إعطاء المستخدم رابط تشغيل، ولا تفترض اسم نطاق أو منفذ.

- [phpunit.xml](phpunit.xml): SQLite `:memory:`، cache/session/mail بنمط array، queue بنمط sync.
- [tests/Pest.php](tests/Pest.php): `LazilyRefreshDatabase` لاختبارات Feature. لا توجه الاختبارات إلى قاعدة المستخدم الفعلية.
- [tests/js/run.js](tests/js/run.js) يحمل اختبارات حالة السبورة والطباعة ومسجل الشاشة وتنظيف أسماء العجلة والاختيار.
- الاختبارات الحالية تتضمن assertions على HTML ونصوص المصادر، وليست جميعها اختبارات متصفح فعلية؛ تغيير التصميم قد يتطلب تحديث توقعات قديمة.

| نطاق التغيير | اختبارات البداية في `tests/Feature` |
| --- | --- |
| الرئيسية والقوالب | `HomePageTest`, `ToolPageHeaderTest` وملفات `*ToolExperienceTest` |
| العجلة والقوائم | `HomeWheelExperienceTest`, `SavedWheelTest`, `CompetitionTest`, `WheelDataNormalizationTest`, `UserResourceDetailsTest` |
| الصفوف والطلاب | `TeacherManagementTest`, `TeacherImportTest`, `PhaseOneWorkspaceTest` |
| الحسابات | `AuthenticationTest`, `SocialAuthenticationTest`, `TeacherInvitationTest`, `DashboardTest` |
| QR والروابط والشهادات | `QrCodeTest`, `ShortLinkTest`, `CertificateTest` وتجارب أدواتها |
| السبورة | `SmartBoardTest`, `SmartBoardSessionTest`, `SmartBoardToolExperienceTest` |
| الطباعة والتسجيل | `TypingTrainerToolExperienceTest`, `AdminTypingLessonTest`, `ScreenRecorderToolExperienceTest` واختبارات JS |
| الإدارة والتكامل | ملفات `Admin*Test`, `AdvertisingSeoTest`, `TrustedUserApiTest` |

المهام المجدولة في [routes/console.php](routes/console.php): تنظيف unique metric events عند 00:15، توكنات Sanctum المنتهية عند 00:30، وجلسات السبورة المنتهية منذ أكثر من يوم عند 00:45، مع منع التداخل و`onOneServer`. وجود التعريف لا يثبت تشغيل scheduler في بيئة النشر.

## حالة المراجعة ونقاط الانتباه

- نطاق المراجعة: بنية المشروع ومساراته ومخطط قاعدة البيانات، منطق الأدوات والحسابات والصلاحيات، القوالب ووحدات الواجهة، وإعدادات وفهرس الاختبارات. لم تُجرَ جولة بصرية شاملة أو تجربة أجهزة التسجيل/الكاميرا أو الدخول الحقيقي عبر Google أو إرسال بريد فعلي.
- عند البداية كانت هناك تعديلات غير محفوظة في العجلة وطلبات القوائم والمسابقات وخدماتها ودرج المعلم وCSS والاختبارات وملفات build؛ وأضيفت سابقًا ملفات `WheelNameNormalizer.php`, `wheel/names.js`, `wheel/selection.js` واختباراتها. هذه أعمال سابقة لهذه المراجعة، وليست تغييرات أنشأها إعداد المرجع.
- فحص `php artisan route:list --except-vendor --no-interaction --json` نجح.
- فحص `npm run test:js` انتهى بنجاح: تقرير Node يعرض **64 اختبارًا ناجحًا و0 فاشل**، مع تحميل اختبارات العجلة من runner. ظهر تحذير صلاحيات من مشغل `npm.ps1` عند فحص مسار المستخدم، لكن الأمر أكمل بنجاح.
- في تحسين العجلة بتاريخ 2026-12-26 اعتُمد وضع immersive صراحةً؛ حُدّثت توقعات `HomePageTest` و`ToolPageHeaderTest` لتتحقق من شريط الأداة والعودة للرئيسية دون هيدر وفوتر الموقع. اختبارات الواجهة المرتبطة (`HomeWheelExperienceTest`, `HomePageTest`, `ToolPageHeaderTest`, `PhaseOneWorkspaceTest`) نجحت: **43 اختبارًا و333 assertion**. نجح أيضًا بناء Vite وPint واختبارات JavaScript الـ64.
- نجحت **15 تجربة متصفح Chromium** للعجلة: الديسكتوب من 1024×600 إلى 1920×1080، والموبايل/التابلت من 320×568 إلى 768×1024، والإضافة واللصق والقوائم الطويلة والتدوير والتصدير واستعادة النتائج بعد إعادة التحميل وملء الشاشة وحصر التركيز، إضافةً إلى تخطيط المعلم والمسابقة المحفوظة بالـ fixtures. لم تُسجّل أخطاء JavaScript في هذه التجارب. روجعت صور الديسكتوب والموبايل بصريًا؛ لا يغني ذلك عن اختبار أجهزة فعلية أو متصفحات أخرى.
- تحسين السبورة بتاريخ 2026-12-26: نجحت **37 تجربة Pest و301 assertion** لملفات `SmartBoardToolExperienceTest`, `SmartBoardTest`, `SmartBoardSessionTest`, `PhaseOneWorkspaceTest`, `HomePageTest`, `ToolPageHeaderTest`، و**66 اختبار JavaScript**، وبناء Vite وPint. نجحت **13 تجربة Chromium** في [smart-board-browser.test.js](tests/js/smart-board-browser.test.js): سبعة أحجام من 320×568 إلى 1920×1080 تشمل الوضع الأفقي، والتكبير والسحب والرسم والتراجع والعرض، والاستيراد إلى نشاط جديد أو قائم والإلغاء والصف الفارغ والبحث والصفحات وإعادة المحاولة، دون أخطاء JavaScript. روجعت صور الديسكتوب واستيراد الصف على الهاتف بصريًا. اختبارات المتصفح تستخدم fixtures مولّدة بتشغيل اختبار تجربة السبورة مع `BOARD_BROWSER_FIXTURES=1`، ثم `node --test tests/js/smart-board-browser.test.js` مع `BOARD_TEST_TEACHERS=1` ومسار Playwright المتاح عبر `PLAYWRIGHT_MODULE_PATH`؛ تُخفي شريط debugbar في المتصفح الاختباري فقط. لم تُغيّر dependencies أو schema ولم يُشغّل كامل test suite.
- تحسين الشهادات بتاريخ 2026-12-26: نجحت **29 تجربة Pest و306 assertions** لملفات `CertificateToolExperienceTest`, `CertificateTest`, `PhaseOneWorkspaceTest`, `ToolPageHeaderTest`، و**73 اختبار JavaScript**، وبناء Vite وPint. نجحت **17 تجربة Chromium** في [certificate-browser.test.js](tests/js/certificate-browser.test.js)، تشمل سبعة مقاسات، استيراد الصفوف والبحث والصفحات والأخطاء والصف الفارغ، الأسماء المتكررة، التحديد واستعادة المسودة، تحريك المتغيّر والتراجع، تنزيل PDF/PNG داخل ZIP، الإلغاء، حدود الدفعة، القالب العمودي والاسم الطويل، وتحميل الاسم الفردي المحفوظ وإرساله عند الحفظ. روجعت صور الواجهة والشهادة الناتجة بصريًا، وفُحص ZIP بمكتبة `zipfile` وPDF بواسطة `pypdf` وPNG بواسطة Pillow؛ نجح أيضًا فحص متصفح محدود للسبورة بعد إعادة استخدام renderer الأيقونات. لتوليد fixtures شغّل `CertificateToolExperienceTest` مع `CERTIFICATE_BROWSER_FIXTURES=1` بعد بناء Vite، ثم اختبار المتصفح مع `PLAYWRIGHT_MODULE_PATH` المناسب. لم تُغيّر dependencies أو schema ولم يُشغّل كامل اختبار PHP.
- تحويل الشهادات إلى مساحة عمل مستقلة في اليوم نفسه: نجحت ملفات Pest الأربعة أعلاه **29 اختبارًا و312 assertion**، واختبارات JavaScript الـ73 وPint وبناء Vite. أصبحت مجموعة المتصفح **19 تجربة**؛ نجحت التجارب الـ17 السابقة، ثم الفحوص المتأثرة وتَجربتا ملء الشاشة والتنقل على الهاتف. فحوص المقاسات تتحقق من غياب عناصر الموقع وثبات الشريط والإجراءات، وتغطّي الوضع الأفقي القصير. يُستخدم `workspace.scrollTo` لتبديل التبويبات على الهاتف حتى لا يتحرك شريط الأداة مع تمرير الأسلاف. روجعت صور الواجهة الجديدة بصريًا.
- مخطط MySQL المحلي يحتوي أيضًا على جدول `typing_passages`، بينما المسار الحالي في الكود يستخدم `typing_lessons` و`typing_lesson_passages`؛ لم يظهر Model أو migration لإنشاء الجدول الأول في الملفات الحالية. مصدره غير محسوم؛ لا تحذفه اعتمادًا على هذه الملاحظة.
- لم يُشغّل كامل test suite؛ اقتصر التحقق على النطاق المتأثر. لم تتغير dependencies أو schema، وبُنيت أصول Vite ضمن تحسين العجلة.
- Git في بيئة المراجعة احتاج `git -c safe.directory=C:/laragon/www/mo3alem ...` بسبب اختلاف مالك المجلد؛ استُخدم الخيار لهذا الأمر دون تعديل إعدادات Git العامة.

## الحفاظ على المرجع

في التاسكات التالية حدّث القسم المتأثر فقط، وتاريخ المراجعة عند إعادة التحقق. احتفظ بتمييز واضح بين السلوك الذي تمت قراءته، والسلوك الذي جرى اختباره، وأي افتراض لم يُحسم. المرجع لا يحتوي أسرار البيئة أو بيانات مستخدمين، ولا يحل محل قراءة الملف الفعلي قبل تعديله.
