# مشخصات طراحی اسپیناچ

## مبنا و اولویت‌ها

نسخهٔ پایه از ZIPهای ارسالی افزونهٔ ۲٫۲۳٫۴ و پوستهٔ ۲٫۰٫۴ وارد شده است. F از بستهٔ فارسی و N از دو بخش بستهٔ سرمه‌ای می‌آید. هر ۴۱ PNG با [نام، ابعاد و SHA-256](qa/references.json) شناخته می‌شود. تصاویر طراحی با گزارش قدیمی و پیش‌نمایش مستقل PHP تفکیک شده‌اند. تصمیم کاربر برای فروشگاه F01 طرح ۲، کتاب F02، دوره و پکیج F03، یادگیری F04 طرح ۵ و رسانهٔ کتاب F14b طرح ۲ مبناست. ساختار سایر مراحل ویرایش کتاب در F13، F14 و F15 باقی است. حضور و غیاب شمارهٔ ۱۲ مشخصات متنی دارد و در A03 و A31 و A33 ثبت شده است.

N03، N07، N08، N15، N16 و N21 به شش نمای جدیدتر نگاشت شده‌اند. این‌ها نسخهٔ جایگزین طراحی هستند و به معنای یکسان بودن فایل‌ها نیست. N04 با برچسب تأیید در نام فایل انتخاب شده است. دو نمای دیگر داشبورد N10 و N23 برای مقایسه در مسیر جداگانه در دسترس‌اند. N17 یک برد چندحالته است و سبد، پرداخت و رسید را باید در N17، A06 و A32 دید. A05 مسیر مستقل پکیج است.

## زبان بصری

- راست‌به‌چپ فارسی و فونت متغیر Vazirmatn محلی WOFF2 با مجوز [OFL](spinach-navy/assets/fonts/OFL.txt) انتخاب شده است. نام دقیق فونت طراح از تصاویر احراز نشد. دسترسی به محور ۱۰۰ تا ۹۰۰ و پشتیبانی از فارسی مبنای انتخاب بود. متن معمولی ۴۰۰، توضیح ۵۰۰، برچسب ۶۰۰، عمل ۷۰۰، تیتر ۸۰۰ و عنوان برجسته ۹۰۰ است. ساخت وزن مصنوعی غیرفعال است.
- توکن‌ها در [پوسته](spinach-navy/assets/typography.css) و [پنل](spinach-system/typography.css) تعریف می‌شوند. رنگ متن `#10243a`، سرمه‌ای `#102b49`، تأکید `#087c7e`، زمینهٔ پنل `#edf4fc`، کارت `#f8fbff` و خط `#d1dfec` است. شعاع و فاصلهٔ پایه ۱۲ و ۱۶ پیکسل و ارتفاع خط متن و عنوان ۱٫۷۵ و ۱٫۴۵ است. این‌ها مقادیر پیاده‌سازی از روی تصویر هستند.
- فروشگاه در عرض مرجع حاشیهٔ ۱۶ و بنر ۱۴۰ پیکسلی، فاصلهٔ شبکه ۱۲، شعاع کارت ۱۸ و سایهٔ `0 6px 16px #173a6021` دارد. تیتر بنر با وزن ۹۰۰ تا ۳۹ پیکسل می‌رسد. [شبکه و فیلتر](spinach-navy/assets/store-reference.css) هنگام کمبود عرض به کشو و ستون‌های کمتر تغییر می‌کنند.
- کتاب در [book-reference.css](spinach-navy/assets/book-reference.css) کادر ۱۰۵۶، عنوان حداکثر ۳۰ با وزن ۹۰۰، قیمت حداکثر ۲۷ و آیکون خرید SVG با قاب ۲۲ و ضخامت ۲ دارد. در [صفحهٔ دوره](spinach-system/course-approved-layout.css) قاب ۱۴۶۰، تیتر دسکتاپ ۳۰ تا ۳۶ با وزن ۹۰۰ و عرض مستقل ستون اطلاعات لحاظ شده است. ویدیو، منابع و پیمایش درس قواعد اختصاصی دارند.
- [فرم‌های منابع و کلاس](spinach-system/reference-admin.css)، [رسانهٔ محصول](spinach-system/workflow-editor.css)، [کتاب‌خوان](spinach-navy/assets/reader.css)، [سبد](spinach-navy/assets/commerce-layout.css) و [خانه](spinach-navy/assets/home-layout.css) استایل جدا دارند. ستون جدول‌های بزرگ روی صفحهٔ باریک در محدودهٔ خود جدول پیمایش دارد. تصاویر ارسال‌شده برای مقایسه‌اند و در محصول به شکل پس‌زمینهٔ کامل صفحه استفاده نمی‌شوند.

## مسیرها و فایل‌های نما

مقدار `{id}` متعلق به رکورد واقعی همان سایت است. در نشانی ورود به جلسه از کلید واقعی همان درس استفاده شود. گام فرم بعد از بارگذاری با دکمهٔ مرحله فعال می‌شود. مسیرهای کوتاه ووکامرس ممکن است طبق تنظیم پیوند یکتا تغییر کنند. برای نماهای تکمیلی نیز [فهرست کامل کارها](TASKS.md) و [نگاشت اجرایی](qa/routes.cjs) در دسترس است.

|شناسه|نام مرجع و ابعاد|ملاک|نقش|مسیر|قالب|
|---|---|---|---|---|---|
|F01|01-store-design-2.png · 1448×1086|اصلی|مهمان | `/?sn_catalog=shop` | [shop-content.php](spinach-navy/shop-content.php)|
|F02|02-book-purchase.png · 1148×1371|اصلی|مهمان | `/?post_type=product&p={id}` | [product-detail.php](spinach-navy/product-detail.php)|
|F03|03-course-details.png · 1536×1024|اصلی|مهمان | `/?post_type=product&p={id}` | [course-detail.php](spinach-system/course-detail.php)|
|F04|04-learning-environment-design-5.png · 995×1581|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=learning&course={id}&lesson={lesson}` | [course-learning.php](spinach-system/course-learning.php)|
|F05|05-library-management.png · 1536×1024|اصلی|مدیر | `/?spinach_panel=1&sn_tab=manage-handouts` | [resource-admin.php](spinach-system/resource-admin.php)|
|F06|06-ministry-textbooks-management.png · 1536×1024|اصلی|مدیر | `/?spinach_panel=1&sn_tab=manage-textbooks` | [resource-admin.php](spinach-system/resource-admin.php)|
|F07|07-education-and-store.png · 1536×1024|اصلی|مدیر | `/?spinach_panel=1&sn_tab=educational-content` | [resource-center.php](spinach-system/resource-center.php)|
|F08|08-add-resource.png · 1568×1003|اصلی|مدیر | `/?spinach_panel=1&sn_tab=add-resource` | [resource-center.php](spinach-system/resource-center.php)|
|F09|09-online-class-management.png · 1672×941|اصلی|مدیر | `/?spinach_panel=1&sn_tab=manage-classes` | [online-classes-view.php](spinach-system/online-classes-view.php)|
|F10|10-create-online-class.png · 1536×1024|اصلی|مدیر | `/?spinach_panel=1&sn_tab=class-new` | [online-classes-view.php](spinach-system/online-classes-view.php) + [class-editor.php](spinach-system/class-editor.php)|
|F11|11-student-online-classes.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=live` | [online-classes-view.php](spinach-system/online-classes-view.php)|
|F13|13-book-editor-step-1.png · 1536×1024|اصلی|مدیر، گام 1 | `/?spinach_panel=1&sn_tab=manage-books&edit={id}` | [product-editor.php](spinach-system/product-editor.php)|
|F14|14-book-editor-step-2.png · 1536×1024|رسانه از F14b|مدیر، گام 2 | `/?spinach_panel=1&sn_tab=manage-books&edit={id}` | [product-editor.php](spinach-system/product-editor.php)|
|F14b|14b-book-editor-samples-design-2.png · 1199×464|اصلی|مدیر، گام 2 | `/?spinach_panel=1&sn_tab=manage-books&edit={id}` | [product-editor.php](spinach-system/product-editor.php)|
|F15|15-book-editor-step-3.png · 1536×1024|اصلی|مدیر، گام 3 | `/?spinach_panel=1&sn_tab=manage-books&edit={id}` | [product-editor.php](spinach-system/product-editor.php)|
|N00|00-approved-homepage.png · 853×1280|اصلی|مهمان | `/` | [home-content.php](spinach-navy/home-content.php)|
|N01|01-03-student-dashboard.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=dashboard` | [student-dashboard.php](spinach-system/student-dashboard.php)|
|N02|02-05-exam-report.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=reports` | [exam-report-view.php](spinach-system/exam-report-view.php)|
|N03|03-06-exam-assignment.png · 1536×1024|N04|مدیر | `/?spinach_panel=1&sn_tab=assign` | [assignment-view.php](spinach-system/assignment-view.php)|
|N04|04-07-exam-assignment-approved.png · 1536×1024|اصلی|مدیر | `/?spinach_panel=1&sn_tab=assign` | [assignment-view.php](spinach-system/assignment-view.php)|
|N05|05-mock-exams.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=mock-archive` | [public-exam-archive.php](spinach-system/public-exam-archive.php)|
|N07|07-03-book-purchase.png · 1148×1371|F02|مهمان | `/?post_type=product&p={id}` | [product-detail.php](spinach-navy/product-detail.php)|
|N08|08-04-learning-checklist.png · 995×1581|F04|دانش‌آموز | `/?spinach_panel=1&sn_tab=learning&course={id}&lesson={lesson}` | [course-learning.php](spinach-system/course-learning.php)|
|N09|09-personal-exam-builder.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=builder` | [personal-quiz-view.php](spinach-system/personal-quiz-view.php)|
|N10|10-student-dashboard-alternative.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=dashboard&sn_dashboard_layout=student-alt` | [student-dashboard.php](spinach-system/student-dashboard.php)|
|N11|11-free-study-planner.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=study` | [planner-view.php](spinach-system/planner-view.php)|
|N12|12-personal-notebook.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=notebook` | [workspace-notebook.php](spinach-system/workspace-notebook.php)|
|N13|13-counselor-panel.png · 1536×1024|اصلی|مشاور | `/?spinach_panel=1&sn_tab=dashboard` | [advisor-dashboard.php](spinach-system/advisor-dashboard.php)|
|N14|14-15-parent-panel.png · 1536×1024|اصلی|والد | `/?spinach_panel=1&sn_tab=dashboard` | [panel.php](spinach-system/panel.php) + [parent-report.php](spinach-system/parent-report.php)|
|N15|15-02-store.png · 1536×1024|F01|مهمان | `/?sn_catalog=shop` | [shop-content.php](spinach-navy/shop-content.php)|
|N16|16-03-product.png · 1536×1024|F03|مهمان | `/?post_type=product&p={id}` | [course-detail.php](spinach-system/course-detail.php)|
|N17|17-04-cart-checkout.png · 1536×1024|اصلی|مهمان | `/?page_id={id}` | [index.php](spinach-navy/index.php)|
|N18|18-06-reader.png · 1536×1024|اصلی|مهمان | `/?sn_catalog=reader&sn_read={id}` | [library-content.php](spinach-navy/library-content.php) + [reader.php](spinach-navy/reader.php)|
|N19|19-07-exam-center.png · 1568×1003|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=exams&sn_center=1` | [exam-center-view.php](spinach-system/exam-center-view.php) + [exam-center-results.php](spinach-system/exam-center-results.php)|
|N20|20-08-exam-builder.png · 1672×941|اصلی|مدیر | `/?spinach_panel=1&sn_tab=admin-builder` | [personal-quiz-view.php](spinach-system/personal-quiz-view.php)|
|N21|21-09-live-classes.png · 1672×941|F11|دانش‌آموز | `/?spinach_panel=1&sn_tab=live` | [online-classes-view.php](spinach-system/online-classes-view.php)|
|N22|22-10-counseling.png · 1536×1024|اصلی|مهمان | `/?sn_catalog=counseling` | [public-advisors.php](spinach-system/public-advisors.php)|
|N23|23-12-student-dashboard.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=dashboard&sn_dashboard_layout=student-third` | [student-dashboard.php](spinach-system/student-dashboard.php)|
|N24|24-13-study-plan.png · 1536×1024|اصلی|دانش‌آموز | `/?spinach_panel=1&sn_tab=plan` | [planner-view.php](spinach-system/planner-view.php)|
|N25|25-11-1-free-intro-booking.png · 1536×1024|اصلی|دانش‌آموز | `/?sn_catalog=booking&advisor={id}&intro_session=1` | [booking-view.php](spinach-system/booking-view.php)|
|N26|26-11-3-advisor-requests.png · 1672×941|اصلی|مشاور | `/?spinach_panel=1&sn_tab=advisor-overview&sn_section=requests` | [advisor-dashboard.php](spinach-system/advisor-dashboard.php)|


## اندازهٔ بخش‌ها

چهار عدد هر ردیف مختصات چپ، بالا، عرض و ارتفاع به پیکسل‌اند. قاب طراحی به صورت دستی از PNG تعیین شد و مرزها تقریبی‌اند. اعداد مرورگر با `getBoundingClientRect` گرد شده‌اند. برای جدول زیر ۸۸ پیکسل عنوان برد فروشگاه از مختصات عمودی کم شده است. در F14b ارتفاع بالای فرم از مختصات عمودی خروجی کم شده است. مقادیر خام و ۱۲۵ مقایسه در [comparison.json](qa/comparison.json) قرار دارند.

|نما|بخش|مرجع|مرورگر|اندازه، وزن و ارتفاع خط عنصر|
|---|---|---|---|---|
|F01|`sn-header`|`[0, 0, 1448, 83]`|`[0, 0, 1448, 82]`|`15.7264px / 400 / 27.5212px`|
|F01|`sn-shop-banner`|`[16, 100, 1416, 140]`|`[16, 100, 1416, 140]`|`16px / 400 / 24.8px`|
|F01|`sn-store-filters`|`[1145, 260, 288, 676]`|`[1144, 260, 288, 808]`|`16px / 400 / 24.8px`|
|F01|`sn-listing-card`|`[859, 393, 267, 565]`|`[858, 393, 269, 565]`|`16px / 400 / 24.8px`|
|F01|`sn-store-tabs`|`[326, 260, 795, 51]`|`[16, 260, 1110, 50]`|`16px / 400 / 24.8px`|
|F02|`sn-header`|`[0, 0, 1148, 86]`|`[0, 0, 1148, 89]`|`15.1864px / 400 / 26.5762px`|
|F02|`sn-product-hero`|`[62, 129, 1018, 319]`|`[63, 128, 1023, 319]`|`14px / 400 / 21.7px`|
|F02|`sn-book-samples`|`[46, 458, 1056, 170]`|`[46, 459, 1056, 177]`|`14px / 400 / 21.7px`|
|F02|`sn-book-experience`|`[37, 644, 1075, 273]`|`[46, 648, 1056, 242]`|`14px / 400 / 21.7px`|
|F03|`sn-header`|`[0, 0, 1536, 76]`|`[0, 0, 1536, 77]`|`15.8848px / 400 / 27.7984px`|
|F03|`sn-course-reference`|`[380, 136, 1118, 376]`|`[380, 136, 1118, 376]`|`15.36px / 400 / 23.808px`|
|F03|`sn-course-facts`|`[38, 136, 325, 352]`|`[38, 136, 325, 352]`|`15.36px / 400 / 23.808px`|
|F03|`sn-detail-nav`|`[380, 528, 1118, 47]`|`[380, 528, 1118, 47]`|`15.36px / 400 / 23.808px`|
|F04|`sn-student-top`|`[0, 0, 995, 46]`|`[0, 0, 995, 52]`|`14.911px / 400 / 26.0942px`|
|F04|`sn-course-heading`|`[289, 62, 505, 122]`|`[290, 62, 497, 123]`|`13.4325px / 400 / 19.4771px`|
|F04|`sn-learning-progress`|`[16, 62, 268, 122]`|`[16, 62, 267, 123]`|`13.4325px / 400 / 19.4771px`|
|F04|`sn-learning-video`|`[16, 242, 492, 240]`|`[16, 241, 495, 260]`|`13.4325px / 400 / 19.4771px`|
|F04|`sn-course-section`|`[16, 551, 777, 395]`|`[16, 556, 771, 384]`|`13.4325px / 400 / 19.4771px`|
|F10|`sn-student-top`|`[0, 0, 1536, 68]`|`[0, 0, 1536, 68]`|`15.8848px / 400 / 27.7984px`|
|F10|`sn-oc-form`|`[505, 142, 766, 852]`|`[503, 128, 765, 907]`|`15.8848px / 400 / 27.7984px`|
|F10|`sn-class-preview`|`[18, 142, 466, 852]`|`[20, 128, 463, 907]`|`15.8848px / 400 / 27.7984px`|
|F14b|`sn-book-media-stage`|`[0, 0, 1002, 443]`|`[17, 0, 949, 443]`|`15.2782px / 400 / 22.9173px`|
|F14b|`sn-media-title`|`[0, 0, 1002, 50]`|`[17, 0, 949, 41]`|`18px / 900 / 27px`|
|F14b|`sn-media-workspace`|`[12, 94, 977, 297]`|`[17, 87, 949, 309]`|`15.2782px / 400 / 22.9173px`|
|N00|`sn-header`|`[0, 0, 853, 43]`|`[0, 0, 853, 44]`|`14.6554px / 400 / 25.6469px`|
|N00|`sn-hero`|`[0, 43, 801, 213]`|`[0, 44, 798, 218]`|`14.6554px / 400 / 25.6469px`|
|N00|`sn-shortcuts`|`[25, 266, 778, 80]`|`[24, 269, 774, 82]`|`14.6554px / 400 / 25.6469px`|
|N00|`sn-weekly`|`[25, 356, 778, 162]`|`[24, 361, 774, 160]`|`12px / 400 / 21px`|
|N12|`sn-student-top`|`[0, 0, 1536, 68]`|`[0, 0, 1536, 68]`|`15.8848px / 400 / 27.7984px`|
|N12|`sn-notebook-frame`|`[18, 158, 1202, 841]`|`[20, 189, 1304, 846]`|`15.8848px / 400 / 27.7984px`|
|N18|`sn-header`|`[0, 0, 1536, 84]`|`[0, 0, 1536, 75]`|`15.8848px / 400 / 27.7984px`|
|N18|`sn-reader-layout`|`[18, 112, 1505, 900]`|`[15, 87, 1505, 942]`|`15.8848px / 400 / 27.7984px`|
|N25|`sn-header`|`[0, 0, 1536, 69]`|`[0, 0, 1536, 75]`|`15.8848px / 400 / 27.7984px`|
|N25|`sn-booking-profile`|`[1075, 83, 426, 896]`|`[1123, 94, 385, 856]`|`15.8848px / 400 / 27.7984px`|
|N25|`sn-booking-main`|`[24, 86, 1023, 880]`|`[28, 94, 1076, 856]`|`15.8848px / 400 / 27.7984px`|
