<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Models\User;
use App\Services\MenuItemService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Three demo restaurants with bilingual menus for the QR menu module.
 * Safe to run on an existing database: `php artisan db:seed --class=RestaurantSeeder`
 * (patients and their meals are not touched; restaurants that already exist are skipped).
 *
 * Nutrient values are illustrative per-serving totals for mixed dishes, calculated from
 * typical recipes. Energy is derived with the EU Annex XIV factors so the demo passes the
 * energy check. They are demo data, not analysed values.
 */
class RestaurantSeeder extends Seeder
{
    public function run(MenuItemService $items): void
    {
        mt_srand(20261218);
        $admin = User::where('role', 'admin')->first();

        foreach ($this->restaurants() as $data) {
            if (User::where('email', $data['email'])->exists()) {
                continue;
            }

            $user = User::create([
                'name' => $data['contact'], 'email' => $data['email'], 'password' => Hash::make('password'),
                'role' => 'restaurant', 'status' => 'active', 'locale' => 'tr', 'email_verified_at' => now(),
                'last_login_at' => now()->subHours(mt_rand(2, 40)),
            ]);
            $restaurant = $user->restaurant()->create([
                'name' => $data['name'], 'cuisine' => $data['cuisine'], 'city' => $data['city'], 'address' => $data['address'],
                'phone' => $data['phone'], 'email' => $data['email'], 'description' => $data['description'],
                'opening_hours' => $data['hours'], 'plan' => 'Annual', 'plan_ends_at' => now()->addYear()->endOfYear()->toDateString(),
                'data_declaration_accepted_at' => now()->subDays(20), 'created_by' => $admin?->id,
            ]);

            $codes = collect($data['qr'])->map(fn (string $label) => $restaurant->qrCodes()->create(['label' => $label]));

            foreach ($data['menu'] as $position => $category) {
                $main = $restaurant->categories()->create(['name' => $category['name'], 'sort_order' => $position]);
                $this->seedDishes($items, $restaurant, $main->id, $category['dishes'] ?? []);

                foreach ($category['subs'] ?? [] as $subPosition => $sub) {
                    $child = $restaurant->categories()->create(['parent_id' => $main->id, 'name' => $sub['name'], 'sort_order' => $subPosition]);
                    $this->seedDishes($items, $restaurant, $child->id, $sub['dishes']);
                }
            }

            $this->seedScans($restaurant, $codes);
        }
    }

    /** @param  array<int, array>  $dishes */
    private function seedDishes(MenuItemService $items, Restaurant $restaurant, int $categoryId, array $dishes): void
    {
        foreach ($dishes as $i => $d) {
            [$name, $desc, $contents, $serving, $price, $p, $f, $sat, $c, $sug, $fib, $salt, $allergens, $tags, $extra] = $d + [14 => []];
            $item = $items->save($restaurant, [
                'menu_category_id' => $categoryId,
                'name' => $name,
                'description' => $desc,
                'contents' => $contents,
                'serving_label' => ['tr' => '1 porsiyon', 'en' => '1 portion'],
                'serving_size_g' => $serving,
                'price' => $price,
                'energy_kcal' => (int) round(4 * $p + 4 * $c + 9 * $f + 2 * $fib),
                'fat_g' => $f, 'saturates_g' => $sat, 'carbs_g' => $c, 'sugars_g' => $sug, 'fiber_g' => $fib, 'protein_g' => $p, 'salt_g' => $salt,
                'allergens' => $allergens,
                'allergen_free_confirmed' => $allergens === [],
                'dietary_tags' => $tags,
                'nutrition_source' => 'recipe_calculation',
                'nutrition_reference' => 'Demo recipe calculation (TürKomp-style)',
                'nutrients' => $extra,
                'is_available' => true,
                'is_featured' => $i === 0,
            ]);
            $item->update(['sort_order' => $i]);
        }
    }

    private function seedScans(Restaurant $restaurant, $codes): void
    {
        for ($day = 13; $day >= 0; $day--) {
            $count = mt_rand(4, 18) + ($day % 7 >= 5 ? 8 : 0);
            for ($n = 0; $n < $count; $n++) {
                $code = $codes->random();
                $restaurant->scanEvents()->create([
                    'qr_code_id' => $code->id,
                    'channel' => mt_rand(1, 100) <= 70 ? 'web' : 'app',
                    'locale' => mt_rand(1, 100) <= 80 ? 'tr' : 'en',
                    'ip_hash' => hash('sha256', "demo-{$restaurant->id}-{$day}-{$n}"),
                    'created_at' => now()->subDays($day)->setTime(mt_rand(8, 22), mt_rand(0, 59)),
                ]);
                $code->increment('scans_count');
            }
        }
        $codes->each->update(['last_scanned_at' => now()->subMinutes(mt_rand(5, 300))]);
    }

    /**
     * Dish rows: [name, description, contents, serving g, price, protein, fat, saturates, carbs, sugars, fibre, salt, allergens, tags, optional nutrients].
     *
     * @return array<int, array>
     */
    private function restaurants(): array
    {
        $tr = fn (string $tr, string $en) => ['tr' => $tr, 'en' => $en];

        return [
            [
                'name' => 'Köşe Lokantası', 'email' => 'restaurant@nutricare.test', 'contact' => 'Mehmet Usta', 'cuisine' => 'Ev yemekleri · Izgara', 'city' => 'İstanbul',
                'address' => 'Caferağa Mah. Moda Cd. 48, Kadıköy', 'phone' => '+90 216 555 01 48',
                'description' => $tr('1987\'den beri Kadıköy\'de ev yemekleri ve ızgara. Porsiyonlarımızın besin değerlerini tarif kartlarımızdan hesaplıyoruz.', 'Home cooking and grills in Kadıköy since 1987. We calculate the nutrition of every portion from our recipe cards.'),
                'hours' => $tr('Her gün 11:00–22:30', 'Daily 11:00–22:30'),
                'qr' => ['Ana QR kod', 'Masa 1', 'Masa 2', 'Teras'],
                'menu' => [
                    ['name' => $tr('Çorbalar', 'Soups'), 'dishes' => [
                        [$tr('Mercimek çorbası', 'Red lentil soup'), $tr('Kırmızı mercimek, limon ve kırmızı biber yağı ile.', 'Red lentils with lemon and chilli butter.'), $tr('Kırmızı mercimek, soğan, havuç, kereviz, zeytinyağı', 'Red lentils, onion, carrot, celery, olive oil'), 300, 120, 9, 5, 1.2, 24, 3, 5, 1.1, ['celery'], ['vegan', 'halal'], ['FE' => 2.8, 'K' => 380, 'FOL' => 65]],
                        [$tr('Ezogelin çorbası', 'Ezogelin soup'), $tr('Mercimek, bulgur ve pirinçle, nane ile.', 'Lentils, bulgur and rice, finished with mint.'), $tr('Kırmızı mercimek, bulgur, pirinç, salça, tereyağı', 'Red lentils, bulgur, rice, tomato paste, butter'), 300, 120, 8, 6, 2.5, 26, 3, 5, 1.2, ['gluten', 'milk'], ['vegetarian', 'halal']],
                        [$tr('Yayla çorbası', 'Yogurt soup with rice'), $tr('Yoğurtlu, pirinçli, naneli.', 'Yogurt, rice and dried mint.'), $tr('Yoğurt, pirinç, un, yumurta, tereyağı', 'Yogurt, rice, flour, egg, butter'), 300, 110, 8, 7, 3.5, 20, 5, 1, 1.0, ['gluten', 'milk', 'eggs'], ['vegetarian', 'halal'], ['CA' => 180]],
                    ]],
                    ['name' => $tr('Ana yemekler', 'Main courses'), 'subs' => [
                        ['name' => $tr('Izgaralar', 'Grills'), 'dishes' => [
                            [$tr('Tavuk şiş, bulgur pilavı', 'Chicken shish with bulgur pilaf'), $tr('Marine edilmiş tavuk göğsü, közlenmiş biber ve domatesle.', 'Marinated chicken breast with roasted pepper and tomato.'), $tr('Tavuk göğsü, bulgur, yoğurtlu marinasyon, domates, biber', 'Chicken breast, bulgur, yogurt marinade, tomato, pepper'), 350, 320, 46, 16, 4, 52, 4, 6, 2.2, ['gluten', 'milk'], ['halal'], ['FE' => 2.4, 'ZN' => 2.6, 'VITB6A' => 1.1, 'NIAEQ' => 19]],
                            [$tr('Adana kebap', 'Adana kebab'), $tr('Acılı kıyma kebabı, lavaş, sumaklı soğan.', 'Spicy minced lamb kebab with lavash and sumac onions.'), $tr('Kuzu kıyma, kuyruk yağı, lavaş, soğan, biber', 'Minced lamb, lamb fat, lavash, onion, pepper'), 380, 390, 38, 38, 15, 48, 5, 3, 3.0, ['gluten'], ['halal', 'spicy'], ['FE' => 4.1, 'ZN' => 7.2, 'VITB12' => 2.6]],
                            [$tr('Izgara köfte, piyaz', 'Grilled meatballs with bean salad'), $tr('Ev usulü köfte ve kuru fasulye piyazı.', 'House meatballs with white bean salad.'), $tr('Dana kıyma, ekmek içi, yumurta, kuru fasulye, soğan, tahin sosu', 'Minced beef, breadcrumbs, egg, white beans, onion, tahini dressing'), 350, 340, 32, 30, 12, 30, 4, 6, 2.6, ['gluten', 'eggs', 'sesame'], ['halal']],
                        ]],
                        ['name' => $tr('Tencere yemekleri', 'Stews'), 'dishes' => [
                            [$tr('Etli kuru fasulye, pilav', 'White bean stew with rice'), $tr('Dana etli kuru fasulye, tereyağlı pirinç pilavı.', 'Beef and white bean stew with buttered rice.'), $tr('Kuru fasulye, dana eti, domates, pirinç, tereyağı', 'White beans, beef, tomato, rice, butter'), 400, 260, 20, 14, 5, 82, 6, 14, 2.0, ['milk'], ['halal'], ['FE' => 4.5, 'MG' => 95, 'K' => 820, 'FOL' => 120]],
                            [$tr('Karnıyarık', 'Stuffed aubergine'), $tr('Kıymalı patlıcan, fırında.', 'Oven-baked aubergine filled with minced beef.'), $tr('Patlıcan, dana kıyma, domates, biber, soğan, ayçiçek yağı', 'Aubergine, minced beef, tomato, pepper, onion, sunflower oil'), 350, 280, 18, 26, 8, 22, 12, 8, 1.8, [], ['halal', 'gluten_free']],
                            [$tr('İskender', 'Iskender kebab'), $tr('Döner, tereyağlı pide, domates sosu ve yoğurt.', 'Döner on buttered pide with tomato sauce and yogurt.'), $tr('Döner, pide, tereyağı, yoğurt, domates sosu', 'Döner, pide bread, butter, yogurt, tomato sauce'), 420, 420, 40, 42, 20, 55, 8, 3, 3.5, ['gluten', 'milk'], ['halal']],
                        ]],
                    ]],
                    ['name' => $tr('Salatalar', 'Salads'), 'dishes' => [
                        [$tr('Çoban salata', 'Shepherd salad'), $tr('Domates, salatalık, biber, soğan, zeytinyağı ve limon.', 'Tomato, cucumber, pepper, onion, olive oil and lemon.'), null, 250, 110, 3, 10, 1.5, 12, 8, 4, 0.6, [], ['vegan', 'gluten_free'], ['VITC' => 42, 'K' => 460, 'VITA' => 140]],
                    ]],
                    ['name' => $tr('Tatlılar', 'Desserts'), 'dishes' => [
                        [$tr('Fırın sütlaç', 'Baked rice pudding'), $tr('Fırında karamelize edilmiş sütlaç.', 'Rice pudding caramelised in the oven.'), $tr('Süt, pirinç, şeker, nişasta', 'Milk, rice, sugar, starch'), 200, 120, 7, 6, 3.5, 46, 30, 0.3, 0.2, ['milk'], ['vegetarian', 'gluten_free'], ['CA' => 230, 'RIBF' => 0.35]],
                        [$tr('Fıstıklı baklava (4 dilim)', 'Pistachio baklava (4 pieces)'), $tr('Antep fıstıklı, tereyağlı.', 'With Antep pistachios and butter.'), $tr('Yufka, Antep fıstığı, tereyağı, şeker şurubu', 'Filo, pistachio, butter, sugar syrup'), 120, 240, 7, 30, 9, 60, 32, 2.5, 0.3, ['gluten', 'nuts', 'milk'], ['vegetarian']],
                    ]],
                    ['name' => $tr('İçecekler', 'Drinks'), 'dishes' => [
                        [$tr('Ayran', 'Ayran (yogurt drink)'), null, $tr('Yoğurt, su, tuz', 'Yogurt, water, salt'), 300, 50, 7, 6, 4, 9, 9, 0, 1.5, ['milk'], ['vegetarian', 'gluten_free'], ['CA' => 360, 'VITB12' => 0.9]],
                        [$tr('Taze portakal suyu', 'Fresh orange juice'), null, null, 250, 90, 1.7, 0.5, 0.1, 26, 21, 0.5, 0, [], ['vegan', 'gluten_free'], ['VITC' => 100, 'K' => 500, 'FOL' => 75]],
                    ]],
                ],
            ],
            [
                'name' => 'Ege Balık Evi', 'email' => 'restaurant2@nutricare.test', 'contact' => 'Zeynep Kara', 'cuisine' => 'Balık · Ege mutfağı', 'city' => 'İzmir',
                'address' => 'Kordon Boyu 214, Alsancak', 'phone' => '+90 232 555 02 14',
                'description' => $tr('Günlük Ege balıkları ve zeytinyağlı mezeler.', 'Fresh Aegean fish of the day and olive-oil mezes.'),
                'hours' => $tr('Salı–Pazar 12:00–23:30', 'Tuesday–Sunday 12:00–23:30'),
                'qr' => ['Ana QR kod', 'Bahçe'],
                'menu' => [
                    ['name' => $tr('Mezeler', 'Starters'), 'dishes' => [
                        [$tr('Zeytinyağlı enginar', 'Artichokes in olive oil'), $tr('Bezelye, havuç ve dereotu ile.', 'With peas, carrot and dill.'), null, 200, 180, 4, 14, 2, 16, 4, 7, 1.0, [], ['vegan', 'gluten_free'], ['FOL' => 85, 'MG' => 60]],
                        [$tr('Haydari', 'Haydari (strained yogurt dip)'), $tr('Süzme yoğurt, sarımsak, nane.', 'Strained yogurt, garlic and mint.'), null, 120, 110, 6, 12, 6, 5, 4, 0.5, 0.8, ['milk'], ['vegetarian', 'gluten_free'], ['CA' => 150]],
                        [$tr('Kalamar tava', 'Fried calamari'), $tr('Tarator sos ile.', 'With tarator sauce.'), $tr('Kalamar, un, yumurta, ceviz, sarımsak, ekmek içi', 'Squid, flour, egg, walnut, garlic, breadcrumbs'), 200, 320, 22, 20, 3, 24, 1, 1, 1.5, ['molluscs', 'gluten', 'eggs', 'nuts'], []],
                    ]],
                    ['name' => $tr('Balıklar', 'Fish'), 'subs' => [
                        ['name' => $tr('Izgara', 'Grilled'), 'dishes' => [
                            [$tr('Levrek ızgara', 'Grilled sea bass'), $tr('Roka salatası ve közlenmiş sebze ile.', 'With rocket salad and roasted vegetables.'), null, 350, 520, 42, 16, 3.5, 12, 5, 4, 1.6, ['fish'], ['gluten_free'], ['FAPU' => 4.5, 'FAMS' => 6.2, 'VITD' => 9, 'SE' => 45, 'VITB12' => 3.8]],
                            [$tr('Çipura ızgara', 'Grilled gilt-head bream'), $tr('Mevsim salatası ile.', 'With a seasonal salad.'), null, 350, 480, 40, 14, 3, 12, 5, 4, 1.6, ['fish'], ['gluten_free'], ['FAPU' => 3.9, 'VITD' => 8, 'SE' => 42]],
                        ]],
                        ['name' => $tr('Tava', 'Pan-fried'), 'dishes' => [
                            [$tr('Hamsi tava', 'Pan-fried anchovies'), $tr('Mısır ununa bulanmış Karadeniz hamsisi.', 'Black Sea anchovies coated in corn flour.'), $tr('Hamsi, mısır unu, buğday unu, ayçiçek yağı, soğan', 'Anchovies, corn flour, wheat flour, sunflower oil, onion'), 300, 340, 30, 28, 6, 18, 1, 1, 1.8, ['fish', 'gluten'], [], ['CA' => 280, 'VITD' => 6, 'SE' => 55]],
                        ]],
                    ]],
                    ['name' => $tr('Tatlılar', 'Desserts'), 'dishes' => [
                        [$tr('İrmik helvası', 'Semolina halva'), $tr('Dondurma ile.', 'Served with ice cream.'), $tr('İrmik, süt, tereyağı, şeker, dondurma', 'Semolina, milk, butter, sugar, ice cream'), 150, 150, 5, 14, 7, 50, 30, 1, 0.2, ['gluten', 'milk'], ['vegetarian']],
                    ]],
                ],
            ],
            [
                'name' => 'Sabah Kahvaltı Evi', 'email' => 'restaurant3@nutricare.test', 'contact' => 'Ahmet Demir', 'cuisine' => 'Kahvaltı · Kafe', 'city' => 'Ankara',
                'address' => 'Tunalı Hilmi Cd. 77, Çankaya', 'phone' => '+90 312 555 03 77',
                'description' => $tr('Serpme kahvaltı, fırından simit ve börek.', 'Turkish breakfast spreads, fresh simit and börek.'),
                'hours' => $tr('Her gün 07:30–16:00', 'Daily 07:30–16:00'),
                'qr' => ['Ana QR kod'],
                'menu' => [
                    ['name' => $tr('Kahvaltılar', 'Breakfast'), 'dishes' => [
                        [$tr('Serpme kahvaltı (1 kişilik)', 'Breakfast spread (for one)'), $tr('Peynirler, zeytin, haşlanmış yumurta, domates, salatalık, bal, kaymak, simit.', 'Cheeses, olives, boiled egg, tomato, cucumber, honey, clotted cream, simit.'), $tr('Beyaz peynir, kaşar, zeytin, yumurta, bal, kaymak, simit, domates, salatalık', 'White cheese, kashar, olives, egg, honey, clotted cream, simit, tomato, cucumber'), 550, 450, 32, 48, 20, 52, 14, 6, 4.0, ['milk', 'eggs', 'gluten', 'sesame'], ['vegetarian'], ['CA' => 620, 'VITA' => 310, 'VITB12' => 1.9]],
                        [$tr('Menemen', 'Menemen (scrambled eggs with tomato)'), $tr('Domates, biber ve yumurta.', 'Tomato, pepper and eggs.'), null, 300, 170, 16, 22, 6, 12, 8, 3, 1.5, ['eggs'], ['vegetarian', 'gluten_free'], ['VITC' => 35, 'VITA' => 260, 'FOL' => 70]],
                        [$tr('Avokadolu tam buğday tost', 'Avocado wholegrain toast'), $tr('Lor peyniri ve çeri domates ile.', 'With curd cheese and cherry tomatoes.'), null, 220, 210, 12, 18, 4, 34, 3, 9, 1.3, ['gluten', 'milk'], ['vegetarian'], ['K' => 520, 'FOL' => 90]],
                    ]],
                    ['name' => $tr('Hamur işleri', 'Bakery'), 'dishes' => [
                        [$tr('Simit', 'Simit (sesame bread ring)'), null, $tr('Buğday unu, pekmez, susam', 'Wheat flour, grape molasses, sesame'), 100, 25, 10, 6, 1, 56, 4, 3, 1.2, ['gluten', 'sesame'], ['vegan']],
                        [$tr('Peynirli su böreği', 'Cheese su böreği'), null, $tr('Yufka, beyaz peynir, tereyağı, yumurta', 'Filo, white cheese, butter, egg'), 200, 120, 14, 26, 10, 40, 2, 2, 1.8, ['gluten', 'milk', 'eggs'], ['vegetarian']],
                    ]],
                    ['name' => $tr('Sıcak içecekler', 'Hot drinks'), 'dishes' => [
                        [$tr('Çay', 'Turkish tea'), null, null, 100, 20, 0, 0, 0, 0.3, 0, 0, 0, [], ['vegan', 'gluten_free']],
                        [$tr('Salep', 'Salep'), $tr('Tarçınlı.', 'With cinnamon.'), $tr('Süt, salep, şeker, tarçın', 'Milk, salep, sugar, cinnamon'), 250, 110, 8, 8, 5, 38, 30, 0.5, 0.3, ['milk'], ['vegetarian', 'gluten_free'], ['CA' => 290]],
                    ]],
                ],
            ],
        ];
    }
}
