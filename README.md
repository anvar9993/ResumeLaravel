# Toshkent uchun rezyume yuborish dasturi

PHP va Laravel 12 asosidagi bir kishilik mahalliy ilova. Toshkentdagi HH vakansiyalarini kalit so‘z bilan qidiradi, siz bergan kompaniya saytlaridan ochiq email manzillarini topadi. Brauzerda qatorlarni belgilab, xat matnini ko‘rib chiqasiz. Har bir tanlangan manzilga alohida ariza ketadi. Bazada manzil, manba sahifasi, yakuniy xat, rezyume identifikatori, holat va qabul qilingan vaqt saqlanadi.

## 1. Windows kompyuterida ishga tushirish

PHP 8.2 yoki undan yuqori, Composer 2, PHP uchun curl, dom, mbstring, openssl, fileinfo, pdo_sqlite va Laravel talab qiladigan standart kengaytmalar kerak. Loyiha papkasini PowerShell’da oching. Composer qaysi PHP kengaytmasi yetishmayotganini ko‘rsatadi.

~~~powershell
# Mahalliy sozlamalarni tayyorlaymiz.
Copy-Item .env.example .env
# SQLite uchun bo‘sh fayl yaratamiz (mavjud bazaga tegmaymiz).
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
# Laravel va kutubxonalarni o‘rnatamiz.
composer install
# Yangi o‘rnatilgan ilova uchun kalit yaratamiz.
php artisan key:generate
# Arizalar jadvalini yaratamiz.
php artisan migrate
# Tarmoq orqali ochilmaydigan mahalliy serverni ishga tushiramiz.
php artisan serve --host=127.0.0.1
~~~

Brauzerda http://127.0.0.1:8000 ni oching. Ilova shaxsiy kompyuter uchun mo‘ljallangan. Umumiy serverga joylash uchun login va har bir foydalanuvchi bo‘yicha ma’lumotlarni ajratish kerak. Birinchi muvaffaqiyatli Composer o‘rnatishidan keyin hosil bo‘lgan composer.lock faylini repo’da saqlang.

## 2. Email orqali ishlash

1. .env ichida MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS va MAIL_FROM_NAME qiymatlarini pochta provayderingiz ko‘rsatmasi bo‘yicha kiriting. Standart log rejimida dastur yuborish tugmasidan email jo‘natishni bloklaydi. Parol va rezyume faqat kompyuteringizda qolishi uchun .env va storage Git ro‘yxatidan chiqarilgan.
2. Bosh sahifada 5 MB gacha PDF tanlab saqlang. Fayl storage/app/private ichida qoladi. Tanlov sessiya davomida saqlanadi.
3. Bitta import uchun 5 tagacha kompaniyaning yakuniy HTTPS manzilini kiriting. Dastur bosh sahifa va o‘sha domendagi 4 tagacha kontakt yoki karyera sahifasini ko‘radi. Muayyan vakansiyaning havolasini bevosita berish ham mumkin. JavaScript orqali keyin chiqadigan kontaktlar o‘qilmaydi. Yo‘naltirish bo‘lsa brauzerda ochilgan yakuniy URLni kiriting.
4. Topilgan email ustiga bosib manbasini tekshiring. Ro‘yxatda HR bilan birga saytning umumiy kontaktlari ham chiqishi mumkin. Kerakli qatorlarni belgilang. Xatdagi {kompaniya} sayt domeniga, {lavozim} mavzu maydoniga almashtiriladi. Birinchi sinovda o‘zingiz nazorat qiladigan pochta manzilidan foydalaning.
5. «Tanlanganlarga yuborish» tugmasini bosing. SMTP server qabul qilsa holat saqlanadi. Qabul qilindi holati xatni ish beruvchi o‘qiganini anglatmaydi.

## 3. HH orqali ishlash

1. [HH dasturchilar kabineti](https://dev.hh.uz/) orqali ilovani ro‘yxatdan o‘tkazing. Tasdiqlangan ilovada nomzod akkauntingiz uchun OAuth access token oling. Bu versiya tayyor tokenni ishlatadi. Interaktiv OAuth login yoki avtomatik token yangilash kiritilmagan.
2. .env ichida HH_TOKEN, HH_CONTACT_EMAIL (ilova yaratuvchisining haqiqiy aloqa emaili) va HH_RESUME_ID ni to‘ldiring. Rezyume ID sini nomzod tokeni bilan GET /resumes/mine javobidagi kerakli rezyumening id maydonidan olasiz. Token muddati tugaganda yangilang. [HH API hujjati](https://api.hh.ru/openapi/en/redoc)
3. Masalan, Qlik Sense, BI аналитик yoki Data Analyst iboralaridan birini kiriting. Dastur Toshkent (area=2759) uchun eng yangi 50 natijani oladi. Boshqa ibora bilan ham qidirishingiz mumkin.
4. Qatorlarni belgilang va xat matnini tekshiring. {lavozim} HH’dagi e’lon nomiga almashtiriladi. Yuborilganda HH profilidagi rezyume ishlatiladi. Qo‘shimcha anketa yoki amal talab etilsa HH havolasini oching.

## 4. Kodni qaysi tartibda o‘qish kerak?

| Tartib | Fayl | Vazifasi |
|---|---|---|
| 1 | public/index.php, bootstrap/app.php | So‘rovni qabul qiladi va Laravel’ni yuklaydi. |
| 2 | routes/web.php | GET / sahifani ochadi. POST /vacancies, /contacts, /resume va /send tegishli controller metodiga o‘tadi. |
| 3 | app/Http/Controllers/ApplicationController.php | index ro‘yxatni beradi. vacancies va contacts import qiladi. upload PDF saqlaydi. send tanlov va sozlamalarni tekshiradi, kanalga yuboradi, natijani bazaga yozadi. |
| 4 | app/Services/HeadHunter.php | HH API uchun sarlavhalar va tokenni tayyorlaydi. GET /vacancies orqali izlaydi, POST /negotiations orqali ariza beradi. |
| 5 | app/Services/CompanyContacts.php | Ochiq HTTPS sahifalarini o‘qiydi, kontakt havolalarini izlaydi, email va uning manbasini qaytaradi. |
| 6 | app/Mail/ResumeMail.php | Bitta email mavzusi, oddiy matn va PDF ilovasini yig‘adi. Qabul qiluvchini controller belgilaydi. |
| 7 | resources/views/home.blade.php, resources/views/letter.blade.php | Birinchisi brauzerdagi formalar va tarix, ikkinchisi email matni. |
| 8 | database/migrations/2026_01_01_000000_create_targets.php | SQLite jadvali va kanal + manzil bo‘yicha noyob indeksni yaratadi. |
| 9 | config/resume.php, .env.example | HH sozlamalarini o‘qish kodi va shaxsiy konfiguratsiya namunasi. |
| 10 | tests/smoke.php | Sun’iy SMTP va HH javobi bilan ro‘yxat, ikkala yuborish kanali va takroriy bosishni tekshiradi. |

## 5. Holatlar va tekshirish

- draft — tanlash mumkin. Bir xil email yoki HH vakansiyasi qayta import qilinganda yangi qator ochilmaydi.
- sending — dastur qatorni yuborish uchun band qildi. Bir paytda yana bosilsa, ikkinchi yuborish bajarilmaydi.
- sent — SMTP yoki HH muvaffaqiyatli javob qaytardi.
- review — javob tasdiqlanmadi. Pochta provayderi yoki HH kabineti orqali tekshiring. Jarayon to‘satdan uzilib, sending holati qolsa ham avval tashqi natijani tekshiring. Bunday qatorlarni dastur avtomatik takrorlamaydi.

~~~powershell
# Sozlamalarni o‘zgartirgandan keyin keshni tozalaymiz.
php artisan config:clear
# Controller metodlariga olib boradigan marshrutlarni ko‘ramiz.
php artisan route:list
# Xotiradagi SQLite bilan tekshiramiz. Real xat va ariza yuborilmaydi.
php tests/smoke.php
~~~

## 6. Qaysi baza va jadvallar kerak?

Bir kishilik Windows versiyasi SQLite ishlatadi. Alohida server, foydalanuvchi va parol ochish shart emas. database/database.sqlite fayli yopib-ochganda ham ma’lumotlarni saqlaydi. Baza fayli shaxsiy va Git orqali tarqatilmaydi. Dastur yopiq paytda shu fayl va storage/app/private papkasidan zaxira nusxa oling.

php artisan migrate ikkita jadvalni tayyorlaydi. migrations Laravel bajargan migratsiyalarni qayd qiladi. targets siz ishlatadigan arizalar ro‘yxati bo‘lib, har qator bitta email yoki HH vakansiyasiga tegishli.

| targets maydoni | Vazifasi |
|---|---|
| id | Arizaning ichki raqami |
| channel, destination | email + pochta manzili yoki hh + vakansiya ID si. Juftlik takrorlanmaydi. |
| company, role | Kompaniya va ma’lum bo‘lsa lavozim |
| source | Email topilgan sahifa yoki vakansiya havolasi |
| status, note | Joriy holat va tekshirish kerak bo‘lgandagi izoh |
| sent_at | Provayder qabul qilgan vaqt. Yuborilmaganda bo‘sh. |
| letter, resume_ref | Ariza matni va jo‘natish uchun ishlatilgan PDF nomi yoki HH rezyume ID si |

Masalan, SQLite dasturida quyidagi so‘rov bilan email orqali yuborilgan arizalarni vaqt bo‘yicha ko‘rish mumkin.

~~~sql
-- Qabul qilingan emaillarni yangisidan boshlab chiqaramiz.
SELECT company, destination, sent_at, resume_ref
FROM targets
WHERE channel = 'email' AND status = 'sent'
ORDER BY sent_at DESC;
~~~

Bitta HR manzili bir nechta vakansiyaga tegishli bo‘lsa ham joriy versiya shu emailga faqat bir marta yozadi. Kelajakda bitta kontaktga alohida vakansiyalar bo‘yicha yozish yoki suhbat va javoblar tarixini yuritish kerak bo‘lsa, contacts, applications va application_events jadvallariga ajratish mumkin.


## 7. SMTP ulanishini tekshirish

Yuborishda review holati chiqsa, loyiha papkasida quyidagi buyruqlarni bajaring.

~~~powershell
php artisan config:clear
php check-mail.php
~~~

check-mail.php yuboruvchi manzili va xat shablonini tekshiradi, SMTP serveriga ulanib autentifikatsiya qiladi. Haqiqiy email yubormaydi. Natijada OK yoki xato matni chiqadi. Skript shu muhitda PHP yo‘qligi sabab bajarib tekshirilmagan. OK chiqishi qabul qiluvchi manzil va PDF bilan haqiqiy yuborish muvaffaqiyatini kafolatlamaydi.
