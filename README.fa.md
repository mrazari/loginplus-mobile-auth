<div dir="rtl">

<div align="center">

<img src="assets/images/icon.png" width="100" alt="لوگوی لاگین پلاس">

# لاگین پلاس | LoginPlus Mobile Auth

ورود و عضویت هوشمند وردپرس و ووکامرس با شماره موبایل

[![WordPress.org version](https://img.shields.io/wordpress/plugin/v/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![WordPress rating](https://img.shields.io/wordpress/plugin/rating/loginplus-mobile-auth)](https://wordpress.org/support/plugin/loginplus-mobile-auth/reviews/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

[دانلود از وردپرس](https://wordpress.org/plugins/loginplus-mobile-auth/) · [سایت رسمی افزونه](https://fa.mrazari.com/loginplus/) · [English](README.md)

</div>

## معرفی

لاگین پلاس افزونه‌ای برای جایگزینی فرم ورود و عضویت مهمان در صفحه حساب کاربری انتخاب‌شده با رابط کاربری قابل شخصی‌سازی مبتنی بر React است. این افزونه با توجه به نیاز سایت‌های فارسی و راست‌چین طراحی شده است.

این مستندات مربوط به نسخه **۰.۱.۰** است. نشان‌های وردپرس اطلاعات زنده مخزن وردپرس را نشان می‌دهند و ممکن است نسخه جدیدتری را نمایش دهند.

## امکانات

- ورود و عضویت با شماره موبایل و رمز یک‌بارمصرف پیامکی (OTP)
- ورود با شماره موبایل و رمز عبور
- سه تم مجزا با امکان تنظیم لوگو، رنگ، فونت و متن
- تنظیم فیلدهای ثبت‌نام و تعریف فیلدهای اختصاصی
- سازگاری با حساب کاربری ووکامرس و امکان فعال‌سازی یکپارچگی صفحه پرداخت
- الزام ورود برای محتوای انتخاب‌شده و تنظیم تغییر مسیر
- پیامک خوش‌آمدگویی و ارسال تکمیلی رمز یک‌بارمصرف از طریق بله سفیر (اختیاری)
- تنظیم زمان انقضا، محدودیت ارسال رمز و محدودیت تلاش‌های احراز هویت
- امکان تغییر مسیر ورود پیش‌فرض وردپرس و نمایش هشدار کشور براساس اطلاعات موجود کلودفلر یا موقعیت‌یابی محلی ووکامرس (اختیاری)
- پشتیبانی از زبان فارسی و راست‌چین

## پیش‌نمایش تم‌ها

<table>
  <tr>
    <td align="center"><img src="assets/images/theme-previews/theme1.jpg" width="260" alt="تم اول"><br>تم اول</td>
    <td align="center"><img src="assets/images/theme-previews/theme2.jpg" width="260" alt="تم دوم"><br>تم دوم</td>
    <td align="center"><img src="assets/images/theme-previews/theme3.jpg" width="260" alt="تم سوم"><br>تم سوم</td>
  </tr>
</table>

تصاویر از فایل‌های خود نسخه ۰.۱.۰ هستند.

## درگاه‌های پیامکی

| سرویس | سایت |
| --- | --- |
| ملی پیامک | [melipayamak.com](https://www.melipayamak.com/) |
| فراز اس‌ام‌اس (ایران پیامک) | [iranpayamak.com](https://iranpayamak.com/) |
| IPPanel | [ippanel.co](https://ippanel.co/) |
| SMS.ir | [sms.ir](https://sms.ir/) |

ارسال پیامک نیازمند حساب کاربری و تنظیمات یکی از سرویس‌های پشتیبانی‌شده است و ممکن است هزینه جداگانه داشته باشد. ارسال از طریق [بله سفیر](https://safir.bale.ai/gateway) اختیاری و مکمل پیامک است.

## نصب و راه‌اندازی

**پیش‌نیازها:** وردپرس نسخه ۶.۴ به بالا و PHP نسخه ۸.۰ به بالا. طبق مشخصات اولیه افزونه، سازگاری تا وردپرس ۷.۲ اعلام شده است. نصب ووکامرس اختیاری است.

1. افزونه را از مخزن وردپرس نصب کنید یا ZIP قابل نصب آن را از بخش افزودن افزونه بارگذاری کنید.
2. پس از فعال‌سازی، وارد منوی لاگین پلاس در پیشخوان شوید.
3. درگاه پیامکی را انتخاب، اطلاعات دسترسی و الگوی پیام را تنظیم و ارسال پیامک را آزمایش کنید.
4. روش احراز هویت، فیلدهای عضویت و ظاهر فرم را تنظیم کنید.
5. صفحه حساب کاربری را در تنظیمات عمومی انتخاب کنید. در نصب تازه هیچ صفحه‌ای خودکار انتخاب نمی‌شود. در حالت مبتنی بر OTP، تا زمان تکمیل تنظیمات ضروری درگاه، فرم قبلی همچنان در دسترس است.
6. پیش از استفاده عمومی، ورود، عضویت و امکانات اختیاری را روی سایت آزمایشی بررسی کنید.

## توسعه

برای ساخت فایل‌های React به Node.js نسخه 22.22.2 یا بالاتر و npm نسخه 10 یا بالاتر نیاز دارید.

<div dir="ltr">

```bash
npm ci
npm run build
```

</div>

برای اجرای حالت توسعه از `npm run start` و برای بررسی کد از `npm run lint:js` و `npm run lint:css` استفاده کنید.

سورس React در مسیرهای `assets/src/admin/` و `assets/src/frontend/` قرار دارد و خروجی در `build/` ساخته می‌شود. فایل‌های PHP در `src/` و قالب‌ها در `templates/` هستند. فایل‌های کامپایل‌شده همراه افزونه عرضه می‌شوند؛ نصب npm روی سرور وردپرس لازم نیست.

## حریم خصوصی و سرویس‌های خارجی

درگاه تنظیم‌شده اطلاعات ضروری ارسال رمز و پیام خوش‌آمدگویی را دریافت می‌کند. در صورت فعال بودن بله، اطلاعات تأیید برای آن سرویس نیز ارسال می‌شود. جزئیات سرویس‌ها در [readme.txt](readme.txt)، [حریم خصوصی](https://fa.mrazari.com/loginplus/privacy/) و [شرایط استفاده](https://fa.mrazari.com/loginplus/terms/) قابل مطالعه است. تشخیص کشور از API خارجی جستجوی IP استفاده نمی‌کند.

## پشتیبانی و مشارکت

- [انجمن پشتیبانی وردپرس](https://wordpress.org/support/plugin/loginplus-mobile-auth/)
- [گزارش مشکلات در گیت‌هاب](https://github.com/mrazari/loginplus-mobile-auth/issues)
- [راهنمای مشارکت](CONTRIBUTING.md)
- [گزارش امنیتی](SECURITY.md)
- [تاریخچه تغییرات](CHANGELOG.md)

## مجوز

کد افزونه تحت مجوز **GPL-2.0-or-later** منتشر می‌شود. متن مجوز در [LICENSE](LICENSE) و مجوز فونت‌های همراه در [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md) آمده است. اعتبار پروژه WPS Hide Login نیز در فایل اصلی [readme.txt](readme.txt) محفوظ است.

توسعه‌دهنده: [محمدرضا آذری (mrazari)](https://profiles.wordpress.org/mrazari/)

</div>
