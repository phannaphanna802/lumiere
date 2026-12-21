<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Jobs\RecalculateProductRating;
use App\Models\Banner;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Concern;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Ingredient;
use App\Models\Newsletter;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\SkinType;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ============================================================================
 *  DEMO DATA  -  everything created here is fictional sample data.
 * ============================================================================
 *  - demo accounts use the @lumiere.test domain and the password from
 *    config('shop.demo_password') (.env: DEMO_PASSWORD, default "password")
 *  - products, prices, reviews, orders and customers are invented
 *  - demo images live in database/seeders/assets/demo and are copied to
 *    storage/app/public/demo
 *
 *  Orders are created through the real CheckoutService / OrderService, so
 *  stock movements, coupon usages, payments and notifications are consistent
 *  with what the application itself would have produced.
 *
 *  Do NOT run this seeder on a production database.
 */
class DemoDataSeeder extends Seeder
{
    public const DOMAIN = 'lumiere.test';

    protected array $catalog;

    protected Carbon $realNow;

    public function run(): void
    {
        if (User::where('email', 'superadmin@'.self::DOMAIN)->exists()) {
            $this->command?->warn('Demo data is already installed - skipped. Use "php artisan migrate:fresh --seed" to reset.');

            return;
        }

        // No real e-mails while seeding: order confirmations go to the in-memory "array" mailer.
        config(['mail.default' => 'array']);
        mt_srand(20260101);

        $this->catalog = require __DIR__.'/data/catalog.php';
        $this->realNow = Carbon::now();

        $this->copyDemoImages();

        $staff = $this->seedStaff();
        $customers = $this->seedCustomers();

        Carbon::setTestNow($this->realNow->copy()->subDays(160));
        $products = $this->seedCatalog($staff['admin']);
        $this->seedContent();
        $coupons = $this->seedCoupons();
        Carbon::setTestNow();

        $this->seedOrders($customers, $products, $coupons, $staff);
        $this->seedReviews($customers, $products);
        $this->seedInbox($customers);
        $this->finish($products, $staff);

        Carbon::setTestNow();
        $this->command?->info('Demo data installed. Sign in with superadmin@'.self::DOMAIN.' / '.config('shop.demo_password'));
    }

    /* ------------------------------------------------------------------ images */

    protected function copyDemoImages(): void
    {
        $source = __DIR__.'/assets/demo';

        if (File::isDirectory($source)) {
            File::copyDirectory($source, Storage::disk('public')->path('demo'));
        }
    }

    protected function image(string $path): ?string
    {
        return Storage::disk('public')->exists($path) ? $path : null;
    }

    /* ------------------------------------------------------------------ accounts */

    protected function account(string $name, string $email): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => config('shop.demo_password')]);
        $user->forceFill(['email_verified_at' => $this->realNow->copy()->subDays(170), 'is_active' => true]);
        $user->created_at = $this->realNow->copy()->subDays(mt_rand(100, 170));
        $user->save();

        return $user;
    }

    /** @return array{super: User, admin: User, staff: User} */
    protected function seedStaff(): array
    {
        $accounts = [
            'super' => ['Sophea Chan (Demo Super Admin)', 'superadmin', 'super-admin'],
            'admin' => ['Vanna Meas (Demo Admin)', 'admin', 'admin'],
            'staff' => ['Rithy Noun (Demo Staff)', 'staff', 'staff'],
        ];

        return collect($accounts)->map(function (array $row) {
            [$name, $local, $role] = $row;
            $user = $this->account($name, $local.'@'.self::DOMAIN);
            $user->roles()->sync([Role::where('slug', $role)->firstOrFail()->id]);

            return $user;
        })->all();
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    protected function seedCustomers()
    {
        $skinTypes = [];
        foreach ($this->catalog['skin_types'] as $slug => [$name, $description]) {
            $skinTypes[$slug] = SkinType::create(['name' => $name, 'slug' => $slug, 'description' => $description]);
        }

        $rows = [
            ['Dara Sok (Demo Customer)', 'customer', 'combination', 'No. 45, Street 178', 'Phnom Penh'],
            ['Maly Keo', 'maly', 'dry', 'No. 8, Sothearos Blvd', 'Phnom Penh'],
            ['Sreyneang Lim', 'sreyneang', 'oily', 'No. 120, Street 6', 'Siem Reap'],
            ['Emma Laurent', 'emma', 'sensitive', 'No. 3, Street 308', 'Phnom Penh'],
            ['Olivia Bennett', 'olivia', 'normal', 'No. 27, Riverside Road', 'Kampot'],
            ['Chanthy Pich', 'chanthy', 'combination', 'No. 66, Street 2004', 'Phnom Penh'],
            ['Sofia Marin', 'sofia', 'dry', 'No. 14, National Road 6', 'Siem Reap'],
            ['Bopha Ny', 'bopha', 'normal', 'No. 91, Street 3', 'Battambang'],
        ];

        return collect($rows)->map(function (array $row, int $i) use ($skinTypes) {
            [$name, $local, $skin, $line1, $city] = $row;
            $user = $this->account($name, $local.'@'.self::DOMAIN);
            $phone = '+855 12 '.str_pad((string) (100200 + $i * 1111), 6, '0', STR_PAD_LEFT);

            $user->profile()->create(['phone' => $phone, 'skin_type_id' => $skinTypes[$skin]->id, 'marketing_opt_in' => $i % 2 === 0]);
            $user->addresses()->create([
                'label' => 'Home', 'recipient_name' => Str::before($name, ' ('), 'phone' => $phone,
                'line1' => $line1, 'city' => $city, 'country' => 'Cambodia', 'is_default' => true,
            ]);

            return $user;
        });
    }

    /* ------------------------------------------------------------------ catalogue */

    /** @return \Illuminate\Support\Collection<string, Product> keyed by SKU */
    protected function seedCatalog(User $admin)
    {
        $inventory = app(InventoryService::class);

        $categories = [];
        $order = 0;
        foreach ($this->catalog['categories'] as $slug => [$name, $description, $image]) {
            $categories[$slug] = Category::create([
                'name' => $name, 'slug' => $slug, 'description' => $description,
                'image' => $this->image($image), 'is_active' => true, 'sort_order' => ++$order,
            ]);
        }

        $concerns = [];
        $order = 0;
        foreach ($this->catalog['concerns'] as $slug => [$name, $tagline, $description, $image, $featured]) {
            $concerns[$slug] = Concern::create([
                'name' => $name, 'slug' => $slug, 'tagline' => $tagline, 'description' => $description,
                'image' => $image ? $this->image($image) : null, 'is_featured' => $featured, 'sort_order' => ++$order,
            ]);
        }

        $ingredients = [];
        foreach ($this->catalog['ingredients'] as $slug => [$name, $benefit, $description, $featured]) {
            $ingredients[$slug] = Ingredient::create([
                'name' => $name, 'slug' => $slug, 'benefit' => $benefit, 'description' => $description, 'is_featured' => $featured,
            ]);
        }

        $skinTypes = SkinType::pluck('id', 'slug');
        $products = collect();

        foreach ($this->catalog['products'] as $i => $row) {
            // Stagger "created_at" so that "Newest" sorting is meaningful.
            Carbon::setTestNow($this->realNow->copy()->subDays(160 - $i * 9));

            $product = Product::create([
                'category_id' => $categories[$row['category']]->id,
                'name' => $row['name'],
                'slug' => Str::slug($row['name']),
                'sku' => $row['sku'],
                'size_label' => $row['size'],
                'short_description' => $row['short'],
                'description' => $row['description'],
                'benefits' => $row['benefits'],
                'usage_instructions' => $row['usage'],
                'ingredients_list' => $row['inci'],
                'price' => $row['price'],
                'sale_price' => $row['sale_price'],
                'low_stock_threshold' => 5,
                'status' => ProductStatus::Active,
                'is_featured' => $row['featured'],
                'model_type' => $row['model'][0],
                'model_color' => $row['model'][1],
            ]);

            foreach ([$row['image'], $row['image'].'-detail'] as $n => $file) {
                if ($path = $this->image("demo/products/{$file}.webp")) {
                    $product->images()->create(['path' => $path, 'alt' => $row['name'], 'is_primary' => $n === 0, 'sort_order' => $n]);
                }
            }

            $product->ingredients()->sync(collect($row['ingredients'])->map(fn ($slug) => $ingredients[$slug]->id)->all());
            $product->skinTypes()->sync(collect($row['skin_types'])->map(fn ($slug) => $skinTypes[$slug])->all());
            $product->concerns()->sync(collect($row['concerns'])->map(fn ($slug) => $concerns[$slug]->id)->all());

            // Opening stock goes through InventoryService => it appears in the inventory history.
            foreach ($row['variants'] ?? [] as $n => [$name, $sku, $price, $sale, $stock]) {
                $variant = $product->variants()->create([
                    'name' => $name, 'sku' => $sku, 'price' => $price, 'sale_price' => $sale, 'is_active' => true, 'sort_order' => $n,
                ]);
                $inventory->add($product, $variant, $stock, InventoryMovementType::Initial, null, $admin, 'DEMO opening stock');
            }

            if ($row['stock'] > 0) {
                $inventory->add($product, null, $row['stock'], InventoryMovementType::Initial, null, $admin, 'DEMO opening stock');
            }

            $products[$row['sku']] = $product->fresh();
        }

        return $products;
    }

    /* ------------------------------------------------------------------ content */

    protected function seedContent(): void
    {
        $banners = [
            ['announcement', null, 'Complimentary delivery on orders over $80', null, null, null, route('shop.index', [], false)],
            ['announcement', null, 'New: Daily Shield Mineral SPF 50 — sheer protection, no white cast', null, null, null, null],
            ['announcement', null, 'Enjoy 10% off your first order with code WELCOME10', null, null, null, null],
            ['hero', 'The new ritual of radiance', "Skin that glows\n*from within*", 'Clinically considered formulas with pure botanical actives — designed to reveal your most luminous skin.', null, 'Shop the collection', route('shop.index', [], false)],
            ['story', 'Our philosophy', 'Fewer ingredients. *More intention.*', "Lumière began with a simple belief: skin thrives on less. Each formula is built around a short list of proven actives, blended in small batches and tested on sensitive skin.\n\nNo fillers, no synthetic fragrance — only what your skin can truly use.", 'demo/banners/story.webp', 'Read our story', route('about', [], false)],
            ['promo', 'Limited edition', 'The evening *renewal* ritual', 'Pair our Renewal Retinol Night Serum with the Midnight Recovery Night Cream and wake up to smoother, rested skin.', 'demo/banners/promo.webp', 'Shop night care', route('shop.index', ['concern' => 'anti-ageing'], false)],
        ];

        foreach ($banners as $i => [$placement, $eyebrow, $title, $subtitle, $image, $cta, $url]) {
            Banner::create([
                'placement' => $placement, 'eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle,
                'image' => $image ? $this->image($image) : null, 'cta_label' => $cta, 'cta_url' => $url,
                'is_active' => true, 'sort_order' => $i,
            ]);
        }

        $faqs = [
            ['Orders & delivery', 'How long does delivery take?', 'Standard delivery takes 2–4 business days. Express delivery arrives the next business day. You will see the exact options and fees at checkout.'],
            ['Orders & delivery', 'How can I track my order?', 'Sign in and open My account → Orders. Each order shows its current status and a tracking number once it has been shipped.'],
            ['Orders & delivery', 'Can I cancel my order?', 'Yes — you can cancel an order from your account as long as it has not been processed yet. After that, please contact us.'],
            ['Payment', 'Which payment methods do you accept?', 'We accept Cash on Delivery and manual bank transfer. For bank transfers, upload your payment slip from the order page; we confirm the order once the transfer has been verified.'],
            ['Payment', 'When is my bank transfer confirmed?', 'Our team verifies payment slips during opening hours, usually within a few hours.'],
            ['Products', 'Are your products suitable for sensitive skin?', 'Every formula is tested on sensitive skin and made without parabens, sulphates or synthetic fragrance. We still recommend a patch test before first use.'],
            ['Products', 'In which order should I apply my products?', 'Cleanser, toner, serum, eye cream, moisturiser and — in the morning — sunscreen. Facial oil goes last in the evening.'],
            ['Returns', 'What is your return policy?', 'You can request a return from your account within 14 days of delivery. See our return policy for the conditions.'],
        ];

        foreach ($faqs as $i => [$category, $question, $answer]) {
            Faq::create(['category' => $category, 'question' => $question, 'answer' => $answer, 'is_active' => true, 'sort_order' => $i]);
        }
    }

    /** @return array<string, Coupon> */
    protected function seedCoupons(): array
    {
        $rows = [
            'WELCOME10' => ['10% off your first order (DEMO)', CouponType::Percent, '10.00', '30.00', null, null, 1, null, null],
            'GLOW15' => ['15% off orders over $60, max $20 (DEMO)', CouponType::Percent, '15.00', '60.00', '20.00', 200, 2, null, $this->realNow->copy()->addDays(60)],
            'SAVE5' => ['$5 off orders over $25 (DEMO)', CouponType::Fixed, '5.00', '25.00', null, null, 3, null, null],
            'EXPIRED20' => ['Expired coupon example (DEMO)', CouponType::Percent, '20.00', '0.00', null, null, 1, $this->realNow->copy()->subDays(90), $this->realNow->copy()->subDays(30)],
            'VIP25' => ['$25 off - limited to one use in total (DEMO)', CouponType::Fixed, '25.00', '100.00', null, 1, 1, null, null],
        ];

        $coupons = [];
        foreach ($rows as $code => [$description, $type, $value, $min, $max, $limit, $perUser, $starts, $expires]) {
            $coupons[$code] = Coupon::create([
                'code' => $code, 'description' => $description, 'type' => $type, 'value' => $value,
                'min_order_amount' => $min, 'max_discount_amount' => $max, 'usage_limit' => $limit,
                'usage_limit_per_user' => $perUser, 'starts_at' => $starts, 'expires_at' => $expires, 'is_active' => true,
            ]);
        }

        return $coupons;
    }

    /* ------------------------------------------------------------------ orders */

    protected function seedOrders($customers, $products, array $coupons, array $staff): void
    {
        $checkout = app(CheckoutService::class);
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $admin = $staff['admin'];

        // Days ago for each demo order: dense in the last month (daily chart), sparse before.
        $ages = [150, 141, 133, 124, 118, 109, 101, 95, 88, 80, 74, 67, 61, 55, 49, 44, 39, 35,
            29, 28, 27, 26, 25, 24, 23, 22, 21, 20, 19, 18, 17, 16, 15, 14, 13, 12, 11, 10, 9, 8, 7, 6, 5, 4, 3, 3, 2, 2, 1, 1, 0, 0];

        $pool = $products->values();
        $usedWelcome = [];

        foreach ($ages as $n => $age) {
            $placedAt = $this->realNow->copy()->subDays($age)->setTime(mt_rand(8, 21), mt_rand(0, 59));
            if ($placedAt->greaterThan($this->realNow)) {
                $placedAt = $this->realNow->copy()->subMinutes(mt_rand(20, 240));
            }

            Carbon::setTestNow($placedAt);

            /** @var User $customer */
            $customer = $customers[$n % 5 === 0 ? 0 : mt_rand(0, $customers->count() - 1)];
            $address = $customer->addresses()->first();
            $bank = $n % 4 === 1;

            // Build the customer's cart, then place the order through the real service.
            $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
            $cart->items()->delete();
            $cart->forceFill(['coupon_id' => null])->save();

            $picked = [];
            for ($l = 0, $lines = mt_rand(1, 3); $l < $lines; $l++) {
                $product = $pool[mt_rand(0, $pool->count() - 1)];
                if (isset($picked[$product->id])) {
                    continue;
                }
                $picked[$product->id] = true;
                $variant = $product->variants()->where('is_active', true)->inRandomOrder()->first();
                $cart->items()->create(['product_id' => $product->id, 'product_variant_id' => $variant?->id, 'quantity' => mt_rand(1, 2)]);
            }

            if ($n % 6 === 2 && ! isset($usedWelcome[$customer->id])) {
                $cart->forceFill(['coupon_id' => $coupons['WELCOME10']->id])->save();
                $usedWelcome[$customer->id] = true;
            } elseif ($n % 9 === 4) {
                $cart->forceFill(['coupon_id' => $coupons['SAVE5']->id])->save();
            }

            try {
                $order = $checkout->placeOrder($customer, $cart, [
                    'payment_method' => $bank ? 'bank_transfer' : 'cod',
                    'delivery_method' => $n % 5 === 3 ? 'express' : 'standard',
                    'customer_name' => $address->recipient_name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $address->phone,
                    'shipping_line1' => $address->line1,
                    'shipping_city' => $address->city,
                    'shipping_country' => $address->country,
                    'customer_note' => $n % 7 === 0 ? 'Please call before delivery. (DEMO note)' : null,
                ]);
            } catch (\App\Exceptions\CouponException) {
                $cart->forceFill(['coupon_id' => null])->save();
                continue;
            }

            $this->advance($order, $age, $n, $bank, $placedAt, $orders, $payments, $admin);
        }

        Carbon::setTestNow();
    }

    /** Move a demo order through its life cycle, at believable times. */
    protected function advance(Order $order, int $age, int $n, bool $bank, Carbon $placedAt, OrderService $orders, PaymentService $payments, User $admin): void
    {
        $at = function (int $hours) use ($placedAt) {
            $time = $placedAt->copy()->addHours($hours);
            Carbon::setTestNow($time->greaterThan($this->realNow) ? $this->realNow->copy() : $time);
        };

        // The two newest orders stay untouched: "pending" for the admin to process.
        if ($age === 0) {
            return;
        }

        // A bank transfer customer uploads a slip; the admin verifies it.
        if ($bank) {
            $at(1);
            $this->attachDemoSlip($order);

            if ($age === 1) {
                return; // newest bank transfer stays "awaiting verification"
            }

            $at(3);
            $payments->verify($order->payment()->first(), $admin, 'DEMO: transfer received');
        }

        if ($n === 10) { // one cancelled (cash on delivery) order
            $at(5);
            $orders->transition($order, OrderStatus::Cancelled, $admin, 'DEMO: customer changed their mind');

            return;
        }

        $at(4);
        $orders->transition($order, OrderStatus::Confirmed, $admin);
        if ($age <= 1) {
            return;
        }

        $at(22);
        $orders->transition($order, OrderStatus::Processing, $admin);
        if ($age <= 3) {
            return;
        }

        $at(46);
        $order->forceFill(['tracking_number' => 'DEMO-TRK-'.str_pad((string) (48210 + $n * 37), 6, '0', STR_PAD_LEFT)])->save();
        $orders->transition($order, OrderStatus::Shipped, $admin);
        if ($age <= 5) {
            return;
        }

        $at(96);
        $orders->transition($order, OrderStatus::Delivered, $admin);

        // Cash on delivery: the courier collected the money => admin marks it as received.
        if (! $bank) {
            $payments->verify($order->payment()->first(), $admin, 'DEMO: cash collected by courier');
        }

        if ($n === 14) { // one completed return + refund
            $at(140);
            $order->forceFill(['return_reason' => 'The texture was richer than I expected. (DEMO)'])->save();
            $orders->transition($order, OrderStatus::ReturnRequested, $order->user, 'Return requested');
            $at(190);
            $orders->transition($order, OrderStatus::Returned, $admin, 'DEMO: parcel received');
            $at(200);
            $orders->transition($order, OrderStatus::Refunded, $admin, 'DEMO: refunded by bank transfer');
        }

        if ($n === 36) { // one open return request
            $at(130);
            $order->forceFill(['return_reason' => 'I ordered the wrong size. (DEMO)'])->save();
            $orders->transition($order, OrderStatus::ReturnRequested, $order->user, 'Return requested');
        }
    }

    /** A generated placeholder image stored on the PRIVATE disk, like a real payment slip. */
    protected function attachDemoSlip(Order $order): void
    {
        $path = 'payment-proofs/demo-slip.png';

        if (! Storage::disk('local')->exists($path)) {
            $image = imagecreatetruecolor(600, 360);
            imagefill($image, 0, 0, imagecolorallocate($image, 248, 245, 239));
            $ink = imagecolorallocate($image, 52, 43, 39);
            imagestring($image, 5, 40, 40, 'DEMO PAYMENT SLIP', $ink);
            imagestring($image, 3, 40, 80, 'This is sample data - not a real bank document.', $ink);
            imagerectangle($image, 20, 20, 579, 339, $ink);
            ob_start();
            imagepng($image);
            Storage::disk('local')->put($path, ob_get_clean());
        }

        $payment = $order->payment()->first();
        $payment->forceFill([
            'transaction_reference' => 'DEMO-TXN-'.strtoupper(Str::random(6)),
            'proof_path' => $path,
            'status' => PaymentStatus::AwaitingVerification,
        ])->save();
        $order->forceFill(['payment_status' => PaymentStatus::AwaitingVerification])->save();
    }

    /* ------------------------------------------------------------------ reviews */

    protected function seedReviews($customers, $products): void
    {
        // [sku, customer index, rating, title, body, status, featured]
        $rows = [
            ['LM-SER-001', 1, 5, 'My skin has never looked brighter', 'Three weeks in and the dull patches on my cheeks are gone. It sinks in instantly and never feels sticky under sunscreen.', 'approved', true],
            ['LM-SER-001', 3, 5, 'Gentle but effective', 'I have sensitive skin and most vitamin C serums sting. This one does not, and my skin tone looks so much more even.', 'approved', false],
            ['LM-SER-001', 5, 4, 'Lovely glow', 'Beautiful texture and a real glow after a few uses. I only wish the bottle was bigger.', 'approved', false],
            ['LM-SER-002', 2, 5, 'Like a glass of water for my face', 'My skin drinks this up. I use it morning and night and the tight feeling I used to have after cleansing has disappeared.', 'approved', true],
            ['LM-SER-002', 6, 5, 'Plump and dewy', 'Fine lines around my eyes look softer and my make-up sits so much better on top.', 'approved', false],
            ['LM-MOI-001', 0, 5, 'The perfect everyday cream', 'Light as a cloud but my skin stays comfortable all day, even in air conditioning. I am on my second jar.', 'approved', true],
            ['LM-MOI-001', 4, 4, 'Rich without being heavy', 'A very comforting cream. It took a few days to get used to the texture but now I love it.', 'approved', false],
            ['LM-MOI-002', 3, 5, 'I wake up with better skin', 'The scent is so delicate and calming. My face feels bouncy in the morning — a little luxury before bed.', 'approved', true],
            ['LM-CLE-001', 2, 5, 'Finally a cleanser that does not dry me out', 'Leaves my oily skin fresh and clean but never tight. The big bottle lasts for months.', 'approved', false],
            ['LM-CLE-002', 6, 5, 'So soothing', 'Removes all my make-up and sunscreen and my dry skin feels soft afterwards. Fragrance-free, which I appreciate.', 'approved', false],
            ['LM-MSK-001', 5, 4, 'My Sunday ritual', 'Pores look visibly cleaner after ten minutes and it does not crack or dry like other clay masks.', 'approved', false],
            ['LM-OIL-001', 7, 5, 'Liquid gold', 'Two drops at night and I wake up glowing. It absorbs in seconds and never feels greasy.', 'approved', true],
            ['LM-OIL-001', 1, 5, 'A little goes a long way', 'I mix one drop into my moisturiser in the morning. Beautiful, healthy-looking finish.', 'approved', false],
            ['LM-EYE-001', 4, 4, 'Brighter eyes', 'The cooling feeling in the morning is lovely and my dark circles look a little lighter after a month.', 'approved', false],
            ['LM-SUN-001', 0, 5, 'No white cast at all', 'I have tried so many mineral sunscreens and this is the first one that truly disappears on my skin.', 'approved', true],
            ['LM-SER-003', 7, 4, 'Strong but well tolerated', 'I started slowly as advised and had no irritation. My skin texture is clearly smoother.', 'approved', false],
            ['LM-TON-001', 2, 5, 'Smells like a rose garden', 'So refreshing after cleansing. I am waiting for it to come back in stock!', 'pending', false],
            ['LM-MSK-001', 3, 2, 'Not for my skin', 'A bit too strong for my sensitive skin, it left some redness. (DEMO hidden review)', 'hidden', false],
            ['LM-EYE-001', 6, 5, 'Worth every cent', 'Absorbs quickly and works well under concealer. (DEMO review awaiting moderation)', 'pending', false],
        ];

        foreach ($rows as $i => [$sku, $customerIndex, $rating, $title, $body, $status, $featured]) {
            $product = $products[$sku];
            $customer = $customers[$customerIndex];

            $review = new Review(['rating' => $rating, 'title' => $title, 'body' => $body]);
            $review->forceFill([
                'product_id' => $product->id,
                'user_id' => $customer->id,
                'status' => ReviewStatus::from($status),
                'is_featured' => $featured,
                'is_verified_purchase' => Order::where('user_id', $customer->id)
                    ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->exists(),
            ]);
            $review->created_at = $review->updated_at = $this->realNow->copy()->subDays(60 - $i * 3)->subHours($i);
            $review->save();
        }

        $products->each(fn (Product $product) => RecalculateProductRating::dispatchSync($product->id));
    }

    /* ------------------------------------------------------------------ newsletter + contact */

    protected function seedInbox($customers): void
    {
        foreach (['customer', 'maly', 'emma', 'guest.reader', 'beauty.lover'] as $i => $local) {
            Newsletter::create([
                'email' => $local.'@'.self::DOMAIN,
                'token' => Str::random(48),
                'subscribed_at' => $this->realNow->copy()->subDays(40 - $i * 7),
            ]);
        }

        $messages = [
            ['Emma Laurent', 'emma', 'Question about retinol', 'Hello, can I use the Renewal Retinol Night Serum together with the Vitamin C serum? Thank you! (DEMO message)', 2],
            ['Guest Visitor', 'guest.visitor', 'Wholesale enquiry', 'We run a small spa in Siem Reap and would love to stock your products. Who can we talk to? (DEMO message)', 1],
        ];

        foreach ($messages as [$name, $local, $subject, $body, $daysAgo]) {
            $message = new ContactMessage(['name' => $name, 'email' => $local.'@'.self::DOMAIN, 'subject' => $subject, 'message' => $body]);
            $message->created_at = $message->updated_at = $this->realNow->copy()->subDays($daysAgo);
            $message->save();
        }
    }

    /* ------------------------------------------------------------------ finishing touches */

    protected function finish($products, array $staff): void
    {
        $inventory = app(InventoryService::class);

        // Examples for the inventory module: one low-stock and one sold-out product.
        Carbon::setTestNow($this->realNow->copy()->subHours(6));
        $inventory->setStock($products['LM-SER-003'], null, 4, $staff['staff'], 'DEMO stock count: damaged units removed');
        $inventory->setStock($products['LM-TON-001'], null, 0, $staff['staff'], 'DEMO stock count: batch recalled for relabelling');
        Carbon::setTestNow();

        // Keep the notification centre readable: only the 6 newest alerts stay unread.
        foreach ($staff as $user) {
            $keep = $user->unreadNotifications()->latest()->limit(6)->pluck('id');
            $user->unreadNotifications()->whereNotIn('id', $keep)->update(['read_at' => $this->realNow]);
        }
    }
}
