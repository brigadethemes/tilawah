/* Tilawah — static content and settings.
   Edit CONFIG to set your support (bank) details and defaults. */
"use strict";

window.CONFIG = {
  appName: "Tilawah",
  // Shown on the Support page. Replace the placeholders before publishing.
  support: [
    ["Bank", "[BANK NAME]"],
    ["Account title", "[ACCOUNT TITLE]"],
    ["Account number", "[ACCOUNT NUMBER]"],
    ["IBAN", "[PK IBAN]"],
    ["JazzCash", "[MOBILE NUMBER]"],
    ["Easypaisa", "[MOBILE NUMBER]"]
  ],
  supportWhatsApp: "[WHATSAPP NUMBER]",
  defaultCity: { name: "Lahore", lat: 31.5497, lng: 74.3436 },
  // Aladhan calculation methods: 1 = Univ. of Islamic Sciences, Karachi; 3 = Muslim World League; 4 = Umm al-Qura
  methods: [[1, "Karachi (Univ. of Islamic Sciences)"], [3, "Muslim World League"], [4, "Umm al-Qura, Makkah"]],
  /* Google sign-in and cloud sync. Paste your Firebase web app config here (see README, "Turn on Google sign-in").
     Leave it as null and the app still works, keeping data on the device only. Example:
     firebase: { apiKey: "AIza...", authDomain: "tilawah-xxxx.firebaseapp.com", projectId: "tilawah-xxxx", appId: "1:123:web:abc" }, */
  firebase: null,
  quranApi: "https://api.alquran.cloud/v1",
  prayerApi: "https://api.aladhan.com/v1"
};

window.DATA = {
  urEditions: [["ur.jalandhry", "فتح محمد جالندھری"], ["ur.junagarhi", "محمد جوناگڑھی"], ["ur.kanzuliman", "احمد رضا خان (کنز الایمان)"], ["ur.maududi", "ابوالاعلیٰ مودودی"], ["ur.ahmedali", "احمد علی"]],
  enEditions: [["en.sahih", "Saheeh International"], ["en.pickthall", "Pickthall"], ["en.yusufali", "Yusuf Ali"], ["en.hilali", "Hilali & Khan"]],
  fallbackReciters: [
    ["ar.alafasy", "Alafasy", "مشاري العفاسي"], ["ar.abdulbasitmurattal", "Abdul Basit", "عبد الباسط عبد الصمد"],
    ["ar.husary", "Husary", "محمود خليل الحصري"], ["ar.minshawi", "Minshawi", "محمد صديق المنشاوي"],
    ["ar.abdurrahmaansudais", "Abdurrahmaan As-Sudais", "عبدالرحمن السديس"], ["ar.saoodshuraym", "Saood Ash-Shuraym", "سعود الشريم"],
    ["ar.mahermuaiqly", "Maher Al Muaiqly", "ماهر المعيقلي"], ["ar.shaatree", "Abu Bakr Ash-Shaatree", "أبو بكر الشاطري"],
    ["ar.hudhaify", "Hudhaify", "علي بن عبدالرحمن الحذيفي"], ["ar.ahmedajamy", "Ahmed al-Ajamy", "أحمد بن علي العجمي"],
    ["ar.muhammadayyoub", "Muhammad Ayyoub", "محمد أيوب"], ["ar.hanirifai", "Hani Rifai", "هاني الرفاعي"],
    ["ar.abdullahbasfar", "Abdullah Basfar", "عبد الله بصفر"], ["ar.muhammadjibreel", "Muhammad Jibreel", "محمد جبريل"]
  ].map(([identifier, englishName, name]) => ({ identifier, englishName, name })),
  collections: [
    { id: "focus", en: "Focus & Work", ur: "توجہ اور کام", list: [18, 2, 36, 67, 55, 56, 1, 112], c: ["#1aa3ff", "#0b1a3a"] },
    { id: "sleep", en: "Sleep Mode", ur: "سونے سے پہلے", list: [67, 32, 56, 112, 113, 114], c: ["#3b6bff", "#0a0f2e"] },
    { id: "morning", en: "Morning", ur: "صبح کی تلاوت", list: [36, 1, 55, 112], c: ["#ffb03b", "#3a1f05"] },
    { id: "protect", en: "Duaa & Ruqyah", ur: "دعا اور رقیہ", list: [1, 2, 112, 113, 114], c: ["#7fb36a", "#1d3a1a"] },
    { id: "friday", en: "Friday", ur: "جمعہ", list: [18, 62], c: ["#8b5cff", "#1a0b4a"] },
    { id: "heart", en: "Most Beautiful Recitations", ur: "دل کا سکون", list: [55, 36, 19, 12, 1, 67], c: ["#ff3d7f", "#5a0b3a"] },
    { id: "kids", en: "Short surahs · Hifz & kids", ur: "چھوٹی سورتیں · حفظ اور بچے", list: [1, 114, 113, 112, 111, 110, 109, 108, 107, 106, 105, 104, 103, 102, 101, 100, 99, 98, 97, 96, 95, 94, 93], c: ["#2bd1c0", "#06302c"] }
  ],
  popular: [36, 67, 18, 55, 56, 1, 2, 112],
  dhikr: [["SubhanAllah", "سُبْحَانَ اللَّهِ", "اللہ پاک ہے"], ["Alhamdulillah", "الْحَمْدُ لِلَّهِ", "سب تعریف اللہ کے لیے ہے"], ["Allahu Akbar", "اللَّهُ أَكْبَرُ", "اللہ سب سے بڑا ہے"], ["La ilaha illallah", "لَا إِلَٰهَ إِلَّا اللَّهُ", "اللہ کے سوا کوئی معبود نہیں"]],
  duas: [
    ["Before sleeping", "بِاسْمِكَ اللَّهُمَّ أَمُوتُ وَأَحْيَا", "اے اللہ! تیرے ہی نام سے میں مرتا اور جیتا ہوں", "Sahih al-Bukhari"],
    ["On waking up", "الْحَمْدُ لِلَّهِ الَّذِي أَحْيَانَا بَعْدَ مَا أَمَاتَنَا وَإِلَيْهِ النُّشُورُ", "سب تعریف اللہ کے لیے جس نے ہمیں موت کے بعد زندگی دی اور اسی کی طرف اٹھ کر جانا ہے", "Sahih al-Bukhari"],
    ["Before eating", "بِسْمِ اللَّهِ", "اللہ کے نام سے", "Sunan Abi Dawud"],
    ["After eating", "الْحَمْدُ لِلَّهِ الَّذِي أَطْعَمَنَا وَسَقَانَا وَجَعَلَنَا مُسْلِمِينَ", "سب تعریف اللہ کے لیے جس نے ہمیں کھلایا، پلایا اور مسلمان بنایا", "Sunan Abi Dawud"],
    ["Leaving home", "بِسْمِ اللَّهِ تَوَكَّلْتُ عَلَى اللَّهِ وَلَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ", "اللہ کے نام سے، میں نے اللہ پر بھروسہ کیا، اور اللہ کے بغیر نہ کوئی طاقت ہے نہ قوت", "Sunan Abi Dawud, Tirmidhi"],
    ["Travelling", "سُبْحَانَ الَّذِي سَخَّرَ لَنَا هَٰذَا وَمَا كُنَّا لَهُ مُقْرِنِينَ وَإِنَّا إِلَىٰ رَبِّنَا لَمُنْقَلِبُونَ", "پاک ہے وہ جس نے اسے ہمارے بس میں کر دیا، ہم اسے قابو میں نہ لا سکتے تھے، اور ہم اپنے رب کی طرف لوٹنے والے ہیں", "Quran 43:13–14"],
    ["For good in both worlds", "رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ", "اے ہمارے رب! ہمیں دنیا میں بھلائی دے اور آخرت میں بھلائی دے اور ہمیں آگ کے عذاب سے بچا", "Quran 2:201"]
  ],
  kalimas: [
    ["First Kalima · Tayyab", "پہلا کلمہ طیب", "لَا إِلٰهَ إِلَّا اللهُ مُحَمَّدٌ رَّسُولُ اللهِ", "There is no god but Allah; Muhammad is the Messenger of Allah."],
    ["Second Kalima · Shahadat", "دوسرا کلمہ شہادت", "أَشْهَدُ أَنْ لَّا إِلٰهَ إِلَّا اللهُ وَحْدَهُ لَا شَرِيْكَ لَهُ وَأَشْهَدُ أَنَّ مُحَمَّدًا عَبْدُهُ وَرَسُوْلُهُ", "I bear witness that there is no god but Allah, alone, without partner, and I bear witness that Muhammad is His servant and Messenger."],
    ["Third Kalima · Tamjeed", "تیسرا کلمہ تمجید", "سُبْحَانَ اللهِ وَالْحَمْدُ لِلّٰهِ وَلَا إِلٰهَ إِلَّا اللهُ وَاللهُ أَكْبَرُ وَلَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللهِ الْعَلِيِّ الْعَظِيْمِ", "Glory be to Allah, all praise is for Allah, there is no god but Allah, and Allah is the Greatest. There is no power and no strength except with Allah, the Most High, the Most Great."],
    ["Fourth Kalima · Tawheed", "چوتھا کلمہ توحید", "لَا إِلٰهَ إِلَّا اللهُ وَحْدَهُ لَا شَرِيْكَ لَهُ لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ يُحْيِيْ وَيُمِيْتُ وَهُوَ حَيٌّ لَّا يَمُوْتُ أَبَدًا أَبَدًا ذُو الْجَلَالِ وَالْإِكْرَامِ بِيَدِهِ الْخَيْرُ وَهُوَ عَلٰى كُلِّ شَيْءٍ قَدِيْرٌ", "There is no god but Allah, alone, without partner. His is the kingdom and His is the praise. He gives life and causes death, and He is Ever-Living and will never die. Owner of majesty and honour; in His hand is all good, and He has power over all things."],
    ["Fifth Kalima · Astaghfar", "پانچواں کلمہ استغفار", "", ""],
    ["Sixth Kalima · Radd-e-Kufr", "چھٹا کلمہ ردِ کفر", "", ""]
  ],
  names: [["الرَّحْمَٰنُ", "Ar-Rahman", "The Most Gracious", "بے حد مہربان"], ["الرَّحِيمُ", "Ar-Raheem", "The Most Merciful", "نہایت رحم والا"], ["الْمَلِكُ", "Al-Malik", "The King", "بادشاہ"], ["الْقُدُّوسُ", "Al-Quddus", "The Most Holy", "نہایت پاک"], ["السَّلَامُ", "As-Salam", "The Source of Peace", "سلامتی دینے والا"], ["الْمُؤْمِنُ", "Al-Mumin", "The Giver of Security", "امن دینے والا"], ["الْمُهَيْمِنُ", "Al-Muhaymin", "The Guardian", "نگہبان"], ["الْعَزِيزُ", "Al-Aziz", "The Almighty", "غالب"], ["الْجَبَّارُ", "Al-Jabbar", "The Compeller", "زبردست"], ["الْمُتَكَبِّرُ", "Al-Mutakabbir", "The Supreme in Greatness", "بڑائی والا"], ["الْخَالِقُ", "Al-Khaliq", "The Creator", "پیدا کرنے والا"], ["الْبَارِئُ", "Al-Bari", "The Maker", "ٹھیک بنانے والا"]],
  // Expected dates (moon sighting can shift each by a day). Source: astronomical estimates for 1448 AH.
  events: [["2026-12-11", "1 Rajab 1448", "Start of Rajab"], ["2027-01-06", "27 Rajab 1448", "Shab-e-Miraj"], ["2027-01-23", "15 Sha'ban 1448", "Shab-e-Barat"], ["2027-02-08", "1 Ramadan 1448", "First fast of Ramadan"], ["2027-03-06", "27 Ramadan 1448", "Laylat al-Qadr (27th night)"], ["2027-03-09", "1 Shawwal 1448", "Eid al-Fitr"], ["2027-05-16", "10 Dhul Hijjah 1448", "Eid al-Adha"]],
  hadith: [
    ["إِنَّمَا الْأَعْمَالُ بِالنِّيَّاتِ", "اعمال کا دارومدار نیتوں پر ہے", "Actions are judged by their intentions.", "Sahih al-Bukhari 1"],
    ["خَيْرُكُمْ مَنْ تَعَلَّمَ الْقُرْآنَ وَعَلَّمَهُ", "تم میں سب سے بہتر وہ ہے جو قرآن سیکھے اور سکھائے", "The best of you are those who learn the Quran and teach it.", "Sahih al-Bukhari 5027"]
  ],
  rakats: [["Fajr", "2 sunnah", "2", "—", "4"], ["Dhuhr", "4 sunnah", "4", "2 sunnah · 2 nafl", "12"], ["Asr", "4 sunnah (optional)", "4", "—", "8"], ["Maghrib", "—", "3", "2 sunnah · 2 nafl", "7"], ["Isha", "4 sunnah (optional)", "4", "2 sunnah · 2 nafl · 3 witr · 2 nafl", "17"]],
  prayers: [["Fajr", "فجر"], ["Sunrise", "طلوعِ آفتاب"], ["Dhuhr", "ظہر"], ["Asr", "عصر"], ["Maghrib", "مغرب"], ["Isha", "عشاء"]]
};

window.T = {
  en: { home: "Home", surahs: "Surahs", reciters: "Reciters", prayer: "Prayer", qibla: "Qibla", tools: "Islamic tools", support: "Support us", account: "Account", settings: "Settings",
    hello: "Assalamu Alaikum", hero: "Listen to the Quran with Urdu and English translation", free: "Free · no ads · no sign-up",
    cont: "Continue listening", collections: "Collections", popular: "Popular surahs", seeAll: "See all", search: "Search by name or number",
    ayahs: "ayahs", meccan: "Meccan", medinan: "Medinan", ayah: "Ayah", playAll: "Play all", back: "Back", loading: "Loading…",
    err: "Couldn't load. Check your internet connection and try again.", retry: "Try again", nextPrayer: "Next prayer", in: "in" },
  ur: { home: "ہوم", surahs: "سورتیں", reciters: "قاری", prayer: "نماز", qibla: "قبلہ", tools: "اسلامی ٹولز", support: "مدد کریں", account: "اکاؤنٹ", settings: "ترتیبات",
    hello: "السلام علیکم", hero: "اردو اور انگریزی ترجمے کے ساتھ قرآن سنیں", free: "مفت · کوئی اشتہار نہیں · کوئی سائن اپ نہیں",
    cont: "سننا جاری رکھیں", collections: "مجموعے", popular: "مقبول سورتیں", seeAll: "سب دیکھیں", search: "نام یا نمبر سے تلاش کریں",
    ayahs: "آیات", meccan: "مکی", medinan: "مدنی", ayah: "آیت", playAll: "سب چلائیں", back: "واپس", loading: "لوڈ ہو رہا ہے…",
    err: "لوڈ نہیں ہو سکا۔ انٹرنیٹ کنکشن چیک کر کے دوبارہ کوشش کریں۔", retry: "دوبارہ کوشش کریں", nextPrayer: "اگلی نماز", in: "میں" }
};
