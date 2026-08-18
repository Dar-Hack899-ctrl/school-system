# دليل الاستضافة المجانية — Vercel (Frontend) + Render (Backend)

هذا الدليل يشرح نشر النظام بالكامل **مجاناً بلا بطاقة ائتمان وبلا انتهاء صلاحية**، بقيد وحيد: الباك إند "ينام" بعد 15 دقيقة خمول ويحتاج ~30-50 ثانية ليستيقظ عند أول طلب بعدها (طبيعي تماماً في الخطط المجانية، ومقبول لمشروع مدرسي/تجريبي).

## الخطوة 0: المتطلبات
- حساب [GitHub](https://github.com) (مجاني) — كلا المنصتين تنشران من مستودع Git مباشرة.
- Git مثبَّت على جهازك: تحقق بـ `git --version` في CMD. إن لم يكن مثبَّتاً حمّله من [git-scm.com](https://git-scm.com).

## الخطوة 1: رفع المشروع على GitHub

```cmd
cd C:\Users\Public\school-system-COMPLETE (2)\school-system
git init
git add .
git commit -m "النسخة الأولى"
```

أنشئ مستودعاً جديداً (Repository) فارغاً على GitHub باسم مثلاً `school-system`، ثم:
```cmd
git remote add origin https://github.com/USERNAME/school-system.git
git branch -M main
git push -u origin main
```
(استبدل `USERNAME` باسم حسابك)

## الخطوة 2: نشر الباك إند على Render

1. اذهب إلى [render.com](https://render.com) → سجّل دخول بحساب GitHub.
2. **New** → **Web Service** → اختر مستودع `school-system`.
3. Render سيكتشف ملف `backend/render.yaml` تلقائياً ويقترح الإعدادات — وافق عليها. إن لم يكتشفه تلقائياً، اضبط يدوياً:
   - **Root Directory**: `backend`
   - **Runtime**: PHP
   - **Build Command**: `composer install --no-dev --optimize-autoloader && php artisan config:cache`
   - **Start Command**: `php artisan migrate --force && php artisan db:seed --force && php artisan serve --host 0.0.0.0 --port $PORT`
4. في تبويب **Environment**، أضف المتغيرات التالية يدوياً (Render لا يستطيع توليدها تلقائياً):
   - `APP_KEY` — ولّده محلياً أولاً بتنفيذ `php artisan key:generate --show` داخل مجلد `backend` والصق الناتج (يبدأ بـ `base64:`)
   - `FRONTEND_URL` — اتركه فارغاً الآن، سنُعبّئه بعد نشر الفرونت إند بخطوتين
5. اضغط **Create Web Service**. انتظر اكتمال البناء (~3-5 دقائق أول مرة).
6. بعد الاكتمال، انسخ رابط الخدمة الظاهر أعلى الصفحة، شكله: `https://school-management-api-xxxx.onrender.com`

## الخطوة 3: تحديث رابط الـ API في الفرونت إند قبل النشر

افتح `frontend/src/environments/environment.prod.ts` وضع رابط Render من الخطوة السابقة:
```typescript
export const environment = {
  production: true,
  apiUrl: 'https://school-management-api-xxxx.onrender.com/api',
};
```
احفظ، ثم ارفع التعديل:
```cmd
git add .
git commit -m "ضبط رابط الباك إند"
git push
```

## الخطوة 4: نشر الفرونت إند على Vercel

1. اذهب إلى [vercel.com](https://vercel.com) → سجّل دخول بحساب GitHub.
2. **Add New** → **Project** → اختر نفس مستودع `school-system`.
3. اضبط:
   - **Root Directory**: `frontend`
   - **Framework Preset**: Angular (يُكتشف تلقائياً غالباً)
   - **Build Command**: `npm run build`
   - **Output Directory**: `dist/school-management-frontend/browser`
4. اضغط **Deploy**. بعد الاكتمال ستحصل على رابط شكله: `https://school-system-xxxx.vercel.app`

## الخطوة 5: الربط النهائي (مهم جداً)

ارجع لإعدادات **Render** (الباك إند) → تبويب **Environment** → عدّل `FRONTEND_URL` لرابط Vercel الذي حصلت عليه:
```
FRONTEND_URL=https://school-system-xxxx.vercel.app
```
احفظ — سيُعيد Render تشغيل الخدمة تلقائياً بالإعداد الجديد. هذا ضروري حتى يسمح الباك إند لطلبات الفرونت إند (CORS).

## جاهز! 🎉
افتح رابط Vercel وسجّل الدخول بـ `admin@school.test` / `password` — تذكّر أن أول طلب بعد فترة خمول قد يستغرق حتى 50 ثانية (الخادم يستيقظ).

## ملاحظات مهمة
- **قاعدة البيانات SQLite على Render غير دائمة بين عمليات النشر** (تُعاد من الصفر عند كل `git push` جديد يُعيد بناء الخدمة) — أي تعديل يُدخله المستخدمون (طلاب جدد، درجات...) يبقى طالما لم تُعد النشر، لكنه ليس أرشيفاً دائماً. هذا مقبول تماماً لعرض تجريبي (Demo)، لكن **ليس مناسباً لاستخدام مدرسة حقيقية فعلياً** — لذلك الاستضافة المجانية هنا للعرض والتجربة فقط.
- إن احتجت قاعدة بيانات MySQL حقيقية دائمة مجاناً، ابحث عن خدمات مثل **Aiven** أو **FreeSQLDatabase** (خطط مجانية محدودة المساحة) واضبط `DB_CONNECTION=mysql` بدل `sqlite` في متغيرات البيئة على Render بدلاً من استخدام SQLite.
- لتفادي "النوم"، بعض الناس يستخدمون خدمة مجانية مثل **UptimeRobot** لإرسال طلب كل بضع دقائق تلقائياً فتبقى الخدمة مستيقظة (استخدام غير رسمي وقد يخالف شروط الخطة المجانية لبعض المنصات، استخدمه بحذر).
