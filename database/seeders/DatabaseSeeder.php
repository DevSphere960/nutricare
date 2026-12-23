<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Conversation;
use App\Models\PatientGoal;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AchievementService;
use App\Services\ZoneEngine;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds a realistic clinic: 1 admin, 2 nutritionists, 10 patients with 30 days of
 * meals (Turkish dishes, QR-menu style), water, weight, activity, goals,
 * achievements, chat threads and push notifications.
 *
 * Patients follow different behaviour profiles so every dashboard widget
 * (alerts, leaderboard, anomalies, recommendations) has something to show.
 */
class DatabaseSeeder extends Seeder
{
    private const DAYS = 30;

    /** Dishes: [title, kcal, protein, carbs, fat, fiber, sodium] at a standard portion. */
    private const DISHES = [
        'breakfast' => [
            ['Menemen with whole-wheat bread', 380, 18, 34, 19, 5, 620],
            ['Boiled eggs, white cheese, olives, tomato & cucumber', 420, 24, 18, 27, 3, 890],
            ['Oatmeal with walnuts and banana', 390, 12, 58, 13, 8, 90],
            ['Simit with white cheese and tea', 470, 18, 62, 16, 3, 780],
            ['Greek-style yoghurt, honey and berries', 300, 20, 36, 8, 4, 85],
            ['Spinach börek (one slice) and ayran', 520, 17, 48, 29, 3, 910],
            ['Çılbır with whole-grain toast', 410, 21, 30, 22, 4, 540],
            ['Avocado toast with poached egg', 430, 17, 36, 24, 9, 480],
        ],
        'lunch' => [
            ['Red lentil soup with grilled chicken salad', 560, 42, 50, 18, 12, 980],
            ['Grilled chicken, bulgur pilaf, shepherd salad', 610, 45, 62, 17, 9, 820],
            ['Adana kebab with lavash and ayran', 880, 38, 70, 48, 4, 1650],
            ['Etli kuru fasulye with rice', 690, 32, 88, 20, 14, 1100],
            ['Zeytinyağlı green beans, yoghurt, whole-wheat bread', 480, 18, 54, 21, 10, 640],
            ['Lahmacun (2) with parsley and lemon', 640, 30, 82, 20, 6, 1400],
            ['Tuna salad bowl with chickpeas', 520, 38, 44, 20, 11, 760],
            ['İskender kebab', 980, 44, 72, 56, 3, 1900],
        ],
        'dinner' => [
            ['Grilled sea bass, roasted vegetables, rocket salad', 540, 46, 28, 24, 7, 620],
            ['Turkey köfte, bulgur, cacık', 640, 42, 56, 26, 6, 930],
            ['Stuffed peppers (zeytinyağlı) with yoghurt', 520, 14, 68, 21, 8, 700],
            ['Chicken şiş with grilled vegetables', 560, 48, 32, 25, 6, 780],
            ['Mantı with yoghurt and butter sauce', 760, 30, 84, 33, 4, 980],
            ['Baked salmon with quinoa and spinach', 610, 44, 42, 27, 7, 520],
            ['Pide with cheese and egg', 820, 34, 96, 32, 4, 1500],
            ['Vegetable kebab casserole (light)', 480, 28, 40, 22, 9, 650],
        ],
        'snack' => [
            ['Apple and 10 almonds', 170, 4, 22, 9, 5, 2],
            ['Ayran', 110, 6, 8, 6, 0, 360],
            ['Dried apricots and walnuts', 210, 4, 26, 11, 4, 5],
            ['Baklava (2 pieces)', 330, 5, 38, 18, 2, 140],
            ['Kefir', 140, 9, 12, 6, 0, 120],
            ['Roasted chickpeas (leblebi)', 160, 9, 24, 3, 6, 10],
        ],
    ];

    /**
     * Behaviour profiles.
     * log   : probability a main meal is logged
     * mu/sd : portion multiplier vs the meal target
     * wkend : extra multiplier on Sat/Sun
     * water : mean fraction of the water goal
     * prot  : protein multiplier (deficit < 1)
     * trend : kg per week; plateau: weight stays flat in the last 2 weeks
     * gap   : number of most recent days with nothing logged
     */
    /*  [name, e-mail, nutritionist (0 = Dr. Elif Yalçın, 1 = Dr. Kerem Aksoy), sex, age, height cm,
     *   starting kg, target kg, activity, allergies, notes, behaviour] */
    private const PATIENTS = [
        ['Ayşe Demir', 'ayse.demir87@gmail.com', 0, 'female', 34, 165, 82.0, 68.0, 'moderate', 'Shellfish', 'Prefers Mediterranean dishes.', ['log' => .97, 'mu' => .96, 'sd' => .07, 'wkend' => 1.0, 'water' => 1.02, 'prot' => 1.05, 'trend' => -0.55, 'snack' => .5]],
        ['Mehmet Yıldız', 'mehmetyildiz1978@gmail.com', 0, 'male', 46, 178, 104.5, 88.0, 'light', 'Lactose', 'Type 2 diabetes, metformin. Watch refined carbs.', ['log' => .9, 'mu' => 1.02, 'sd' => .10, 'wkend' => 1.35, 'water' => .8, 'prot' => .95, 'trend' => -0.25, 'snack' => .6]],
        ['Zeynep Kaya', 'zeynepkaya.run@gmail.com', 0, 'female', 28, 170, 64.0, 60.0, 'active', null, 'Runner; training for a half marathon.', ['log' => .98, 'mu' => .97, 'sd' => .06, 'wkend' => 1.0, 'water' => 1.05, 'prot' => 1.1, 'trend' => -0.3, 'snack' => .7]],
        ['Ali Şahin', 'alisahin.85@gmail.com', 0, 'male', 39, 182, 96.0, 85.0, 'sedentary', 'Peanuts', 'Office worker, eats lunch out most days.', ['log' => .75, 'mu' => 1.12, 'sd' => .18, 'wkend' => 1.2, 'water' => .55, 'prot' => .9, 'trend' => -0.05, 'snack' => .8, 'plateau' => true]],
        ['Elif Arslan', 'elif.arslan72@gmail.com', 0, 'female', 52, 160, 78.5, 70.0, 'light', 'Gluten', 'Coeliac disease, strictly gluten-free.', ['log' => .93, 'mu' => .99, 'sd' => .08, 'wkend' => 1.05, 'water' => .95, 'prot' => .62, 'trend' => -0.35, 'snack' => .3]],
        ['Burak Öztürk', 'burakozturk93@gmail.com', 0, 'male', 31, 176, 88.0, 80.0, 'moderate', null, 'Shift worker (nights).', ['log' => .85, 'mu' => 1.0, 'sd' => .12, 'wkend' => 1.1, 'water' => .8, 'prot' => 1.0, 'trend' => -0.4, 'snack' => .5, 'gap' => 3]],
        ['Hakan Kurt', 'hakan.kurt80@gmail.com', 0, 'male', 44, 180, 101.0, 90.0, 'light', null, 'Fatty liver (NAFLD). Cut sugary drinks.', ['log' => .88, 'mu' => 1.03, 'sd' => .10, 'wkend' => 1.25, 'water' => .75, 'prot' => .95, 'trend' => -0.3, 'snack' => .6]],
        ['Gizem Polat', 'gizempolat94@gmail.com', 0, 'female', 31, 167, 74.0, 63.0, 'moderate', 'Lactose', 'PCOS with insulin resistance.', ['log' => .94, 'mu' => .97, 'sd' => .07, 'wkend' => 1.05, 'water' => .95, 'prot' => 1.0, 'trend' => -0.45, 'snack' => .5]],
        ['Murat Doğan', 'muratdogan.72@gmail.com', 0, 'male', 52, 172, 93.0, 84.0, 'sedentary', null, 'Hypertension; works from home.', ['log' => .7, 'mu' => 1.1, 'sd' => .16, 'wkend' => 1.3, 'water' => .6, 'prot' => .85, 'trend' => -0.05, 'snack' => .9, 'plateau' => true]],
        ['Esra Güneş', 'esragunes87@gmail.com', 0, 'female', 38, 162, 69.0, 62.0, 'light', 'Hazelnuts', 'Hypothyroidism, on levothyroxine.', ['log' => .96, 'mu' => .95, 'sd' => .06, 'wkend' => 1.0, 'water' => 1.0, 'prot' => 1.05, 'trend' => -0.4, 'snack' => .4]],
        ['Merve Şimşek', 'mervesimsek95@gmail.com', 0, 'female', 29, 168, 66.0, 60.0, 'moderate', null, 'Night-shift nurse.', ['log' => .8, 'mu' => 1.02, 'sd' => .12, 'wkend' => 1.1, 'water' => .7, 'prot' => .9, 'trend' => -0.2, 'snack' => .6, 'gap' => 3]],
        ['Okan Erdoğan', 'okanerdogan63@gmail.com', 0, 'male', 61, 170, 88.0, 80.0, 'light', 'Shellfish', 'Type 2 diabetes on insulin. Watch carbs at dinner.', ['log' => .9, 'mu' => 1.04, 'sd' => .09, 'wkend' => 1.15, 'water' => .85, 'prot' => .9, 'trend' => -0.2, 'snack' => .5]],
        ['Hülya Koçak', 'hulyakocak.78@gmail.com', 0, 'female', 47, 159, 84.0, 72.0, 'sedentary', 'Gluten', 'Menopause; knee pain limits walking.', ['log' => .85, 'mu' => 1.0, 'sd' => .10, 'wkend' => 1.2, 'water' => .7, 'prot' => .7, 'trend' => -0.15, 'snack' => .5]],
        ['Serkan Yavuz', 'serkanyavuz89@gmail.com', 0, 'male', 35, 179, 98.0, 86.0, 'moderate', null, 'Sales rep; frequent business lunches.', ['log' => .78, 'mu' => 1.15, 'sd' => .15, 'wkend' => 1.25, 'water' => .65, 'prot' => 1.0, 'trend' => -0.1, 'snack' => .7]],
        ['Kemal Bulut', 'kemalbulut70@gmail.com', 0, 'male', 55, 176, 109.0, 95.0, 'sedentary', 'Peanuts', 'Sleep apnoea; recently started CPAP.', ['log' => .65, 'mu' => 1.08, 'sd' => .14, 'wkend' => 1.2, 'water' => .6, 'prot' => .9, 'trend' => -0.15, 'snack' => .7, 'gap' => 4]],
        ['Ebru Karaca', 'ebru.karaca83@gmail.com', 0, 'female', 42, 166, 77.0, 68.0, 'light', null, 'Vegetarian.', ['log' => .97, 'mu' => .97, 'sd' => .06, 'wkend' => 1.02, 'water' => 1.0, 'prot' => .95, 'trend' => -0.45, 'snack' => .5]],
        ['Selin Aydın', 'selinaydin.98@gmail.com', 1, 'female', 25, 163, 58.0, 55.0, 'moderate', null, 'Post-partum, breastfeeding: keep energy above 1800 kcal.', ['log' => .95, 'mu' => .98, 'sd' => .07, 'wkend' => 1.0, 'water' => 1.0, 'prot' => 1.0, 'trend' => -0.2, 'snack' => .6]],
        ['Emre Çelik', 'emrecelik66@gmail.com', 1, 'male', 58, 174, 92.0, 82.0, 'light', 'Shellfish, sesame', 'Hypertension: sodium < 2000 mg/day.', ['log' => .88, 'mu' => 1.05, 'sd' => .1, 'wkend' => 1.15, 'water' => .9, 'prot' => .95, 'trend' => -0.3, 'snack' => .4]],
        ['Deniz Koç', 'denizkoc84@gmail.com', 1, 'other', 41, 169, 73.0, 67.0, 'moderate', null, 'Vegetarian (eats fish).', ['log' => .6, 'mu' => 1.08, 'sd' => .15, 'wkend' => 1.1, 'water' => .65, 'prot' => .8, 'trend' => -0.1, 'snack' => .5, 'gap' => 4]],
        ['Fatma Yılmaz', 'fatmayilmaz.61@gmail.com', 1, 'female', 63, 158, 71.0, 65.0, 'sedentary', null, 'Osteoporosis: prioritise calcium and protein.', ['log' => .92, 'mu' => .97, 'sd' => .08, 'wkend' => 1.0, 'water' => .85, 'prot' => .98, 'trend' => -0.25, 'snack' => .5]],
        ['Cem Özdemir', 'cem.ozdemir.fit@gmail.com', 1, 'male', 27, 185, 72.0, 78.0, 'active', null, 'Gym four times a week; wants lean mass.', ['log' => .95, 'mu' => 1.0, 'sd' => .08, 'wkend' => 1.0, 'water' => 1.0, 'prot' => 1.15, 'trend' => 0.25, 'snack' => .8]],
        ['Damla Aktaş', 'damlaaktas02@gmail.com', 1, 'female', 23, 164, 52.0, 56.0, 'moderate', null, 'Underweight; rebuilding regular meals.', ['log' => .9, 'mu' => .92, 'sd' => .10, 'wkend' => 1.0, 'water' => .9, 'prot' => .85, 'trend' => 0.15, 'snack' => .6]],
        ['Tolga Aslan', 'tolgaaslan.bike@gmail.com', 1, 'male', 33, 183, 86.0, 80.0, 'active', null, 'Amateur cyclist; long rides at weekends.', ['log' => .93, 'mu' => 1.0, 'sd' => .07, 'wkend' => 1.05, 'water' => 1.05, 'prot' => 1.1, 'trend' => -0.3, 'snack' => .6]],
        ['Nur Tekin', 'nurtekin57@gmail.com', 1, 'female', 68, 155, 66.0, 62.0, 'sedentary', 'Lactose', 'Osteopenia; lives alone and cooks small portions.', ['log' => .88, 'mu' => .9, 'sd' => .08, 'wkend' => 1.0, 'water' => .65, 'prot' => .78, 'trend' => -0.15, 'snack' => .4]],
    ];

    public function run(): void
    {
        mt_srand(20261204);
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        $today = CarbonImmutable::today();
        $password = Hash::make('password');

        app(AchievementService::class)->ensureCatalog();

        /* --------------------------------------------------------- staff */
        User::create([
            'name' => 'Platform Admin', 'email' => 'admin@nutricare.test', 'password' => $password, 'role' => 'admin',
            'status' => 'active', 'email_verified_at' => now(), 'last_login_at' => now()->subHours(3),
        ]);

        $doctors = [
            $this->nutritionist('Dr. Elif Yalçın', 'doctor@nutricare.test', $password, [
                'license_number' => 'TR-DYT-2014-08812', 'specialization' => 'Clinical nutrition & weight management',
                'title' => 'Registered Dietitian, MSc', 'clinic_name' => 'Moda Nutrition Clinic', 'clinic_address' => 'Moda Cd. 112, Kadıköy, İstanbul',
                'bio' => "Clinical dietitian with ten years of experience in obesity and type 2 diabetes care. I build meal plans around food people already eat (including restaurant meals) and use weekly check-ins to adjust targets.\n\nI work with adults on weight loss, insulin resistance and post-bariatric nutrition.",
                'specializations' => ['Weight management', 'Type 2 diabetes', 'Mediterranean diet', 'Eating out'],
                'qualifications' => [['degree' => 'MSc Clinical Nutrition', 'institution' => 'Hacettepe University', 'year' => 2014], ['degree' => 'BSc Nutrition & Dietetics', 'institution' => 'Ankara University', 'year' => 2011]],
                'consultation_hours' => $this->hours(['mon', 'tue', 'wed', 'thu', 'fri'], '09:00', '17:30'),
            ]),
            $this->nutritionist('Dr. Kerem Aksoy', 'doctor2@nutricare.test', $password, [
                'license_number' => 'TR-DYT-2017-11420', 'specialization' => 'Sports & cardiometabolic nutrition',
                'title' => 'Sports Dietitian, PhD', 'clinic_name' => 'Ege Performance Center', 'clinic_address' => 'Alsancak, İzmir',
                'bio' => 'Sports dietitian working with recreational athletes and patients with hypertension. Research interest: personalised meal recommendations.',
                'specializations' => ['Sports nutrition', 'Hypertension', 'Body composition'],
                'qualifications' => [['degree' => 'PhD Nutrition Sciences', 'institution' => 'Ege University', 'year' => 2019]],
                'consultation_hours' => $this->hours(['mon', 'wed', 'fri', 'sat'], '10:00', '18:00'),
            ]),
        ];

        /* ------------------------------------------------------ patients */
        $zones = app(ZoneEngine::class);
        foreach (self::PATIENTS as $i => [$name, $email, $doc, $gender, $age, $height, $start, $target, $activity, $allergies, $notes, $b]) {
            $doctor = $doctors[$doc];

            $patient = User::create([
                'name' => $name, 'email' => $email, 'password' => $password, 'role' => 'patient',
                'status' => 'active', 'email_verified_at' => now(), 'phone' => '+90 5'.mt_rand(30, 59).' '.mt_rand(100, 999).' '.mt_rand(10, 99).' '.mt_rand(10, 99),
                'created_at' => $today->subDays(self::DAYS + 5), 'last_login_at' => $today->subHours(mt_rand(2, 40)),
            ]);
            $patient->patientProfile()->create([
                'nutritionist_id' => $doctor->id, 'age' => $age, 'gender' => $gender, 'height_cm' => $height,
                'starting_weight_kg' => $start, 'current_weight_kg' => $start, 'target_weight_kg' => $target,
                'activity_level' => $activity, 'allergies' => $allergies, 'dietary_notes' => $notes,
            ]);
            $patient->load('patientProfile');

            // Goal history: an initial goal, revised 14 days ago.
            $base = app(AccountService::class)->starterGoals($patient->patientProfile, $doctor);
            $patient->goals()->create(array_merge($base, [
                'calories' => $base['calories'] + 150, 'is_active' => false, 'effective_from' => $today->subDays(self::DAYS + 4),
                'notes' => 'Initial plan after first consultation.',
            ]));
            $goal = $patient->goals()->create(array_merge($base, [
                'effective_from' => $today->subDays(14), 'notes' => 'Revised after two-week review: tighter dinner target.',
                'meal_split' => ['breakfast' => 0.25, 'lunch' => 0.35, 'dinner' => 0.30, 'snack' => 0.10],
            ]));

            $this->seedHistory($patient, $goal, $b, $today, $zones);
            $this->seedWeights($patient, $start, $b, $today);
            $patient->patientProfile->update([
                'last_meal_logged_at' => $patient->meals()->max('logged_at'),
                'current_weight_kg' => $patient->weightEntries()->orderByDesc('recorded_on')->value('weight_kg'),
            ]);

            $this->seedChat($patient, $doctor, $today, $i);
        }

        /* --------------------------------------------- achievements */
        $service = app(AchievementService::class);
        User::role('patient')->with('patientProfile')->get()->each(function (User $p) use ($service, $today) {
            foreach ($service->earnedCodes($p) as $k => $code) {
                $a = Achievement::where('code', $code)->first();
                $p->achievements()->syncWithoutDetaching([$a->id => ['awarded_at' => $today->subDays(max(0, 20 - $k * 3))->setTime(19, 30)]]);
            }
        });
        $ayse = User::where('email', 'ayse.demir87@gmail.com')->first();
        $zeynep = User::where('email', 'zeynepkaya.run@gmail.com')->first();
        $service->grantCustom($ayse, $doctors[0], 'Consistency Champion', 'Logged every main meal for two weeks.', 'trophy', 'amber', 'Fantastic work. Keep it going!');
        $service->grantCustom($zeynep, $doctors[0], 'Race-Ready Fuel', 'Nailed carb timing before long runs.', 'flame', 'rose', null);

        /* -------------------------------------------- notifications */
        foreach ($doctors as $doctor) {
            $patients = User::patientsOf($doctor->id)->get();
            $batch = (string) Str::uuid();
            foreach ($patients as $p) {
                PushNotification::create([
                    'patient_id' => $p->id, 'sender_id' => $doctor->id, 'batch_id' => $batch,
                    'title' => 'Weekend tip', 'body' => 'Eating out this weekend? Scan the menu QR and check the plate zone before you order.',
                    'action_route' => 'meal_log', 'status' => 'stored', 'error' => 'No registered device token.',
                    'created_at' => $today->subDays(6)->setTime(17, 0), 'read_at' => mt_rand(0, 1) ? $today->subDays(6)->setTime(18, 12) : null,
                ]);
            }
            PushNotification::create([
                'patient_id' => $patients->first()->id, 'sender_id' => $doctor->id, 'title' => 'Your goals were updated',
                'body' => 'I have adjusted your dinner target. Open the app to see the new numbers.', 'action_route' => 'goal_update',
                'status' => 'stored', 'error' => 'No registered device token.', 'created_at' => $today->subDays(14)->setTime(10, 5),
            ]);
        }

        $this->call(RestaurantSeeder::class);
    }

    /* ================================================================== */

    private function nutritionist(string $name, string $email, string $password, array $profile): User
    {
        $u = User::create([
            'name' => $name, 'email' => $email, 'password' => $password, 'role' => 'nutritionist', 'status' => 'active',
            'email_verified_at' => now(), 'phone' => '+90 212 555 '.mt_rand(10, 99).' '.mt_rand(10, 99), 'last_login_at' => now()->subHours(mt_rand(1, 20)),
            'password_changed_at' => now()->subDays(40),
        ]);
        $u->nutritionistProfile()->create($profile);

        return $u;
    }

    private function hours(array $days, string $from, string $to): array
    {
        return collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->map(fn ($d) => ['day' => $d, 'enabled' => in_array($d, $days, true), 'from' => $from, 'to' => $to])
            ->all();
    }

    private function seedHistory(User $patient, PatientGoal $goal, array $b, CarbonImmutable $today, ZoneEngine $zones): void
    {
        $allergy = $patient->patientProfile->allergyKeywords();
        $gap = $b['gap'] ?? 0;
        $meals = $water = $activity = [];
        $times = ['breakfast' => [7, 9], 'lunch' => [12, 14], 'dinner' => [18, 21], 'snack' => [15, 17]];

        for ($d = self::DAYS - 1; $d >= 0; $d--) {
            $day = $today->subDays($d);
            if ($d < $gap) {
                continue;
            }
            $weekend = $day->isWeekend();
            // Logging fades a little for low-adherence patients in the last week
            $logP = $b['log'] - ($d < 7 && $b['log'] < .8 ? .2 : 0);

            foreach (['breakfast', 'lunch', 'dinner', 'snack'] as $type) {
                if ($d === 0 && $type === 'dinner') {
                    continue; // today's dinner not eaten yet
                }
                if ($type === 'snack' ? $this->rand() > $b['snack'] : $this->rand() > $logP) {
                    continue;
                }
                $dish = $this->pickDish($type, $b['log']);
                $target = $goal->calories * $goal->meal_split[$type];
                $mult = max(.45, $this->gauss($b['mu'], $b['sd'])) * ($weekend ? $b['wkend'] : 1);
                $f = $target * $mult / $dish[1];
                if ($type === 'snack') {
                    $f = max(.5, min(1.4, $f));
                }
                $n = [
                    'calories' => (int) round($dish[1] * $f),
                    'protein_g' => round($dish[2] * $f * $b['prot'], 1),
                    'carbs_g' => round($dish[3] * $f, 1),
                    'fat_g' => round($dish[4] * $f, 1),
                ];
                $title = $dish[0];
                $eval = $zones->evaluate($n, $type, $goal, $allergy, null, $title);
                $at = $day->setTime(mt_rand(...$times[$type]), mt_rand(0, 59));
                if ($at->isFuture()) {
                    continue; // today's later meals have not happened yet
                }
                $meals[] = $n + [
                    'patient_id' => $patient->id, 'meal_type' => $type, 'logged_at' => $at, 'title' => $title,
                    'fiber_g' => round($dish[5] * $f, 1), 'sodium_mg' => (int) round($dish[6] * $f),
                    'items' => json_encode([['name' => $title, 'portion' => $f > 1.15 ? 'large' : ($f < .85 ? 'small' : 'regular'), 'quantity' => round($f, 2), 'calories' => $n['calories']]]),
                    'source' => $this->rand() < .45 ? 'qr_menu' : ($this->rand() < .5 ? 'photo' : 'manual'),
                    'zone' => $eval['zone'], 'zone_reasons' => json_encode($eval['reasons']),
                    'created_at' => $at, 'updated_at' => $at,
                ];
            }

            $ml = (int) (round(max(.2, $this->gauss($b['water'], .15)) * $goal->water_ml / 250) * 250);
            $water[] = ['patient_id' => $patient->id, 'logged_on' => $day->toDateString(), 'amount_ml' => $ml, 'created_at' => $day->setTime(20, 0), 'updated_at' => $day->setTime(20, 0)];

            if ($this->rand() < ($b['log'] > .9 ? .6 : .3)) {
                $activity[] = ['patient_id' => $patient->id, 'performed_on' => $day->toDateString(), 'activity_type' => ['walking', 'running', 'cycling', 'pilates', 'swimming'][mt_rand(0, 4)], 'duration_min' => mt_rand(3, 12) * 5, 'created_at' => $day, 'updated_at' => $day];
            }
        }

        DB::table('meal_logs')->insert($meals);
        DB::table('water_logs')->insert($water);
        if ($activity) {
            DB::table('activity_logs')->insert($activity);
        }
    }

    /** Adherent patients more often choose the leaner of a few options on the menu. */
    private function pickDish(string $type, float $adherence): array
    {
        $options = self::DISHES[$type];
        $k = $adherence >= .9 ? 3 : ($adherence >= .8 ? 2 : 1);
        $picks = [];
        for ($j = 0; $j < $k; $j++) {
            $picks[] = $options[array_rand($options)];
        }
        usort($picks, fn ($a, $b) => ($a[4] * 9 / $a[1]) <=> ($b[4] * 9 / $b[1]));

        return $picks[0];
    }

    private function seedWeights(User $patient, float $start, array $b, CarbonImmutable $today): void
    {
        $rows = [];
        $w = $start;
        for ($d = self::DAYS + 4; $d >= 0; $d -= mt_rand(2, 3)) {
            $perDay = $b['trend'] / 7;
            if (($b['plateau'] ?? false) && $d < 18) {
                $perDay = 0;
            }
            $w += $perDay * 2.5 + $this->gauss(0, .15);
            $rows[] = ['patient_id' => $patient->id, 'recorded_on' => $today->subDays($d)->toDateString(), 'weight_kg' => round($w, 1), 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('weight_entries')->insert($rows);
    }

    private function seedChat(User $patient, User $doctor, CarbonImmutable $today, int $i): void
    {
        $first = explode(' ', $patient->name)[0];
        $threads = [
            [[0, "Hi {$first}, welcome! I've set your meal targets. Try to log every main meal this week, even when eating out."], [1, 'Thanks! The QR menu scan is really handy at the office canteen.'], [0, 'Great. Aim for green plates at lunch; if a plate turns yellow, check the suggestion before ordering.'], [1, 'Lunch today was green 🎉'], [0, 'Well done! Keep the same pattern tomorrow.']],
            [[1, 'I had a family dinner on Saturday and went way over.'], [0, 'That happens. One meal does not undo a week. Did you notice the weekend pattern in your log?'], [1, 'Yes, weekends are hard for me.'], [0, 'Let\'s plan it: pick the grilled option and skip the bread basket. I\'ll check in Monday.']],
            [[0, 'Your protein has been a bit low this week. Could you add eggs or yoghurt at breakfast?'], [1, 'Sure, I usually just have tea and simit.'], [0, 'Try menemen or çılbır a few days a week. I attached a short list of high-protein breakfasts.'], [1, 'Got it, thank you!']],
        ];
        $conv = Conversation::create(['nutritionist_id' => $doctor->id, 'patient_id' => $patient->id]);
        $msgs = $threads[$i % 3];
        $t = $today->subDays(mt_rand(1, 6))->setTime(9, mt_rand(0, 59));
        foreach ($msgs as $k => [$who, $body]) {
            $t = $t->addMinutes(mt_rand(6, 240));
            $isLast = $k === count($msgs) - 1;
            $conv->messages()->create([
                'sender_id' => $who === 0 ? $doctor->id : $patient->id,
                'body' => $body,
                // leave the patient's last message unread for some threads
                'read_at' => ($isLast && $who === 1 && $i % 2 === 0) ? null : $t->addMinutes(5),
                'created_at' => $t, 'updated_at' => $t,
            ]);
        }
        $conv->update(['last_message_at' => $t]);
    }

    private function rand(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private function gauss(float $mu, float $sd): float
    {
        $u = max(1e-9, $this->rand());
        $v = $this->rand();

        return $mu + $sd * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }
}
