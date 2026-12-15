# KHADRA — تقرير التنفيذ والجاهزية

**التاريخ: 4 ديسمبر 2026، بتوقيت عمّان. النطاق: شجرة العمل الحالية على `codex/khadra-completion`، بما فيها الملفات غير المتتبعة.**

## 1. الملخص التنفيذي ومنهج القياس

المشروع نموذج وظيفي واسع، وفيه مسارات تشغيل مبرمجة واختبارات فعلية. قاعدة البيانات غير متاحة في الفحص الحالي. لذلك لا يمكن اعتماد التشغيل الشامل أو إصدار إنتاج. **إجمالي المتطلبات المرصودة 263 بنداً** في `MASTER_REQUIREMENTS.md`، وهي القائمة المستخرجة من التوجيه المتاح. الوثيقة الأصلية ذات الستين جزءاً والمخطط المعتمد لم يُعثَر عليهما في المشروع. لا توجد مطابقة قبول فردية موثوقة تسمح بتقسيم البنود الـ263 إلى مكتملة وجزئية وباقية ومحجوبة دون ازدواج. تعطل MariaDB يحجب إثبات كل بند يعتمد عليها، ولا يحجب أعمال الكود المستقلة عنها.

**نسبة إكمال المشروع: غير قابلة للاعتماد حالياً.** البسط الصحيح هو عدد البنود التي اجتازت معيار قبولها الفردي، والمقام الأولي 263. بناء واجهة أو نجاح اختبار جزئي لا يكفي لإغلاق بند. **مؤشر جاهزية الإصدار: 20% وفق بوابات هذا التدقيق**، نجحت بوابتان من عشر متساوية الوزن: بناء الواجهة واكتشاف المسارات. البوابات المفتوحة هي قاعدة البيانات والمخطط، الهوية وMFA حياً، عزل المؤسسات حياً، فحص المستندات، التجارة حياً، مزودو الإنتاج، استعادة النسخ، وإصدار staging مختبر. هذه نسبة للبوابات المثبتة في هذه الجولة وليست نسبة الكود المنجز. تقدير التخطيط الأولي للمتبقي **20–36 أسبوعَ عمل هندسي** دون انتظار الاعتمادات الخارجية، ويُعاد تقديره بعد استعادة SQL ومطابقة البنود الأصلية.

## 2. MariaDB واستعادة الخدمة

- سجل التعافي في [دليل النشر](DEPLOYMENT_GUIDE.md#xampp-mariadb-recovery) يوثّق `ERROR 2013` قبل المصادقة وفشل إصلاح جدول الامتيازات `mysql.db` في Aria ثم إجهاض التشغيل. الدليل الحالي المباشر هو رفض الاتصال بـ`127.0.0.1:3306` عبر Laravel و`SQLSTATE[HY000] [2002]`. هذا يثبت الانقطاع الحالي، أما سبب الانقطاع الأصلي فمن سجل التحقيق السابق.
- أُجري تشخيص اتصال وقراءة ملفات وتعريفات. لم أجد في المستندات دليل نسخة باردة بمسار وبصمات متطابقة، أو إصلاح مكتمل أو تجربة استعادة ناجحة. لم أنفّذ إصلاحاً أو ترحيلاً على قاعدة التطبيق في هذا التدقيق. لا دليل كافٍ لتأكيد فقد بيانات التطبيق أو نفيه. اختلاف وجود ملفات الجداول عن إمكانية قراءتها عبر المحرك جوهري هنا.
- Laravel يستطيع تحميل التطبيق واكتشاف المسارات، وReact يبني ويمرر اختبارات المكونات. تسجيل الدخول وواجهات الجلسة والمصادقة الثنائية حياً غير متحققة حالياً. اختبارات Laravel التاريخية للهوية وTOTP وCSRF ورفض الوصول تبقى أدلة سابقة محدودة النطاق.

## 3. سجل التنفيذ منذ بدء العمل

| الدفعة | الفجوة والعمل المنجز | أدلة التنفيذ والتحقق | الحدود |
|---|---|---|---|
| 1 | إصلاح رابط إعادة كلمة المرور، قبول الدعوة بعد الدخول وMFA، مسار ClamAV مغلق عند الفشل، تدقيق الحضور وأوقاته وقراراته وإخفاء الإحداثيات | `ResetAccountPassword.php`، `AcceptInvitationPage.jsx`، `PrivateMediaScanner.php`، `AdminAttendanceService.php`، `AdminAttendancePage.jsx`. سجل سابق 262 اختبار Laravel و21 React | بريد ومتصفح وماسح فعلي مفتوحة |
| 2 | إدارة الفرق وسجلات العمل، عضويات، مسودات، صلاحيات وفصل عدادات الكتابة وإبقاء العلاقات عند تعديل المسودة | `AdminTeamService.php`، `AdminWorkLogService.php`، `AdminWorkforcePage.jsx`، مسارات `admin-workforce`. 266 Laravel و24 React سابقاً | نشر حي ومراجعة شاملة للأدوار مفتوحان |
| 3 | الفئات والمنتجات والخيارات الثنائية، النشر والبحث، مستودع ورصيد وحركات وحجز وانتهاء وإعادة محاولة | `CatalogController.php`، `CatalogPage.jsx`، `StockService.php`، `StockConcurrencyTest.php`، ترحيل catalog/inventory. تاريخياً 274 Laravel و25 React وتنافس عمليتين على آخر وحدة | مواصفات وصور وبيانات اعتماد ومواقع مخزنية متقدمة |
| 4 | عروض بائع مؤسسي، السلة، قفل الأسعار، طلب وحجز ذري، الإلغاء، سجل الطلبات | `MarketplaceController.php`، `MarketplaceService.php`، `MarketplaceCartPage.jsx`، `SellerListingsPage.jsx`، ترحيل checkout. إثبات رفض السعر المتغير والتراجع الذري وإعادة المحاولة | البائع الفردي والتجربة الحية |
| 5 | دفع تجريبي، توقيع HMAC ومهلة ومطابقة العملة والمبلغ، منع إعادة الالتقاط، شحن لكل بائع، عنوان مشفر، تأكيد العميل | `SandboxPaymentGateway.php`، `MarketplacePaymentService.php`، `MarketplaceFulfillmentService.php`، `SellerFulfillmentPage.jsx`، ترحيلات payment/shipments. تاريخياً 275 Laravel حتى 862 assertion | لا خصم حقيقي ولا ناقل متصل |
| 6 | إرجاع البنود المستلمة، استرداد تجريبي محدود، إعادة مخزون مستقلة، تسويات وعمولة قابلة للضبط، دفتر قيد مزدوج ومطابقة | `MarketplaceReturnService.php`، `MarketplaceSettlementService.php`، `MarketplaceJournalService.php`، `ReconcileMarketplaceJournal.php`، صفحات المالية والبائع، ترحيلات returns/settlements/journal. تاريخياً 280 Laravel و31 React | لا تحويل أو دفتر إنتاج أو تسوية خارجية |
| 7 | توحيد المشتريات مع وحدة المشروع، الطلب والموافقة من مستخدم آخر والإصدار والاستلام الجزئي والفحص، حفظ جداول النسخة الأولية | `AdminProcurementController.php`، `PurchaseRequestService.php`، `PurchaseOrderService.php`، `GoodsReceiptService.php`، `ProcurementPage.jsx`، ترحيلات procurement. شوهد نجاح مسار قبل دمج النسخة، والتحقق الكامل الحالي يتوقف على DB | المطابقة الحية وعزل المؤسسة وإعادة الترحيل من نسخة نظيفة |
| 8 | ما ظهر في الشجرة اللاحقة من معرفة زراعية وتوافق، خدمات ومشتل، حدائق، مشاريع، لوجستيات، معدات، جودة، CRM، محتوى، اشتراكات، فواتير وتقارير | مسارات ومجلدات Laravel وصفحات React وترحيلات موضحة في الملحق. يلزم التفريق بين هذه الإضافات وبين مساهمة هذه الجلسة، ولا يمكن نسب كل ملف غير ملتزم إلى مؤلف | اختبارات وحدات ومكونات تثبت نطاقها فقط. التكامل DB والمتصفح مفتوح |
| 9 | التوثيق وCI وقوالب Nginx وsystemd وفصل حزم الإدارة ومعالجة أخطاء المسارات | `.github/workflows/verification.yml`، `infrastructure/`، `RouteErrorBoundary.jsx`، دليل النشر وسجل التنفيذ | لم يثبت تشغيل CI أو نشر Linux أو استعادة نسخة احتياطية |

## 4. قاعدة البيانات والبيانات الفعلية

يوجد **57 ملف ترحيل** في المستودع عند الفحص. عدد جداول SQL وعدد الترحيلات المنفذة والمعلقة وسلامة القيود الحالية **غير متاحة**. تعريفات `.frm` تُذكر فقط كدليل ملفات. الفحص التاريخي قبل التوسع سجّل 84 جدولاً و349 قيداً و133 مفتاحاً خارجياً و302 فحصاً ناجحاً. الترحيلات الأحدث تضيف مفاتيح مركبة تمنع خلط رصيد مؤسسة بأخرى، مفاتيح تفرّد لمحاولات الطلب والتحصيل والإيصال، قيود كمية، علاقات طلب وبند وشحنة وإرجاع وتسوية وقيد، ومخططات النبات والمصادر والعمليات. يلزم بعد التعافي التحقق عبر `information_schema` من وجودها فعلاً، تشغيل فحوص اليتامى والفهارس، وتجربة الترقية من قاعدة معزولة، خصوصاً أرشيف `procurement_preview_*`.

**جميع العدادات الآتية غير متاحة SQL وليست صفراً:** Users، Customers، Organizations، Partners، Partner activities، Suppliers، Nurseries، Agricultural experts، Employees، Products، Product categories، Product variants، Product attributes، Product images، Plant families، Plant species، Plant varieties، Scientific sources، Agricultural citations، Warehouses، Inventory items، Stock balances، Seller listings، Agricultural services، Agricultural equipment، Orders، Payments، Invoices، Verification requests، Articles، Plant health conditions، Care plans. لا يجوز استخدام عدّ ملفات الجداول أو صفوف seeders كبديل.

| مجموعة البيانات | الهدف | الفعلي / المتبقي / الإنجاز | الجودة |
|---|---:|---|---|
| Products | 300 | غير متاح / غير محسوب / غير محسوب | الفصل بين المسودة والمنشور مدعوم بالكود |
| Product images | حتى 900 | غير متاح / غير محسوب / غير محسوب | تكامل الصور وترخيصها غير مثبتين |
| Plant species | 100 | غير متاح / غير محسوب / غير محسوب | جودة الاقتباسات والنشر تحتاج مراجعة |
| Nurseries / Suppliers / Experts | 15 / 20 / 10 | غير متاح لكل مجموعة | اعتماد ملف الشريك لا يثبت حجم أو منشأ البيانات |
| Agricultural services / Equipment | 30 / 25 | غير متاح لكل مجموعة | لم يتحقق تصنيف حقيقي/تجريبي |
| Customers / Seller offers / Demo orders | 50 / 500 / 100 | غير متاح لكل مجموعة | fixtures الاختبارات ليست سجلات تطبيق |
| Agricultural articles / Plant health conditions / Plant care plans | 30 / 50 / 50 | غير متاح لكل مجموعة | مراجعة الحالة والمصدر والترجمة مفتوحة |

## 5. الكتالوج والصور

الكتالوج يدعم أسماء ووصفاً ثنائيين، SKU وخيارات ووحدة وفلترة فئة ونشر وبحث وعرض السعر وفق العملة وعروضاً مرتبطة بالرصيد. المعرفة الزراعية تحتوي علاقات الأنواع والأصناف ومراجع، وإسنادها للمنتجات وعرض المواصفات القابلة للفلترة لم يثبت عبر مسار متكامل. تخزين وسائط المستندات الخاصة منفصل عن رحلة صور الكتالوج. لم يثبت رفع صور المنتج، تعيين رئيسية وترتيب المعرض، ضغط أو تحويل أحجام، تخزين CDN أو ترخيص، أو صور للفئات والخدمات والمعدات والواجهة الرئيسية. وجود ملفات واجهة أو placeholder لا يثبت رفع صورة أو ترخيصها.

## 6–7. الوحدات والواجهة

ملحق الأدلة أدناه يحصي مجلدات الوحدات والصفحات والمسارات الفعلية. الحالة العامة عبر الوحدات: الهوية والأمان وحسابات العملاء والمؤسسات والشركاء والتحقق والوثائق والتجارة والمخزون والقوى العاملة والمالية لها تنفيذ ظاهر وأدلة تاريخية. المعرفة وGrowing Advisor والمشاريع والرعاية واللوجستيات والمعدات والجودة وCRM والاشتراكات وCMS والتقارير لها شيفرة وواجهات متفاوتة ولم تُتحقق حياً؛ AI لديه واجهة provider معطلة افتراضياً. لا يُمنح رقم لكل محور دون قائمة قبول مستقلة، لذلك تبقى قاعدة البيانات الحية والتكامل والمتصفح غير مقاسة عبر المصفوفة. دليل الوحدات ومصفوفة المجالات في [التتبّع](REQUIREMENTS_TRACEABILITY.md).

توجد مساحات العميل والشريك والموظف والإدارة وإدارة عليا عبر صلاحيات/صفحات متخصصة، وإدارة المؤسسات من الحساب ومسارات الإدارة. تتضمن صفحات متعددة بحثاً وفلاتر وصفحات وحالات تحميل وفراغ وخطأ، وتأكيداً لبعض العمليات. Arabic RTL وEnglish LTR موجودان. لم تُجرَ جولة WCAG أو responsive عبر المتصفحات، مراجعة اكتمال الترجمة، اختبار صور حقيقية، أو فحص جميع الإحصاءات مع DB. حالة الثيم والتنقل لا تعني نجاح الوصول الحي. الصفحات المعتمدة على الاستعلامات، بما فيها الدخول ولوحات التشغيل، معطلة في التشغيل الحالي حتى يعود SQL.

## 8–9. الأمان والذكاء الاصطناعي والدفع

- **حرج تشغيلي:** MariaDB غير متاحة. **مرتفع كشرط إصدار:** لا توجد نتيجة جديدة لاختبارات عزل العملاء والمؤسسات وIDOR وMFA وCSRF تحت نشر فعلي؛ لا يوجد دليل ماسح ClamAV فعلي؛ مزود دفع إنتاجي غير مدمج. **متوسط للتحقق:** راجع صلاحيات المشرف العام مقابل ملكية المؤسسة ومسارات consent، وتغطية السجلات، انتهاء التراخيص، حدود الطلب، سياسة الاحتفاظ بالعناوين ومخرجات الأخطاء. هذه فجوات إثبات، ولا أثبت استغلالاً بعينه.
- توجد Sanctum جلسية وCSRF وRBAC وadmin 2FA وتدوير جلسات وتحديد طلبات وتحقق من المدخلات ووسائط خاصة وتدقيق. لم أجد في الدفعات التي راجعتها إزالة مقصودة لهذه الضوابط، لكن لا يمكن تأكيد كل مسار حي أو كل تعديل سابق. نتائج Composer وnpm السابقة بلا تحذيرات معروفة هي أدلة تاريخية وليست مسحاً حديثاً.
- **AI:** واجهات محادثة وتشخيص وتخزين خاص وprovider معطّل متوفرة. لا دليل تشغيل لمزود حي أو مفتاح أو سياسة تكلفة أو تحقق جودة تشخيص. Growing Advisor يعمل كمنطق قواعد منفصل، وله اختبارات توافق سابقة. يلزم مزود معتمد، أسرار، بيانات علمية ومجموعة تقييم.
- **الدفع:** مسار Marketplace sandbox يوثق HMAC، مطابقة السعر والعملة، إعادة المحاولة والالتقاط، ردّ وتجهيز وتسوية ودفتر تجريبي. الفواتير موجودة في الشجرة الحالية وتحتاج تحقق SQL. لم يثبت تحصيل فعلي للخدمات والاستشارات والمعدات والاشتراكات أو بنك وناقل وتسوية إنتاجية. يلزم حساب مزود sandbox/production وأسرار callbacks واعتماد سياسة رسوم وضرائب واسترداد.

## 10–12. التحقق وGit ولوحة التقدم

في 4 ديسمبر نفّذت `php artisan test --do-not-cache-result`، `php artisan test --list-tests`، `php artisan migrate:status`، `php artisan khadra:inspect-database` واستعلام SQL مباشر، و`npm.cmd test` و`npm.cmd run lint` و`npm.cmd run build -- --outDir <temp>` و`git diff --check`. نتائج React **74 ناجحاً من 74 في 19 ملفاً**، **تحذيران lint دون أخطاء**، وبناء ناجح. الحزمة الرئيسة **673.10 kB** أو **196.80 kB gzip**، ولوحة الإدارة **445.76 kB**. بنية SPA لم تُؤكّد عبر متصفح حقيقي في هذه الجولة. انظر ملحق التنفيذ لنتيجة Laravel. الدفعات التاريخية أعطت مؤشرات تحقق إضافية، وليست بدائل عن الاختبار الحالي.

الفرع `codex/khadra-completion`، آخر commit `b114298`. وقت بدء التدقيق: 20 ملفاً معدلاً متتبعاً و262 ملفاً غير متتبع؛ لا حذف متتبع مرصود في تلك اللقطة. لا commit ولا push للتقرير. ملحق Git يحصي الملفات. الملفات غير المتتبعة غير مشمولة في ضمان `git diff --check`. لا يمكن اعتماد حفظ كل السلوك السابق دون اختبار انحدار وتشغيل DB؛ بقيت شجرة المستخدم في مكانها.

| المجال | التقدم السابق | الحالة الحالية | الإثبات المتبقي |
|---|---|---|---|
| Database | فحوص تاريخية ناجحة | محجوب | اتصال، أعداد SQL، سلامة ومطابقة ترحيلات |
| Laravel Backend / Security | 280 اختباراً ناجحاً في نقطة تاريخية | مسارات تحمل، تكامل SQL معطّل | الاختبارات والمصادقة والعزل |
| React Frontend / UI/UX / Testing | 31 اختباراً في نقطة تاريخية | 74 اختباراً وبناء ناجح | متصفح وRTL وإتاحة وأداء |
| Product Catalog / Specifications / Images / Dataset | أسس الكتالوج مثبتة | مواصفات وصور وبيانات جزئية أو غير مثبتة | سلسلة وسائط وترخيص وتغطية dataset |
| Agricultural Knowledge / AI | قواعد ومخططات | معرفة جزئية وprovider معطل | مصادر وقياس وتكامل مزود |
| Marketplace / Payments / Finance | Sandbox محلي | تنفيذ Sandbox ودفتر وفواتير في الشجرة | مزود وشحن واسترداد وتسوية حية |
| Inventory / Workforce | تحقق تاريخي جزئي | وظائف إدارية واسعة | إعادة اختبار شامل بعد التعافي |
| Documentation / Deployment / Overall | لا نسبة سابقة مدققة | وثائق وقوالب، بوابات الإصدار 20% | إخراج staging، نسخ واستعادة واعتماد |

## 13. أعمال متبقية مرتبة

| الأولوية | المهمة والسبب | الاعتماد وطريقة التنفيذ ومعيار القبول | الجهد / أسرار / تدخل |
|---|---|---|---|
| P0 | MariaDB وإثبات عدم فقد بيانات | نسخة باردة مؤكدة ببصمات، تجربة إصلاح على نسخة باستخدام نفس الإصدار، ثم تشغيل SQL وترحيلات واختبارات وفرق العدادات | 1–3 أيام / لا / موافقة صريحة للإصلاح أو إيقاف الخدمة أو الكتابة خارج مساحة العمل |
| P0 | أمان الإصدار واختبار الأسرار | بعد SQL، مصفوفة دور/مؤسسة، MFA/CSRF، ملفات خاصة، ClamAV، إثبات منع وصول غير مصرح | 1–3 أسابيع / حسابات اختبار / توصيل حسابات مقيّدة عند الحاجة |
| P1 | كتالوج ومواصفات ووسائط وبيانات | سمات خاصة بالفئة، علاقة علمية، معرض وأحجام وتخزين وترخيص وتدقيق أهداف dataset، مع بحث ثنائي وبيانات مصنفة | 3–6 أسابيع / تخزين عند النشر / مراجع أو مواد مرخّصة عند الحاجة |
| P1 | عمليات السوق والمخزون والمشتريات والمالية | اختبارات إعادة المحاولة والتنافس، الناقل، طلبات/استلام/مواقع/تتبع دفعات، الفواتير والتسويات ومراجعة سندات القيد | 4–8 أسابيع / sandbox ناقل ودفع / اعتماد السياسة المالية للإنتاج |
| P2 | المعرفة وAI والخدمات والتشخيص | تحقق علمي، مجموعة تقييم عربية وإنجليزية، adapter معتمد وفشل آمن، ربط استشارات وخدمات ومعدات واشتراكات بالدفع | 4–8 أسابيع / AI والدفع / تحديد المزود والحدود عند التعاقد |
| P2 | العمليات الأخرى | workforce والمشاريع وCRM والجودة والمشتل والحدائق والاشتراكات والمحتوى والتقارير، إغلاق التدفقات حسب سجل المتطلبات | 4–7 أسابيع / حسب الخدمة / السياسات التجارية فقط |
| P3 | تجربة المستخدم والأداء | تقطيع الحزمة، صور وRTL، WCAG، responsive، حالات خطأ وانتظار، مقاييس أداء | 2–4 أسابيع / لا / لا |
| P4 | QA والنشر | CI على MySQL المستهدف، اختبار مرور المتصفح، اختبار اختراق دفاعي، مراقبة ونسخة واستعادة وrollback | 2–4 أسابيع / staging / اعتماد الوصول والإطلاق |

## 14. ما يحتاج تدخل صاحب المشروع

- الإذن لإجراء نسخة وإصلاح MariaDB في مسارات XAMPP خارج مساحة العمل إذا أُريد تدخل فعلي في قاعدة المستخدم، بعد مراجعة نطاق العملية.
- الوثيقة الأصلية والمخطط المعتمد والمراجع التصميمية إن كانت متاحة، لاعتماد النطاق ونسبة الإكمال.
- ملكية حسابات الدفع والناقل وAI وسياسات بيانات الإنتاج عند الوصول إلى اختبار مزود معتمد.

## 15. الحكم النهائي

1. اكتملت دفعات وظيفية قابلة للاختبار من الهوية إلى دفتر السوق التجريبي، والتحقق المفصل في سجل التنفيذ.
2. تحسّن العزل والتدقيق والحجز وإعادة المحاولة وتقطيع الحزم.
3. أُصلحت روابط الهوية والقيود المتعلقة بالحضور والأخطاء المذكورة في سجل الدفعات.
4. بقيت وظائف وتكاملات عديدة وقبول شامل وفق قائمة البنود.
5. قاعدة البيانات غير متاحة في الفحص الحالي.
6. لا دليل حذف للعمل السابق في لقطة Git، والحفاظ على كل السلوك يتطلب اختبار انحدار.
7. الوحدات ليست كلها مترابطة.
8. مواصفات المنتجات غير مكتملة الإثبات.
9. تكامل صور المنتجات غير مثبت.
10. السوق يعمل في سيناريوهات Sandbox تاريخية، وتشغيله الحي طرفاً لطرف غير متحقق.
11. الدفع Sandbox فقط، وAI بلا مزود حي مثبت.
12. تحجب الإنتاج قاعدة البيانات وضمانات الأمان والتكامل والمزوّدين وعمليات النشر.
13. نسبة إنجاز المشروع غير قابلة للاعتماد. مؤشر هذا التقرير 20% من بوابات الإصدار.
14. الأولوية استعادة قابلية اختبار قاعدة البيانات، وبالتوازي التحقق المستقل عن SQL والعمل على الكتالوج والوسائط.

## ملحق نتائج الفحص الحالية

- Laravel اكتشف 349 اختباراً. مجموعة الوحدات نفّذت 64 ونجحت جميعها بـ81 assertion. تشغيل `--stop-on-error` نفّذ 65، نجح 64 وفشل أول اختبار يعتمد على SQL، وبقي 284 pending دون تنفيذ في هذا التشغيل. بدأت محاولة suite شاملة، ثم أوقفتها بعد تكرار خطأ الاتصال عبر وحدات متعددة. لا يوجد إجمالي نهائي معتمد لتلك المحاولة.
- اكتُشف 337 مسار API. وجدت مجموعة مسارات تحمل الاسم نفسه `api.v1.`. بعد تثبيت لقطة التدقيق، عيّنت أسماء فريدة في `customer-care.php` و`operations.php` و`platform-management.php` و`unified-finance.php`. إعادة العدّ أظهرت 337 مساراً وصفر أسماء مكررة. نجح `git diff --check` وبناء `route:cache` إلى ملف منفصل.
- سجل Windows أعاد تأكيد خطأ Aria في `mysql.db` وفشل checkpoint. وُجد 194 ملف `.frm` في كل من `khadra` و`khadra_testing`، دون تحقق SQL. يوجد مجلد XAMPP عند `C:/xampp/mysql/backup` يحتوي قوالب system schemas، ولا تظهر فيه مجلدات قاعدتي KHADRA. لم يُثبت كنسخة تعافٍ لبياناتهما.

## ملحق الجرد من شجرة العمل

القيم في المصفوفة مؤشرات أدلة فقط. ✓ يوجد أثر في المصدر أو اختبار، ~ دليل جزئي، و؟ لا يوجد تحقق كافٍ. نسب اكتمال المحاور والإجمالي غير مقاسة لغياب اختبارات قبول لكل وحدة. لا تستنتج جاهزية SQL من وجود ترحيل.

| المجموعة والوحدات | مخطط | Backend | Frontend | تكامل حي | اختبارات | المتبقي |
|---|---|---|---|---|---|---|
| Identity، RBAC، 2FA، Customers، Organizations، Partners، Suppliers، Nurseries، Experts، Verification، Documents، ClamAV | ✓ | ✓ | ✓ | ؟ | ✓ | DB وبريد وماسح وعزل وأدوار |
| Catalog، Specifications، Marketplace، Cart، Orders، Returns، Inventory، Warehouses، Procurement | ✓ | ✓ | ✓ | ؟ | ✓ | مواصفات وصور وبيانات وسلسلة إنتاج |
| Agriculture، Encyclopedia، Recommendations، Growing Advisor، PlantHealth، AI، Diagnosis | ✓ | ✓ | ✓ | ؟ | ~ | مراجعة علمية ومزود واختبارات جودة |
| Consultations، Services، Nursery production | ✓ | ✓ | ~ | ؟ | ~ | مسار الحجز والتنفيذ والتحصيل |
| Workforce، Employees، Departments، Positions، Teams، Attendance، Shifts، Work logs، Compensations | ✓ | ✓ | ✓ | ؟ | ✓ | انحدار وأدوار وتقارير |
| Projects، Tasks، Logistics، Equipment، Fleet، Quality، Warranty | ✓ | ✓ | ~ | ؟ | ~ | تحقق دورة التشغيل وناقل وأذونات |
| Finance، Accounting، Payments، Invoices، Commissions، Settlements | ✓ | ✓ | ✓ | ؟ | ✓ | محاسبة إنتاج وضرائب ومزود |
| CRM، Support، Garden، Plant care، Membership، Subscriptions، Initiatives، Sustainability، Content | ✓ | ✓ | ~ | ؟ | ~ | وظائف دورة كاملة واختبارات حية |
| Reporting، Analytics، Audit logs، Security events، Settings | ✓ | ✓ | ~ | ؟ | ~ | مطابقة التقارير والمقاييس والاحتفاظ |

### وحدات Laravel وعدد ملفات الشيفرة

- `backend/app/Modules/Agriculture` — 20 files
- `backend/app/Modules/ArtificialIntelligence` — 12 files
- `backend/app/Modules/Commerce` — 11 files
- `backend/app/Modules/Content` — 4 files
- `backend/app/Modules/CRM` — 2 files
- `backend/app/Modules/Customers` — 4 files
- `backend/app/Modules/Equipment` — 2 files
- `backend/app/Modules/Finance` — 10 files
- `backend/app/Modules/Garden` — 9 files
- `backend/app/Modules/Identity` — 71 files
- `backend/app/Modules/Inventory` — 8 files
- `backend/app/Modules/Logistics` — 2 files
- `backend/app/Modules/Marketplace` — 0 files
- `backend/app/Modules/Nursery` — 4 files
- `backend/app/Modules/Organizations` — 28 files
- `backend/app/Modules/Partners` — 19 files
- `backend/app/Modules/PlantHealth` — 0 files
- `backend/app/Modules/Procurement` — 4 files
- `backend/app/Modules/Projects` — 10 files
- `backend/app/Modules/Quality` — 3 files
- `backend/app/Modules/Recommendations` — 4 files
- `backend/app/Modules/Reporting` — 2 files
- `backend/app/Modules/Services` — 5 files
- `backend/app/Modules/Subscriptions` — 1 files
- `backend/app/Modules/Sustainability` — 1 files
- `backend/app/Modules/Workforce` — 43 files

### صفحات React المرصودة

حالة كل ملف أدناه: موجود في المصدر. ملاحة المسار تُفحص في `frontend/src/routes/AppRouter.jsx`. التحقق الحي غير منجز في هذه الجولة.

```text
frontend/src/pages\account\AccountSettingsPage.jsx
frontend/src/pages\account\PreferencesPage.jsx
frontend/src/pages\account\ProfilePage.jsx
frontend/src/pages\account\SecurityPage.jsx
frontend/src/pages\admin\AdminAdvancedInventoryPage.jsx
frontend/src/pages\admin\AdminAgriculturalOperationsPage.jsx
frontend/src/pages\admin\AdminAgriculturePage.jsx
frontend/src/pages\admin\AdminAiPage.jsx
frontend/src/pages\admin\AdminAttendancePage.jsx
frontend/src/pages\admin\AdminCommissionsPage.jsx
frontend/src/pages\admin\AdminDashboard.jsx
frontend/src/pages\admin\AdminExpertsPage.jsx
frontend/src/pages\admin\AdminFinancePage.jsx
frontend/src/pages\admin\AdminInventoryPage.jsx
frontend/src/pages\admin\AdminModuleCenterPage.jsx
frontend/src/pages\admin\AdminOperationsPage.jsx
frontend/src/pages\admin\AdminOrganizationsPage.jsx
frontend/src/pages\admin\AdminPartnersPage.jsx
frontend/src/pages\admin\AdminPlatformPage.jsx
frontend/src/pages\admin\AdminProcurementPage.jsx
frontend/src/pages\admin\AdminProjectsPage.jsx
frontend/src/pages\admin\AdminRolesPage.jsx
frontend/src/pages\admin\AdminTeamPage.jsx
frontend/src/pages\admin\AdminUsersPage.jsx
frontend/src/pages\admin\AdminVerificationsPage.jsx
frontend/src/pages\admin\AdminWorkforcePage.jsx
frontend/src/pages\admin\AdminWorkLogPage.jsx
frontend/src/pages\admin\CustomerCarePage.jsx
frontend/src/pages\admin\MarketplaceInvoicesPage.jsx
frontend/src/pages\admin\MarketplaceJournalPage.jsx
frontend/src/pages\admin\ProcurementPage.jsx
frontend/src/pages\admin\UnifiedFinancePage.jsx
frontend/src/pages\auth\ForgotPasswordPage.jsx
frontend/src/pages\auth\LegalConsentPage.jsx
frontend/src/pages\auth\LoginPage.jsx
frontend/src/pages\auth\RegisterPage.jsx
frontend/src/pages\auth\ResetPasswordPage.jsx
frontend/src/pages\auth\TwoFactorPage.jsx
frontend/src/pages\auth\VerifyEmailPage.jsx
frontend/src/pages\auth\WorkspaceSelectionPage.jsx
frontend/src/pages\customer\CustomerDashboard.jsx
frontend/src/pages\customer\MarketplaceCartPage.jsx
frontend/src/pages\employee\EmployeeDashboard.jsx
frontend/src/pages\errors\ForbiddenPage.jsx
frontend/src/pages\errors\NotFoundPage.jsx
frontend/src/pages\organizations\AcceptInvitationPage.jsx
frontend/src/pages\organizations\OrganizationDetailsPage.jsx
frontend/src/pages\organizations\OrganizationsPage.jsx
frontend/src/pages\partner\MarketplaceSettlementsPage.jsx
frontend/src/pages\partner\PartnerDashboard.jsx
frontend/src/pages\partner\PartnerRegistrationPage.jsx
frontend/src/pages\partner\SellerFulfillmentPage.jsx
frontend/src/pages\partner\SellerListingsPage.jsx
frontend/src/pages\partner\SellerReturnsPage.jsx
frontend/src/pages\public\AgriculturalAiPage.jsx
frontend/src/pages\public\AgriculturalServicesPage.jsx
frontend/src/pages\public\CatalogPage.jsx
frontend/src/pages\public\ContentCenterPage.jsx
frontend/src/pages\public\GrowingAdvisorPage.jsx
frontend/src/pages\public\LandingPage.jsx
frontend/src/pages\public\MyGardenPage.jsx
frontend/src/pages\public\OperationsCatalogPage.jsx
frontend/src/pages\public\PlantEncyclopediaPage.jsx
frontend/src/pages\public\ServiceDirectoryPage.jsx
frontend/src/pages\public\SystemHealthPage.jsx
frontend/src/pages\verification\VerificationDetailsPage.jsx
frontend/src/pages\verification\VerificationRequestsPage.jsx
```

### ترحيلات المصدر

```text
backend/database/migrations\0001_01_01_000000_create_users_table.php
backend/database/migrations\0001_01_01_000001_create_cache_table.php
backend/database/migrations\0001_01_01_000002_create_jobs_table.php
backend/database/migrations\2026_11_26_184316_upgrade_users_for_khadra_identity.php
backend/database/migrations\2026_11_26_184317_create_personal_access_tokens_table.php
backend/database/migrations\2026_11_26_195612_create_geography_tables.php
backend/database/migrations\2026_11_26_195612_create_measurement_tables.php
backend/database/migrations\2026_11_26_195612_create_reference_data_tables.php
backend/database/migrations\2026_11_26_195946_create_organization_tables.php
backend/database/migrations\2026_11_26_200006_create_user_settings_tables.php
backend/database/migrations\2026_11_26_200212_create_permission_tables.php
backend/database/migrations\2026_11_26_201238_create_customer_partner_tables.php
backend/database/migrations\2026_11_26_201239_create_business_activity_tables.php
backend/database/migrations\2026_11_26_201240_create_authorization_scopes_table.php
backend/database/migrations\2026_11_26_201241_create_address_tables.php
backend/database/migrations\2026_11_26_201242_create_branch_tables.php
backend/database/migrations\2026_11_26_201243_create_media_tables.php
backend/database/migrations\2026_11_26_201244_add_avatar_foreign_key_to_users_table.php
backend/database/migrations\2026_11_26_202312_create_verification_tables.php
backend/database/migrations\2026_11_26_202314_create_professional_profile_tables.php
backend/database/migrations\2026_11_26_202316_create_partner_profile_tables.php
backend/database/migrations\2026_11_26_202621_create_department_position_tables.php
backend/database/migrations\2026_11_26_202624_create_employee_tables.php
backend/database/migrations\2026_11_26_202626_create_workforce_team_tables.php
backend/database/migrations\2026_11_26_202628_create_workforce_attendance_tables.php
backend/database/migrations\2026_11_26_203114_create_system_settings_table.php
backend/database/migrations\2026_11_26_203116_create_notifications_table.php
backend/database/migrations\2026_11_26_203119_create_legal_policy_tables.php
backend/database/migrations\2026_11_26_203121_create_approval_workflow_tables.php
backend/database/migrations\2026_11_26_203123_create_audit_security_tables.php
backend/database/migrations\2026_11_26_203125_create_transaction_infrastructure_tables.php
backend/database/migrations\2026_11_27_102511_add_last_used_totp_step_to_user_security_settings_table.php
backend/database/migrations\2026_11_27_103954_add_security_lifecycle_fields_to_user_security_settings_table.php
backend/database/migrations\2026_11_27_110235_add_membership_role_to_organization_members_table.php
backend/database/migrations\2026_11_29_120000_create_catalog_and_inventory_foundation.php
backend/database/migrations\2026_11_29_130000_create_marketplace_checkout_tables.php
backend/database/migrations\2026_11_29_140000_create_marketplace_payment_tables.php
backend/database/migrations\2026_11_29_150000_create_marketplace_shipments.php
backend/database/migrations\2026_11_29_160000_create_marketplace_returns.php
backend/database/migrations\2026_11_29_170000_create_marketplace_settlements.php
backend/database/migrations\2026_11_29_180000_create_marketplace_journal.php
backend/database/migrations\2026_11_29_180000_create_stock_transfers_table.php
backend/database/migrations\2026_11_29_190000_create_procurement_orders_and_receipts.php
backend/database/migrations\2026_11_29_190000_create_procurement_preview_archive.php
backend/database/migrations\2026_11_29_190000_create_procurement_tables.php
backend/database/migrations\2026_11_29_200000_create_advanced_inventory_tables.php
backend/database/migrations\2026_11_29_210000_create_agricultural_knowledge_tables.php
backend/database/migrations\2026_11_29_220000_create_growing_advisor_sessions_table.php
backend/database/migrations\2026_11_29_230000_create_ai_infrastructure_tables.php
backend/database/migrations\2026_11_30_000000_create_garden_management_tables.php
backend/database/migrations\2026_11_30_010000_create_services_and_nursery_tables.php
backend/database/migrations\2026_11_30_020000_create_agricultural_projects_tables.php
backend/database/migrations\2026_11_30_040000_create_partner_commission_policies_table.php
backend/database/migrations\2026_11_30_050000_create_marketplace_invoices_table.php
backend/database/migrations\2026_11_30_060000_create_subscription_logistics_equipment_tables.php
backend/database/migrations\2026_11_30_070000_create_quality_warranty_crm_tables.php
backend/database/migrations\2026_11_30_080000_create_corporate_sustainability_content_tables.php
```

### تغييرات Git الحالية

```text
 M backend/.env.example
 M backend/app/Models/User.php
 M backend/bootstrap/app.php
 M backend/composer.json
 M backend/composer.lock
 M backend/config/app.php
 M backend/database/migrations/2026_11_26_184317_create_personal_access_tokens_table.php
 M backend/database/seeders/DatabaseSeeder.php
 M backend/phpunit.xml
 M backend/routes/api.php
 M backend/routes/console.php
 M backend/tests/TestCase.php
 M docs/IMPLEMENTATION_STATUS.md
 M docs/SYSTEM_ARCHITECTURE.md
 M frontend/.env.example
 M frontend/src/App.jsx
 M frontend/src/pages/public/SystemHealthPage.jsx
 M frontend/src/routes/AppRouter.jsx
 M frontend/src/services/api.js
 M frontend/src/services/csrfService.js
?? .github/workflows/verification.yml
?? backend/app/Console/Commands/CreateSuperAdmin.php
?? backend/app/Console/Commands/ExpireStockReservations.php
?? backend/app/Console/Commands/InspectDatabaseCommand.php
?? backend/app/Console/Commands/InspectModelsCommand.php
?? backend/app/Console/Commands/InspectRelationshipsCommand.php
?? backend/app/Console/Commands/ReconcileMarketplaceJournal.php
?? backend/app/Console/Commands/ScanPrivateMedia.php
?? backend/app/Http/Requests/Modules/Identity/Http/Requests/RegisterCustomerRequest.php
?? backend/app/Modules/Agriculture/Http/Controllers/AgriculturalKnowledgeController.php
?? backend/app/Modules/Agriculture/Http/Controllers/AgriculturalProfileController.php
?? backend/app/Modules/Agriculture/Http/Controllers/PublicEncyclopediaController.php
?? backend/app/Modules/Agriculture/Models/AgriculturalCitation.php
?? backend/app/Modules/Agriculture/Models/ClimateZone.php
?? backend/app/Modules/Agriculture/Models/PlantFamily.php
?? backend/app/Modules/Agriculture/Models/PlantGrowingProfile.php
?? backend/app/Modules/Agriculture/Models/PlantGrowingSeason.php
?? backend/app/Modules/Agriculture/Models/PlantHealthCondition.php
?? backend/app/Modules/Agriculture/Models/PlantIrrigationProfile.php
?? backend/app/Modules/Agriculture/Models/PlantNutritionProfile.php
?? backend/app/Modules/Agriculture/Models/PlantSpecies.php
?? backend/app/Modules/Agriculture/Models/PlantTreatment.php
?? backend/app/Modules/Agriculture/Models/PlantVariety.php
?? backend/app/Modules/Agriculture/Models/ScientificSource.php
?? backend/app/Modules/Agriculture/Models/SoilType.php
?? backend/app/Modules/Agriculture/Services/AgriculturalKnowledgeService.php
?? backend/app/Modules/Agriculture/Services/AgriculturalProfileService.php
?? backend/app/Modules/Agriculture/Services/AgriculturalReviewService.php
?? backend/app/Modules/Agriculture/Services/PublicEncyclopediaService.php
?? backend/app/Modules/ArtificialIntelligence/Contracts/AiProvider.php
?? backend/app/Modules/ArtificialIntelligence/Http/Controllers/AiController.php
?? backend/app/Modules/ArtificialIntelligence/Models/AiConversation.php
?? backend/app/Modules/ArtificialIntelligence/Models/AiMessage.php
?? backend/app/Modules/ArtificialIntelligence/Models/AiPlantDiagnosis.php
?? backend/app/Modules/ArtificialIntelligence/Providers/DisabledAiProvider.php
?? backend/app/Modules/ArtificialIntelligence/Services/AgriculturalKnowledgeRetriever.php
?? backend/app/Modules/ArtificialIntelligence/Services/AiConversationService.php
?? backend/app/Modules/ArtificialIntelligence/Services/AiImageStorage.php
?? backend/app/Modules/ArtificialIntelligence/Services/AiProviderManager.php
?? backend/app/Modules/ArtificialIntelligence/Services/AiUsageService.php
?? backend/app/Modules/ArtificialIntelligence/Services/PlantDiagnosisService.php
?? backend/app/Modules/CRM/Http/Controllers/CustomerCareController.php
?? backend/app/Modules/CRM/Services/CustomerCareService.php
?? backend/app/Modules/Commerce/Http/Controllers/AdminCatalogController.php
?? backend/app/Modules/Commerce/Http/Controllers/CatalogController.php
?? backend/app/Modules/Commerce/Http/Controllers/MarketplaceController.php
?? backend/app/Modules/Commerce/Services/MarketplaceFulfillmentService.php
?? backend/app/Modules/Commerce/Services/MarketplaceJournalService.php
?? backend/app/Modules/Commerce/Services/MarketplacePaymentService.php
?? backend/app/Modules/Commerce/Services/MarketplaceReturnService.php
?? backend/app/Modules/Commerce/Services/MarketplaceService.php
?? backend/app/Modules/Commerce/Services/MarketplaceSettlementService.php
?? backend/app/Modules/Commerce/Services/SandboxPaymentGateway.php
?? backend/app/Modules/Commerce/Services/SandboxSettlementPolicy.php
?? backend/app/Modules/Content/Http/Controllers/PlatformController.php
?? backend/app/Modules/Content/Services/PlatformManagementService.php
?? backend/app/Modules/Content/Services/PlatformResources.php
?? backend/app/Modules/Content/Services/PublicContentService.php
?? backend/app/Modules/Customers/Enums/CustomerStatus.php
?? backend/app/Modules/Customers/Enums/CustomerType.php
?? backend/app/Modules/Customers/Models/Customer.php
?? backend/app/Modules/Customers/Models/CustomerAddress.php
?? backend/app/Modules/Equipment/Services/EquipmentService.php
?? backend/app/Modules/Equipment/Services/RentalRules.php
?? backend/app/Modules/Finance/Http/Controllers/FinanceController.php
?? backend/app/Modules/Finance/Http/Controllers/MarketplaceInvoiceController.php
?? backend/app/Modules/Finance/Http/Controllers/PartnerCommissionController.php
?? backend/app/Modules/Finance/Http/Controllers/UnifiedFinancialController.php
?? backend/app/Modules/Finance/Services/FinanceReconciliationService.php
?? backend/app/Modules/Finance/Services/FinanceReportingService.php
?? backend/app/Modules/Finance/Services/InvoiceAmounts.php
?? backend/app/Modules/Finance/Services/MarketplaceInvoiceService.php
?? backend/app/Modules/Finance/Services/PartnerCommissionService.php
?? backend/app/Modules/Finance/Services/UnifiedFinancialOverview.php
?? backend/app/Modules/Garden/Http/Controllers/GardenController.php
?? backend/app/Modules/Garden/Models/Garden.php
?? backend/app/Modules/Garden/Models/GardenPlant.php
?? backend/app/Modules/Garden/Models/GardenRecord.php
?? backend/app/Modules/Garden/Models/PlantCareTask.php
?? backend/app/Modules/Garden/Models/PlantGrowthLog.php
?? backend/app/Modules/Garden/Models/PlantHealthLog.php
?? backend/app/Modules/Garden/Services/GardenService.php
?? backend/app/Modules/Garden/Services/PlantCareService.php
?? backend/app/Modules/Identity/Enums/Theme.php
?? backend/app/Modules/Identity/Enums/UserStatus.php
?? backend/app/Modules/Identity/Http/Controllers/AccountLifecycleController.php
?? backend/app/Modules/Identity/Http/Controllers/Admin/RoleManagementController.php
?? backend/app/Modules/Identity/Http/Controllers/Admin/UserManagementController.php
?? backend/app/Modules/Identity/Http/Controllers/AuthController.php
?? backend/app/Modules/Identity/Http/Controllers/BusinessRegistrationController.php
?? backend/app/Modules/Identity/Http/Controllers/ProfileController.php
?? backend/app/Modules/Identity/Http/Controllers/RegistrationController.php
?? backend/app/Modules/Identity/Http/Controllers/TwoFactorController.php
?? backend/app/Modules/Identity/Http/Requests/AccountEmailRequest.php
?? backend/app/Modules/Identity/Http/Requests/ChangePasswordRequest.php
?? backend/app/Modules/Identity/Http/Requests/LoginRequest.php
?? backend/app/Modules/Identity/Http/Requests/RegisterCustomerRequest.php
?? backend/app/Modules/Identity/Http/Requests/RegisterPartnerRequest.php
?? backend/app/Modules/Identity/Http/Requests/ResetPasswordRequest.php
?? backend/app/Modules/Identity/Http/Requests/TwoFactorChallengeRequest.php
?? backend/app/Modules/Identity/Http/Requests/TwoFactorConfirmRequest.php
?? backend/app/Modules/Identity/Http/Requests/TwoFactorManagementRequest.php
?? backend/app/Modules/Identity/Http/Requests/TwoFactorSetupRequest.php
?? backend/app/Modules/Identity/Http/Requests/UpdatePreferencesRequest.php
?? backend/app/Modules/Identity/Http/Requests/UpdateProfileRequest.php
?? backend/app/Modules/Identity/Http/Resources/AuthenticatedUserResource.php
?? backend/app/Modules/Identity/Http/Resources/ProfileResource.php
?? backend/app/Modules/Identity/Models/AuthorizationScope.php
?? backend/app/Modules/Identity/Models/UserPreference.php
?? backend/app/Modules/Identity/Models/UserSecuritySetting.php
?? backend/app/Modules/Identity/Models/UserStatusHistory.php
?? backend/app/Modules/Identity/Notifications/ResetAccountPassword.php
?? backend/app/Modules/Identity/Notifications/VerifyAccountEmail.php
?? backend/app/Modules/Identity/Services/AccountLifecycleService.php
?? backend/app/Modules/Identity/Services/AuthenticationService.php
?? backend/app/Modules/Identity/Services/BusinessRegistrationService.php
?? backend/app/Modules/Identity/Services/CustomerRegistrationService.php
?? backend/app/Modules/Identity/Services/PartnerRegistrationService.php
?? backend/app/Modules/Identity/Services/PendingAuthenticationService.php
?? backend/app/Modules/Identity/Services/ProfileManagementService.php
?? backend/app/Modules/Identity/Services/RecoveryCodeService.php
?? backend/app/Modules/Identity/Services/SessionSecurityService.php
?? backend/app/Modules/Identity/Services/TwoFactorAuthenticationService.php
?? backend/app/Modules/Identity/Services/TwoFactorChallengeService.php
?? backend/app/Modules/Identity/Services/TwoFactorManagementService.php
?? backend/app/Modules/Identity/Services/UserManagementService.php
?? backend/app/Modules/Identity/Verification/Enums/VerificationDecision.php
?? backend/app/Modules/Identity/Verification/Enums/VerificationRequestStatus.php
?? backend/app/Modules/Identity/Verification/Enums/VerificationTargetType.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/ExpertApprovalController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/ExpertProfileController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/ProfessionalQualificationController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/VerificationAdminController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/VerificationDocumentController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/VerificationDocumentManagementController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/VerificationRequestController.php
?? backend/app/Modules/Identity/Verification/Http/Controllers/VerificationSubmissionController.php
?? backend/app/Modules/Identity/Verification/Http/Requests/CreateVerificationRequest.php
?? backend/app/Modules/Identity/Verification/Http/Requests/ReviewVerificationRequest.php
?? backend/app/Modules/Identity/Verification/Http/Requests/SaveExpertProfileRequest.php
?? backend/app/Modules/Identity/Verification/Http/Requests/StoreQualificationRequest.php
?? backend/app/Modules/Identity/Verification/Http/Requests/UploadVerificationDocumentRequest.php
?? backend/app/Modules/Identity/Verification/Http/Resources/VerificationRequestResource.php
?? backend/app/Modules/Identity/Verification/Services/ExpertApprovalService.php
?? backend/app/Modules/Identity/Verification/Services/ExpertEligibilityService.php
?? backend/app/Modules/Identity/Verification/Services/ExpertProfileService.php
?? backend/app/Modules/Identity/Verification/Services/ProfessionalQualificationService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationAccessService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationDocumentManagementService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationDocumentService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationExpirationService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationRequestService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationReviewService.php
?? backend/app/Modules/Identity/Verification/Services/VerificationSubmissionService.php
?? backend/app/Modules/Inventory/Http/Controllers/AdminInventoryController.php
?? backend/app/Modules/Inventory/Http/Controllers/AdvancedInventoryController.php
?? backend/app/Modules/Inventory/Http/Controllers/StockTransferController.php
?? backend/app/Modules/Inventory/Services/AdvancedInventoryService.php
?? backend/app/Modules/Inventory/Services/InventoryDocumentService.php
?? backend/app/Modules/Inventory/Services/StockService.php
?? backend/app/Modules/Inventory/Services/StockTransferService.php
?? backend/app/Modules/Inventory/Services/WarehouseLocationService.php
?? backend/app/Modules/Logistics/Http/Controllers/OperationsController.php
?? backend/app/Modules/Logistics/Services/LogisticsService.php
?? backend/app/Modules/Nursery/Http/Controllers/NurseryController.php
?? backend/app/Modules/Nursery/Models/NurseryBatchEvent.php
?? backend/app/Modules/Nursery/Models/NurseryProductionBatch.php
?? backend/app/Modules/Nursery/Services/NurseryProductionService.php
?? backend/app/Modules/Organizations/Enums/InvitationStatus.php
?? backend/app/Modules/Organizations/Enums/MembershipRole.php
?? backend/app/Modules/Organizations/Enums/MembershipStatus.php
?? backend/app/Modules/Organizations/Enums/OrganizationStatus.php
?? backend/app/Modules/Organizations/Http/Controllers/AdminOrganizationController.php
?? backend/app/Modules/Organizations/Http/Controllers/OrganizationActivationController.php
?? backend/app/Modules/Organizations/Http/Controllers/OrganizationController.php
?? backend/app/Modules/Organizations/Http/Controllers/OrganizationMembershipController.php
?? backend/app/Modules/Organizations/Http/Controllers/OrganizationProfileController.php
?? backend/app/Modules/Organizations/Http/Requests/AcceptOrganizationInvitationRequest.php
?? backend/app/Modules/Organizations/Http/Requests/InviteOrganizationMemberRequest.php
?? backend/app/Modules/Organizations/Http/Requests/RegisterOrganizationRequest.php
?? backend/app/Modules/Organizations/Http/Requests/UpdateMembershipRoleRequest.php
?? backend/app/Modules/Organizations/Http/Requests/UpdateOrganizationRequest.php
?? backend/app/Modules/Organizations/Http/Resources/OrganizationResource.php
?? backend/app/Modules/Organizations/Models/Branch.php
?? backend/app/Modules/Organizations/Models/Organization.php
?? backend/app/Modules/Organizations/Models/OrganizationAddress.php
?? backend/app/Modules/Organizations/Models/OrganizationInvitation.php
?? backend/app/Modules/Organizations/Models/OrganizationMember.php
?? backend/app/Modules/Organizations/Notifications/OrganizationInvitationNotification.php
?? backend/app/Modules/Organizations/Policies/OrganizationPolicy.php
?? backend/app/Modules/Organizations/Services/OrganizationAccessService.php
?? backend/app/Modules/Organizations/Services/OrganizationActivationService.php
?? backend/app/Modules/Organizations/Services/OrganizationInvitationService.php
?? backend/app/Modules/Organizations/Services/OrganizationMembershipService.php
?? backend/app/Modules/Organizations/Services/OrganizationProfileService.php
?? backend/app/Modules/Organizations/Services/OrganizationRegistrationService.php
?? backend/app/Modules/Partners/Enums/ActivityCode.php
?? backend/app/Modules/Partners/Enums/PartnerStatus.php
?? backend/app/Modules/Partners/Enums/PartnerType.php
?? backend/app/Modules/Partners/Http/Controllers/AdminPartnerController.php
?? backend/app/Modules/Partners/Http/Controllers/PartnerActivationController.php
?? backend/app/Modules/Partners/Http/Controllers/PartnerActivityProfileController.php
?? backend/app/Modules/Partners/Http/Requests/UpdateActivityProfileRequest.php
?? backend/app/Modules/Partners/Models/Activity.php
?? backend/app/Modules/Partners/Models/Partner.php
?? backend/app/Modules/Partners/Models/PartnerActivity.php
?? backend/app/Modules/Partners/Models/PartnerActivityStatusHistory.php
?? backend/app/Modules/Partners/Models/PartnerAddress.php
?? backend/app/Modules/Partners/Models/PartnerStatusHistory.php
?? backend/app/Modules/Partners/Models/Profiles/NurseryProfile.php
?? backend/app/Modules/Partners/Models/Profiles/ServiceProviderProfile.php
?? backend/app/Modules/Partners/Models/Profiles/SupplierProfile.php
?? backend/app/Modules/Partners/Services/PartnerAccessService.php
?? backend/app/Modules/Partners/Services/PartnerActivationService.php
?? backend/app/Modules/Partners/Services/PartnerActivityProfileService.php
?? backend/app/Modules/Procurement/Http/Controllers/AdminProcurementController.php
?? backend/app/Modules/Procurement/Services/GoodsReceiptService.php
?? backend/app/Modules/Procurement/Services/PurchaseOrderService.php
?? backend/app/Modules/Procurement/Services/PurchaseRequestService.php
?? backend/app/Modules/Projects/Http/Controllers/ProjectController.php
?? backend/app/Modules/Projects/Models/AgriculturalProject.php
?? backend/app/Modules/Projects/Models/ProjectExpense.php
?? backend/app/Modules/Projects/Models/ProjectMaterial.php
?? backend/app/Modules/Projects/Models/ProjectPhase.php
?? backend/app/Modules/Projects/Models/ProjectProgressLog.php
?? backend/app/Modules/Projects/Models/ProjectTask.php
?? backend/app/Modules/Projects/Models/ProjectTaskAssignment.php
?? backend/app/Modules/Projects/Models/ProjectTeamAssignment.php
?? backend/app/Modules/Projects/Services/ProjectService.php
?? backend/app/Modules/Quality/Services/QualityService.php
?? backend/app/Modules/Quality/Services/WarrantyService.php
?? backend/app/Modules/Quality/Services/WorkflowRules.php
?? backend/app/Modules/Recommendations/Http/Controllers/GrowingAdvisorController.php
?? backend/app/Modules/Recommendations/Models/GrowingAdvisorSession.php
?? backend/app/Modules/Recommendations/Services/GrowingAdvisorService.php
?? backend/app/Modules/Recommendations/Services/PlantCompatibilityEngine.php
?? backend/app/Modules/Reporting/Http/Controllers/AdminDashboardController.php
?? backend/app/Modules/Reporting/Services/AdminDashboardService.php
?? backend/app/Modules/Services/Http/Controllers/AgriculturalServicesController.php
?? backend/app/Modules/Services/Models/AgriculturalService.php
?? backend/app/Modules/Services/Models/AgriculturalServiceQuote.php
?? backend/app/Modules/Services/Models/AgriculturalServiceRequest.php
?? backend/app/Modules/Services/Services/AgriculturalServiceManager.php
?? backend/app/Modules/Subscriptions/Services/SubscriptionService.php
?? backend/app/Modules/Sustainability/Services/SustainabilityReportService.php
?? backend/app/Modules/Workforce/Enums/AssignmentStatus.php
?? backend/app/Modules/Workforce/Enums/AttendanceStatus.php
?? backend/app/Modules/Workforce/Enums/EmployeeStatus.php
?? backend/app/Modules/Workforce/Enums/EmploymentType.php
?? backend/app/Modules/Workforce/Enums/PaymentFrequency.php
?? backend/app/Modules/Workforce/Enums/ScheduleStatus.php
?? backend/app/Modules/Workforce/Enums/ScheduleType.php
?? backend/app/Modules/Workforce/Enums/TeamRole.php
?? backend/app/Modules/Workforce/Enums/TeamStatus.php
?? backend/app/Modules/Workforce/Enums/WorkLogStatus.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminAttendanceController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminEmployeeAssignmentController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminEmployeeCompensationController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminEmployeeController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminEmployeeDocumentController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminEmployeeScheduleController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminShiftController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminTeamController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/AdminWorkLogController.php
?? backend/app/Modules/Workforce/Http/Controllers/Admin/WorkforceStructureController.php
?? backend/app/Modules/Workforce/Models/AttendanceRecord.php
?? backend/app/Modules/Workforce/Models/Department.php
?? backend/app/Modules/Workforce/Models/Employee.php
?? backend/app/Modules/Workforce/Models/EmployeeAssignment.php
?? backend/app/Modules/Workforce/Models/EmployeeCompensation.php
?? backend/app/Modules/Workforce/Models/EmployeeDocument.php
?? backend/app/Modules/Workforce/Models/EmployeeSchedule.php
?? backend/app/Modules/Workforce/Models/EmployeeStatusHistory.php
?? backend/app/Modules/Workforce/Models/Position.php
?? backend/app/Modules/Workforce/Models/Shift.php
?? backend/app/Modules/Workforce/Models/Team.php
?? backend/app/Modules/Workforce/Models/TeamMember.php
?? backend/app/Modules/Workforce/Models/WorkLog.php
?? backend/app/Modules/Workforce/Services/AdminAttendanceService.php
?? backend/app/Modules/Workforce/Services/AdminEmployeeAssignmentService.php
?? backend/app/Modules/Workforce/Services/AdminEmployeeCompensationService.php
?? backend/app/Modules/Workforce/Services/AdminEmployeeDocumentService.php
?? backend/app/Modules/Workforce/Services/AdminEmployeeScheduleService.php
?? backend/app/Modules/Workforce/Services/AdminEmployeeService.php
?? backend/app/Modules/Workforce/Services/AdminShiftService.php
?? backend/app/Modules/Workforce/Services/AdminTeamService.php
?? backend/app/Modules/Workforce/Services/AdminWorkLogService.php
?? backend/app/Modules/Workforce/Services/WorkforceStructureService.php
?? backend/app/Shared/Enums/ApprovalDecisionType.php
?? backend/app/Shared/Enums/ApprovalRequestStatus.php
?? backend/app/Shared/Enums/ApprovalStatus.php
?? backend/app/Shared/Enums/ApprovalStepStatus.php
?? backend/app/Shared/Enums/Approvals/ApprovalDecision.php
?? backend/app/Shared/Enums/Approvals/ApprovalStatus.php
?? backend/app/Shared/Enums/Approvals/ApprovalStepStatus.php
?? backend/app/Shared/Enums/Authorization/WorkspaceType.php
?? backend/app/Shared/Enums/ConsentDecision.php
?? backend/app/Shared/Enums/IdempotencyStatus.php
?? backend/app/Shared/Enums/LegalPolicyVersionStatus.php
?? backend/app/Shared/Enums/MediaScanStatus.php
?? backend/app/Shared/Enums/MediaVisibility.php
?? backend/app/Shared/Enums/OutboxStatus.php
?? backend/app/Shared/Enums/OwnershipType.php
?? backend/app/Shared/Enums/SecurityOutcome.php
?? backend/app/Shared/Enums/SecuritySeverity.php
?? backend/app/Shared/Enums/SettingValueType.php
?? backend/app/Shared/Enums/TextDirection.php
?? backend/app/Shared/Enums/VerificationStatus.php
?? backend/app/Shared/Enums/WorkflowVersionStatus.php
?? backend/app/Shared/Http/Controllers/Approvals/ApprovalConfigurationController.php
?? backend/app/Shared/Http/Controllers/Approvals/ApprovalController.php
?? backend/app/Shared/Http/Controllers/Approvals/OrganizationApprovalController.php
?? backend/app/Shared/Http/Controllers/Authorization/OrganizationRoleController.php
?? backend/app/Shared/Http/Controllers/Authorization/WorkspaceController.php
?? backend/app/Shared/Http/Controllers/Legal/LegalPolicyAdministrationController.php
?? backend/app/Shared/Http/Controllers/Legal/LegalPolicyController.php
?? backend/app/Shared/Http/Controllers/Reference/CountryController.php
?? backend/app/Shared/Http/Middleware/EnsureAccountIsActive.php
?? backend/app/Shared/Http/Middleware/EnsureAdministrativeTwoFactor.php
?? backend/app/Shared/Http/Middleware/EnsureRequiredLegalConsents.php
?? backend/app/Shared/Http/Middleware/EnsureSessionSecurityVersion.php
?? backend/app/Shared/Http/Middleware/EnsureStatefulSession.php
?? backend/app/Shared/Http/Middleware/EnsureWorkspaceContext.php
?? backend/app/Shared/Http/Middleware/PreventSensitiveResponseCaching.php
?? backend/app/Shared/Http/Requests/Approvals/StoreApprovalWorkflowRequest.php
?? backend/app/Shared/Http/Requests/Approvals/SubmitApprovalDecisionRequest.php
?? backend/app/Shared/Http/Requests/Legal/StoreLegalPolicyVersionRequest.php
?? backend/app/Shared/Http/Responses/ApiResponse.php
?? backend/app/Shared/Models/Addresses/Address.php
?? backend/app/Shared/Models/Approvals/ApprovalDecision.php
?? backend/app/Shared/Models/Approvals/ApprovalRequest.php
?? backend/app/Shared/Models/Approvals/ApprovalRequestStep.php
?? backend/app/Shared/Models/Approvals/ApprovalWorkflow.php
?? backend/app/Shared/Models/Approvals/ApprovalWorkflowStep.php
?? backend/app/Shared/Models/Approvals/ApprovalWorkflowVersion.php
?? backend/app/Shared/Models/Audit/AuditLog.php
?? backend/app/Shared/Models/BaseModel.php
?? backend/app/Shared/Models/Geography/Country.php
?? backend/app/Shared/Models/Geography/District.php
?? backend/app/Shared/Models/Geography/Governorate.php
?? backend/app/Shared/Models/Geography/Locality.php
?? backend/app/Shared/Models/Legal/LegalPolicy.php
?? backend/app/Shared/Models/Legal/LegalPolicyVersion.php
?? backend/app/Shared/Models/Legal/LegalPolicyVersionTranslation.php
?? backend/app/Shared/Models/Legal/UserConsent.php
?? backend/app/Shared/Models/Measurement/Unit.php
?? backend/app/Shared/Models/Measurement/UnitConversion.php
?? backend/app/Shared/Models/Media/MediaAttachment.php
?? backend/app/Shared/Models/Media/MediaFile.php
?? backend/app/Shared/Models/Professional/ExpertProfile.php
?? backend/app/Shared/Models/Professional/ExpertSpecialization.php
?? backend/app/Shared/Models/Professional/ProfessionalQualification.php
?? backend/app/Shared/Models/Professional/Specialization.php
?? backend/app/Shared/Models/Reference/Currency.php
?? backend/app/Shared/Models/Reference/Language.php
?? backend/app/Shared/Models/Security/SecurityEvent.php
?? backend/app/Shared/Models/Settings/SystemSetting.php
?? backend/app/Shared/Models/Transactions/DocumentSequence.php
?? backend/app/Shared/Models/Transactions/IdempotencyKey.php
?? backend/app/Shared/Models/Transactions/OutboxEvent.php
?? backend/app/Shared/Models/Verification/VerificationDocument.php
?? backend/app/Shared/Models/Verification/VerificationRequest.php
?? backend/app/Shared/Models/Verification/VerificationReview.php
?? backend/app/Shared/Models/Verification/VerificationType.php
?? backend/app/Shared/Services/Approvals/ApprovalAuthorizationService.php
?? backend/app/Shared/Services/Approvals/ApprovalConfigurationService.php
?? backend/app/Shared/Services/Approvals/ApprovalDecisionService.php
?? backend/app/Shared/Services/Approvals/ApprovalExpirationService.php
?? backend/app/Shared/Services/Approvals/ApprovalQueryService.php
?? backend/app/Shared/Services/Approvals/ApprovalRequestService.php
?? backend/app/Shared/Services/Approvals/ApprovalWorkflowService.php
?? backend/app/Shared/Services/Approvals/OrganizationApprovalQueryService.php
?? backend/app/Shared/Services/Authorization/EmployeeWorkspaceService.php
?? backend/app/Shared/Services/Authorization/OrganizationRoleManagementService.php
?? backend/app/Shared/Services/Authorization/OrganizationRoleService.php
?? backend/app/Shared/Services/Authorization/ScopedAuthorizationService.php
?? backend/app/Shared/Services/Authorization/WorkspaceContextService.php
?? backend/app/Shared/Services/Authorization/WorkspaceDiscoveryService.php
?? backend/app/Shared/Services/Legal/LegalPolicyAdministrationService.php
?? backend/app/Shared/Services/Legal/LegalPolicyService.php
?? backend/app/Shared/Services/Legal/RegistrationConsentService.php
?? backend/app/Shared/Services/Legal/UserConsentService.php
?? backend/app/Shared/Services/Media/PrivateMediaScanner.php
?? backend/app/Shared/Services/Security/SecurityEventService.php
?? backend/app/Shared/Services/Transactions/DocumentSequenceService.php
?? backend/app/Shared/Traits/HasMedia.php
?? backend/app/Shared/Traits/HasOrganizationAudit.php
?? backend/app/Shared/Traits/HasPublicId.php
?? backend/app/Shared/Traits/HasUserAudit.php
?? backend/config/khadra-ai.php
?? backend/config/marketplace.php
?? backend/config/media.php
?? backend/config/permission.php
?? backend/database/factories/CustomerFactory.php
?? backend/database/factories/DepartmentFactory.php
?? backend/database/factories/EmployeeFactory.php
?? backend/database/factories/OrganizationFactory.php
?? backend/database/factories/OrganizationMemberFactory.php
?? backend/database/factories/PartnerActivityFactory.php
?? backend/database/factories/PartnerFactory.php
?? backend/database/factories/PositionFactory.php
?? backend/database/migrations/2026_11_26_184316_upgrade_users_for_khadra_identity.php
?? backend/database/migrations/2026_11_26_195612_create_geography_tables.php
?? backend/database/migrations/2026_11_26_195612_create_measurement_tables.php
?? backend/database/migrations/2026_11_26_195612_create_reference_data_tables.php
?? backend/database/migrations/2026_11_26_195946_create_organization_tables.php
?? backend/database/migrations/2026_11_26_200006_create_user_settings_tables.php
?? backend/database/migrations/2026_11_26_200212_create_permission_tables.php
?? backend/database/migrations/2026_11_26_201238_create_customer_partner_tables.php
?? backend/database/migrations/2026_11_26_201239_create_business_activity_tables.php
?? backend/database/migrations/2026_11_26_201240_create_authorization_scopes_table.php
?? backend/database/migrations/2026_11_26_201241_create_address_tables.php
?? backend/database/migrations/2026_11_26_201242_create_branch_tables.php
?? backend/database/migrations/2026_11_26_201243_create_media_tables.php
?? backend/database/migrations/2026_11_26_201244_add_avatar_foreign_key_to_users_table.php
?? backend/database/migrations/2026_11_26_202312_create_verification_tables.php
?? backend/database/migrations/2026_11_26_202314_create_professional_profile_tables.php
?? backend/database/migrations/2026_11_26_202316_create_partner_profile_tables.php
?? backend/database/migrations/2026_11_26_202621_create_department_position_tables.php
?? backend/database/migrations/2026_11_26_202624_create_employee_tables.php
?? backend/database/migrations/2026_11_26_202626_create_workforce_team_tables.php
?? backend/database/migrations/2026_11_26_202628_create_workforce_attendance_tables.php
?? backend/database/migrations/2026_11_26_203114_create_system_settings_table.php
?? backend/database/migrations/2026_11_26_203116_create_notifications_table.php
?? backend/database/migrations/2026_11_26_203119_create_legal_policy_tables.php
?? backend/database/migrations/2026_11_26_203121_create_approval_workflow_tables.php
?? backend/database/migrations/2026_11_26_203123_create_audit_security_tables.php
?? backend/database/migrations/2026_11_26_203125_create_transaction_infrastructure_tables.php
?? backend/database/migrations/2026_11_27_102511_add_last_used_totp_step_to_user_security_settings_table.php
?? backend/database/migrations/2026_11_27_103954_add_security_lifecycle_fields_to_user_security_settings_table.php
?? backend/database/migrations/2026_11_27_110235_add_membership_role_to_organization_members_table.php
?? backend/database/migrations/2026_11_29_120000_create_catalog_and_inventory_foundation.php
?? backend/database/migrations/2026_11_29_130000_create_marketplace_checkout_tables.php
?? backend/database/migrations/2026_11_29_140000_create_marketplace_payment_tables.php
?? backend/database/migrations/2026_11_29_150000_create_marketplace_shipments.php
?? backend/database/migrations/2026_11_29_160000_create_marketplace_returns.php
?? backend/database/migrations/2026_11_29_170000_create_marketplace_settlements.php
?? backend/database/migrations/2026_11_29_180000_create_marketplace_journal.php
?? backend/database/migrations/2026_11_29_180000_create_stock_transfers_table.php
?? backend/database/migrations/2026_11_29_190000_create_procurement_orders_and_receipts.php
?? backend/database/migrations/2026_11_29_190000_create_procurement_preview_archive.php
?? backend/database/migrations/2026_11_29_190000_create_procurement_tables.php
?? backend/database/migrations/2026_11_29_200000_create_advanced_inventory_tables.php
?? backend/database/migrations/2026_11_29_210000_create_agricultural_knowledge_tables.php
?? backend/database/migrations/2026_11_29_220000_create_growing_advisor_sessions_table.php
?? backend/database/migrations/2026_11_29_230000_create_ai_infrastructure_tables.php
?? backend/database/migrations/2026_11_30_000000_create_garden_management_tables.php
?? backend/database/migrations/2026_11_30_010000_create_services_and_nursery_tables.php
?? backend/database/migrations/2026_11_30_020000_create_agricultural_projects_tables.php
?? backend/database/migrations/2026_11_30_040000_create_partner_commission_policies_table.php
?? backend/database/migrations/2026_11_30_050000_create_marketplace_invoices_table.php
?? backend/database/migrations/2026_11_30_060000_create_subscription_logistics_equipment_tables.php
?? backend/database/migrations/2026_11_30_070000_create_quality_warranty_crm_tables.php
?? backend/database/migrations/2026_11_30_080000_create_corporate_sustainability_content_tables.php
?? backend/database/seeders/ActivitySeeder.php
?? backend/database/seeders/BusinessFoundationSeeder.php
?? backend/database/seeders/CountrySeeder.php
?? backend/database/seeders/CurrencySeeder.php
?? backend/database/seeders/DepartmentSeeder.php
?? backend/database/seeders/DocumentSequenceSeeder.php
?? backend/database/seeders/JordanGovernorateSeeder.php
?? backend/database/seeders/KhadraBusinessDemoSeeder.php
?? backend/database/seeders/KhadraDemoSeeder.php
?? backend/database/seeders/KhadraOrganizationSeeder.php
?? backend/database/seeders/KhadraServicesDemoSeeder.php
?? backend/database/seeders/LanguageSeeder.php
?? backend/database/seeders/PositionSeeder.php
?? backend/database/seeders/ReferenceDataSeeder.php
?? backend/database/seeders/RolePermissionSeeder.php
?? backend/database/seeders/SpecializationSeeder.php
?? backend/database/seeders/SystemSettingSeeder.php
?? backend/database/seeders/UnitConversionSeeder.php
?? backend/database/seeders/UnitSeeder.php
?? backend/database/seeders/VerificationTypeSeeder.php
?? backend/routes/account.php
?? backend/routes/admin-advanced-inventory.php
?? backend/routes/admin-business.php
?? backend/routes/admin-commissions.php
?? backend/routes/admin-dashboard.php
?? backend/routes/admin-employee-assignments.php
?? backend/routes/admin-employee-attendance.php
?? backend/routes/admin-employee-compensations.php
?? backend/routes/admin-employee-documents.php
?? backend/routes/admin-employee-schedules.php
?? backend/routes/admin-employees.php
?? backend/routes/admin-finance.php
?? backend/routes/admin-identity.php
?? backend/routes/admin-inventory.php
?? backend/routes/admin-procurement.php
?? backend/routes/admin-projects.php
?? backend/routes/admin-workforce-shifts.php
?? backend/routes/admin-workforce-teams.php
?? backend/routes/admin-workforce-work-logs.php
?? backend/routes/admin-workforce.php
?? backend/routes/administrative-approvals.php
?? backend/routes/agricultural-encyclopedia.php
?? backend/routes/agricultural-profiles.php
?? backend/routes/agricultural-services.php
?? backend/routes/agriculture.php
?? backend/routes/approval-configuration.php
?? backend/routes/approvals.php
?? backend/routes/artificial-intelligence.php
?? backend/routes/authorization-scopes.php
?? backend/routes/catalog.php
?? backend/routes/customer-care.php
?? backend/routes/expert-profiles.php
?? backend/routes/garden.php
?? backend/routes/growing-advisor.php
?? backend/routes/identity.php
?? backend/routes/legal.php
?? backend/routes/marketplace-invoices.php
?? backend/routes/marketplace.php
?? backend/routes/operations.php
?? backend/routes/organization-administration.php
?? backend/routes/organization-approvals.php
?? backend/routes/organizations.php
?? backend/routes/partner-profiles.php
?? backend/routes/platform-management.php
?? backend/routes/profiles.php
?? backend/routes/reference.php
?? backend/routes/registration.php
?? backend/routes/unified-finance.php
?? backend/routes/verification-admin.php
?? backend/routes/verification-management.php
?? backend/routes/verification.php
?? backend/routes/workspaces.php
?? backend/src/styles/admin-dashboard.css
?? backend/tests/Feature/Authentication/LoginTest.php
?? backend/tests/Feature/Authentication/SessionSecurityTest.php
?? backend/tests/Feature/Authentication/TwoFactorChallengeTest.php
?? backend/tests/Feature/Authentication/TwoFactorManagementTest.php
?? backend/tests/Feature/Commerce/CatalogInventoryTest.php
?? backend/tests/Feature/Commerce/StockConcurrencyTest.php
?? backend/tests/Feature/CoreFactoriesTest.php
?? backend/tests/Feature/Customers/CustomerModelTest.php
?? backend/tests/Feature/Database/DatabaseIntegrityTest.php
?? backend/tests/Feature/Identity/IdentityRelationshipsTest.php
?? backend/tests/Feature/Identity/PrivateMediaScanTest.php
?? backend/tests/Feature/Identity/UserModelTest.php
?? backend/tests/Feature/Organizations/OrganizationInvitationTest.php
?? backend/tests/Feature/Organizations/OrganizationMembershipTest.php
?? backend/tests/Feature/Organizations/OrganizationModelTest.php
?? backend/tests/Feature/Partners/PartnerActivityTest.php
?? backend/tests/Feature/Partners/PartnerModelTest.php
?? backend/tests/Feature/Partners/PartnerProfileTest.php
?? backend/tests/Feature/Security/AdminRouteProtectionTest.php
?? backend/tests/Feature/Workforce/AdminTeamApiTest.php
?? backend/tests/Feature/Workforce/AdminWorkLogApiTest.php
?? backend/tests/Feature/Workforce/AttendanceApiTest.php
?? backend/tests/Feature/Workforce/AttendanceServiceTest.php
?? backend/tests/Feature/Workforce/DepartmentPositionTest.php
?? backend/tests/Feature/Workforce/EmployeeCompensationApiTest.php
?? backend/tests/Feature/Workforce/EmployeeCompensationServiceTest.php
?? backend/tests/Feature/Workforce/EmployeeModelTest.php
?? backend/tests/Feature/Workforce/ShiftApiTest.php
?? backend/tests/Feature/Workforce/ShiftServiceTest.php
?? backend/tests/Support/CreatesAuthenticationTestData.php
?? backend/tests/Support/CreatesBusinessTestData.php
?? backend/tests/Support/CreatesPartnerTestData.php
?? backend/tests/Support/CreatesWorkforceTestData.php
?? backend/tests/Support/stock-reservation-worker.php
?? backend/tests/Unit/AccountNotificationLinksTest.php
?? backend/tests/Unit/ApprovalAuthorizationTest.php
?? backend/tests/Unit/DisabledAiProviderTest.php
?? backend/tests/Unit/InvoiceAmountsTest.php
?? backend/tests/Unit/PartnerCommissionServiceTest.php
?? backend/tests/Unit/PlantCompatibilityEngineTest.php
?? backend/tests/Unit/PlatformManagementTest.php
?? backend/tests/Unit/QualityWorkflowTest.php
?? backend/tests/Unit/RentalRulesTest.php
?? docs/API_DOCUMENTATION.md
?? docs/AUTONOMOUS_EXECUTION_LOG.md
?? docs/AUTONOMOUS_EXECUTION_STATUS.md
?? docs/BUSINESS_WORKFLOWS.md
?? docs/CHANGELOG.md
?? docs/COMPREHENSIVE_PROGRESS_REPORT.md
?? docs/DATABASE_DICTIONARY.md
?? docs/DATABASE_ERD.md
?? docs/DECISION_LOG.md
?? docs/DEPLOYMENT_GUIDE.md
?? docs/DEVELOPMENT_ROADMAP.md
?? docs/MASTER_REQUIREMENTS.md
?? docs/PRODUCTION_READINESS.md
?? docs/REQUIREMENTS_TRACEABILITY.md
?? docs/SECURITY_PLAN.md
?? docs/TESTING_STRATEGY.md
?? frontend/src/components/account/AccountLayout.jsx
?? frontend/src/components/account/ChangePasswordForm.jsx
?? frontend/src/components/account/TwoFactorSettings.jsx
?? frontend/src/components/admin/AdminBusinessPanel.jsx
?? frontend/src/components/admin/AdminDashboardCharts.jsx
?? frontend/src/components/admin/AdminDetailsModal.jsx
?? frontend/src/components/admin/AdminStatCard.jsx
?? frontend/src/components/agriculture/ResourceForm.jsx
?? frontend/src/components/agriculture/ServiceWorkspace.jsx
?? frontend/src/components/agriculture/serviceWorkflow.js
?? frontend/src/components/agriculture/serviceWorkflow.test.js
?? frontend/src/components/auth/AuthInput.jsx
?? frontend/src/components/auth/AuthSubmit.jsx
?? frontend/src/components/auth/BusinessAccountGuard.jsx
?? frontend/src/components/auth/GuestRoute.jsx
?? frontend/src/components/auth/LegalConsentGuard.jsx
?? frontend/src/components/auth/ProtectedRoute.jsx
?? frontend/src/components/common/AccountQuickLinks.jsx
?? frontend/src/components/common/FormError.jsx
?? frontend/src/components/common/LanguageSwitcher.jsx
?? frontend/src/components/common/PageLoader.jsx
?? frontend/src/components/common/Pagination.jsx
?? frontend/src/components/common/RouteErrorBoundary.jsx
?? frontend/src/components/customerCare/careConfig.js
?? frontend/src/components/customerCare/careConfig.test.js
?? frontend/src/components/dashboard/DashboardOverview.jsx
?? frontend/src/components/dashboard/DashboardQuickActions.jsx
?? frontend/src/components/expert/ExpertManagementPanel.jsx
?? frontend/src/components/expert/ExpertProfileForm.jsx
?? frontend/src/components/expert/ExpertPublicationPanel.jsx
?? frontend/src/components/expert/QualificationForm.jsx
?? frontend/src/components/expert/QualificationsPanel.jsx
?? frontend/src/components/finance/InvoiceDocument.jsx
?? frontend/src/components/finance/InvoiceDocument.test.jsx
?? frontend/src/components/integration/adminModules.js
?? frontend/src/components/integration/formatMoney.js
?? frontend/src/components/integration/formatMoney.test.js
?? frontend/src/components/integration/publicServices.js
?? frontend/src/components/marketplace/CustomerReturns.jsx
?? frontend/src/components/marketplace/CustomerShipping.jsx
?? frontend/src/components/marketplace/FeaturedProducts.jsx
?? frontend/src/components/marketplace/ProductOffers.jsx
?? frontend/src/components/operations/operationsConfig.js
?? frontend/src/components/operations/operationsConfig.test.js
?? frontend/src/components/organizations/OrganizationInvitationForm.jsx
?? frontend/src/components/organizations/OrganizationMemberActions.jsx
?? frontend/src/components/organizations/OrganizationRegistrationForm.jsx
?? frontend/src/components/organizations/OrganizationVerificationPanel.jsx
?? frontend/src/components/partner/ActivityProfileForm.jsx
?? frontend/src/components/partner/PartnerActivityProfiles.jsx
?? frontend/src/components/partner/PartnerVerificationPanel.jsx
?? frontend/src/components/partner/activityProfileFields.js
?? frontend/src/components/platform/platformConfig.js
?? frontend/src/components/platform/platformConfig.test.js
?? frontend/src/components/ui/ActionToast.jsx
?? frontend/src/components/ui/ActionToast.test.jsx
?? frontend/src/components/ui/ConfirmDialog.jsx
?? frontend/src/components/verification/VerificationDocumentForm.jsx
?? frontend/src/components/verification/VerificationDocumentList.jsx
?? frontend/src/components/verification/VerificationRequestForm.jsx
?? frontend/src/components/verification/VerificationStatus.jsx
?? frontend/src/hooks/useApiForm.js
?? frontend/src/layouts/AdminLayout.jsx
?? frontend/src/layouts/AuthLayout.jsx
?? frontend/src/layouts/CustomerLayout.jsx
?? frontend/src/layouts/DashboardLayout.jsx
?? frontend/src/layouts/EmployeeLayout.jsx
?? frontend/src/layouts/PartnerLayout.jsx
?? frontend/src/pages/account/AccountSettingsPage.jsx
?? frontend/src/pages/account/PreferencesPage.jsx
?? frontend/src/pages/account/ProfilePage.jsx
?? frontend/src/pages/account/SecurityPage.jsx
?? frontend/src/pages/admin/AdminAdvancedInventoryPage.jsx
?? frontend/src/pages/admin/AdminAgriculturalOperationsPage.jsx
?? frontend/src/pages/admin/AdminAgriculturePage.jsx
?? frontend/src/pages/admin/AdminAiPage.jsx
?? frontend/src/pages/admin/AdminAttendancePage.jsx
?? frontend/src/pages/admin/AdminCommissionsPage.jsx
?? frontend/src/pages/admin/AdminDashboard.jsx
?? frontend/src/pages/admin/AdminExpertsPage.jsx
?? frontend/src/pages/admin/AdminFinancePage.jsx
?? frontend/src/pages/admin/AdminInventoryPage.jsx
?? frontend/src/pages/admin/AdminModuleCenterPage.jsx
?? frontend/src/pages/admin/AdminOperationsPage.jsx
?? frontend/src/pages/admin/AdminOrganizationsPage.jsx
?? frontend/src/pages/admin/AdminPartnersPage.jsx
?? frontend/src/pages/admin/AdminPlatformPage.jsx
?? frontend/src/pages/admin/AdminProcurementPage.jsx
?? frontend/src/pages/admin/AdminProjectsPage.jsx
?? frontend/src/pages/admin/AdminRolesPage.jsx
?? frontend/src/pages/admin/AdminTeamPage.jsx
?? frontend/src/pages/admin/AdminUsersPage.jsx
?? frontend/src/pages/admin/AdminVerificationsPage.jsx
?? frontend/src/pages/admin/AdminWorkLogPage.jsx
?? frontend/src/pages/admin/AdminWorkforcePage.jsx
?? frontend/src/pages/admin/CustomerCarePage.jsx
?? frontend/src/pages/admin/MarketplaceInvoicesPage.jsx
?? frontend/src/pages/admin/MarketplaceJournalPage.jsx
?? frontend/src/pages/admin/ProcurementPage.jsx
?? frontend/src/pages/admin/UnifiedFinancePage.jsx
?? frontend/src/pages/auth/ForgotPasswordPage.jsx
?? frontend/src/pages/auth/LegalConsentPage.jsx
?? frontend/src/pages/auth/LoginPage.jsx
?? frontend/src/pages/auth/RegisterPage.jsx
?? frontend/src/pages/auth/ResetPasswordPage.jsx
?? frontend/src/pages/auth/TwoFactorPage.jsx
?? frontend/src/pages/auth/VerifyEmailPage.jsx
?? frontend/src/pages/auth/WorkspaceSelectionPage.jsx
?? frontend/src/pages/customer/CustomerDashboard.jsx
?? frontend/src/pages/customer/MarketplaceCartPage.jsx
?? frontend/src/pages/employee/EmployeeDashboard.jsx
?? frontend/src/pages/errors/ForbiddenPage.jsx
?? frontend/src/pages/errors/NotFoundPage.jsx
?? frontend/src/pages/organizations/AcceptInvitationPage.jsx
?? frontend/src/pages/organizations/OrganizationDetailsPage.jsx
?? frontend/src/pages/organizations/OrganizationsPage.jsx
?? frontend/src/pages/partner/MarketplaceSettlementsPage.jsx
?? frontend/src/pages/partner/PartnerDashboard.jsx
?? frontend/src/pages/partner/PartnerRegistrationPage.jsx
?? frontend/src/pages/partner/SellerFulfillmentPage.jsx
?? frontend/src/pages/partner/SellerListingsPage.jsx
?? frontend/src/pages/partner/SellerReturnsPage.jsx
?? frontend/src/pages/public/AgriculturalAiPage.jsx
?? frontend/src/pages/public/AgriculturalServicesPage.jsx
?? frontend/src/pages/public/CatalogPage.jsx
?? frontend/src/pages/public/ContentCenterPage.jsx
?? frontend/src/pages/public/GrowingAdvisorPage.jsx
?? frontend/src/pages/public/LandingPage.jsx
?? frontend/src/pages/public/MyGardenPage.jsx
?? frontend/src/pages/public/OperationsCatalogPage.jsx
?? frontend/src/pages/public/PlantEncyclopediaPage.jsx
?? frontend/src/pages/public/ServiceDirectoryPage.jsx
?? frontend/src/pages/verification/VerificationDetailsPage.jsx
?? frontend/src/pages/verification/VerificationRequestsPage.jsx
?? frontend/src/services/adminAttendanceService.js
?? frontend/src/services/adminBusinessService.js
?? frontend/src/services/adminDashboardService.js
?? frontend/src/services/adminIdentityService.js
?? frontend/src/services/adminInventoryService.js
?? frontend/src/services/adminProcurementService.js
?? frontend/src/services/adminTeamService.js
?? frontend/src/services/adminWorkLogService.js
?? frontend/src/services/adminWorkforceService.js
?? frontend/src/services/advancedInventoryService.js
?? frontend/src/services/agriculturalServicesService.js
?? frontend/src/services/agricultureService.js
?? frontend/src/services/aiService.js
?? frontend/src/services/authService.js
?? frontend/src/services/businessRegistrationService.js
?? frontend/src/services/commissionService.js
?? frontend/src/services/customerCareService.js
?? frontend/src/services/expertPublicationService.js
?? frontend/src/services/expertService.js
?? frontend/src/services/financeService.js
?? frontend/src/services/gardenService.js
?? frontend/src/services/growingAdvisorService.js
?? frontend/src/services/installInterceptors.js
?? frontend/src/services/invoiceService.js
?? frontend/src/services/legalService.js
?? frontend/src/services/marketplaceService.js
?? frontend/src/services/operationsService.js
?? frontend/src/services/organizationService.js
?? frontend/src/services/partnerService.js
?? frontend/src/services/platformService.js
?? frontend/src/services/procurementService.js
?? frontend/src/services/profileService.js
?? frontend/src/services/projectService.js
?? frontend/src/services/referenceService.js
?? frontend/src/services/unifiedFinanceService.js
?? frontend/src/services/verificationService.js
?? frontend/src/services/workspaceService.js
?? frontend/src/stores/authStore.js
?? frontend/src/stores/workspaceStore.js
?? frontend/src/styles/account.css
?? frontend/src/styles/action-feedback.css
?? frontend/src/styles/admin-business-modal.css
?? frontend/src/styles/admin-business.css
?? frontend/src/styles/admin-dashboard.css
?? frontend/src/styles/admin-management.css
?? frontend/src/styles/auth.css
?? frontend/src/styles/dashboard.css
?? frontend/src/styles/expert-publication.css
?? frontend/src/styles/expert.css
?? frontend/src/styles/landing.css
?? frontend/src/styles/marketplace.css
?? frontend/src/styles/onboarding.css
?? frontend/src/styles/partner.css
?? frontend/src/styles/security.css
?? frontend/src/styles/verification.css
?? frontend/src/tests/adminAttendance.test.jsx
?? frontend/src/tests/adminWorkforce.test.jsx
?? frontend/src/tests/apiErrors.test.js
?? frontend/src/tests/authStore.test.js
?? frontend/src/tests/catalog.test.jsx
?? frontend/src/tests/invitationJourney.test.jsx
?? frontend/src/tests/marketplaceCart.test.jsx
?? frontend/src/tests/marketplaceJournal.test.jsx
?? frontend/src/tests/marketplaceSettlement.test.jsx
?? frontend/src/tests/organizationInvitation.test.js
?? frontend/src/tests/procurement.test.jsx
?? frontend/src/utils/apiErrors.js
?? frontend/src/utils/organizationInvitation.js
?? infrastructure/nginx/khadra.conf.example
?? infrastructure/systemd/khadra-scheduler.service
?? infrastructure/systemd/khadra-scheduler.timer
?? infrastructure/systemd/khadra-worker.service
```
