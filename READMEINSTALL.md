<<<<<<< HEAD
# LUMIÈRE SKINCARE

Premium 3D skincare e-commerce + Admin Dashboard — **Laravel 13 · PHP 8.3+ · MySQL · Blade · Tailwind CSS · Alpine.js · Three.js · GSAP**.

ឯកសារនេះពន្យល់ជាភាសាខ្មែរ។ Code, command, file name និងពាក្យបច្ចេកទេសរក្សាជាភាសាអង់គ្លេស។

> **DEMO DATA** — ទិន្នន័យទាំងអស់ដែល `DemoDataSeeder` បង្កើត (ផលិតផល, អតិថិជន, order, review, អាសយដ្ឋាន, ធនាគារ) គឺជាទិន្នន័យសាកល្បង។ គណនីទាំងអស់ប្រើ domain `@lumiere.test`។ សម្រាប់ production សូមប្រើ `ProductionSeeder` (មិនមាន demo data)។

---

## 1. តម្រូវការប្រព័ន្ធ (Requirements)

| Software | Version | កំណត់សម្គាល់ |
|---|---|---|
| PHP | **8.3 ឬខ្ពស់ជាង** | Laravel 13 មិនដំណើរការលើ PHP 8.2 ទេ។ ពិនិត្យដោយ `php -v` |
| MySQL / MariaDB | MySQL 8+ ឬ MariaDB 10.4+ | MySQL របស់ XAMPP គឺ MariaDB — ប្រើបានធម្មតា |
| Composer | 2.x | |
| Node.js | 20+ (**មិនចាំបាច់**) | ត្រូវការតែពេលចង់កែ CSS/JS។ Asset ដែល build រួចមាននៅ `public/compiled/` ស្រាប់ |

PHP extensions ដែលត្រូវបើកក្នុង `php.ini` (XAMPP: `C:\xampp\php\php.ini`, ដក `;` ពីមុខបន្ទាត់):

```ini
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=openssl
extension=gd
extension=intl
extension=zip
```

បានសាកល្បងលើ: PHP 8.4.27, Laravel 13.42.0, MariaDB 11.8, Composer 2.11។

---

## 2. ការដំឡើង (Installation with XAMPP)

```bash
# 1) ចម្លង project ទៅ C:\xampp\htdocs\lumiere (ឬ folder ណាក៏បាន) រួចចូលទៅក្នុងនោះ
cd C:\xampp\htdocs\lumiere

# 2) ដំឡើង PHP packages
composer install

# 3) បង្កើត .env និង application key
copy .env.example .env          # macOS/Linux: cp .env.example .env
php artisan key:generate

# 4) បើក Apache + MySQL ក្នុង XAMPP Control Panel រួចបង្កើត database
#    phpMyAdmin > New > ឈ្មោះ "lumiere" > Collation "utf8mb4_unicode_ci"
#    ឬតាម command line:
mysql -u root -e "CREATE DATABASE lumiere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 5) បង្កើត table ទាំងអស់ + demo data
php artisan migrate --seed

# 6) ភ្ជាប់ folder រូបភាព (storage/app/public -> public/storage)
php artisan storage:link

# 7) ដំណើរការ
php artisan serve
```

បើក browser:

- Storefront: <http://127.0.0.1:8000>
- Admin: <http://127.0.0.1:8000/admin>

`.env.example` បានកំណត់តម្លៃ XAMPP default រួចហើយ (`DB_USERNAME=root`, `DB_PASSWORD=` ទទេ)។ បើ MySQL របស់អ្នកមាន password សូមកែ `DB_PASSWORD` ក្នុង `.env`។

### គណនីសាកល្បង (DEMO logins) — password: `password`

| Role | Email | សិទ្ធិ |
|---|---|---|
| Super Admin | `superadmin@lumiere.test` | គ្រប់ module រួមទាំង Users & Roles |
| Admin | `admin@lumiere.test` | គ្រប់ module លើកលែង Users & Roles |
| Staff | `staff@lumiere.test` | Dashboard, Orders, Inventory, Reviews ប៉ុណ្ណោះ |
| Customer | `customer@lumiere.test` | Storefront + Account (ចូល `/admin` មិនបាន — 403) |

Coupon សាកល្បង: `WELCOME10`, `GLOW15`, `SAVE5`, `VIP25`, `EXPIRED20` (ផុតកំណត់)។

### ដំឡើងដោយគ្មាន demo data (production)

```bash
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force      # roles, permissions, settings, policy pages
php artisan lumiere:admin --name="Your Name" --email=you@example.com   # បង្កើត Super Admin ដំបូង
```

---

## 3. Command សំខាន់ៗ

```bash
php artisan migrate                 # បង្កើត/update tables
php artisan migrate:fresh --seed    # លុបទាំងអស់ រួចបង្កើតឡើងវិញជាមួយ demo data
php artisan test                    # ដំណើរការ automated tests (175 tests)
php artisan route:list              # បង្ហាញ route ទាំង 143
php artisan optimize                # cache config/routes/views (production)
php artisan optimize:clear          # លុប cache (ពេលកំពុង develop)
php artisan lumiere:admin           # បង្កើត Super Admin ថ្មី

# កែ CSS / JS (ត្រូវការ Node.js)
npm install
npm run dev                         # Vite dev server + hot reload
npm run build                       # build ទៅ public/compiled/
```

Tests ប្រើ SQLite in-memory (`phpunit.xml`) ដូច្នេះមិនប៉ះពាល់ database `lumiere` ទេ។ ចង់ run លើ MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=lumiere_test php artisan test
```

---

## 4. Architecture

```
app/
├── Console/Commands/     CreateAdmin (lumiere:admin)
├── Contracts/            PaymentGateway (interface សម្រាប់ online gateway នាពេលអនាគត)
├── Enums/                OrderStatus, PaymentStatus, PaymentMethod, CouponType, ReviewStatus, ...
├── Events/ Listeners/    OrderPlaced, OrderStatusChanged, LowStockDetected, PaymentProofSubmitted, ...
├── Exceptions/           InsufficientStockException, CouponException, CheckoutException, ...
├── Http/
│   ├── Controllers/      Storefront/, Auth/, Account/, Admin/   (thin controllers)
│   ├── Middleware/       EnsureStaff (alias "admin"), EnsureAccountIsActive, SecurityHeaders, ...
│   └── Requests/         Form Requests — validation ទាំងអស់នៅទីនេះ
├── Jobs/ Notifications/  RecalculateProductRating, PruneGuestCarts, OrderPlacedNotification, AdminAlert
├── Models/               30 Eloquent models
├── Policies/             Order, Address, Review, User
├── Repositories/         ProductRepository (shop filter / sort / search queries)
├── Services/             business logic ទាំងអស់ (Cart, Checkout, Coupon, Inventory, Order, Payment, Report, ...)
├── Support/              Money (integer cents), CartSummary, Csv, helpers.php
└── ViewModels/           HomePageViewModel
resources/
├── css/  app.css (storefront design system) · admin.css (admin theme)
├── js/   app.js · admin.js · modules/animations.js (GSAP) · three/ (Three.js)
└── views/ layouts/{storefront,auth,account,admin} · storefront/ · auth/ · account/ · admin/ · components/
routes/   web.php (storefront + auth + account) · admin.php (prefix /admin)
```

### ការសម្រេចចិត្តបច្ចេកទេសសំខាន់ៗ (Key decisions)

- **តម្លៃមិនដែលយកពី browser។** `CheckoutService::placeOrder()` អានតម្លៃពី database, គណនា subtotal / discount / delivery fee / total នៅ server ហើយរក្សា **price snapshot** ក្នុង `order_items`។ Cart មិនរក្សាតម្លៃទេ។
- **Order ត្រូវបានបង្កើតក្នុង `DB::transaction`។** បើ stock មិនគ្រប់ ឬ coupon មិនត្រឹមត្រូវ អ្វីៗទាំងអស់ rollback។
- **Stock មិនអាចអវិជ្ជមាន។** `InventoryService` គឺជាកន្លែងតែមួយគត់ដែលកែ stock; វាប្រើ atomic `UPDATE ... WHERE stock >= ?` ហើយកត់ត្រាគ្រប់ចលនាក្នុង `inventory_movements`។ Column `stock` មិនមែន mass assignable ទេ។
- **Coupon មិនអាចប្រើស្ទួន។** ពិនិត្យនៅ cart ហើយពិនិត្យម្តងទៀតក្នុង transaction ជាមួយ `lockForUpdate()`; `coupon_usages.order_id` គឺ unique។ ពេល cancel order, coupon ត្រូវបានប្រគល់វិញ។
- **Payment មិនដែល "paid" ដោយស្វ័យប្រវត្តិ។** COD និង bank transfer ចាប់ផ្តើមជា `unpaid`។ Bank transfer: អតិថិជន upload slip (រក្សាលើ **private disk**) → `awaiting_verification` → Admin ចុច verify ទើបក្លាយជា `paid`។ Online gateway នាពេលអនាគត implement `App\Contracts\PaymentGateway`; `PaymentService::confirmGatewayPayment()` នឹង mark paid លុះត្រាតែ `verify()` ត្រឡប់ `true`។
- **Order state machine** នៅក្នុង `OrderStatus::allowedTransitions()`: `pending → confirmed → processing → shipped → delivered`, cancel បានរហូតដល់ `processing`, `delivered → return_requested → returned → refunded`។
- **Role & Permission:** 12 permission slugs (`config/permissions.php`) ក្លាយជា Gate; route admin នីមួយៗមាន middleware `admin` + `can:<permission>`។
- **Business data នៅក្នុង table `settings`** (ឈ្មោះហាង, រូបិយប័ណ្ណ, ថ្លៃដឹក, payment methods) — កែពី Admin > Settings មិនមែន hardcode ទេ។
- **3D models គឺ procedural** (បង្កើតដោយ Three.js geometry ក្នុង `resources/js/three/models.js`) — គ្មាន file model ពីភាគីទីបី។ Three.js ត្រូវបាន lazy-load, មាន fallback image, គោរព `prefers-reduced-motion`។
- **រូបភាពផលិតផល demo** ត្រូវបានបង្កើតដោយ AI សម្រាប់ project នេះ (original assets) ហើយរក្សានៅ `database/seeders/assets/demo/`។ រូប `p11-mineral-spf` និង `p12-rose-toner` ត្រូវបានកែច្នៃពីរូប `p10` និង `p02`។

### Security

CSRF លើគ្រប់ form · Form Request validation · Eloquent/bound parameters (គ្មាន raw input ក្នុង SQL) · Blade escaping `{{ }}` · password hashing (bcrypt) · rate limiting (login, forms, cart, coupon, checkout) · upload validation (MIME + size, slip រក្សាលើ private disk) · security headers (`SecurityHeaders` middleware) · order ownership តាម `OrderPolicy` · session regenerate ពេល login · គណនី inactive ត្រូវ logout ភ្លាម · CSV export ការពារ formula injection។

---

## 5. Tests

`php artisan test` → **175 tests, 873 assertions** (ដំណើរការជោគជ័យទាំងលើ SQLite និង MariaDB)។

| File (`tests/Feature/`) | អ្វីដែលត្រូវបានសាកល្បង |
|---|---|
| `AuthenticationTest` | register, login, logout, rate limit, forgot/reset password, email verification, admin login |
| `CustomerPermissionTest` | customer ចូល `/admin` មិនបាន, address ownership, profile, wishlist |
| `AdminPermissionTest` | 25 admin pages × 3 roles, Staff restrictions, Super Admin protection |
| `ProductCrudTest` | create/update/delete, images, variants, ingredients, skin types, upload validation |
| `CategoryCrudTest` | CRUD, image, status, unique slug |
| `CartTest` | add/update/remove, stock limit, guest cart merge, persistence, server-side totals |
| `CouponTest` | percent/fixed, expiry, minimum order, usage limits, duplicate use, release on cancel |
| `CheckoutTest` | COD order, validation, tampered prices, delivery fee, rollback on stock failure |
| `OrderTest` | price snapshot, variants, status flow, cancel/return/refund, admin filters |
| `InventoryTest` | sale movement, no negative stock, last unit, adjustments, low-stock alerts |
| `PaymentTest` | never auto-paid, slip upload, admin verify/reject, gateway callback verification |
| `CustomerOrderAccessTest` | order history, ownership (403), cancel, return window |
| `ReviewTest` | submit, moderation (approve/hide/delete), rating recalculation, XSS escaping |
| `AdminBackOfficeTest` | dashboard, settings, banners, FAQ, pages, reports + CSV export, notifications, activity log |
| `StorefrontTest` | public pages, shop search/filter/sort, quick view, newsletter, contact form |

---

## 6. បញ្ហាដែលជួបញឹកញាប់ (Common errors)

| Error | មូលហេតុ | ដំណោះស្រាយ |
|---|---|---|
| `Your Composer dependencies require a PHP version ">= 8.3.0"` | PHP របស់ XAMPP ចាស់ | ដំឡើង XAMPP/PHP ថ្មី (8.3+) រួចពិនិត្យ `php -v` |
| `SQLSTATE[HY000] [1049] Unknown database 'lumiere'` | មិនទាន់បង្កើត database | បង្កើត database `lumiere` ក្នុង phpMyAdmin |
| `SQLSTATE[HY000] [1045] Access denied for user` | username/password ខុស | កែ `DB_USERNAME` / `DB_PASSWORD` ក្នុង `.env` រួច `php artisan config:clear` |
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL មិនទាន់បើក | Start MySQL ក្នុង XAMPP Control Panel |
| `could not find driver` | `pdo_mysql` មិនទាន់បើក | បើក `extension=pdo_mysql` ក្នុង `php.ini` រួច restart |
| `No application encryption key has been specified` | គ្មាន `APP_KEY` | `php artisan key:generate` |
| រូបភាពមិនបង្ហាញ (404 `/storage/...`) | គ្មាន symlink | `php artisan storage:link` (Windows: បើក terminal ជា Administrator) |
| `Vite manifest not found` | folder `public/compiled` បាត់ | `npm install && npm run build` |
| ទំព័រគ្មាន style ពេលប្រើ `npm run dev` រួចបិទ | file `public/hot` នៅសល់ | លុប `public/hot` |
| `419 Page Expired` | session/CSRF token ផុតកំណត់ | refresh ទំព័រ; ពិនិត្យថា `APP_URL` ត្រូវនឹង URL ដែលកំពុងបើក |
| កែ `.env` តែគ្មានអ្វីប្រែប្រួល | config ត្រូវបាន cache | `php artisan optimize:clear` |
| Email មិនចេញ | `MAIL_MAILER=log` | Email ត្រូវបានសរសេរក្នុង `storage/logs/laravel.log`; កំណត់ SMTP ក្នុង `.env` សម្រាប់ production |
| 3D មិនបង្ហាញ | browser/GPU មិនគាំទ្រ WebGL | ប្រព័ន្ធបង្ហាញ fallback image ដោយស្វ័យប្រវត្តិ |

### ប្រើ Apache របស់ XAMPP ជំនួស `php artisan serve`

ចង្អុល `DocumentRoot` ទៅ folder **`public/`** (មិនមែន root របស់ project ទេ) តាម virtual host:

```apache
<VirtualHost *:80>
    ServerName lumiere.test
    DocumentRoot "C:/xampp/htdocs/lumiere/public"
    <Directory "C:/xampp/htdocs/lumiere/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

រួចកំណត់ `APP_URL=http://lumiere.test` ក្នុង `.env`។

### Production checklist

`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `FORCE_HTTPS=true`, `SHOP_REQUIRE_VERIFIED_EMAIL=true`, កំណត់ SMTP, `php artisan optimize`, cron `* * * * * php artisan schedule:run` (លុប guest cart ចាស់ៗ), queue worker បើប្តូរ `QUEUE_CONNECTION` ពី `sync`។
#   l u m i e r e  
 #   l u m i e r e  
 #   l u m i e r e  
 
=======
# lumiere
>>>>>>> 3c0a4973a7b54e7ea23d2b730fe35681499e6dbd
