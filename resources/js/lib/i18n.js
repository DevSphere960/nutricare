import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/*
 * Interface strings of the restaurant dashboard and the customer QR menu (Turkish and English).
 * The admin and clinic areas stay in English. Server messages (flash, validation) come from lang/.
 */
const messages = {
    tr: {
        nav: { workspace: 'Restoran paneli', overview: 'Genel bakış', menu: 'Menü', qr: 'QR kodlar', settings: 'Restoran bilgileri', section_menu: 'QR menü', section_account: 'Hesap', sign_out: 'Çıkış yap', open_menu: 'Menüyü aç' },
        common: { save: 'Kaydet', cancel: 'Vazgeç', delete: 'Sil', edit: 'Düzenle', add: 'Ekle', close: 'Kapat', back: 'Geri', optional: 'isteğe bağlı', turkish: 'Türkçe', english: 'İngilizce', yes: 'Evet', no: 'Hayır', search: 'Ara', none: 'Yok', saving: 'Kaydediliyor…', confirm: 'Onayla', all: 'Tümü' },
        dash: {
            title: 'Genel bakış', subtitle: 'Menünüzün durumu, QR okutmaları ve NutriCare danışanlarının tercihleri.',
            declaration_title: 'Menünüz henüz yayında değil',
            declaration_text: 'Besin değeri ve alerjen bilgilerinin doğruluğundan işletmeniz sorumludur. Menünüzün yayınlanması için bu beyanı onaylayın.',
            declaration_cta: 'Beyanı incele ve onayla',
            plan_expired: 'Abonelik süreniz doldu. Menünüz müşterilere kapalı; yöneticinizle iletişime geçin.',
            live: 'Menünüz yayında', dishes: 'Yemekler', dishes_note: ':n tanesi menüde gösteriliyor', quality: 'Veri kalitesi', quality_note: 'İngilizce adı olan ve enerji kontrolünden geçen yemekler',
            scans: 'QR okutma (7 gün)', scans_note: '30 günde :n · web :w · uygulama :a', meals: 'Kaydedilen öğün (30 gün)', meals_note: 'NutriCare danışanları tarafından',
            scans_chart: 'Günlük QR okutma', scans_chart_sub: 'Son 14 gün', top: 'En çok kaydedilen yemekler', top_sub: 'Son 30 gün · yalnızca sayılar, kişi bilgisi yok', top_empty: 'Henüz kayıt yok',
            issues: 'Kontrol edilmesi gerekenler', issues_empty: 'Her şey yolunda. Tüm yemeklerde iki dil ve tutarlı enerji değeri var.',
            issue_energy: 'Enerji, makrolardan hesaplanan değerden %:pct farklı', issue_english: 'İngilizce ad eksik', more_issues: 've :n yemek daha',
            add_dish: 'Yemek ekle',
        },
        menu: {
            title: 'Menü', subtitle: 'Ana kategoriler, alt kategoriler ve yemekler. Sıralamayı oklarla değiştirin.',
            add_category: 'Ana kategori ekle', add_sub: 'Alt kategori', add_dish: 'Yemek ekle', empty: 'Menünüz boş', empty_text: 'Önce bir ana kategori ekleyin (ör. Çorbalar, Ana yemekler), ardından yemeklerinizi girin.',
            category_empty: 'Bu kategoride henüz yemek yok.', hidden: 'Gizli', inactive: 'Pasif', featured: 'Öne çıkan', energy_warning: 'Enerji kontrolü', missing_en: 'EN eksik',
            show: 'Menüde göster', hide: 'Menüde gizle', move_up: 'Yukarı taşı', move_down: 'Aşağı taşı',
            category_new: 'Yeni kategori', category_edit: 'Kategoriyi düzenle', category_parent: 'Üst kategori', category_main: 'Ana kategori (üst kategori yok)', category_name: 'Kategori adı', category_desc: 'Kısa açıklama', category_active: 'Kategori menüde görünsün',
            delete_category: 'Kategoriyi sil?', delete_category_text: 'Kategori kalıcı olarak silinir. Önce içindeki yemekleri ve alt kategorileri taşıyın.',
            kcal_serving: 'kcal / porsiyon',
        },
        item: {
            new: 'Yeni yemek', edit: 'Yemeği düzenle', tab_basics: 'Temel bilgiler', tab_nutrition: 'Besin değerleri', tab_allergens: 'Alerjenler ve etiketler', tab_preview: 'Etiket önizleme',
            name: 'Yemek adı', description: 'Açıklama', contents: 'İçindekiler', contents_hint: 'Karışık yemeklerde bileşenler, ör. "Döner, pide, tereyağı, yoğurt, domates sosu".',
            category: 'Kategori', choose_category: 'Kategori seçin', price: 'Fiyat', serving_g: 'Porsiyon ağırlığı', serving_label: 'Porsiyon adı', serving_label_hint: 'ör. "1 porsiyon", "1 kase"',
            photo: 'Fotoğraf', photo_hint: 'JPG, PNG veya WebP, en fazla 4 MB.', remove_photo: 'Fotoğrafı kaldır', available: 'Menüde göster', featured: 'Öne çıkar',
            nutrition_intro: 'Değerleri servis edildiği hâliyle bir porsiyon için girin. Karışık yemeklerde tüm bileşenlerin toplamını yazın. 100 g değerleri otomatik hesaplanır.',
            mandatory: 'Zorunlu beyan (EU 1169/2011 · TGK · Codex)', optional: 'İsteğe bağlı besin öğeleri', optional_hint: 'Yağ asitleri, nişasta, polioller, vitaminler ve mineraller. Vitamin ve mineraller, BRD\'nin en az %15\'ine ulaştığında etikette gösterilir.',
            energy: 'Enerji', fat: 'Yağ', saturates: 'Doymuş yağ', carbs: 'Karbonhidrat', sugars: 'Şekerler', fibre: 'Lif', protein: 'Protein', salt: 'Tuz', of_which: 'bunun',
            salt_hint: 'Tuz = sodyum × 2,5. Sodyum otomatik hesaplanır (:mg mg).',
            atwater_ok: 'Enerji tutarlı: makrolardan hesaplanan :kcal kcal (%:pct fark).',
            atwater_warn: 'Enerjiyi kontrol edin: protein, yağ, karbonhidrat ve liften hesaplanan değer :kcal kcal (%:pct fark). Kayıt yapılabilir, ancak yemek işaretlenir.',
            per_100: '100 g', per_serving: 'Porsiyon', source: 'Veri kaynağı', source_ref: 'Kaynak açıklaması', source_ref_hint: 'ör. "TürKomp tarif hesaplaması, tarif kartı 12"',
            allergens: 'Alerjenler', allergens_intro: 'Türk Gıda Kodeksi ve AB 1169/2011\'e göre ambalajsız gıdalarda alerjen bilgisi zorunludur. Yemeğin içerdiği alerjenleri seçin.',
            allergen_free: 'Bu yemek 14 alerjenden hiçbirini içermez.', tags: 'Etiketler', updated: 'Besin değerleri son güncelleme: :date',
            delete: 'Yemeği sil?', delete_text: 'Yemek menüden kaldırılır. Daha önce kaydedilmiş öğünler etkilenmez.',
            save: 'Yemeği kaydet', preview_note: 'Müşterilerin menüde göreceği etiket.',
        },
        qr: {
            title: 'QR kodlar', subtitle: 'Her masa, giriş veya paket servis noktası için ayrı bir QR kod oluşturabilirsiniz. Hepsi aynı menüyü açar; okutmalar ayrı sayılır.',
            add: 'QR kod ekle', label: 'Etiket', label_ph: 'ör. Masa 4, Teras, Paket servis', scans: ':n okutma', last: 'Son okutma :when', never: 'Henüz okutulmadı',
            svg: 'SVG indir', png: 'PNG indir', print: 'Masa kartı yazdır', rotate: 'Bağlantıyı yenile', rotate_title: 'Yeni bağlantı oluşturulsun mu?',
            rotate_text: 'Bu QR kodun bağlantısı değişir. Basılı eski kod artık menüyü açmaz; yeni kodu yazdırmanız gerekir.', inactive: 'Pasif', activate: 'Etkinleştir', deactivate: 'Pasifleştir',
            delete_title: 'QR kod silinsin mi?', delete_text: 'Bu kod artık menüyü açmaz.', not_live: 'Menünüz henüz yayında değil; kodlar okutulduğunda menü açılmaz.',
            card_scan: 'Menü ve besin değerleri için okutun', card_scan_en: 'Scan for menu & nutrition', copy: 'Bağlantıyı kopyala', copied: 'Bağlantı kopyalandı',
        },
        settings: {
            title: 'Restoran bilgileri', subtitle: 'Müşterilerin menünün başında gördüğü bilgiler.', profile: 'Profil', description: 'Restoran tanıtımı', hours: 'Çalışma saatleri', hours_ph: 'ör. Her gün 11:00–23:00',
            cuisine: 'Mutfak', address: 'Adres', city: 'Şehir', phone: 'Telefon', email: 'İletişim e-postası', default_locale: 'Menünün varsayılan dili', show_prices: 'Fiyatları menüde göster',
            logo: 'Logo', cover: 'Kapak fotoğrafı', remove: 'Kaldır', upload: 'Yükle', images: 'Görseller', language: 'Panel dili', name_note: 'Restoran adı yönetici tarafından değiştirilir.',
            declaration: 'Veri sorumluluğu beyanı', declaration_body: 'Menüde yayınlanan besin değerleri, alerjen bilgileri ve fiyatlar işletmemiz tarafından sağlanmaktadır. Bu bilgilerin doğruluğundan ve güncel tutulmasından gıda işletmecisi olarak işletmemiz sorumludur (Türk Gıda Kodeksi Gıda Etiketleme ve Tüketicileri Bilgilendirme Yönetmeliği; AB 1169/2011).',
            declaration_accept: 'Okudum, onaylıyorum', declaration_done: ':date tarihinde onaylandı', plan: 'Abonelik', plan_until: ':date tarihine kadar', password: 'Şifre değiştir',
        },
        pub: {
            search: 'Yemek ara', filters: 'Filtreler', exclude: 'Şunları içermesin', diet: 'Beslenme', max_kcal: 'En fazla kcal / porsiyon', any: 'Fark etmez', protein_rich: 'Proteinden zengin', protein_rich_hint: 'Enerjinin en az %20\'si proteinden', low_salt: 'Az tuzlu', low_salt_hint: '100 g\'da en fazla 0,3 g tuz', clear: 'Filtreleri temizle',
            no_results: 'Bu filtrelere uyan yemek yok', per_serving: 'porsiyon', nutrition: 'Besin değerleri', contents: 'İçindekiler', allergens: 'Alerjenler', allergen_free: '14 alerjenden hiçbirini içermez',
            nutrition_title: 'Besin öğeleri', per_100: '100 g', per_portion: 'Porsiyon (:g g)', ri: '%BRD*', ri_note: '*Ortalama bir yetişkin için beslenme referans değeri (8400 kJ / 2000 kcal).',
            declared_by: 'Değerler restoran tarafından beyan edilmiştir · :date', disclaimer: 'Besin değeri ve alerjen bilgileri işletmenin sorumluluğundadır. Alerjiniz varsa siparişten önce personele danışın.',
            add: 'Tabağa ekle', added: 'Tabakta', plate: 'Tabağım', plate_empty: 'Tabağınızı oluşturmak için yemek ekleyin.', plate_hint: 'Sipariş verilmez; yalnızca seçtiğiniz yemeklerin toplam besin değerini gösterir.', plate_total: 'Toplam', of_daily: 'günlük referansın', remove: 'Çıkar', clear_plate: 'Tabağı boşalt',
            sign_in: 'NutriCare ile giriş', sign_in_hint: 'Danışanıysanız kişisel renklerinizi görmek ve öğününüzü kaydetmek için giriş yapın.', signed_in_as: 'Merhaba :name', sign_out: 'Çıkış', my_meals: 'Öğünlerim',
            meal: 'Öğün', meal_breakfast: 'Kahvaltı', meal_lunch: 'Öğle', meal_dinner: 'Akşam', meal_snack: 'Ara öğün', zone_for: ':meal hedefinize göre',
            zone_green: 'Hedefinize uygun', zone_yellow: 'Biraz fazla', zone_red: 'Hedefin üzerinde', allergy_alert: 'Alerjinizle eşleşiyor: :list',
            log: 'Öğünüme kaydet', logging: 'Kaydediliyor…', logged_zone: 'Öğün kaydedildi', plate_zone: 'Tabağınızın rengi', staff_note: 'Personel hesabıyla giriş yaptınız; menüyü müşteri gibi görüyorsunuz.',
            closed: 'Menü şu anda kullanılamıyor.', open_app: 'NutriCare uygulaması', fits_me: 'Yalnızca bana uygun olanlar (yeşil, alerjen yok)', hours: 'Çalışma saatleri', featured: 'Önerilen', menu: 'Menü', language: 'Dil',
            login_title: 'Danışan girişi', login_text: 'NutriCare mobil uygulamasındaki e-posta ve şifrenizle giriş yapın.', email: 'E-posta', password: 'Şifre', remember: 'Bu cihazda oturumum açık kalsın', login: 'Giriş yap', back_to_menu: 'Menüye dön', staff_login: 'Restoran veya klinik çalışanı mısınız? Panele giriş yapın.',
            home_title: 'QR menü öğünlerim', home_text: 'Bir restoranın masasındaki QR kodu okutun; menü burada açılır.', recent_restaurants: 'Son ziyaret ettiğiniz restoranlar', recent_meals: 'QR menüden kaydedilen öğünler', no_meals: 'Henüz QR menüden öğün kaydetmediniz.',
        },
    },
    en: {
        nav: { workspace: 'Restaurant dashboard', overview: 'Overview', menu: 'Menu', qr: 'QR codes', settings: 'Restaurant details', section_menu: 'QR menu', section_account: 'Account', sign_out: 'Sign out', open_menu: 'Open menu' },
        common: { save: 'Save', cancel: 'Cancel', delete: 'Delete', edit: 'Edit', add: 'Add', close: 'Close', back: 'Back', optional: 'optional', turkish: 'Turkish', english: 'English', yes: 'Yes', no: 'No', search: 'Search', none: 'None', saving: 'Saving…', confirm: 'Confirm', all: 'All' },
        dash: {
            title: 'Overview', subtitle: 'The state of your menu, QR scans and what NutriCare patients choose.',
            declaration_title: 'Your menu is not live yet',
            declaration_text: 'Your business is responsible for the accuracy of nutrition and allergen information. Accept this declaration to publish your menu.',
            declaration_cta: 'Review and accept the declaration',
            plan_expired: 'Your subscription has ended. Customers cannot open your menu; please contact your administrator.',
            live: 'Your menu is live', dishes: 'Dishes', dishes_note: ':n shown on the menu', quality: 'Data quality', quality_note: 'Dishes with an English name that pass the energy check',
            scans: 'QR scans (7 days)', scans_note: ':n in 30 days · web :w · app :a', meals: 'Meals logged (30 days)', meals_note: 'by NutriCare patients',
            scans_chart: 'QR scans per day', scans_chart_sub: 'Last 14 days', top: 'Most logged dishes', top_sub: 'Last 30 days · counts only, no personal data', top_empty: 'No meals logged yet',
            issues: 'Needs checking', issues_empty: 'All good. Every dish has both languages and a consistent energy value.',
            issue_energy: 'Energy is :pct% away from the value calculated from the macros', issue_english: 'English name missing', more_issues: 'and :n more dishes',
            add_dish: 'Add dish',
        },
        menu: {
            title: 'Menu', subtitle: 'Main categories, sub-categories and dishes. Use the arrows to change the order.',
            add_category: 'Add main category', add_sub: 'Sub-category', add_dish: 'Add dish', empty: 'Your menu is empty', empty_text: 'Add a main category first (e.g. Soups, Main courses), then enter your dishes.',
            category_empty: 'No dishes in this category yet.', hidden: 'Hidden', inactive: 'Inactive', featured: 'Featured', energy_warning: 'Energy check', missing_en: 'EN missing',
            show: 'Show on menu', hide: 'Hide from menu', move_up: 'Move up', move_down: 'Move down',
            category_new: 'New category', category_edit: 'Edit category', category_parent: 'Parent category', category_main: 'Main category (no parent)', category_name: 'Category name', category_desc: 'Short description', category_active: 'Show this category on the menu',
            delete_category: 'Delete this category?', delete_category_text: 'The category is deleted. Move its dishes and sub-categories first.',
            kcal_serving: 'kcal / serving',
        },
        item: {
            new: 'New dish', edit: 'Edit dish', tab_basics: 'Basics', tab_nutrition: 'Nutrition', tab_allergens: 'Allergens & tags', tab_preview: 'Label preview',
            name: 'Dish name', description: 'Description', contents: 'Contents', contents_hint: 'For mixed dishes, the components, e.g. "Döner, pide, butter, yogurt, tomato sauce".',
            category: 'Category', choose_category: 'Choose a category', price: 'Price', serving_g: 'Serving weight', serving_label: 'Serving name', serving_label_hint: 'e.g. "1 portion", "1 bowl"',
            photo: 'Photo', photo_hint: 'JPG, PNG or WebP, up to 4 MB.', remove_photo: 'Remove photo', available: 'Show on menu', featured: 'Feature',
            nutrition_intro: 'Enter the values for one serving as served. For mixed dishes, enter the total of all components. Values per 100 g are calculated for you.',
            mandatory: 'Mandatory declaration (EU 1169/2011 · TGK · Codex)', optional: 'Optional nutrients', optional_hint: 'Fatty acids, starch, polyols, vitamins and minerals. Vitamins and minerals appear on the label when they reach at least 15% of the NRV.',
            energy: 'Energy', fat: 'Fat', saturates: 'Saturates', carbs: 'Carbohydrate', sugars: 'Sugars', fibre: 'Fibre', protein: 'Protein', salt: 'Salt', of_which: 'of which',
            salt_hint: 'Salt = sodium × 2.5. Sodium is calculated for you (:mg mg).',
            atwater_ok: 'Energy is consistent: :kcal kcal calculated from the macros (:pct% apart).',
            atwater_warn: 'Check the energy: protein, fat, carbohydrate and fibre add up to :kcal kcal (:pct% apart). You can still save, but the dish is flagged.',
            per_100: 'Per 100 g', per_serving: 'Per serving', source: 'Data source', source_ref: 'Source details', source_ref_hint: 'e.g. "TürKomp recipe calculation, recipe card 12"',
            allergens: 'Allergens', allergens_intro: 'Under the Turkish Food Codex and EU 1169/2011, allergen information is mandatory for non-prepacked food. Select every allergen this dish contains.',
            allergen_free: 'This dish contains none of the 14 allergens.', tags: 'Tags', updated: 'Nutrition last updated: :date',
            delete: 'Delete this dish?', delete_text: 'The dish is removed from the menu. Meals already logged are not affected.',
            save: 'Save dish', preview_note: 'The label customers see on the menu.',
        },
        qr: {
            title: 'QR codes', subtitle: 'Create a QR code per table, entrance or takeaway counter. All open the same menu; scans are counted separately.',
            add: 'Add QR code', label: 'Label', label_ph: 'e.g. Table 4, Terrace, Takeaway', scans: ':n scans', last: 'Last scan :when', never: 'Not scanned yet',
            svg: 'Download SVG', png: 'Download PNG', print: 'Print table card', rotate: 'New link', rotate_title: 'Generate a new link?',
            rotate_text: 'This QR code gets a new link. The old printed code stops opening your menu, so you need to print the new one.', inactive: 'Inactive', activate: 'Activate', deactivate: 'Deactivate',
            delete_title: 'Delete this QR code?', delete_text: 'The code will no longer open your menu.', not_live: 'Your menu is not live yet; scanning a code does not open the menu.',
            card_scan: 'Menü ve besin değerleri için okutun', card_scan_en: 'Scan for menu & nutrition', copy: 'Copy link', copied: 'Link copied',
        },
        settings: {
            title: 'Restaurant details', subtitle: 'What customers see at the top of your menu.', profile: 'Profile', description: 'About the restaurant', hours: 'Opening hours', hours_ph: 'e.g. Daily 11:00–23:00',
            cuisine: 'Cuisine', address: 'Address', city: 'City', phone: 'Phone', email: 'Contact email', default_locale: 'Default menu language', show_prices: 'Show prices on the menu',
            logo: 'Logo', cover: 'Cover photo', remove: 'Remove', upload: 'Upload', images: 'Images', language: 'Dashboard language', name_note: 'The restaurant name is changed by the administrator.',
            declaration: 'Data responsibility declaration', declaration_body: 'The nutrition values, allergen information and prices published on the menu are provided by our business. As the food business operator, we are responsible for their accuracy and for keeping them up to date (Turkish Food Codex Regulation on Food Labelling and Consumer Information; EU 1169/2011).',
            declaration_accept: 'I have read and accept this', declaration_done: 'Accepted on :date', plan: 'Subscription', plan_until: 'until :date', password: 'Change password',
        },
        pub: {
            search: 'Search dishes', filters: 'Filters', exclude: 'Must not contain', diet: 'Diet', max_kcal: 'Max kcal per serving', any: 'Any', protein_rich: 'Protein-rich', protein_rich_hint: 'At least 20% of energy from protein', low_salt: 'Low salt', low_salt_hint: 'At most 0.3 g salt per 100 g', clear: 'Clear filters',
            no_results: 'No dishes match these filters', per_serving: 'serving', nutrition: 'Nutrition', contents: 'Contents', allergens: 'Allergens', allergen_free: 'Contains none of the 14 allergens',
            nutrition_title: 'Nutrition declaration', per_100: 'Per 100 g', per_portion: 'Per serving (:g g)', ri: '%RI*', ri_note: '*Reference intake of an average adult (8400 kJ / 2000 kcal).',
            declared_by: 'Values declared by the restaurant · :date', disclaimer: 'Nutrition and allergen information is the responsibility of the restaurant. If you have an allergy, ask the staff before ordering.',
            add: 'Add to plate', added: 'On plate', plate: 'My plate', plate_empty: 'Add dishes to build your plate.', plate_hint: 'No order is placed; this only adds up the nutrition of the dishes you pick.', plate_total: 'Total', of_daily: 'of daily reference', remove: 'Remove', clear_plate: 'Clear plate',
            sign_in: 'Sign in with NutriCare', sign_in_hint: 'NutriCare patients: sign in to see your personal colours and log this meal.', signed_in_as: 'Hello :name', sign_out: 'Sign out', my_meals: 'My meals',
            meal: 'Meal', meal_breakfast: 'Breakfast', meal_lunch: 'Lunch', meal_dinner: 'Dinner', meal_snack: 'Snack', zone_for: 'for your :meal target',
            zone_green: 'Fits your target', zone_yellow: 'A little over', zone_red: 'Over your target', allergy_alert: 'Matches your allergy: :list',
            log: 'Log as my meal', logging: 'Logging…', logged_zone: 'Meal logged', plate_zone: 'Your plate', staff_note: 'You are signed in with a staff account and see the menu as a customer.',
            closed: 'This menu is not available right now.', open_app: 'NutriCare app', fits_me: 'Only dishes that fit me (green, no allergen match)', hours: 'Opening hours', featured: 'Recommended', menu: 'Menu', language: 'Language',
            login_title: 'Patient sign-in', login_text: 'Use the email and password of your NutriCare mobile app.', email: 'Email', password: 'Password', remember: 'Keep me signed in on this device', login: 'Sign in', back_to_menu: 'Back to the menu', staff_login: 'Restaurant or clinic staff? Sign in to the dashboard.',
            home_title: 'My QR menu meals', home_text: 'Scan the QR code on a restaurant table; the menu opens here.', recent_restaurants: 'Restaurants you visited', recent_meals: 'Meals logged from QR menus', no_meals: 'You have not logged a meal from a QR menu yet.',
        },
    },
};

/** Looks up "group.key" and fills ":name" placeholders. */
export function translate(locale, key, params = {}) {
    const [group, name] = key.split('.');
    const text = messages[locale]?.[group]?.[name] ?? messages.tr[group]?.[name] ?? key;
    return Object.entries(params).reduce((s, [k, v]) => s.replaceAll(`:${k}`, v), text);
}

/** `const { t, locale } = useT()` in components; the locale comes from the shared Inertia prop. */
export function useT() {
    const page = usePage();
    const locale = computed(() => (page.props.locale === 'en' ? 'en' : 'tr'));
    return { locale, t: (key, params) => translate(locale.value, key, params) };
}
