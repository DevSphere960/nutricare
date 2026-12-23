<?php

/*
|--------------------------------------------------------------------------
| QR menu & restaurant module
|--------------------------------------------------------------------------
| Reference data that is aligned with Codex CXG 2-1985 / CXS 1-1985,
| EU Regulation 1169/2011 and the Turkish Food Codex labelling regulation
| (TGK Gıda Etiketleme ve Tüketicileri Bilgilendirme Yönetmeliği).
| See docs/QR_MENU_IMPLEMENTATION_PLAN.md, section 2.
*/

return [

    'locales' => ['tr', 'en'],

    /*
     * The 14 allergens of EU 1169/2011 Annex II, identical in TGK; this list covers
     * the Codex CXS 1-1985 priority allergens. `match` holds lower-case words in both
     * languages used to link a patient's free-text allergy notes to a code. A note matches
     * when one of its words starts with a match word, so Turkish stems ("fındı", "fıstı")
     * also catch suffixed and softened forms (fındığa, fıstığı).
     */
    'allergens' => [
        'gluten' => ['en' => 'Cereals containing gluten', 'tr' => 'Gluten içeren tahıllar', 'match' => ['gluten', 'glüten', 'wheat', 'buğday', 'barley', 'arpa', 'rye', 'çavdar', 'oat', 'yulaf', 'spelt', 'celiac', 'coeliac', 'çölyak']],
        'crustaceans' => ['en' => 'Crustaceans', 'tr' => 'Kabuklular', 'match' => ['crustacean', 'kabuklu', 'shrimp', 'karides', 'prawn', 'crab', 'yengeç', 'yengec', 'lobster', 'ıstakoz']],
        'eggs' => ['en' => 'Eggs', 'tr' => 'Yumurta', 'match' => ['egg', 'yumurta']],
        'fish' => ['en' => 'Fish', 'tr' => 'Balık', 'match' => ['fish', 'balık', 'balığ', 'salmon', 'somon', 'tuna', 'anchovy', 'hamsi']],
        'peanuts' => ['en' => 'Peanuts', 'tr' => 'Yer fıstığı', 'match' => ['peanut', 'yer fıstı', 'yerfıstı', 'fıstı']],
        'soy' => ['en' => 'Soybeans', 'tr' => 'Soya', 'match' => ['soy', 'soya']],
        'milk' => ['en' => 'Milk (incl. lactose)', 'tr' => 'Süt (laktoz dahil)', 'match' => ['milk', 'süt', 'lactose', 'laktoz', 'dairy', 'cheese', 'peynir', 'yogurt', 'yoğurt', 'butter', 'tereyağ', 'cream', 'krema', 'kaymak']],
        'nuts' => ['en' => 'Tree nuts', 'tr' => 'Sert kabuklu meyveler', 'match' => ['tree nut', 'nut', 'hazelnut', 'fındı', 'walnut', 'ceviz', 'almond', 'badem', 'pistachio', 'antep fıstı', 'fıstı', 'cashew', 'kaju', 'kajü', 'pecan', 'macadamia', 'kuruyemiş']],
        'celery' => ['en' => 'Celery', 'tr' => 'Kereviz', 'match' => ['celery', 'kereviz']],
        'mustard' => ['en' => 'Mustard', 'tr' => 'Hardal', 'match' => ['mustard', 'hardal']],
        'sesame' => ['en' => 'Sesame', 'tr' => 'Susam', 'match' => ['sesame', 'susam', 'tahini', 'tahin']],
        'sulphites' => ['en' => 'Sulphites (>10 mg/kg)', 'tr' => 'Sülfitler (>10 mg/kg)', 'match' => ['sulphite', 'sulfite', 'sülfit', 'sulfur dioxide', 'kükürt dioksit']],
        'lupin' => ['en' => 'Lupin', 'tr' => 'Acı bakla', 'match' => ['lupin', 'acı bakla', 'termiye']],
        'molluscs' => ['en' => 'Molluscs', 'tr' => 'Yumuşakçalar', 'match' => ['mollusc', 'mollusk', 'yumuşakça', 'mussel', 'midye', 'squid', 'kalamar', 'octopus', 'ahtapot', 'oyster', 'istiridye']],
    ],

    'dietary_tags' => [
        'vegetarian' => ['en' => 'Vegetarian', 'tr' => 'Vejetaryen'],
        'vegan' => ['en' => 'Vegan', 'tr' => 'Vegan'],
        'halal' => ['en' => 'Halal', 'tr' => 'Helal'],
        'gluten_free' => ['en' => 'Gluten-free', 'tr' => 'Glutensiz'],
        'spicy' => ['en' => 'Spicy', 'tr' => 'Acılı'],
    ],

    'nutrition_sources' => [
        'lab_analysis' => ['en' => 'Laboratory analysis', 'tr' => 'Laboratuvar analizi'],
        'recipe_calculation' => ['en' => 'Calculated from the recipe', 'tr' => 'Tariften hesaplandı'],
        'supplier_label' => ['en' => 'Supplier label', 'tr' => 'Tedarikçi etiketi'],
        'estimate' => ['en' => 'Estimate', 'tr' => 'Tahmini'],
    ],

    /* EU 1169/2011 Annex XIV energy conversion factors (kcal per g); the Codex factors are the same. */
    'energy_factors' => ['protein_g' => 4, 'carbs_g' => 4, 'fat_g' => 9, 'fiber_g' => 2],

    /*
     * Declared energy may differ from the Atwater estimate by this fraction before a warning is
     * shown; differences below `energy_tolerance_kcal` are ignored (tea, coffee, small sides).
     */
    'energy_tolerance' => 0.15,
    'energy_tolerance_kcal' => 10,

    /* Salt = sodium x 2.5 (EU 1169/2011 Annex I, point 11). */
    'salt_per_sodium' => 2.5,

    /* A vitamin or mineral is shown when it reaches 15 % of its NRV per 100 g or per portion (Annex XIII, Part A, point 2). */
    'significant_nrv_share' => 0.15,

    /* The public menu counts at most one scan per visitor and QR code in this window. */
    'scan_dedupe_minutes' => 30,

    /*
     * Public-menu filters. They borrow the conditions of the EU 1169/2011 / Reg. 1924/2006 claims
     * ("high protein": >= 20 % of energy from protein; "low salt": <= 0.3 g salt per 100 g),
     * but the menu presents them as filters, not as nutrition claims.
     */
    'filters' => ['protein_energy_share' => 0.20, 'low_salt_g_per_100g' => 0.3],
];
