/* Tilawah — the prototype's design driven by real data.
   Text and recitation: AlQuran Cloud API (per-ayah audio, so the text follows the reciter exactly).
   Prayer times and Hijri: Aladhan API. Accounts: Firebase (optional). Android: window.TilawahAndroid bridge.
   If the APIs can't be reached (offline, or a sandboxed preview), the app runs on built-in sample data. */
"use strict";
{
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = v => String(v ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const SV = (p, f) => `<svg viewBox="0 0 24 24" ${f ? 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' : 'fill="currentColor"'} aria-hidden="true">${p}</svg>`;
const IC = {
  play: SV('<path d="M7 4v16l13-8z"/>'), pause: SV('<path d="M6 4h4v16H6zm8 0h4v16h-4z"/>'), spin: '<svg class="spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/></svg>',
  shuffle: SV('<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>', 1), share: SV('<path d="M14 5v4C7 9 4 14 3 19c2.5-3.5 6-5 11-5v4l7-6.5z"/>'), back: SV('<path d="m15 6-6 6 6 6"/>', 1), fwd: SV('<path d="m9 6 6 6-6 6"/>', 1),
  dots: SV('<circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/>'), search: SV('<path d="M10 3a7 7 0 1 0 4.2 12.6L20 21.4l1.4-1.4-5.8-5.8A7 7 0 0 0 10 3zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10z"/>'),
  plus: SV('<path d="M12 5v14M5 12h14"/>', 1), chev: SV('<path d="m6 9 6 6 6-6"/>', 1),
  home: SV('<path d="M3 11 12 3l9 8v10h-6v-6H9v6H3z"/>'), collections: SV('<path d="M3 3h8v8H3zm10 0h8v8h-8zM3 13h8v8H3zm10 0h8v8h-8z"/>'), reciters: SV('<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0zM17 4.5a5 5 0 0 1 0 7"/>'),
  insights: SV('<path d="M4 20V10h3v10zm6.5 0V4h3v16zM17 20v-7h3v7z"/>'), surahs: SV('<path d="M2 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H2zm20 0h-7a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h8z"/>', 1),
  tools: SV('<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>'), features: SV('<path d="m12 2 2.9 6.9L22 9.3l-5.5 4.7 1.7 7L12 17.3 5.8 21l1.7-7L2 9.3l7.1-.4z"/>'),
  islamic: SV('<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 3a7 7 0 0 1 0 14V5z"/>'), heart: SV('<path d="M12 21 3.5 12.6A5.2 5.2 0 0 1 12 6a5.2 5.2 0 0 1 8.5 6.6z"/>'),
  sound: SV('<path d="M3 10h3l4-5v14l-4-5H3zM15 9a4 4 0 0 1 0 6M18 6a8 8 0 0 1 0 12"/>', 1), bell: SV('<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0"/>', 1), off: SV('<path d="M3 3l18 18M6 8a6 6 0 0 1 9.5-4.9M18 8c0 7 3 9 3 9H7M10.3 21a1.9 1.9 0 0 0 3.4 0"/>', 1),
  pin: SV('<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>', 1)
};
const LOGO = '<svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true"><path d="M17 3a11 11 0 1 0 8 18A9 9 0 0 1 17 3z" fill="#fff"/><circle cx="20.5" cy="8.5" r="2" fill="#3fd0c9"/></svg>';
$("#logo1").innerHTML = LOGO; $("#logo2").innerHTML = LOGO;
const Native = window.TilawahAndroid || null;
const LS = { get(k, d) { try { const v = localStorage.getItem("tw_" + k); return v == null ? d : JSON.parse(v); } catch (e) { return d; } }, set(k, v) { try { localStorage.setItem("tw_" + k, JSON.stringify(v)); } catch (e) {} } };
const pad = n => String(n).padStart(2, "0");
const dayKey = (d = new Date()) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const fmt = s => { s = Math.max(0, Math.floor(s || 0)); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return (h ? h + ":" : "") + pad(m) + ":" + pad(x); };
const rnd = (a, b) => a + Math.random() * (b - a);
const hue = id => [...String(id)].reduce((a, c) => (a * 31 + c.charCodeAt(0)) % 360, 11);

/* ---------- data ---------- */
const SR = "Al-Fatihah|الفاتحة|The Opening|7;Al-Baqarah|البقرة|The Cow|286;Ali 'Imran|آل عمران|Family of Imran|200;An-Nisa|النساء|The Women|176;Al-Ma'idah|المائدة|The Table Spread|120;Al-An'am|الأنعام|The Cattle|165;Al-A'raf|الأعراف|The Heights|206;Al-Anfal|الأنفال|The Spoils of War|75;At-Tawbah|التوبة|The Repentance|129;Yunus|يونس|Jonah|109;Hud|هود|Hud|123;Yusuf|يوسف|Joseph|111;Ar-Ra'd|الرعد|The Thunder|43;Ibrahim|ابراهيم|Abraham|52;Al-Hijr|الحجر|The Rocky Tract|99;An-Nahl|النحل|The Bee|128;Al-Isra|الإسراء|The Night Journey|111;Al-Kahf|الكهف|The Cave|110;Maryam|مريم|Mary|98;Taha|طه|Ta-Ha|135;Al-Anbya|الأنبياء|The Prophets|112;Al-Hajj|الحج|The Pilgrimage|78;Al-Mu'minun|المؤمنون|The Believers|118;An-Nur|النور|The Light|64;Al-Furqan|الفرقان|The Criterion|77;Ash-Shu'ara|الشعراء|The Poets|227;An-Naml|النمل|The Ant|93;Al-Qasas|القصص|The Stories|88;Al-'Ankabut|العنكبوت|The Spider|69;Ar-Rum|الروم|The Romans|60;Luqman|لقمان|Luqman|34;As-Sajdah|السجدة|The Prostration|30;Al-Ahzab|الأحزاب|The Combined Forces|73;Saba|سبإ|Sheba|54;Fatir|فاطر|Originator|45;Ya-Sin|يس|Ya Sin|83;As-Saffat|الصافات|Those Who Set The Ranks|182;Sad|ص|The Letter Saad|88;Az-Zumar|الزمر|The Troops|75;Ghafir|غافر|The Forgiver|85;Fussilat|فصلت|Explained in Detail|54;Ash-Shuraa|الشورى|The Consultation|53;Az-Zukhruf|الزخرف|The Ornaments of Gold|89;Ad-Dukhan|الدخان|The Smoke|59;Al-Jathiyah|الجاثية|The Crouching|37;Al-Ahqaf|الأحقاف|The Wind-Curved Sandhills|35;Muhammad|محمد|Muhammad|38;Al-Fath|الفتح|The Victory|29;Al-Hujurat|الحجرات|The Rooms|18;Qaf|ق|The Letter Qaf|45;Adh-Dhariyat|الذاريات|The Winnowing Winds|60;At-Tur|الطور|The Mount|49;An-Najm|النجم|The Star|62;Al-Qamar|القمر|The Moon|55;Ar-Rahman|الرحمن|The Beneficent|78;Al-Waqi'ah|الواقعة|The Inevitable|96;Al-Hadid|الحديد|The Iron|29;Al-Mujadila|المجادلة|The Pleading Woman|22;Al-Hashr|الحشر|The Exile|24;Al-Mumtahanah|الممتحنة|She That Is To Be Examined|13;As-Saf|الصف|The Ranks|14;Al-Jumu'ah|الجمعة|Friday|11;Al-Munafiqun|المنافقون|The Hypocrites|11;At-Taghabun|التغابن|The Mutual Disillusion|18;At-Talaq|الطلاق|The Divorce|12;At-Tahrim|التحريم|The Prohibition|12;Al-Mulk|الملك|The Sovereignty|30;Al-Qalam|القلم|The Pen|52;Al-Haqqah|الحاقة|The Reality|52;Al-Ma'arij|المعارج|The Ascending Stairways|44;Nuh|نوح|Noah|28;Al-Jinn|الجن|The Jinn|28;Al-Muzzammil|المزمل|The Enshrouded One|20;Al-Muddaththir|المدثر|The Cloaked One|56;Al-Qiyamah|القيامة|The Resurrection|40;Al-Insan|الانسان|The Man|31;Al-Mursalat|المرسلات|The Emissaries|50;An-Naba|النبإ|The Tidings|40;An-Nazi'at|النازعات|Those Who Drag Forth|46;'Abasa|عبس|He Frowned|42;At-Takwir|التكوير|The Overthrowing|29;Al-Infitar|الإنفطار|The Cleaving|19;Al-Mutaffifin|المطففين|The Defrauding|36;Al-Inshiqaq|الإنشقاق|The Sundering|25;Al-Buruj|البروج|The Mansions of the Stars|22;At-Tariq|الطارق|The Nightcomer|17;Al-A'la|الأعلى|The Most High|19;Al-Ghashiyah|الغاشية|The Overwhelming|26;Al-Fajr|الفجر|The Dawn|30;Al-Balad|البلد|The City|20;Ash-Shams|الشمس|The Sun|15;Al-Layl|الليل|The Night|21;Ad-Duhaa|الضحى|The Morning Hours|11;Ash-Sharh|الشرح|The Relief|8;At-Tin|التين|The Fig|8;Al-'Alaq|العلق|The Clot|19;Al-Qadr|القدر|The Power|5;Al-Bayyinah|البينة|The Clear Proof|8;Az-Zalzalah|الزلزلة|The Earthquake|8;Al-'Adiyat|العاديات|The Courser|11;Al-Qari'ah|القارعة|The Calamity|11;At-Takathur|التكاثر|The Rivalry in World Increase|8;Al-'Asr|العصر|The Declining Day|3;Al-Humazah|الهمزة|The Traducer|9;Al-Fil|الفيل|The Elephant|5;Quraysh|قريش|Quraysh|4;Al-Ma'un|الماعون|The Small Kindnesses|7;Al-Kawthar|الكوثر|The Abundance|3;Al-Kafirun|الكافرون|The Disbelievers|6;An-Nasr|النصر|The Divine Support|3;Al-Masad|المسد|The Palm Fiber|5;Al-Ikhlas|الإخلاص|The Sincerity|4;Al-Falaq|الفلق|The Daybreak|5;An-Nas|الناس|Mankind|6";
const SURAHS = SR.split(";").map((r, i) => { const p = r.split("|"); return { id: i + 1, en: p[0], ar: p[1], tr: p[2], ayat: +p[3] }; });
const REC_META = [["ar.alafasy", "Mishary Alafasy", "Kuwait"], ["ar.abdulbasitmurattal", "Abdul Basit Abdus Samad", "Egypt"], ["ar.husary", "Mahmoud Khalil Al-Husary", "Egypt"], ["ar.minshawi", "Muhammad Siddiq Al-Minshawi", "Egypt"],
  ["ar.mahermuaiqly", "Maher Al-Muaiqly", "Saudi Arabia"], ["ar.abdurrahmaansudais", "Abdur-Rahman As-Sudais", "Saudi Arabia"], ["ar.saoodshuraym", "Saud Ash-Shuraim", "Saudi Arabia"], ["ar.shaatree", "Abu Bakr Ash-Shatri", "Saudi Arabia"],
  ["ar.ahmedajamy", "Ahmed Al-Ajmi", "Saudi Arabia"], ["ar.hudhaify", "Ali Al-Hudhaify", "Saudi Arabia"], ["ar.muhammadayyoub", "Muhammad Ayyub", "Saudi Arabia"], ["ar.hanirifai", "Hani Ar-Rifai", "Saudi Arabia"],
  ["ar.abdullahbasfar", "Abdullah Basfar", "Saudi Arabia"], ["ar.muhammadjibreel", "Muhammad Jibreel", "Egypt"], ["ar.husarymujawwad", "Al-Husary (Mujawwad)", "Egypt"], ["ar.minshawimujawwad", "Al-Minshawi (Mujawwad)", "Egypt"]];
const mkRec = ([slug, name, country]) => { const w = name.replace(/\(.*\)/, "").trim().split(" "); return { slug, name, country, h: hue(slug), ini: (w[0][0] + w[w.length - 1].replace(/^(Al-|As-|Ash-|Ar-|Abdur-)/, "")[0]).toUpperCase() }; };
let RECITERS = REC_META.map(mkRec);
const RS = s => RECITERS.find(r => r.slug === s);
const TAJWID = ["ar.husary", "ar.minshawi", "ar.abdulbasitmurattal", "ar.husarymujawwad", "ar.minshawimujawwad", "ar.alafasy"];
const ARTS = { focus: "radial-gradient(circle at 30% 30%,#1aa3ff,#0b1a3a 70%)", sleep: "radial-gradient(circle at 70% 30%,#3b6bff,#0a0f2e 70%)", morning: "radial-gradient(circle at 40% 30%,#ffb03b,#3a1f05 72%)", protect: "linear-gradient(160deg,#7fb36a,#1d3a1a)", friday: "radial-gradient(circle at 70% 20%,#8b5cff,#1a0b4a 75%)", heart: "radial-gradient(circle at 50% 40%,#ff3d7f,#5a0b3a 75%)", kids: "radial-gradient(circle at 40% 30%,#2bd1c0,#06302c 72%)" };
const COLLS = DATA.collections.map(c => ({ slug: c.id, name: c.en, ur: c.ur, art: ARTS[c.id] || `radial-gradient(circle at 30% 30%,${c.c[0]},${c.c[1]} 72%)`, ids: c.list }));
const SETS = ["ar.alafasy", "ar.mahermuaiqly", "ar.abdurrahmaansudais", "ar.minshawi", "ar.husary"];
/* sample text used when the Quran API can't be reached */
const SAMPLE = {
  1: [["بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ", "شروع اللہ کا نام لے کر جو بڑا مہربان نہایت رحم والا ہے", "In the name of Allah, the Beneficent, the Merciful."], ["ٱلْحَمْدُ لِلَّهِ رَبِّ ٱلْعَٰلَمِينَ", "سب طرح کی تعریف خدا ہی کو سزاوار ہے جو تمام مخلوقات کا پروردگار ہے", "Praise be to Allah, Lord of the Worlds,"], ["ٱلرَّحْمَٰنِ ٱلرَّحِيمِ", "بڑا مہربان نہایت رحم والا", "The Beneficent, the Merciful."], ["مَٰلِكِ يَوْمِ ٱلدِّينِ", "انصاف کے دن کا حاکم", "Master of the Day of Judgment,"], ["إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ", "اے پروردگار ہم تیری ہی عبادت کرتے ہیں اور تجھ ہی سے مدد مانگتے ہیں", "Thee (alone) we worship; Thee (alone) we ask for help."], ["ٱهْدِنَا ٱلصِّرَٰطَ ٱلْمُسْتَقِيمَ", "ہم کو سیدھے رستے چلا", "Show us the straight path,"], ["صِرَٰطَ ٱلَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ ٱلْمَغْضُوبِ عَلَيْهِمْ وَلَا ٱلضَّآلِّينَ", "ان لوگوں کے رستے جن پر تو اپنا فضل و کرم کرتا رہا، نہ ان کے جن پر غصے ہوتا رہا اور نہ گمراہوں کے", "The path of those whom Thou hast favoured; Not (the path) of those who earn Thine anger nor of those who go astray."]],
  112: [["قُلْ هُوَ ٱللَّهُ أَحَدٌ", "کہو کہ وہ اللہ ایک ہے", "Say: He is Allah, the One!"], ["ٱللَّهُ ٱلصَّمَدُ", "معبودِ برحق جو بے نیاز ہے", "Allah, the eternally Besought of all!"], ["لَمْ يَلِدْ وَلَمْ يُولَدْ", "نہ کسی کا باپ ہے اور نہ کسی کا بیٹا", "He begetteth not nor was begotten."], ["وَلَمْ يَكُن لَّهُۥ كُفُوًا أَحَدٌۢ", "اور کوئی اس کا ہمسر نہیں", "And there is none comparable unto Him."]]
};
const BGS = [["Off", ""], ["Rain", "#4a6a8a"], ["River", "#2a6a6a"], ["Wave", "#1a4a7a"], ["Wind", "#6a7a8a"], ["Night", "#1a2a4a"]];
const CITIES = [["Sialkot", 32.49, 74.53], ["Lahore", 31.55, 74.34], ["Karachi", 24.86, 67.0], ["Islamabad", 33.68, 73.05], ["London", 51.51, -0.13], ["New York", 40.71, -74.0], ["Dubai", 25.2, 55.27], ["Makkah", 21.42, 39.83]];
const SAMPLE_TIMES = ["05:42", "07:04", "12:13", "15:01", "17:22", "18:44"];
const PN = DATA.prayers;
const I18N = {
  en: { home: "Home", collections: "Collections", reciters: "Reciters", search: "Search", surahs: "Surahs", tools: "Prayer & Qibla", islamic: "Islamic tools", insights: "Insights", features: "Features", signTitle: "Sign in to account", signSub: "Save surahs, reciters and listening history", signBtn: "Continue with Google", signin: "Sign in", heroT: "Sleep Mode", heroP: "Al-Mulk, As-Sajdah and the last three surahs, gently recited for the night.", listen: "Listen now", cont: "Continue listening", your: "Your reciter", newR: "More reciters", taj: "Best for Tajwid", bgSounds: "Background sounds", searchPh: "Reciters, surahs, collections", none: "No matches", donate: "Donate", donT: "Support the developers", donP: "This app is free for everyone. Donations help the people who build and maintain it.", banT: "Keep it free", banP: "Support the developers who maintain this app", seeAll: "See all", ayat: "ayat" },
  ur: { home: "ہوم", collections: "مجموعے", reciters: "قاری", search: "تلاش", surahs: "سورتیں", tools: "نماز اور قبلہ", islamic: "اسلامی ٹولز", insights: "اعداد و شمار", features: "خصوصیات", signTitle: "اکاؤنٹ میں سائن ان کریں", signSub: "سورتیں، قاری اور سننے کی تاریخ محفوظ کریں", signBtn: "گوگل سے جاری رکھیں", signin: "سائن ان", heroT: "سونے سے پہلے", heroP: "سورہ الملک، السجدہ اور آخری تین سورتیں، رات کے لیے نرم تلاوت۔", listen: "ابھی سنیں", cont: "سننا جاری رکھیں", your: "آپ کے قاری", newR: "مزید قاری", taj: "تجوید کے لیے بہترین", bgSounds: "پس منظر کی آوازیں", searchPh: "قاری، سورتیں، مجموعے", none: "کوئی نتیجہ نہیں", donate: "عطیہ", donT: "ڈویلپرز کی مدد کریں", donP: "یہ ایپ سب کے لیے مفت ہے۔ عطیات اسے بنانے اور چلانے والوں کی مدد کرتے ہیں۔", banT: "اسے مفت رکھیں", banP: "اس ایپ کو چلانے والے ڈویلپرز کی مدد کریں", seeAll: "سب دیکھیں", ayat: "آیات" }
};

/* ---------- state ---------- */
const st = {
  route: "home", param: "", lang: LS.get("lang", "en"), reciter: null, surah: SURAHS[0], queue: SURAHS, status: "paused", ai: 0, part: "ar", data: null,
  shuffle: false, repeat: "off", vol: LS.get("vol", 80), bgVol: LS.get("bgVol", 40), fav: new Set(LS.get("fav", [])), bgs: "Off", goal: LS.get("goal", 15),
  loc: LS.get("loc", { name: "Lahore", lat: 31.55, lng: 74.34 }), method: LS.get("method", 1), school: LS.get("school", 1), alarms: LS.get("alarms", { Fajr: 0, Dhuhr: 0, Asr: 0, Maghrib: 0, Isha: 1 }),
  urEd: LS.get("urEd", "ur.jalandhry"), enEd: LS.get("enEd", "en.sahih"), trans: LS.get("trans", "both"), history: LS.get("history", []), stats: LS.get("stats", {}), tasbih: LS.get("tasbih", { d: 0, c: 0, target: 33, day: "", total: 0 }),
  last: LS.get("last", null), heading: null, zakat: { cash: "", gold: "", silver: "", business: "", debts: "", nisab: "" }, hadith: 0, user: null
};
st.reciter = RS(LS.get("reciter", "ar.alafasy")) || RECITERS[0];
if (st.last && SURAHS[st.last.s - 1]) { st.surah = SURAHS[st.last.s - 1]; st.ai = st.last.a || 0; }
const MERGE = {}; // key -> (local, cloud) => merged, for module-owned synced keys
const SYNC_KEYS = ["lang", "reciter", "fav", "goal", "vol", "bgVol", "loc", "method", "school", "alarms", "urEd", "enEd", "trans", "history", "stats", "tasbih", "last"];
const toStore = k => k === "fav" ? [...st.fav] : k === "reciter" ? st.reciter.slug : st[k];
const save = (...ks) => { ks.forEach(k => LS.set(k, toStore(k))); if (ks.some(k => SYNC_KEYS.includes(k))) queuePush(ks.every(k => k === "history" || k === "stats") ? 30000 : 2000); };
/* Inside the WordPress plugin, sign-in uses the site's own accounts, so the button
   and note describe that instead of Google (the site owner can change both). */
if (window.TILAWAH_WP) {
  const W = window.TILAWAH_WP;
  I18N.en.signBtn = W.signLabel || "Sign in or create an account";
  I18N.ur.signBtn = W.signLabel || "سائن ان کریں یا اکاؤنٹ بنائیں";
  I18N.en.signNote = W.signNote || "Your settings, favourites and listening history are saved to your account on this site.";
  I18N.ur.signNote = W.signNote || "آپ کی سیٹنگز، پسندیدہ اور سننے کی تاریخ اس سائٹ پر آپ کے اکاؤنٹ میں محفوظ ہوتی ہے۔";
}
const L = k => (I18N[st.lang] || I18N.en)[k] || I18N.en[k] || k;

/* ---------- network (AJAX), with offline sample fallback ---------- */
let SIM = false;
/* Every successful API response is kept in Cache Storage, so whatever the user has opened once
   (surahs, translations, prayer calendars) still works offline. */
const DATA_CACHE = "tilawah-data-v1";
const isOffline = () => navigator.onLine === false;
async function cacheGet(url) { try { if (!("caches" in window)) return null; const r = await (await caches.open(DATA_CACHE)).match(url); return r ? await r.json() : null; } catch (e) { return null; } }
async function cachePut(url, j) { try { if ("caches" in window) await (await caches.open(DATA_CACHE)).put(url, new Response(JSON.stringify(j), { headers: { "Content-Type": "application/json" } })); } catch (e) {} }
async function cacheFind(test) { try { if (!("caches" in window)) return null; const c = await caches.open(DATA_CACHE), keys = await c.keys(); const k = keys.map(r => r.url).filter(test); for (const u of k) { const r = await c.match(u); if (r) return { url: u, j: await r.json() }; } } catch (e) {} return null; }
async function getJSON(url, ms = 12000, cacheOnly = false) {
  if (cacheOnly || isOffline()) { const c = await cacheGet(url); if (c) return c.data; throw new Error("Offline"); }
  const ctl = new AbortController(), tm = setTimeout(() => ctl.abort(), ms);
  try { const r = await fetch(url, { signal: ctl.signal }); if (!r.ok) throw new Error("HTTP " + r.status); const j = await r.json(); if (j.code !== 200) throw new Error(j.status || "API"); cachePut(url, j); return j.data; }
  catch (e) { const c = await cacheGet(url); if (c) return c.data; throw e; }
  finally { clearTimeout(tm); }
}
/* Audio saved for offline (Android app: stored by the app itself; browsers: Cache Storage). */
const OFF = {
  base: "https://appassets.androidplatform.net/offline/", // served from the app's private storage
  audioCache: "tilawah-audio-v1",
  rec: () => LS.get("offline", { audio: {}, text: 0 }),
  key: (rc, id) => rc + ":" + id,
  saved(rc, id) { const r = this.rec().audio[this.key(rc, id)]; return r && r.done ? r : null; },
};
async function probe() {
  try { const d = await getJSON(CONFIG.quranApi + "/edition?format=audio&type=versebyverse", 8000); const ar = d.filter(e => e.language === "ar");
    ar.forEach(e => { if (!RS(e.identifier)) RECITERS.push(mkRec([e.identifier, e.englishName, ""])); });
  } catch (e) { SIM = true; }
  chrome();
}
const cache = new Map();
async function surahData(id) {
  const key = [id, st.reciter.slug, st.urEd, st.enEd].join("|");
  if (cache.has(key)) return cache.get(key);
  let out;
  {
    try {
      const eds = ["quran-uthmani", st.urEd, st.enEd, st.reciter.slug];
      const url = `${CONFIG.quranApi}/surah/${id}/editions/${eds.join(",")}`;
      let d;
      try { d = await getJSON(url, 12000, SIM); }
      catch (e) { // Offline and this exact set isn't saved: use any saved copy of this surah's text.
        const f = await cacheFind(u => u.includes(`/surah/${id}/editions/quran-uthmani,`)); if (!f) throw e;
        d = f.j.data; const fe = f.url.split("/editions/")[1].split(",");
        d = eds.map(x => fe.includes(x) ? d[fe.indexOf(x)] : null).map((x, i) => x || (i === 0 ? d[0] : null));
        if (!d[1] && fe[1]) d[1] = f.j.data[1]; if (!d[2] && fe[2]) d[2] = f.j.data[2];
      }
      const by = x => d.find(y => y.edition && y.edition.identifier === x) || d[eds.indexOf(x)];
      const ar = by("quran-uthmani"), ur = by(st.urEd), en = by(st.enEd), au = by(st.reciter.slug);
      out = { id, ayahs: ar.ayahs.map((a, i) => { let t = a.text; if (id !== 1 && i === 0) { const w = t.split(" "); if (w.length > 4 && /سْمِ/.test(w[0])) t = w.slice(4).join(" "); } return { n: a.numberInSurah, ar: t, ur: ur ? ur.ayahs[i].text : "", en: en ? en.ayahs[i].text : "", audio: au ? au.ayahs[i].audio : "" }; }) };
      out.bism = out.ayahs[0].audio ? out.ayahs[0].audio.replace(/\d+\.mp3$/, "1.mp3") : "";
      const sv = OFF.saved(st.reciter.slug, id);
      if (sv) { out.ayahs.forEach((a, i) => { a.remote = a.audio || sv.base + (sv.first + i) + ".mp3"; a.audio = a.remote; }); if (!out.bism) out.bism = sv.base + "1.mp3"; out.saved = true; }
      else if (isOffline() || SIM) out.ayahs.forEach(a => a.audio = ""); // not saved: read along without audio
    } catch (e) { if (!isOffline()) { SIM = true; chrome(); } }
  }
  if (!out) {
    const s = SURAHS[id - 1], smp = SAMPLE[id];
    out = { id, sample: true, ayahs: smp ? smp.map((a, i) => ({ n: i + 1, ar: a[0], ur: a[1], en: a[2], audio: "" })) : Array.from({ length: s.ayat }, (_, i) => ({ n: i + 1, ar: "", ur: "", en: "", audio: "" })), bism: "" };
  }
  cache.set(key, out); return out;
}

/* ---------- routing (hash, every view loaded in place) ---------- */
const ROUTES = ["home", "collections", "reciters", "search", "surahs", "tools", "islamic", "insights", "features"];
/* Add-on modules (window.TilawahModules) can add routes, "prefix-param" routes, menu items and
   which menu item a sub-page belongs to. */
const PREFIXES = ["reciter-", "collection-", "surah-", "islamic-"];
const NAV = { main: ["home", "collections", "reciters", "search"], more: ["surahs", "tools", "islamic", "insights", "features"], bottom: ["home", "surahs", "tools", "islamic", "insights"] };
const NAV_PARENT = { reciter: "reciters", collection: "collections", surah: "surahs" };
const AFTER = [];
function parse(h) { h = (h || "home").replace(/^#/, ""); for (const p of PREFIXES) if (h.startsWith(p)) return { route: p.slice(0, -1), param: h.slice(p.length) }; return { route: ROUTES.includes(h) ? h : "home", param: "" }; }
function navHtml() {
  const items = NAV.main, more = NAV.more;
  const cur = NAV_PARENT[st.route] || st.route;
  const a = r => `<a href="#${r}" ${cur === r ? 'aria-current="page"' : ""}>${IC[r]}<span>${L(r)}</span></a>`;
  return items.map(a).join("") + '<div class="side-sep"></div>' + more.map(a).join("") + `<a href="#home" data-open="donate">${IC.heart}<span>${L("donate")}</span></a>`;
}
function bnavHtml() { const cur = NAV_PARENT[st.route] || st.route; return NAV.bottom.map(r => `<a href="#${r}" ${cur === r ? 'aria-current="page"' : ""}>${IC[r]}<span>${L(r)}</span></a>`).join(""); }
function chrome() {
  $("#nav").innerHTML = navHtml(); $("#bnav").innerHTML = bnavHtml();
  const u = st.user;
  $("#acct").innerHTML = (isOffline() ? `<span class="livechip" title="No internet connection. Surahs, translations, tafseer and prayer times you have opened or saved still work."><i></i>Offline · saved content</span>` : SIM ? `<span class="livechip" title="The Quran and prayer-time services can't be reached here, so the app shows sample data and simulated playback."><i></i>Offline preview · sample data</span>` : "") +
    (u ? `<div class="me">${u.photoURL ? `<img src="${esc(u.photoURL)}" alt="" width="36" height="36" style="border-radius:50%">` : `<span class="av" style="--h:200">${esc((u.displayName || "U")[0])}</span>`}<div style="min-width:0"><b style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(u.displayName || "Signed in")}</b><div class="tsub" id="syncStatus">${esc(Sync.status || "Synced")}</div></div><button class="pill ghost sm" data-act="signout">Sign out</button></div>`
      : `<div class="signin"><b>${L("signTitle")}</b><p>${L("signSub")}</p><button class="pill" style="width:100%" data-open="signin">${L("signin")}</button></div>`);
  $("#lang").value = st.lang;
}
let navSeq = 0;
async function go(h, first) {
  const p = parse(h); const same = p.route === st.route && p.param === st.param && !first; if (same) return;
  const seq = ++navSeq; if (!first) st.prev = "#" + (st.param ? st.route + "-" + st.param : st.route);
  st.route = p.route; st.param = p.param; chrome(); closeCtx();
  $("#main").innerHTML = `<div class="skwrap"><div class="skel" style="height:40px;width:40%"></div><div class="skel" style="height:200px"></div>${'<div class="skel" style="height:56px"></div>'.repeat(4)}</div>`;
  let html; try { html = await (V[st.route] || V.home)(); } catch (e) { html = `<p class="muted" style="padding:30px">Couldn't load this page. Check your connection and try again.</p>`; }
  if (seq !== navSeq) return;
  $("#main").innerHTML = `<div class="view">${html}</div>`; after(); $("#main").scrollTop = 0;
}
window.addEventListener("hashchange", () => { full(false); go(location.hash || "#home"); });

/* ---------- view helpers ---------- */
const avH = (r, cls = "", style = "") => `<span class="av ${cls}" style="--h:${r.h};${style}" aria-hidden="true">${esc(r.ini)}</span>`;
function trackHtml(s, i) { const on = st.surah.id === s.id; return `<button class="track${on ? " on" : ""}${on && st.status !== "playing" ? " paused" : ""}" data-surah="${s.id}" aria-label="${esc(s.en)}, ${esc(s.tr)}"><span class="num">${on ? '<span class="eq"><i></i><i></i><i></i></span>' : `<span class="n">${i ?? s.id}</span><span class="pl">${IC.play}</span>`}</span><span style="min-width:0"><div class="tname">${esc(s.en)}<span class="ar">(${esc(s.ar)})</span></div><div class="tsub">${esc(s.tr)}</div></span></button>`; }
function rowHtml(s, sub) { const on = st.surah.id === s.id; return `<div class="row${on ? " on" : ""}${on && st.status !== "playing" ? " paused" : ""}">${trackHtml(s).replace('<div class="tsub">' + esc(s.tr) + "</div>", '<div class="tsub">' + esc(sub || s.tr) + "</div>")}<span class="meta">${s.ayat} ${L("ayat")}</span><button class="dots" data-ctx="${s.id}" aria-label="More options for ${esc(s.en)}" aria-haspopup="menu">${IC.dots}</button></div>`; }
const rcHtml = r => `<a class="rc" href="#reciter-${r.slug}">${avH(r)}<b>${esc(r.name)}</b><span>${esc(r.country || "Reciter")}</span></a>`;
const rings = `<svg class="rings" viewBox="0 0 100 100" aria-hidden="true">${[10, 18, 26, 34, 42].map(r => `<circle cx="50" cy="50" r="${r}" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width=".6"/>`).join("")}</svg>`;
const collHtml = c => `<a class="coll" href="#collection-${c.slug}" style="--art:${c.art}">${rings}<span>${esc(c.name)}</span></a>`;
const setHtml = s => { const r = RS(s); return r ? `<a class="coll set" href="#reciter-${s}" style="--h:${r.h}">${avH(r)}<small>Full Quran by</small><span>${esc(r.name)}</span></a>` : ""; };
const arrows = id => `<span class="arrows"><button class="ib" data-scroll="${id}" data-dir="-1" aria-label="Scroll back">${IC.back}</button><button class="ib" data-scroll="${id}" data-dir="1" aria-label="Scroll forward">${IC.fwd}</button></span>`;
const sbox = (id, ph) => `<div class="searchbox">${IC.search}<input class="field" id="${id}" placeholder="${esc(ph)}" aria-label="${esc(ph)}"></div>`;
const footer = () => `<footer class="foot"><div>${LOGO}<p class="muted" style="margin:8px 0 0">A free Quran listening app. Built with care, kept free by donations.</p></div><div><b>App</b><a href="#features">Features</a><a href="#surahs">Surahs</a><a href="#tools">Prayer times</a><a href="#islamic">Islamic tools</a></div><div><b>Account</b><a href="#insights">Insights</a><a href="#home" data-open="signin">Sign in</a><a href="#home" data-open="donate">Donate</a></div><div><b>Sources</b><a href="https://tanzil.net" target="_blank" rel="noopener">Tanzil.net (Quran text)</a><a href="https://alquran.cloud" target="_blank" rel="noopener">AlQuran Cloud</a><a href="https://aladhan.com" target="_blank" rel="noopener">Aladhan (prayer times)</a></div></footer>`;
const bookArt = `<svg viewBox="0 0 100 100" aria-hidden="true"><g fill="none" stroke="#d6b77a" stroke-width="1.2" opacity=".9"><rect x="8" y="8" width="84" height="84" rx="4" stroke-opacity=".5"/><path d="M30 40c4-8 12-12 20-12s16 4 20 12" stroke-dasharray="2 3"/><path d="M50 32v42M28 70c8-4 16-4 22 0 6-4 14-4 22 0"/></g></svg>`;

/* ---------- views ---------- */
const V = {};
V.home = () => `<h1>${L("home")}</h1>
<section class="hero" aria-label="${L("heroT")}"><div class="hero-copy"><h3>Try ${LOGO} ${L("heroT")}</h3><p>${L("heroP")}</p><div class="acts" style="margin:0"><button class="pill" data-act="playColl" data-ids="67,32,112,113,114">${L("listen")}</button><button class="pill ghost" data-act="continue">${L("cont")}</button></div></div><div class="hero-art"><div class="glow"><i></i><i></i><i></i></div><div class="book">${bookArt}</div></div></section>
<h2>${L("your")}${arrows("rail")}</h2>
<div class="yr"><a class="reciter-card" href="#reciter-${st.reciter.slug}">${avH(st.reciter, "bigav")}<b>${esc(st.reciter.name)}</b><span>${esc(st.reciter.country || "")}</span></a><div class="rail" id="rail">${SURAHS.slice(0, 40).map(s => trackHtml(s)).join("")}</div></div>
<h2>${L("newR")}<a class="see" href="#reciters">${L("seeAll")}</a></h2><div class="carousel" id="car">${RECITERS.slice(0, 10).map(rcHtml).join("")}</div>
<h2>${L("collections")}${arrows("crail")}</h2><div class="crail" id="crail">${COLLS.map(collHtml).join("")}${SETS.map(setHtml).join("")}</div>
<h2>${L("taj")}${arrows("car2")}</h2><div class="carousel" id="car2">${TAJWID.map(s => RS(s) ? rcHtml(RS(s)) : "").join("")}</div>${footer()}`;
V.collections = () => `<h1>${L("collections")}</h1>${sbox("cq", L("searchPh"))}<div class="cgrid" id="cgrid" style="margin-top:16px">${COLLS.map(collHtml).join("")}${SETS.map(setHtml).join("")}</div>${footer()}`;
V.reciters = () => { const pop = ["ar.alafasy", "ar.abdulbasitmurattal", "ar.mahermuaiqly"].map(RS); return `<h1>${L("reciters")}</h1>${sbox("rq", "Search reciters")}
<div class="pop-hero" style="margin-top:16px"><div class="trio">${pop.map(r => avH(r)).join("")}</div><a class="cap" href="#reciter-${pop[1].slug}"><div><b>Most loved reciters</b><div class="tsub">Murattal recitations</div></div>${IC.fwd}</a></div>
<h2>${L("taj")}</h2><div class="carousel">${TAJWID.map(s => RS(s) ? rcHtml(RS(s)) : "").join("")}</div><h2>All reciters</h2><div class="cgrid" id="rgrid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">${RECITERS.map(rcHtml).join("")}</div>${footer()}`; };
V.reciter = () => { const r = RS(st.param) || RECITERS[0]; return `<button class="ib" data-act="back" aria-label="Back">${IC.back}</button>
<div class="head">${avH(r, "bigav")}<div><h1>${esc(r.name)}</h1><div class="tsub">${esc(r.country || "")}</div><div class="acts"><button class="ib" data-act="shufflePlay" data-rec="${r.slug}" aria-label="Shuffle play">${IC.shuffle}</button><button class="pill" data-act="playRec" data-rec="${r.slug}">${st.reciter.slug === r.slug && st.status === "playing" ? IC.pause + "Pause" : IC.play + "Play"}</button><button class="ib" data-act="share" aria-label="Share">${IC.share}</button></div><p class="bio" id="bio">The complete Quran recited by ${esc(r.name)}${r.country ? " of " + esc(r.country) : ""}, ayah by ayah, so the text on screen follows the recitation exactly. Pick any surah below, or press Play to start from Al-Fatihah.</p><button class="morebtn" data-act="bio" aria-expanded="false">More</button></div></div>
<h2>114 surahs available</h2><div class="list" id="rlist">${SURAHS.map(s => rowHtml(s)).join("")}</div>${footer()}`; };
V.collection = () => { const c = COLLS.find(x => x.slug === st.param) || COLLS[0];
  return `<button class="ib" data-act="back" aria-label="Back">${IC.back}</button><div class="head"><div class="cover" style="--art:${c.art}">${rings}</div><div><h1>${esc(c.name)}</h1><div class="tsub u" style="text-align:start">${esc(c.ur)}</div><div class="acts"><button class="ib" data-act="shuffleColl" data-ids="${c.ids.join(",")}" aria-label="Shuffle play">${IC.shuffle}</button><button class="pill" data-act="playColl" data-ids="${c.ids.join(",")}">${IC.play}Play</button><button class="ib" data-act="share" aria-label="Share">${IC.share}</button></div></div></div>
<h2>${c.ids.length} surahs</h2><div class="seg" id="seg" role="group" aria-label="Order"><span class="ind"></span><button aria-pressed="true" data-seg="all">As listed</button><button aria-pressed="false" data-seg="surah">Quran order</button><button aria-pressed="false" data-seg="short">Shortest first</button></div>${sbox("colq", "Search surahs")}<div class="list" id="clist" style="margin-top:12px" data-ids="${c.ids.join(",")}"></div>${footer()}`; };
V.search = () => `<h1>${L("search")}</h1>${sbox("q", L("searchPh"))}<div id="results" style="margin-top:12px"><p class="muted">Try “kahf”, “mulk”, a number or a reciter name.</p></div>${footer()}`;
V.surahs = () => `<div style="text-align:center;padding:20px 0 10px"><h1 style="font-size:40px;margin-bottom:8px">Surahs of the Quran</h1><p class="muted" style="max-width:60ch;margin:0 auto 18px">The Quran has 114 surahs. Choose one to read its Arabic text with Urdu and English translation and listen to it.</p><div style="max-width:520px;margin:0 auto">${sbox("sq", "Surah name or number")}</div><p class="tsub" id="scount" style="margin-top:8px">114 of 114 surahs</p></div><div class="sgrid" id="sgrid">${SURAHS.map(s => `<a class="scard" href="#surah-${s.id}"><span class="num">${s.id}</span><div><div class="tname">${esc(s.en)}</div><div class="tsub">${esc(s.tr)} · ${s.ayat} verses</div></div><span class="ar">${esc(s.ar)}</span></a>`).join("")}</div>${footer()}`;
V.surah = async () => { const s = SURAHS[(+st.param || 1) - 1] || SURAHS[0]; const d = await surahData(s.id);
  const showUr = st.trans !== "en", showEn = st.trans !== "ur";
  return `<div class="rbar"><b>${s.id}. ${esc(s.en)}</b><span class="muted">${s.ayat} verses · ${esc(st.reciter.name)}</span><i class="prog" id="rprog"></i></div>
<div class="crumbs"><a href="#home">Home</a> › <a href="#surahs">Surahs of the Quran</a></div><h1 style="margin-bottom:6px">Surah ${s.id} ${esc(s.en)}</h1><div style="display:flex;gap:10px;align-items:baseline;flex-wrap:wrap"><span class="ar" style="font-size:24px">${esc(s.ar)}</span><span class="muted">· ${esc(s.tr)} · ${s.ayat} verses</span></div>
<div class="acts"><button class="pill" data-act="readListen" data-s="${s.id}">${st.surah.id === s.id && st.status === "playing" ? IC.pause + "Pause" : IC.play + "Listen"}</button><select id="rsel" style="width:auto" aria-label="Choose reciter">${RECITERS.map(r => `<option value="${r.slug}" ${r.slug === st.reciter.slug ? "selected" : ""}>${esc(r.name)}</option>`).join("")}</select><select id="tsel" style="width:auto" aria-label="Translation"><option value="both" ${st.trans === "both" ? "selected" : ""}>Urdu + English</option><option value="ur" ${st.trans === "ur" ? "selected" : ""}>Urdu only</option><option value="en" ${st.trans === "en" ? "selected" : ""}>English only</option><option value="none" ${st.trans === "none" ? "selected" : ""}>Arabic only</option></select></div>
<h2>Arabic text &amp; translation</h2>${s.id !== 1 && s.id !== 9 ? `<div class="ar" style="text-align:center;font-size:28px;color:var(--acc);margin:6px 0 4px">بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ</div>` : ""}
${d.ayahs.map((a, i) => `<div class="verse" data-v="${i}"><button class="vno" data-from="${s.id}:${i}" aria-label="Play from ayah ${a.n}">${s.id}:${a.n} ▸</button><div class="ar">${a.ar ? a.ar.split(" ").map(w => `<span class="w">${esc(w)}</span>`).join(" ") : '<span class="muted" style="font-size:15px">Arabic text loads from the Quran API when online.</span>'}</div>${showUr && a.ur && st.trans !== "none" ? `<div class="ur">${esc(a.ur)}</div>` : ""}${showEn && a.en && st.trans !== "none" ? `<p>${esc(a.en)}</p>` : ""}</div>`).join("")}${footer()}`; };
V.insights = () => { const days = [], now = new Date(); for (let i = 6; i >= 0; i--) { const d = new Date(now); d.setDate(d.getDate() - i); days.push(d); }
  const mins = d => Math.round((st.stats[dayKey(d)] || 0) / 60), week = days.map(mins), today = (st.stats[dayKey()] || 0), avg = Math.round(week.reduce((a, b) => a + b, 0) / 7);
  const lastWeek = days.map(d => { const x = new Date(d); x.setDate(x.getDate() - 7); return mins(x); }), lwAvg = lastWeek.reduce((a, b) => a + b, 0) / 7, diff = lwAvg ? Math.round((avg - lwAvg) / lwAvg * 100) : 0;
  let streak = 0; { const d = new Date(); if (!(st.stats[dayKey(d)] > 60)) d.setDate(d.getDate() - 1); while (st.stats[dayKey(d)] > 60) { streak++; d.setDate(d.getDate() - 1); } }
  const wk = Date.now() - 7 * 864e5, recCount = {}; st.history.filter(h => h.at > wk).forEach(h => recCount[h.r] = (recCount[h.r] || 0) + 1);
  const top = Object.entries(recCount).sort((a, b) => b[1] - a[1]).slice(0, 4);
  st._chart = { a: week, b: lastWeek, labels: days.map(d => d.toLocaleDateString([], { weekday: "narrow" })) };
  return `<h1>${L("insights")} <span class="sync" id="sync"><i></i><span>${st.user ? "Synced" : "On this device"}</span></span></h1>
<div class="ins"><div class="card ring"><svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="15.9" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="3.5"/><circle id="arc" cx="18" cy="18" r="15.9" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="0 100"/></svg><div><div class="k">Today</div><div class="v">${fmt(today)}</div><button class="tsub" data-open="goal" style="text-decoration:underline">Goal ${st.goal} min</button></div></div>
<div class="card"><div class="k">Daily average</div><div class="v">${avg} <small class="tsub">min</small></div><div class="tsub" style="color:${diff < 0 ? "#ff6b6b" : "#21c26a"}">${diff < 0 ? "▼" : "▲"} ${Math.abs(diff)}% vs last week</div></div>
<div class="card"><div class="k">Streak</div><div class="v">${streak} <small class="tsub">days</small></div><div class="streak">${week.map(m => `<i class="${m >= 1 ? "on" : ""}"></i>`).join("")}</div></div>
<div class="card"><div class="k">Reciters heard</div><div class="v">${Object.keys(recCount).length}</div><div class="tsub">this week</div></div>
<div class="card chartcard"><div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><b>Listening (minutes)</b><button class="tog" id="cmp" aria-pressed="true">Compare with last week<span></span></button></div><div class="fig"><svg id="chart" role="img" aria-label="Minutes listened per day this week, compared with last week"></svg></div><div class="tsub">Listened this week: ${fmt(week.reduce((a, b) => a + b, 0) * 60)}</div></div>
<div class="card"><b>Top reciters</b>${top.length ? top.map(([slug, n]) => { const r = RS(slug) || RECITERS[0]; return `<div style="display:flex;align-items:center;gap:8px;margin-top:10px">${avH(r, "", "width:30px;height:30px;font-size:11px")}<span style="flex:1;font-size:13px">${esc(r.name)}</span><span class="tsub">${n}×</span></div>`; }).join("") : `<p class="tsub">Listen to a surah to see your top reciters.</p>`}</div></div>
<button class="pill ghost exp" style="margin-top:14px" data-act="exp" aria-expanded="false">Listening history ${IC.chev}</button><div class="details" id="details"><div class="card hist" style="margin-top:10px">${st.history.slice(0, 30).map(h => { const s = SURAHS[h.s - 1], r = RS(h.r) || st.reciter; return `<div class="row" style="grid-template-columns:minmax(0,1fr) auto"><button class="track" data-surah="${h.s}" data-ai="${h.a}"><span class="num"><span class="n">${h.s}</span><span class="pl">${IC.play}</span></span><span style="min-width:0"><div class="tname">${esc(s.en)} · ayah ${h.a + 1}</div><div class="tsub">${esc(r.name)}</div></span></button><span class="meta">${new Date(h.at).toLocaleString([], { month: "short", day: "numeric", hour: "numeric", minute: "2-digit" })}</span></div>`; }).join("") || '<p class="tsub">Nothing yet.</p>'}</div></div>${footer()}`; };
V.tools = async () => { let err = ""; try { await loadTimes(); } catch (e) { err = "Couldn't load prayer times."; }
  const np = nextPrayer(), q = qibla(st.loc.lat, st.loc.lng), dist = Math.round(distKm(st.loc.lat, st.loc.lng, 21.4225, 39.8262)), modes = [["Adhan", IC.sound], ["Notify", IC.bell], ["Off", IC.off]];
  return `<h1>${L("tools")}</h1><p class="muted" style="margin-top:-12px">${esc(st.loc.name)} · ${new Date().toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" })}${hijri() ? " · " + esc(hijri()) : ""}${PT.sample ? " · sample times" : ""}${PT.calc ? " · calculated on this device (offline)" : ""}</p>
<div class="chips" style="margin-bottom:16px"><button class="chip" data-act="gps">${IC.pin}My location</button>${CITIES.map((x, i) => `<button class="chip" data-city="${i}" aria-pressed="${x[0] === st.loc.name}">${x[0]}</button>`).join("")}</div>
<div class="tools"><div class="card"><div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px"><b style="font-size:18px">${esc(st.loc.name)}</b><span class="tsub tnum" id="nextp">${np ? np.name + " in " + left(np.at) : ""}</span></div><div class="ptimes" style="margin-top:10px">${err ? `<p class="muted">${err}</p>` : prayerList().map(p => `<div class="pt${np && np.name === p.name && np.at.getDate() === p.at.getDate() ? " next" : ""}"><span class="nm">${p.name} <span class="u" style="font-size:12px;color:var(--ink3)">${p.ur}</span></span><span>${p.at.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" })}</span>${p.name === "Sunrise" ? '<span style="min-width:84px"></span>' : `<button class="al m${st.alarms[p.name]}" data-alarm="${p.name}" aria-label="${p.name} alarm: ${modes[st.alarms[p.name]][0]}">${modes[st.alarms[p.name]][1]}${modes[st.alarms[p.name]][0]}</button>`}</div>`).join("")}</div>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px"><select id="method" style="width:auto" aria-label="Calculation method">${CONFIG.methods.map(([v, l]) => `<option value="${v}" ${v === st.method ? "selected" : ""}>${l}</option>`).join("")}</select><select id="school" style="width:auto" aria-label="Asr"><option value="1" ${st.school === 1 ? "selected" : ""}>Asr: Hanafi</option><option value="0" ${st.school === 0 ? "selected" : ""}>Asr: Standard</option></select></div>
<p class="tsub" style="margin:10px 0 0">${Native ? "Adhan alarms ring even when the app is closed." : "Alarms ring while this page is open. Install the Android app for alarms on a locked phone."}</p></div>
<div class="card" style="text-align:center"><b>Qibla</b><div class="compass" id="qc"><b style="left:50%;top:6px;translate:-50% 0">N</b><b style="right:8px;top:50%;translate:0 -50%">E</b><b style="left:50%;bottom:6px;translate:-50% 0">S</b><b style="left:8px;top:50%;translate:0 -50%">W</b><div class="needle" id="needle"><span class="kaaba"></span></div></div><div class="tsub" id="qdeg">${q.toFixed(1)}° from true north · ${dist.toLocaleString()} km to Makkah</div><button class="pill ghost sm" style="margin-top:10px" data-act="compass">Use phone compass</button></div></div>
<div class="card" style="margin-top:14px;position:relative;overflow:hidden;min-height:170px"><div class="glow"><i></i><i></i><i></i></div><div style="position:relative"><div class="tsub">Ramadan 1448 · expected from 8 February 2027</div><b style="font-size:24px;display:block;margin:4px 0">Islamic calendar</b><p class="muted" style="margin:0 0 12px;max-width:44ch">Today's Hijri date and the coming Islamic events, with a countdown to each.</p><a class="pill" href="#islamic-calendar">Open calendar</a></div></div>${footer()}`; };
V.islamic = async () => { const tab = st.param || "tasbih", tabs = [["tasbih", "Tasbih"], ["duas", "Duas & azkar"], ["kalimas", "Six Kalimas"], ["names", "99 Names"], ["calendar", "Hijri calendar"], ["zakat", "Zakat"], ["namaz", "Namaz rakats"], ["hadith", "Hadith"]];
  let body = "";
  if (tab === "tasbih") { const tb = st.tasbih; if (tb.day !== dayKey()) { tb.day = dayKey(); tb.total = 0; } const d = DATA.dhikr[tb.d];
    body = `<div class="card" style="text-align:center;padding:24px"><div class="chips" style="justify-content:center">${DATA.dhikr.map((x, i) => `<button class="chip" data-dhikr="${i}" aria-pressed="${tb.d === i}">${x[0]}</button>`).join("")}</div><div class="ar" style="font-size:40px;margin:14px 0 0">${d[1]}</div><div class="u muted" style="text-align:center">${d[2]}</div><button class="tasbih" id="tCount" aria-label="Count"><b id="tNum">${tb.c}</b><span class="tsub">of ${tb.target} · tap</span></button><div class="acts" style="justify-content:center"><button class="pill ghost sm" data-act="tTarget">Target: ${tb.target}</button><button class="pill ghost sm" data-act="tReset">Reset</button><span class="chip">Today: <b id="tTot">${tb.total}</b></span></div><p class="tsub">At each target the phone vibrates and moves on: 33 SubhanAllah, 33 Alhamdulillah, 34 Allahu Akbar.</p></div>`; }
  else if (tab === "duas") body = `<div class="tgrid">${DATA.duas.map(([w, ar, ur, src]) => `<article class="card"><div class="k tsub" style="text-transform:uppercase;letter-spacing:.06em;color:var(--acc)">${w}</div><div class="ar" style="font-size:24px;line-height:2;text-align:right;margin:6px 0">${ar}</div><div class="u muted" style="text-align:right">${ur}</div><div class="tsub">${src}</div></article>`).join("")}</div>`;
  else if (tab === "kalimas") body = DATA.kalimas.map(([ti, ut, ar, en]) => `<details class="card kal" style="margin-bottom:10px"><summary><span>${ti}</span><span class="u muted" style="font-weight:400">${ut}</span></summary>${ar ? `<div class="ar" style="font-size:25px;line-height:2.1;text-align:right;color:var(--acc);margin-top:8px">${ar}</div><p class="muted">${en}</p>` : `<p class="muted">Text coming in the next content update.</p>`}</details>`).join("");
  else if (tab === "names") body = `<div class="cgrid">${DATA.names.map(([ar, tr, en, ur], i) => `<div class="card" style="text-align:center"><div class="tsub" style="color:var(--acc)">${i + 1}</div><div class="ar" style="font-size:28px">${ar}</div><b>${tr}</b><div class="tsub">${en}</div><div class="u tsub" style="text-align:center">${ur}</div></div>`).join("")}</div><p class="tsub">Showing 12 of the 99 names.</p>`;
  else if (tab === "calendar") { let hj = hijri(); if (!hj && !SIM) { try { const n = new Date(), g = await getJSON(`${CONFIG.prayerApi}/gToH/${pad(n.getDate())}-${pad(n.getMonth() + 1)}-${n.getFullYear()}`); hj = `${g.hijri.day} ${g.hijri.month.en} ${g.hijri.year} AH`; } catch (e) {} }
    const t0 = new Date(dayKey() + "T00:00:00");
    body = `<div class="card"><div class="k tsub">Today</div><b style="font-size:22px">${esc(hj || "—")}</b><p class="tsub" style="margin:4px 0 0">Islamic dates follow moon sighting and can differ by a day. Follow Pakistan's Ruet-e-Hilal announcements.</p></div>${DATA.events.map(([d, h, n]) => { const dt = new Date(d + "T00:00:00"), days = Math.round((dt - t0) / 864e5); return days < 0 ? "" : `<div class="card" style="display:flex;align-items:center;gap:14px;margin-top:10px"><span class="num" style="width:56px;height:56px;flex-direction:column;display:flex;justify-content:center"><b>${dt.getDate()}</b><small class="tsub">${dt.toLocaleDateString([], { month: "short" })}</small></span><span style="flex:1"><b>${n}</b><div class="tsub">${h} · expected</div></span><span class="tsub" style="color:var(--acc)">${days ? "in " + days + " days" : "today"}</span></div>`; }).join("")}`; }
  else if (tab === "zakat") body = `<div class="tools"><div class="card">${[["cash", "Cash and bank balance"], ["gold", "Gold (value)"], ["silver", "Silver (value)"], ["business", "Business stock and money owed to you"], ["debts", "Debts due now (subtract)"], ["nisab", "Nisab value today"]].map(([id, l]) => `<label class="zrow" for="z-${id}"><span>${l}</span><input class="field" id="z-${id}" data-zakat="${id}" type="number" min="0" inputmode="numeric" placeholder="Rs 0" value="${esc(st.zakat[id])}"></label>`).join("")}</div><div class="card" id="zOut">${zakatOut()}</div></div><p class="tsub">Nisab is the value of 612.36 g of silver, the threshold most used in Pakistan. Ask a scholar for complex cases.</p>`;
  else if (tab === "namaz") body = `<div class="card" style="overflow-x:auto"><table class="rk"><thead><tr style="color:var(--acc)"><th>Prayer</th><th>Before fard</th><th>Fard</th><th>After fard</th><th>Total</th></tr></thead><tbody>${DATA.rakats.map(r => `<tr><td><b>${r[0]}</b></td><td>${r[1]}</td><td><b>${r[2]}</b></td><td>${r[3]}</td><td>${r[4]}</td></tr>`).join("")}</tbody></table></div><p class="tsub">Rakats as commonly taught in the Hanafi school in Pakistan.</p>`;
  else if (tab === "hadith") { const h = DATA.hadith[st.hadith % DATA.hadith.length]; body = `<article class="card" style="padding:24px"><div class="tsub" style="text-transform:uppercase;letter-spacing:.08em;color:var(--acc)">Hadith of the day</div><div class="ar" style="font-size:30px;text-align:right;margin:8px 0">${h[0]}</div><div class="u" style="text-align:right;font-size:16px">${h[1]}</div><p style="font-size:16px">${h[2]}</p><div class="tsub">${h[3]}</div><button class="pill sm" style="margin-top:12px" data-act="nextHadith">Next hadith</button></article>`; }
  return `<h1>${L("islamic")}</h1><div class="chips" style="margin:-6px 0 18px">${tabs.map(([id, l]) => `<a class="chip" href="#islamic-${id}" aria-pressed="${tab === id}" style="text-decoration:none">${l}</a>`).join("")}</div>${body}${footer()}`; };
V.features = () => { const tiles = RECITERS.concat(RECITERS); return `<nav class="lnav" aria-label="Features sections">${["read-along", "sounds", "f-collections", "f-insights", "platforms", "faq"].map(i => `<a href="#${i}" data-jump="${i}">${i.replace("f-", "").replace("-", " ")}</a>`).join("")}</nav>
<div class="fhero"><h1><span class="ln">The Quran,</span><span class="ln">in the voice you love</span></h1><p>Stream every surah from ${RECITERS.length} reciters with Urdu and English translation, free and without ads, in your browser or on Android.</p><div class="acts"><a class="pill" href="#home">${IC.play}Listen for free</a><a class="see" href="#reciters">Browse all reciters ›</a></div></div>
<div class="wall" aria-label="Reciter wall"><div class="track2">${tiles.map(r => avH(r, "tile")).join("")}</div><div class="track2 rev">${tiles.slice().reverse().map(r => avH(r, "tile")).join("")}</div></div>
<section class="fsec" id="no-ads" data-reveal><h2>No ads</h2><p class="muted">Nothing between you and the recitation. No banners, no audio ads between surahs.</p></section>
<section class="fsec two" id="read-along"><div data-reveal><h2>Read along</h2><p class="muted">The text follows the reciter ayah by ayah, with Urdu and English translation underneath.</p><a class="see" href="#surah-1">Open surahs ›</a></div><div class="readcard" data-reveal style="--d:.15s"><div class="ar" id="ra">${SAMPLE[1].slice(0, 3).map(a => a[0]).join(" ۝ ").split(" ").map((w, i) => `<span class="w" data-i="${i}">${w}</span>`).join(" ")}</div><p class="tsub">Reading preview · Al-Fatihah 1:1–3</p></div></section>
<section class="fsec" id="sounds" style="text-align:center"><h2 data-reveal>Background sounds</h2><p class="muted" data-reveal style="--d:.1s">Place a calm sound beneath any recitation and set how loud it plays.</p><div class="chips" style="justify-content:center" data-reveal>${BGS.slice(1).map((b, i) => `<button class="chip" data-scene="${i}" aria-pressed="${i === 0}">${esc(b[0])}</button>`).join("")}</div><div class="scene" id="scene">${BGS.slice(1).map((b, i) => `<div class="${i === 0 ? "on" : ""}" style="background:radial-gradient(circle at 50% 120%,${b[1]},#05070a 70%)"></div>`).join("")}</div></section>
<section class="fsec" id="f-collections"><h2 data-reveal>Collections</h2><p class="muted" data-reveal>Curated sets for work, sleep, protection, Friday and the children.</p><div class="crail">${COLLS.map((c, i) => `<div data-reveal style="--d:${i * .08}s">${collHtml(c)}</div>`).join("")}</div></section>
<section class="fsec two" id="f-insights"><div class="card" data-reveal><div class="ins" style="grid-template-columns:repeat(3,1fr)"><div><div class="tsub">Daily goal</div><b style="font-size:24px">${st.goal} min</b></div><div><div class="tsub">History</div><b style="font-size:24px">${st.history.length}</b></div><div><div class="tsub">Reciters</div><b style="font-size:24px">${RECITERS.length}</b></div></div></div><div data-reveal style="--d:.15s"><h2>Insights</h2><p class="muted">A daily goal, a streak and a clear view of your week.</p></div></section>
<section class="fsec" id="platforms" style="text-align:center"><h2 data-reveal>Listen anywhere</h2><div class="plats" data-reveal>${[["Web", "You're here"], ["Android", "Test APK"], ["iPhone", "Later"], ["Car", "Later"]].map(p => `<div class="plat"><b>${p[0]}</b><small>${p[1]}</small></div>`).join("")}</div></section>
<section class="fsec faq" id="faq"><h2 data-reveal>Frequently asked questions</h2>${[["Is it really free?", "Yes. Every reciter and every surah is free. Donations support the developers."], ["Do I need an account?", (window.TILAWAH_WP ? "No. Signing in only saves your settings and listening history across devices." : "No. Signing in with Google only saves your settings and listening history across devices.")], ["Does it have prayer times and Qibla?", "Yes, for your location, with adhan alarms in the Android app."], ["Which languages are supported?", "English and Urdu."]].map(q => `<details><summary>${q[0]}${IC.plus}</summary><p>${q[1]}</p></details>`).join("")}</section>${footer()}`; };

/* post-render wiring */
let io, raTimer;
function after() {
  chrome(); clearInterval(raTimer); AFTER.forEach(f => { try { f(st.route, st.param); } catch (e) { console.error(e); } });
  if (st.route === "collection") renderClist("all", "");
  if (st.route === "insights") { requestAnimationFrame(() => { const a = $("#arc"); if (a) a.setAttribute("stroke-dasharray", (Math.min(1, (st.stats[dayKey()] || 0) / 60 / st.goal) * 100).toFixed(1) + " 100"); }); drawChart(); if (st.user) { const s = $("#sync"); s.setAttribute("data-syncing", ""); s.lastChild.textContent = "Syncing…"; pushCloud().then(() => { s.removeAttribute("data-syncing"); s.lastChild.textContent = "Synced"; }); } }
  if (st.route === "tools") paintQibla();
  if (st.route === "features") { io?.disconnect(); io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); } }), { root: $("#main"), threshold: .15 }); $$("[data-reveal]").forEach(n => io.observe(n)); let i = 0; const ws = $$("#ra .w"); raTimer = setInterval(() => { ws.forEach((w, j) => { w.classList.toggle("done", j < i); w.classList.toggle("cur", j === i); }); i = (i + 1) % (ws.length + 3); }, 420); }
  $("#main").onscroll = st.route === "surah" ? readerScroll : mobileScroll;
  if (st.route === "surah") paint();
}
function renderClist(mode, q) { const el = $("#clist"); if (!el) return; let items = el.dataset.ids.split(",").map(n => SURAHS[n - 1]); if (mode === "surah") items.sort((a, b) => a.id - b.id); if (mode === "short") items.sort((a, b) => a.ayat - b.ayat); q = q.trim().toLowerCase(); if (q) items = items.filter(s => s.en.toLowerCase().includes(q) || s.tr.toLowerCase().includes(q)); el.innerHTML = items.length ? items.map(s => rowHtml(s, st.reciter.name)).join("") : `<p class="muted" style="padding:16px">${L("none")}</p>`; }
function segInd() { const g = $("#seg"); if (!g) return; const b = g.querySelector("[aria-pressed=true]"), ind = g.querySelector(".ind"); ind.style.left = b.offsetLeft + "px"; ind.style.width = b.offsetWidth + "px"; }
new MutationObserver(() => segInd()).observe($("#main"), { childList: true });
function drawChart() { const s = $("#chart"); if (!s || !st._chart) return; const W = s.clientWidth, H = s.clientHeight; if (!W) return; const { a, b, labels } = st._chart; const mx = Math.max(10, ...a, ...b) * 1.15, pad2 = 24; const x = i => pad2 + i * (W - pad2 * 2) / 6, y = v => H - pad2 - v / mx * (H - pad2 * 2);
  const path = arr => arr.map((v, i) => (i ? "L" : "M") + x(i).toFixed(1) + " " + y(v).toFixed(1)).join(" "); const cmp = $("#cmp")?.getAttribute("aria-pressed") === "true"; const ticks = [0, Math.round(mx / 2), Math.round(mx)];
  s.innerHTML = ticks.map(v => `<line x1="${pad2}" x2="${W - pad2}" y1="${y(v)}" y2="${y(v)}" stroke="rgba(255,255,255,.08)"/><text x="2" y="${y(v) + 4}" fill="rgba(255,255,255,.45)" font-size="11">${v}</text>`).join("") + labels.map((d, i) => `<text x="${x(i)}" y="${H - 4}" text-anchor="middle" fill="rgba(255,255,255,.45)" font-size="11">${d}</text>`).join("") +
    `<path class="series" d="${path(a)} L${x(6)} ${y(0)} L${x(0)} ${y(0)}Z" fill="rgba(255,255,255,.08)"/><path class="series" d="${path(a)}" fill="none" stroke="#fff" stroke-width="2"/><circle cx="${x(6)}" cy="${y(a[6])}" r="4" fill="#3fd0c9"/>` + (cmp ? `<path class="series" d="${path(b)}" fill="none" stroke="rgba(255,255,255,.45)" stroke-width="2" stroke-dasharray="4 4"/>` : ""); }
new ResizeObserver(() => drawChart()).observe($("#main"));
let lastY = 0; function mobileScroll() { const y = $("#main").scrollTop; $("#mhead").classList.toggle("hide", y > lastY && y > 80); lastY = y; }
function readerScroll() { const m = $("#main"), p = m.scrollTop / (m.scrollHeight - m.clientHeight || 1); const b = $("#rprog"); if (b) b.style.transform = `scaleX(${p.toFixed(3)})`; mobileScroll(); }

/* ---------- player engine: per-ayah audio (or a simulated clock in sample mode) ---------- */
const audio = new Audio(); audio.preload = "auto"; const pre = new Audio(); pre.preload = "auto";
let raf, simStart = 0, simDur = 0, simAt = 0, statTick = 0, statSaved = 0, loadSeq = 0;
const curAyah = () => st.data && st.data.ayahs[st.ai];
const frac = () => { if (useSim()) { if (!simDur) return 0; return Math.min(1, (st.status === "playing" ? (performance.now() - simStart) : simAt) / simDur); } return audio.duration ? audio.currentTime / audio.duration : 0; };
const useSim = () => !st.data || !curAyah() || !curAyah().audio;
function paint() {
  const n = st.data ? st.data.ayahs.length : st.surah.ayat, f = frac(), p = n ? (st.ai + f) / n : 0;
  ["#bar", "#fbar"].forEach(s => $(s).style.setProperty("--p", (p * 100).toFixed(2) + "%"));
  $$("[data-seek]").forEach(i => { if (document.activeElement !== i) i.value = Math.round(p * 1000); });
  const cur = useSim() ? f * simDur / 1000 : audio.currentTime, dur = useSim() ? simDur / 1000 : audio.duration;
  $("#mTime").textContent = `Ayah ${Math.min(st.ai + 1, n)} / ${n}`; $("#fCur").textContent = fmt(cur); $("#fDur").textContent = `Ayah ${Math.min(st.ai + 1, n)} / ${n}`;
  const ic = st.status === "loading" ? IC.spin : st.status === "playing" ? IC.pause : IC.play, lb = st.status === "loading" ? "Loading..." : st.status === "playing" ? "Pause" : "Play";
  $$(".mini .play,.pcard .play").forEach(b => { if (b.dataset.ic !== st.status) { b.innerHTML = ic; b.dataset.ic = st.status; b.setAttribute("aria-label", lb); } });
  /* word and ayah highlight in the mushaf panel and the reader */
  const a = curAyah(); if (!a) return;
  const words = a.ar ? a.ar.split(" ").length : 0, wi = Math.min(words - 1, Math.floor(f * words));
  $$("#mcontent .aya").forEach(el => { const k = +el.dataset.k, on = k === st.ai; el.querySelectorAll(".w").forEach((w, j) => { const c = !on ? (k < st.ai ? "w done" : "w") : (j === wi && st.status === "playing" ? "w cur" : j < wi ? "w done" : "w"); if (w.className !== c) w.className = c; }); });
  if (st.route === "surah" && +st.param === st.surah.id) $$(".verse").forEach(v => { const on = +v.dataset.v === st.ai && st.part === "ar"; v.classList.toggle("cur", on && st.status === "playing"); if (on) v.querySelectorAll(".w").forEach((w, j) => { const c = j === wi && st.status === "playing" ? "w cur" : j < wi ? "w done" : "w"; if (w.className !== c) w.className = c; }); });
}
function meta() {
  $("#mTitle").textContent = $("#fTitle").textContent = st.surah.en; $("#mRec").textContent = $("#fRec").textContent = st.reciter.name;
  [$("#mAv"), $("#fAv")].forEach(a => { a.textContent = st.reciter.ini; a.style.setProperty("--h", st.reciter.h); });
  $$(".track[data-surah]").forEach(b => { const s = SURAHS[b.dataset.surah - 1], on = st.surah.id === s.id, was = b.classList.contains("on"); if ((on !== was || on) && !b.dataset.ai) { const row = b.closest(".row"); const n = document.createElement("div"); n.innerHTML = trackHtml(s, b.querySelector(".n")?.textContent); const nb = n.firstChild; if (row) { nb.querySelector(".tsub").textContent = b.querySelector(".tsub").textContent; row.classList.toggle("on", on); row.classList.toggle("paused", on && st.status !== "playing"); } b.replaceWith(nb); } });
  $$("[data-act=playRec]").forEach(b => b.innerHTML = st.reciter.slug === b.dataset.rec && st.status === "playing" ? IC.pause + "Pause" : IC.play + "Play");
  $$("[data-act=readListen]").forEach(b => b.innerHTML = st.surah.id === +b.dataset.s && st.status === "playing" ? IC.pause + "Pause" : IC.play + "Listen");
  const fb = $("[data-act=fav]"); if (fb) { const on = st.fav.has(st.surah.id); fb.setAttribute("aria-pressed", on); fb.querySelector("path").setAttribute("fill", on ? "currentColor" : "none"); }
  renderMushaf(); renderPicker(); mediaMeta();
}
function renderMushaf() {
  const el = $("#mcontent"), d = st.data;
  if (!d || d.id !== st.surah.id) { el.innerHTML = `<p class="tr" style="margin-top:30px">Press play to load ${esc(st.surah.en)}.</p>`; return; }
  el.innerHTML = `<p class="tsub" style="text-align:center">${esc(st.surah.en)} · ${esc(st.surah.ar)}${d.sample && !SAMPLE[d.id] ? " · text loads when online" : ""}</p>` + d.ayahs.map((a, i) => `<div class="aya" data-k="${i}"><div class="ar">${a.ar ? a.ar.split(" ").map(w => `<span class="w">${esc(w)}</span>`).join(" ") : "…"}<span class="aya-n">${a.n}</span></div>${a.ur ? `<p class="tr u" style="text-align:center">${esc(a.ur)}</p>` : ""}${a.en ? `<p class="tr">${esc(a.en)}</p>` : ""}</div>`).join("");
}
function renderPicker(q) { q = (q ?? $("#pq").value).trim().toLowerCase(); const list = SURAHS.filter(s => !q || s.en.toLowerCase().includes(q) || String(s.id) === q || s.tr.toLowerCase().includes(q)); $("#plist").innerHTML = list.map(s => trackHtml(s)).join("") || `<p class="muted" style="padding:12px">${L("none")}</p>`; }
function tick(now) {
  if (st.status !== "playing") return;
  if (statTick) { const k = dayKey(); st.stats[k] = (st.stats[k] || 0) + Math.min(now - statTick, 1000) / 1000; if (now - statSaved > 15000) { statSaved = now; save("stats"); } }
  statTick = now;
  if (useSim() && now - simStart >= simDur) { ayahEnded(); }
  paint(); raf = requestAnimationFrame(tick);
}
async function load(s, autoplay = true, startAi = 0) {
  cancelAnimationFrame(raf); audio.pause(); simAt = 0; const seq = ++loadSeq;
  st.surah = s; st.ai = startAi; st.part = "ar"; st.status = "loading"; st.data = null; meta(); paint();
  const d = await surahData(s.id); if (seq !== loadSeq) return;
  st.data = d; if (st.ai >= d.ayahs.length) st.ai = 0;
  st.last = { s: s.id, a: st.ai }; save("last"); recordHistory();
  if (autoplay) { if (st.ai === 0 && s.id !== 1 && s.id !== 9 && d.bism) st.part = "bism"; playAyah(); } else { st.status = "paused"; paint(); meta(); }
}
function playAyah() {
  const a = curAyah(); if (!a) return ended();
  st.status = "playing"; statTick = 0; simAt = 0;
  if (useSim()) { if (isOffline() && !st.simNote) { st.simNote = 1; toast("Offline: this surah's audio isn't saved, so it reads along without sound"); } audio.pause(); const words = a.ar ? a.ar.split(" ").length : 6; simDur = (1600 + words * 520) / (st.speed || 1); simStart = performance.now(); }
  else { const u = st.part === "bism" ? st.data.bism : a.audio, seq = loadSeq, ai = st.ai, part = st.part;
    const go_ = src => { if (seq !== loadSeq || ai !== st.ai || part !== st.part || st.status !== "playing") return; if (audio.dataset.k !== u) { audio.src = src; audio.dataset.k = u; } else audio.currentTime = 0; audio.volume = st.vol / 100; const p = audio.play(); if (p && p.catch) p.catch(() => { st.status = "paused"; paint(); meta(); toast("Press play to start listening"); }); };
    if (st.data.saved) offlineSrc(u).then(go_); else go_(u);
    const nx = st.data.ayahs[st.ai + 1]; if (!st.data.saved && nx && nx.audio && pre.src !== nx.audio) pre.src = nx.audio; }
  cancelAnimationFrame(raf); raf = requestAnimationFrame(tick); paint(); meta(); bgPlay();
}
// A saved ayah: read it from the app's storage (Android) or Cache Storage (browser) as a blob.
let offBlob = "";
async function offlineSrc(u) {
  const m = u.match(/\/audio\/(?:\d+\/)?([a-z0-9.\-]+)\/(\d+)\.mp3$/i); if (!m) return u;
  const tries = [];
  if (Native) tries.push(() => fetch(`${OFF.base}audio/${m[1]}/${m[2]}.mp3`));
  if ("caches" in window) tries.push(async () => (await caches.open(OFF.audioCache)).match(u));
  for (const t of tries) { try { const r = await t(); if (r && r.ok) { const b = await r.blob(); if (b.size) { if (offBlob) URL.revokeObjectURL(offBlob); offBlob = URL.createObjectURL(b); return offBlob; } } } catch (e) {} }
  return u;
}
function ayahEnded() {
  if (st.part === "bism") { st.part = "ar"; return playAyah(); }
  if (st.ai + 1 < st.data.ayahs.length) { st.ai++; st.last = { s: st.surah.id, a: st.ai }; save("last"); recordHistory(); if (st.mushafScroll !== false) scrollMushaf(); return playAyah(); }
  ended();
}
audio.addEventListener("ended", () => { if (st.status === "playing") ayahEnded(); });
audio.addEventListener("error", () => { if (st.status === "playing" && audio.src) setTimeout(ayahEnded, 500); });
function play() { if (!st.data || st.data.id !== st.surah.id) return load(st.surah, true, st.ai); if (useSim()) { const keep = simAt; st.status = "playing"; simStart = performance.now() - keep; simAt = 0; cancelAnimationFrame(raf); raf = requestAnimationFrame(tick); paint(); meta(); bgPlay(); } else { const p = audio.play(); st.status = "playing"; if (p && p.catch) p.catch(() => {}); cancelAnimationFrame(raf); raf = requestAnimationFrame(tick); paint(); meta(); bgPlay(); } }
function pause() { if (st.status !== "playing") return; st.status = "paused"; if (useSim()) simAt = performance.now() - simStart; else audio.pause(); cancelAnimationFrame(raf); paint(); meta(); bgPause(); save("stats"); }
function toggle() { if (st.status === "loading") return; if (st.status === "playing") pause(); else play(); }
function step(d) { const q = st.queue; let i = q.indexOf(st.surah); if (i < 0) i = st.surah.id - 1; i = st.shuffle ? Math.floor(Math.random() * q.length) : (i + d + q.length) % q.length; load(q[i]); }
function ended() { cancelAnimationFrame(raf); if (sleepEnd) { sleepEnd = false; st.status = "paused"; paint(); meta(); bgPause(); toast("Sleep timer: playback stopped"); return; }
  if (st.repeat === "one") { st.ai = 0; playAyah(); } else if (st.repeat === "all" || st.queue.indexOf(st.surah) < st.queue.length - 1) step(1); else { st.status = "paused"; st.ai = 0; paint(); meta(); bgPause(); } }
function seekTo(v) { const n = st.data ? st.data.ayahs.length : st.surah.ayat; const ai = Math.min(n - 1, Math.floor(v / 1000 * n)); if (!st.data || st.data.id !== st.surah.id) return load(st.surah, true, ai); st.ai = ai; st.part = "ar"; playAyah(); }
function scrollMushaf() { const el = $(`#mcontent .aya[data-k="${st.ai}"]`); if (el && $("#mushaf").dataset.open === "true") el.scrollIntoView({ block: "center", behavior: "smooth" }); }
function recordHistory() { const now = Date.now(), h = st.history[0]; if (h && h.s === st.surah.id && now - h.at < 30 * 60000) { h.a = st.ai; h.at = now; h.r = st.reciter.slug; } else st.history.unshift({ s: st.surah.id, a: st.ai, at: now, r: st.reciter.slug }); if (st.history.length > 200) st.history.length = 200; save("history"); }
let sleepEnd = false, sleepTimer = null;
function mediaMeta() { if (!("mediaSession" in navigator)) return; try { navigator.mediaSession.metadata = new MediaMetadata({ title: st.surah.en + " · " + st.surah.tr, artist: st.reciter.name, album: "Tilawah" }); } catch (e) {} }
if ("mediaSession" in navigator) { try { const m = navigator.mediaSession; m.setActionHandler("play", play); m.setActionHandler("pause", pause); m.setActionHandler("nexttrack", () => step(1)); m.setActionHandler("previoustrack", () => step(-1)); } catch (e) {} }
function toast(m) { const t = $("#toast"); t.textContent = m; t.classList.add("show"); clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove("show"), 2400); }

/* ---------- background sounds, generated in the browser ---------- */
const BG = { ctx: null, nodes: [], gain: null };
function noiseBuf(ctx, kind) { const len = ctx.sampleRate * 6, buf = ctx.createBuffer(2, len, ctx.sampleRate); for (let ch = 0; ch < 2; ch++) { const d = buf.getChannelData(ch); let last = 0, b0 = 0, b1 = 0, b2 = 0, b3 = 0, b4 = 0, b5 = 0, b6 = 0; for (let i = 0; i < len; i++) { const w = Math.random() * 2 - 1; if (kind === "brown") { last = (last + 0.02 * w) / 1.02; d[i] = last * 3.5; } else { b0 = 0.99886 * b0 + w * 0.0555179; b1 = 0.99332 * b1 + w * 0.0750759; b2 = 0.969 * b2 + w * 0.153852; b3 = 0.8665 * b3 + w * 0.3104856; b4 = 0.55 * b4 + w * 0.5329522; b5 = -0.7616 * b5 - w * 0.016898; d[i] = (b0 + b1 + b2 + b3 + b4 + b5 + b6 + w * 0.5362) * 0.11; b6 = w * 0.115926; } } } return buf; }
function bgStop() { BG.nodes.forEach(n => { try { n.stop && n.stop(); n.disconnect(); } catch (e) {} }); BG.nodes = []; BG.gain = null; }
function bgStart() {
  bgStop(); if (st.bgs === "Off") return;
  try {
    BG.ctx = BG.ctx || new (window.AudioContext || window.webkitAudioContext)(); const ctx = BG.ctx; ctx.resume();
    const cfg = { Rain: ["pink", "highpass", 900, 0], River: ["pink", "lowpass", 1400, 0], Wave: ["brown", "lowpass", 800, 0.085], Wind: ["brown", "bandpass", 500, 0.05], Night: ["pink", "lowpass", 3200, 0] }[st.bgs];
    const src = ctx.createBufferSource(); src.buffer = noiseBuf(ctx, cfg[0]); src.loop = true;
    const f = ctx.createBiquadFilter(); f.type = cfg[1]; f.frequency.value = cfg[2];
    const g = ctx.createGain(); g.gain.value = st.bgVol / 100 * 0.6; BG.gain = g;
    src.connect(f);
    if (cfg[3]) { const sw = ctx.createGain(); sw.gain.value = 0.55; const lfo = ctx.createOscillator(); lfo.frequency.value = cfg[3]; const dp = ctx.createGain(); dp.gain.value = 0.45; lfo.connect(dp).connect(sw.gain); f.connect(sw).connect(g); lfo.start(); BG.nodes.push(lfo, dp, sw); } else f.connect(g);
    g.connect(ctx.destination); src.start(); BG.nodes.push(src, f, g);
  } catch (e) {}
}
function bgPlay() { if (st.bgs !== "Off" && !BG.gain) bgStart(); }
function bgPause() { bgStop(); }
function renderBgs() { $("#bgchips").innerHTML = BGS.map(b => `<button class="chip" data-bg="${b[0]}" aria-pressed="${st.bgs === b[0]}">${st.bgs === b[0] && b[0] !== "Off" ? '<span class="pulse"></span>' : ""}${esc(b[0])}</button>`).join(""); }

/* ---------- prayer times, alarms and Qibla ---------- */
const PT = { data: null, key: "", sample: false };
async function loadTimes() {
  const d = new Date(), date = `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()}`, key = [date, st.loc.lat.toFixed(3), st.loc.lng.toFixed(3), st.method, st.school].join("|");
  if (PT.key === key && PT.data) return PT.data;
  const c = LS.get("times", null); if (c && c.key === key) { PT.data = c.data; PT.key = key; PT.sample = false; scheduleAlarms(); return PT.data; }
  const cal = (y, m) => `${CONFIG.prayerApi}/calendar/${y}/${m}?latitude=${st.loc.lat}&longitude=${st.loc.lng}&method=${st.method}&school=${st.school}`;
  try { // A whole month is fetched and saved, so the times keep working offline.
    const month = await getJSON(cal(d.getFullYear(), d.getMonth() + 1), 12000, SIM);
    PT.data = month.find(x => +x.date.gregorian.day === d.getDate()) || month[d.getDate() - 1]; if (!PT.data) throw 0;
    PT.sample = false; PT.calc = false; LS.set("times", { key, data: PT.data });
    if (PT.data.meta && PT.data.meta.timezone) { const z = LS.get("tz", {}); z[st.loc.lat.toFixed(2) + "," + st.loc.lng.toFixed(2)] = PT.data.meta.timezone; LS.set("tz", z); }
    if (!isOffline()) { const n = new Date(d.getFullYear(), d.getMonth() + 1, 1); getJSON(cal(n.getFullYear(), n.getMonth() + 1)).catch(() => {}); } // next month too
  } catch (e) { PT.data = calcTimes(d); PT.sample = false; PT.calc = true; }
  PT.key = key; scheduleAlarms(); return PT.data;
}
/* Prayer times calculated on the device (standard astronomical method), used when offline and no
   saved calendar covers today. Same angles as the chosen Aladhan method; Asr by the chosen school. */
function locTz(at) {
  const z = LS.get("tz", {})[st.loc.lat.toFixed(2) + "," + st.loc.lng.toFixed(2)];
  if (z) { try { const p = new Date(at.toLocaleString("en-US", { timeZone: z })), u = new Date(at.toLocaleString("en-US", { timeZone: "UTC" })); return (p - u) / 36e5; } catch (e) {} }
  const dev = -at.getTimezoneOffset() / 60; return Math.abs(st.loc.lng / 15 - dev) <= 1.5 ? dev : Math.round(st.loc.lng / 15);
}
function calcTimes(day) {
  const M = { 1: [18, 18], 3: [18, 17], 4: [18.5, "90m"] }[st.method] || [18, 18], lat = st.loc.lat, lng = st.loc.lng, tz = locTz(day);
  const rad = x => x * Math.PI / 180, deg = x => x * 180 / Math.PI, fix = (a, b) => { a = a - b * Math.floor(a / b); return a < 0 ? a + b : a; };
  const y = day.getFullYear(), mo = day.getMonth() + 1, dd = day.getDate(), Y = mo <= 2 ? y - 1 : y, Mo = mo <= 2 ? mo + 12 : mo, A = Math.floor(Y / 100), B = 2 - A + Math.floor(A / 4);
  const jd0 = Math.floor(365.25 * (Y + 4716)) + Math.floor(30.6001 * (Mo + 1)) + dd + B - 1524.5 - lng / (15 * 24);
  const sun = jd => { const D = jd - 2451545, g = fix(357.529 + .98560028 * D, 360), q = fix(280.459 + .98564736 * D, 360), L = fix(q + 1.915 * Math.sin(rad(g)) + .02 * Math.sin(rad(2 * g)), 360), e = 23.439 - .00000036 * D;
    const RA = fix(deg(Math.atan2(Math.cos(rad(e)) * Math.sin(rad(L)), Math.cos(rad(L)))) / 15, 24); return { decl: deg(Math.asin(Math.sin(rad(e)) * Math.sin(rad(L)))), eqt: q / 15 - RA }; };
  const noon = t => fix(12 - sun(jd0 + t).eqt, 24);
  const angleTime = (ang, t, ccw) => { const dc = sun(jd0 + t).decl, n = noon(t); const T = deg(Math.acos((-Math.sin(rad(ang)) - Math.sin(rad(dc)) * Math.sin(rad(lat))) / (Math.cos(rad(dc)) * Math.cos(rad(lat))))) / 15; return n + (ccw ? -T : T); };
  const asr = (f, t) => { const dc = sun(jd0 + t).decl; return angleTime(-deg(Math.atan(1 / (f + Math.tan(rad(Math.abs(lat - dc)))))), t, false); };
  let t = { Fajr: 5, Sunrise: 6, Dhuhr: 12, Asr: 13, Maghrib: 18, Isha: 18 };
  for (let i = 0; i < 2; i++) { const p = k => t[k] / 24;
    t = { Fajr: angleTime(M[0], p("Fajr"), true), Sunrise: angleTime(.833, p("Sunrise"), true), Dhuhr: noon(p("Dhuhr")), Asr: asr(st.school === 1 ? 2 : 1, p("Asr")), Maghrib: angleTime(.833, p("Maghrib"), false), Isha: typeof M[1] === "number" ? angleTime(M[1], p("Isha"), false) : 0 }; }
  if (typeof M[1] !== "number") t.Isha = t.Maghrib + 1.5;
  const hm = h => { if (!isFinite(h)) return "--:--"; h = fix(h + tz - lng / 15, 24); let m = Math.round(h * 60); return pad(Math.floor(m / 60) % 24) + ":" + pad(m % 60); };
  let hj = null; try { const parts = Object.fromEntries(new Intl.DateTimeFormat("en-u-ca-islamic-umalqura", { day: "numeric", month: "long", year: "numeric" }).formatToParts(day).map(x => [x.type, x.value])); hj = { day: parts.day, month: { en: parts.month }, year: String(parts.year || parts.relatedYear || "").replace(/\D.*$/, "") }; } catch (e) {}
  return { timings: Object.fromEntries(PN.map(([n]) => [n, hm(t[n])])), date: hj ? { hijri: hj } : null };
}
function prayerList(off = 0) { if (!PT.data) return []; const b = new Date(); b.setDate(b.getDate() + off); return PN.map(([name, ur]) => { const [h, m] = String(PT.data.timings[name]).split(" ")[0].split(":").map(Number); return { name, ur, at: new Date(b.getFullYear(), b.getMonth(), b.getDate(), h, m) }; }); }
function nextPrayer() { const now = new Date(); return [...prayerList(0), ...prayerList(1)].filter(p => p.name !== "Sunrise").find(p => p.at > now) || null; }
const left = at => { const s = Math.max(0, Math.floor((at - new Date()) / 1000)); return `${Math.floor(s / 3600)}h ${pad(Math.floor(s % 3600 / 60))}m ${pad(s % 60)}s`; };
const hijri = () => { const h = PT.data && PT.data.date && PT.data.date.hijri; return h ? `${h.day} ${h.month.en} ${h.year} AH` : ""; };
window.addEventListener("online", () => { if (SIM) { SIM = false; cache.clear(); probe(); } chrome(); });
window.addEventListener("offline", () => { chrome(); toast("You're offline. Saved surahs, prayer times and lessons still work."); });
let webTimers = [];
function scheduleAlarms() {
  if (!PT.data || PT.sample) return; const now = Date.now();
  const items = [...prayerList(0), ...prayerList(1)].filter(p => p.name !== "Sunrise" && st.alarms[p.name] !== 2 && p.at > now).map(p => ({ id: p.name + "-" + dayKey(p.at), title: `${p.name} · ${p.ur}`, body: `It is time for ${p.name} prayer`, at: p.at.getTime(), adhan: st.alarms[p.name] === 0 }));
  if (Native && Native.scheduleAlarms) { try { Native.scheduleAlarms(JSON.stringify(items)); } catch (e) {} return; }
  webTimers.forEach(clearTimeout); webTimers = items.filter(i => i.at - now < 2147483647).map(i => setTimeout(() => { toast(i.body); try { if (Notification.permission === "granted") new Notification(i.title, { body: i.body }); } catch (e) {} }, i.at - now));
}
const rad = d => d * Math.PI / 180;
function qibla(lat, lng) { const f1 = rad(lat), f2 = rad(21.4225), dl = rad(39.8262 - lng); return (Math.atan2(Math.sin(dl) * Math.cos(f2), Math.cos(f1) * Math.sin(f2) - Math.sin(f1) * Math.cos(f2) * Math.cos(dl)) * 180 / Math.PI + 360) % 360; }
function distKm(a1, b1, a2, b2) { const x = rad(a1), y = rad(a2); return 6371 * Math.acos(Math.min(1, Math.sin(x) * Math.sin(y) + Math.cos(x) * Math.cos(y) * Math.cos(rad(b2 - b1)))); }
function paintQibla() { const q = qibla(st.loc.lat, st.loc.lng), n = $("#needle"), c = $("#qc"); if (!n) return; const h = st.heading;
  requestAnimationFrame(() => { n.style.transform = `rotate(${h == null ? q : q - h}deg)`; });
  if (h != null) { const off = ((q - h) % 360 + 540) % 360 - 180; $("#qdeg").innerHTML = Math.abs(off) <= 4 ? '<span class="qok">You are facing the Qibla</span>' : `Turn ${Math.abs(Math.round(off))}° ${off > 0 ? "right" : "left"} · Qibla ${q.toFixed(0)}°`; } }
function onOrient(e) { let h = null; if (typeof e.webkitCompassHeading === "number") h = e.webkitCompassHeading; else if (typeof e.alpha === "number" && (e.absolute || e.type === "deviceorientationabsolute")) h = 360 - e.alpha; if (h != null) { st.heading = (h + 360) % 360; paintQibla(); } }
async function startCompass() { try { if (typeof DeviceOrientationEvent !== "undefined" && DeviceOrientationEvent.requestPermission) await DeviceOrientationEvent.requestPermission(); } catch (e) {} window.addEventListener("deviceorientationabsolute", onOrient); window.addEventListener("deviceorientation", onOrient); setTimeout(() => { if (st.heading == null) toast("No compass sensor found. The needle shows the bearing from true north."); }, 2500); }
function zakatOut() { const z = st.zakat, v = k => Math.max(0, Number(z[k]) || 0), net = v("cash") + v("gold") + v("silver") + v("business") - v("debts"), nis = v("nisab"), due = nis > 0 && net >= nis ? Math.round(net * 0.025) : 0, f = n => Math.max(0, n).toLocaleString("en-PK");
  return `<div class="k tsub">Net zakatable wealth</div><div class="v" style="font-size:26px;font-weight:700">Rs ${f(net)}</div><div class="k tsub" style="margin-top:10px">Zakat due (2.5%)</div><div style="font-size:34px;font-weight:800;color:var(--acc)">Rs ${f(due)}</div><p class="tsub">${!nis ? "Enter the nisab value to check whether zakat is due." : net >= nis ? "Above nisab. If you have held it for a lunar year, zakat is due." : "Below nisab, so no zakat is due."}</p>`; }

/* ---------- overlays ---------- */
let lastFocus;
function openDlg(id) { lastFocus = document.activeElement; $$(".dlg").forEach(d => d.dataset.state = "closed"); const d = $("#dlg-" + id); d.dataset.state = "open"; $("#scrim").dataset.state = "open"; setTimeout(() => d.querySelector("button:not(.x),input")?.focus(), 50); if (id === "goal") buildWheel(); if (id === "donate") burst(); }
function closeDlg() { $$(".dlg").forEach(d => d.dataset.state = "closed"); $("#scrim").dataset.state = "closed"; lastFocus?.focus?.(); }
function burst() { const h = $("#heart"); for (let i = 0; i < 8; i++) { const n = document.createElement("span"); n.className = "fh"; n.innerHTML = SV('<path d="M12 21 3.5 12.6A5.2 5.2 0 0 1 12 6a5.2 5.2 0 0 1 8.5 6.6z"/>'); const a = Math.random() * Math.PI * 2, r = rnd(40, 80); n.style.cssText = `--hx:${Math.cos(a) * r}px;--hy:${Math.sin(a) * r - 30}px;--hd:${(i * .08).toFixed(2)}s`; h.appendChild(n); setTimeout(() => n.remove(), 2300); } }
function buildWheel() { const w = $("#wheel"); w.innerHTML = Array.from({ length: 12 }, (_, i) => (i + 1) * 5).map(v => `<div role="option" data-v="${v}" aria-selected="${v === st.goal}"><span>${v} min</span></div>`).join(""); const sel = w.querySelector(`[data-v="${st.goal}"]`) || w.firstChild; w.scrollTop = sel.offsetTop - 80; wheelSel(); }
function wheelSel() { const w = $("#wheel"), c = w.scrollTop + 100; let best; if (!w.children.length) return st.goal; w.querySelectorAll("[data-v]").forEach(o => { const d = Math.abs(o.offsetTop + 20 - c); if (!best || d < best.d) best = { o, d }; }); w.querySelectorAll("[data-v]").forEach(o => { o.classList.toggle("sel", o === best.o); o.setAttribute("aria-selected", o === best.o); }); return +best.o.dataset.v; }
$("#wheel").addEventListener("scroll", wheelSel);
function full(o) { $("#full").dataset.state = o ? "open" : "closed"; if (o) { $("[data-act=closeFull]").focus(); renderMushaf(); paint(); } else { closePops(); } }
function mushaf(o) { o = o ?? $("#mushaf").dataset.open !== "true"; $("#mushaf").dataset.open = o; $("#full").dataset.mushaf = o; $("[data-act=mushaf]").setAttribute("aria-pressed", o); if (o) { $("#picker").dataset.state = "closed"; setTimeout(scrollMushaf, 400); } }
function picker() { const p = $("#picker"), o = p.dataset.state !== "open"; if (o && $("#full").dataset.state !== "open") full(true); p.dataset.state = o ? "open" : "closed"; if (o) { mushaf(false); renderPicker(); setTimeout(() => $("#plist .on")?.scrollIntoView({ block: "center" }), 60); } }
function closePops(except) { $$(".pop").forEach(p => { if (p !== except) p.dataset.state = "closed"; }); $$("[data-act=vol],[data-act=bgs]").forEach(b => b.setAttribute("aria-expanded", "false")); }
function openCtx(btn) { const m = $("#ctx"), r = btn.getBoundingClientRect(); st.ctx = +btn.dataset.ctx; m.style.top = Math.min(innerHeight - 170, r.bottom + 6) + "px"; m.style.left = Math.max(8, r.right - 180) + "px"; m.dataset.state = "open"; m.querySelector("button").focus(); }
function closeCtx() { $("#ctx").dataset.state = "closed"; }
function setBanner(v) { $("#banner").dataset.visible = v; document.documentElement.style.setProperty("--bo", v ? ($("#banner").offsetHeight) + "px" : "0px"); }
async function copyText(t, label) { try { if (Native && Native.copy) Native.copy(t); else await navigator.clipboard.writeText(t); toast((label || "Text") + " copied"); } catch (e) { toast(t); } }
function share() { copyText(location.href.split("#")[0] + "#surah-" + st.surah.id, "Link"); }
$("#bankRows").innerHTML = CONFIG.support.map(([k, v]) => `<div><span>${esc(k)}</span><b>${esc(v)}</b></div>`).join("");

/* ---------- events ---------- */
document.addEventListener("click", e => {
  const b = e.target.closest("button,a"); if (!b) return; const d = b.dataset, act = d.act;
  if (!e.target.closest(".pop") && !b.closest("[data-act=vol],[data-act=vol2],[data-act=bgs]")) closePops();
  if (!b.closest("#ctx") && !d.ctx) closeCtx();
  if (d.open) { e.preventDefault(); openDlg(d.open); return; }
  if (b.hasAttribute("data-close")) { closeDlg(); return; }
  if (d.jump) { e.preventDefault(); document.getElementById(d.jump)?.scrollIntoView({ behavior: "smooth" }); return; }
  if (d.ctx) { e.stopPropagation(); $("#ctx").dataset.state === "open" && st.ctx === +d.ctx ? closeCtx() : openCtx(b); return; }
  if (d.surah) { const s = SURAHS[d.surah - 1]; if (d.ai !== undefined) { load(s, true, +d.ai); return; } if (st.surah.id === s.id && st.data) toggle(); else { if (b.closest("#plist")) st.queue = SURAHS; load(s); } return; }
  if (d.from) { const [n, i] = d.from.split(":").map(Number); if (st.surah.id === n && st.data && st.data.id === n) { st.ai = i; st.part = "ar"; playAyah(); } else load(SURAHS[n - 1], true, i); return; }
  if (d.scroll) { const el = $("#" + d.scroll); el.scrollBy({ left: el.clientWidth * .8 * d.dir * (st.lang === "ur" ? -1 : 1), behavior: "smooth" }); return; }
  if (d.city) { const c = CITIES[+d.city]; st.loc = { name: c[0], lat: c[1], lng: c[2] }; save("loc"); PT.key = ""; st.route = ""; go("#tools"); return; }
  if (d.alarm) { st.alarms[d.alarm] = (st.alarms[d.alarm] + 1) % 3; save("alarms"); scheduleAlarms(); toast(`${d.alarm} alarm: ${["Adhan", "Notify", "Off"][st.alarms[d.alarm]]}`); if (Native && Native.ensureAlarmPermission) try { Native.ensureAlarmPermission(); } catch (x) {} else if ("Notification" in window && Notification.permission === "default") Notification.requestPermission(); st.route = ""; go("#tools"); return; }
  if (d.scene !== undefined) { $$("[data-scene]").forEach(c => c.setAttribute("aria-pressed", c === b)); $$("#scene div").forEach((n, i) => n.classList.toggle("on", i === +d.scene)); return; }
  if (d.seg) { $$("#seg button").forEach(x => x.setAttribute("aria-pressed", x === b)); segInd(); renderClist(d.seg, $("#colq")?.value || ""); return; }
  if (d.bg !== undefined) { st.bgs = d.bg; $("#bgsCur").textContent = st.bgs === "Off" ? "" : ": " + st.bgs; renderBgs(); if (st.status === "playing" || st.bgs === "Off") bgStart(); return; }
  if (d.dhikr) { st.tasbih.d = +d.dhikr; st.tasbih.c = 0; save("tasbih"); st.route = ""; go("#islamic-tasbih"); return; }
  if (b.id === "tCount") { const tb = st.tasbih; tb.c++; tb.total++; if (tb.c >= tb.target) { try { navigator.vibrate && navigator.vibrate(120); } catch (x) {} const std = tb.target === 33 || tb.target === 34; tb.c = 0; if (std) { tb.d = (tb.d + 1) % 3; tb.target = tb.d === 2 ? 34 : 33; } save("tasbih"); st.route = ""; go("#islamic-tasbih"); return; } try { navigator.vibrate && navigator.vibrate(12); } catch (x) {} save("tasbih"); $("#tNum").textContent = tb.c; $("#tTot").textContent = tb.total; return; }
  switch (act) {
    case "toggle": toggle(); break; case "prev": step(-1); break; case "next": step(1); break;
    case "shuffle": st.shuffle = !st.shuffle; $$("[data-act=shuffle]").forEach(x => { x.classList.toggle("act", st.shuffle); x.setAttribute("aria-pressed", st.shuffle); }); toast(st.shuffle ? "Shuffle on" : "Shuffle off"); break;
    case "repeat": st.repeat = { off: "all", all: "one", one: "off" }[st.repeat]; $$("[data-act=repeat]").forEach(x => { x.classList.toggle("act", st.repeat !== "off"); x.querySelector(".badge").textContent = st.repeat === "one" ? "1" : ""; x.setAttribute("aria-label", "Repeat: " + st.repeat); }); toast({ off: "Repeat off", all: "Repeat the list", one: "Repeat this surah" }[st.repeat]); break;
    case "vol": case "vol2": { const p = act === "vol" ? $("#volPop") : $("#volPop2"), o = p.dataset.state !== "open"; closePops(p); p.dataset.state = o ? "open" : "closed"; b.setAttribute("aria-expanded", o); break; }
    case "bgs": { const p = $("#bgsPop"), o = p.dataset.state !== "open"; closePops(p); p.dataset.state = o ? "open" : "closed"; b.setAttribute("aria-expanded", o); renderBgs(); break; }
    case "picker": picker(); break; case "mushaf": mushaf(); break;
    case "fav": { const on = !st.fav.has(st.surah.id); on ? st.fav.add(st.surah.id) : st.fav.delete(st.surah.id); save("fav"); meta(); toast(on ? "Added to favourites" : "Removed from favourites"); break; }
    case "share": share(); break; case "closeFull": full(false); break; case "openFull": full(true); break;
    case "continue": { const s = st.last ? SURAHS[st.last.s - 1] : SURAHS[0]; load(s, true, st.last ? st.last.a : 0); full(true); break; }
    case "back": location.hash = st.prev || "#home"; break;
    case "bio": { const p = $("#bio"), o = !p.classList.contains("open"); p.classList.toggle("open", o); b.textContent = o ? "Less" : "More"; b.setAttribute("aria-expanded", o); break; }
    case "playRec": case "shufflePlay": { const r = RS(d.rec) || st.reciter; if (act === "shufflePlay") { st.shuffle = true; $$("[data-act=shuffle]").forEach(x => x.classList.add("act")); } const changed = r.slug !== st.reciter.slug; if (changed) { st.reciter = r; save("reciter"); } st.queue = SURAHS; if (act === "playRec" && !changed && st.data) toggle(); else load(act === "shufflePlay" ? SURAHS[Math.floor(Math.random() * 114)] : (changed ? st.surah : SURAHS[0])); break; }
    case "playColl": st.queue = d.ids.split(",").map(i => SURAHS[i - 1]); load(st.queue[0]); full(true); break;
    case "shuffleColl": st.queue = d.ids.split(",").map(i => SURAHS[i - 1]); st.shuffle = true; $$("[data-act=shuffle]").forEach(x => x.classList.add("act")); load(st.queue[Math.floor(Math.random() * st.queue.length)]); break;
    case "readListen": { const id = +d.s; if (st.surah.id === id && st.data && st.data.id === id) toggle(); else load(SURAHS[id - 1]); break; }
    case "ctxShare": if (st.ctx) copyText(location.href.split("#")[0] + "#surah-" + st.ctx, "Link to " + SURAHS[st.ctx - 1].en); closeCtx(); break;
    case "ctxRead": closeCtx(); location.hash = "#surah-" + st.ctx; break;
    case "ctxQueue": { const s = SURAHS[st.ctx - 1]; const q = st.queue.slice(); q.splice(q.indexOf(st.surah) + 1, 0, s); st.queue = q; toast(s.en + " plays next"); closeCtx(); break; }
    case "exp": { const p = $("#details"), o = b.getAttribute("aria-expanded") !== "true"; b.setAttribute("aria-expanded", o); p.style.height = o ? p.scrollHeight + "px" : "0px"; break; }
    case "saveGoal": st.goal = wheelSel(); save("goal"); closeDlg(); if (st.route === "insights") { st.route = ""; go("#insights"); } toast("Daily goal: " + st.goal + " min"); break;
    case "google": signIn(); break; case "signout": signOut(); break;
    case "copyBank": copyText(CONFIG.support.map(([k, v]) => k + ": " + v).join("\n"), "Account details"); break;
    case "closeBanner": setBanner(false); LS.set("bannerDay", dayKey()); break;
    case "gps": useGps(); break; case "compass": startCompass(); break;
    case "tTarget": { const s = [33, 34, 100, 1000]; st.tasbih.target = s[(s.indexOf(st.tasbih.target) + 1) % s.length]; st.tasbih.c = 0; save("tasbih"); st.route = ""; go("#islamic-tasbih"); break; }
    case "tReset": st.tasbih.c = 0; save("tasbih"); st.route = ""; go("#islamic-tasbih"); break;
    case "nextHadith": st.hadith++; st.route = ""; go("#islamic-hadith"); break;
  }
});
document.addEventListener("input", e => {
  const t = e.target, v = t.value.trim().toLowerCase();
  if (t.matches("[data-seek]")) { const n = st.data ? st.data.ayahs.length : st.surah.ayat; $$("[data-seek]").forEach(x => x.value = t.value); $("#mTime").textContent = `Ayah ${Math.min(n, Math.floor(t.value / 1000 * n) + 1)} / ${n}`; }
  else if (t.dataset.vol) { st[t.dataset.vol] = +t.value; save(t.dataset.vol); $$(`[data-vol=${t.dataset.vol}]`).forEach(x => { if (x !== t) x.value = t.value; }); audio.volume = st.vol / 100; if (BG.gain) BG.gain.gain.value = st.bgVol / 100 * 0.6; }
  else if (t.id === "pq") renderPicker(t.value);
  else if (t.id === "colq") renderClist($("#seg [aria-pressed=true]").dataset.seg, t.value);
  else if (t.id === "sq") { let n = 0; $$("#sgrid .scard").forEach((c, i) => { const s = SURAHS[i], ok = !v || s.en.toLowerCase().includes(v) || s.tr.toLowerCase().includes(v) || String(s.id) === v || s.ar.includes(t.value); c.hidden = !ok; n += ok; }); $("#scount").textContent = n + " of 114 surahs"; }
  else if (t.id === "rq") { $$("#rgrid .rc").forEach((c, i) => c.hidden = !!v && !RECITERS[i].name.toLowerCase().includes(v)); }
  else if (t.id === "cq") { $$("#cgrid .coll").forEach(c => c.hidden = !!v && !c.textContent.toLowerCase().includes(v)); }
  else if (t.id === "q") { clearTimeout(t._d); t._d = setTimeout(() => doSearch(v), 150); }
  else if (t.dataset.zakat) { st.zakat[t.dataset.zakat] = t.value; $("#zOut").innerHTML = zakatOut(); }
});
document.addEventListener("change", e => {
  const t = e.target;
  if (t.matches("[data-seek]")) seekTo(+t.value);
  if (t.id === "lang") { st.lang = t.value; save("lang"); document.documentElement.lang = st.lang; document.documentElement.dir = st.lang === "ur" ? "rtl" : "ltr"; $$("[data-i]").forEach(n => n.textContent = L(n.dataset.i)); st.route = ""; go(location.hash || "#home"); }
  if (t.id === "rsel") { const r = RS(t.value); if (r) { st.reciter = r; save("reciter"); const wasPlaying = st.status === "playing"; if (st.data) load(st.surah, wasPlaying, st.ai); meta(); } }
  if (t.id === "tsel") { st.trans = t.value; save("trans"); st.route = ""; go(location.hash); }
  if (t.id === "method" || t.id === "school") { st[t.id] = +t.value; save(t.id); PT.key = ""; LS.set("times", null); st.route = ""; go("#tools"); }
});
document.addEventListener("click", e => { const t = e.target.closest("#cmp"); if (!t) return; t.setAttribute("aria-pressed", t.getAttribute("aria-pressed") !== "true"); drawChart(); });
function doSearch(v) { const el = $("#results"); if (!el) return; if (!v) { el.innerHTML = ""; return; } const s = SURAHS.filter(x => x.en.toLowerCase().includes(v) || x.tr.toLowerCase().includes(v) || String(x.id) === v).slice(0, 8), r = RECITERS.filter(x => x.name.toLowerCase().includes(v)), c = COLLS.filter(x => x.name.toLowerCase().includes(v) || x.ids.some(id => SURAHS[id - 1].en.toLowerCase().includes(v)));
  el.innerHTML = (s.length + r.length + c.length) ? s.map(x => trackHtml(x)).join("") + c.map(x => `<a class="track" href="#collection-${x.slug}"><span class="num" style="background:${x.art}"></span><span class="tname">${esc(x.name)}</span></a>`).join("") + r.map(x => `<a class="track" href="#reciter-${x.slug}">${avH(x, "", "width:40px;height:40px;font-size:13px")}<span class="tname">${esc(x.name)}</span></a>`).join("") : `<p class="muted">${L("none")}</p>`; }
document.addEventListener("keydown", e => {
  if (e.target.matches("input,select,textarea")) return;
  if (e.key === " ") { e.preventDefault(); toggle(); }
  else if (e.key === "Escape") { if ($("#ctx").dataset.state === "open") closeCtx(); else if ($(".pop[data-state=open]")) closePops(); else if ($("#scrim").dataset.state === "open") closeDlg(); else if ($("#picker").dataset.state === "open") picker(); else if ($("#full").dataset.state === "open") full(false); }
  else if (e.shiftKey && e.key === "ArrowRight") step(1); else if (e.shiftKey && e.key === "ArrowLeft") step(-1);
});
$("#scrim").onclick = closeDlg;
function useGps() { if (!navigator.geolocation) return toast("Location isn't available on this device"); toast("Finding your location…"); navigator.geolocation.getCurrentPosition(p => { st.loc = { name: "My location", lat: +p.coords.latitude.toFixed(4), lng: +p.coords.longitude.toFixed(4) }; save("loc"); PT.key = ""; LS.set("times", null); st.route = ""; go("#tools"); }, () => toast("Location permission was denied"), { timeout: 15000, maximumAge: 600000 }); }

/* ---------- Google sign-in and cloud sync (Firebase, optional) ----------
   When the app runs inside the WordPress plugin, window.TILAWAH_WP is set and
   the same settings and history sync to the visitor's WordPress account instead. */
const WPB = window.TILAWAH_WP || null;
const Sync = { ready: false, db: null, timer: null, due: 0, status: "" };
async function wpFetch(method, body, tries = 0) {
  // Busy shared hosts sometimes refuse a request (429/503/508): wait and try again.
  const again = () => new Promise(ok => setTimeout(ok, 1200 * (tries + 1))).then(() => wpFetch(method, body, tries + 1));
  let r;
  try { r = await fetch(WPB.rest + "me", { method, credentials: "same-origin", headers: Object.assign({ "X-WP-Nonce": WPB.nonce }, body ? { "Content-Type": "application/json" } : {}), body: body ? JSON.stringify(body) : undefined }); }
  catch (e) { if (tries < 3) return again(); throw e; }
  if ((r.status === 429 || r.status >= 500) && tries < 3) return again();
  const j = await r.json().catch(() => ({}));
  if (!r.ok) { const e = new Error(j.message || ("HTTP " + r.status)); e.code = j.code || ""; throw e; }
  return j;
}
const topWin = () => { try { return window.top.location.href ? window.top : window; } catch (e) { return window; } };
function initSync() {
  if (WPB) {
    $$('[data-i="signBtn"]').forEach(n => { n.textContent = L("signBtn"); const g = n.previousElementSibling; if (g && g.tagName === "svg") g.style.display = "none"; });
    const note = $("#signNote"); if (note) { note.dataset.i = "signNote"; note.textContent = L("signNote"); }
    // A page restored from the back/forward cache may show an old signed-in/out state.
    window.addEventListener("pageshow", e => { if (e.persisted) location.reload(); });
    Sync.ready = true;
    const start = (n = 0) => { st.user = WPB.user; pullCloud().catch(e => { Sync.status = e.code === "tilawah_suspended" ? e.message : "Couldn't load your saved data, retrying…";
      if (e.code !== "tilawah_suspended" && n < 5) setTimeout(() => start(n + 1), 15000); }).then(chrome); };
    if (WPB.user) { start(); return; }
    // The page may be a cached signed-out copy: ask the site who is signed in.
    const ask = (n = 0) => fetch(WPB.session, { credentials: "same-origin", cache: "no-store" }).then(r => { if (!r.ok) throw new Error(r.status); return r.json(); }).catch(e => { if (n < 4) return new Promise(ok => setTimeout(ok, 1000 * (n + 1))).then(() => ask(n + 1)); throw e; });
    if (WPB.session) ask().then(j => {
      let prev = null; try { prev = localStorage.getItem("tw_wpuid"); } catch (e) {}
      const switched = id => { try { SYNC_KEYS.forEach(k => localStorage.removeItem("tw_" + k)); localStorage.setItem("tw_wpuid", id); } catch (e) {} location.reload(); };
      if (j && j.user) {
        Object.assign(WPB, { user: j.user, nonce: j.nonce, logout: j.logout });
        const id = String(j.user.uid);
        if (prev && prev !== "0" && prev !== id) return switched(id); // a different person used this browser before
        try { localStorage.setItem("tw_wpuid", id); } catch (e) {}
        start();
      } else if (prev && prev !== "0") switched("0"); // signed out: don't leave their data on this device
      else { try { localStorage.setItem("tw_wpuid", "0"); } catch (e) {} }
    }).catch(() => {});
    return;
  }
  if (!CONFIG.firebase || !window.firebase) { $("#signNote").textContent = "Sign-in isn't switched on in this build yet. Your settings and history are kept on this device."; return; }
  try { firebase.initializeApp(CONFIG.firebase); Sync.db = firebase.firestore(); Sync.ready = true; firebase.auth().getRedirectResult().catch(() => {});
    firebase.auth().onAuthStateChanged(async u => { st.user = u; if (u) { try { await pullCloud(); } catch (e) { Sync.status = "Couldn't load your saved data"; } } chrome(); });
  } catch (e) { Sync.ready = false; }
}
const userRef = () => Sync.db.collection("users").doc(st.user.uid);
async function readCloud() {
  if (WPB) { const r = await wpFetch("GET"); return r.data && typeof r.data === "object" ? r.data : null; }
  const snap = await userRef().get(); return snap.exists && snap.data().data ? JSON.parse(snap.data().data) : null;
}
function writeCloud(data) {
  if (WPB) return wpFetch("POST", { data });
  return userRef().set({ data: JSON.stringify(data), profile: { name: st.user.displayName || "", email: st.user.email || "" }, updatedAt: firebase.firestore.FieldValue.serverTimestamp() }, { merge: true });
}
async function pullCloud() {
  const c = await readCloud();
  if (c) {
    SYNC_KEYS.forEach(k => { if (c[k] === undefined || c[k] === null) return;
      if (k === "fav") c.fav.forEach(x => st.fav.add(x));
      else if (k === "reciter") { const r = RS(c.reciter); if (r) st.reciter = r; }
      else if (k === "history") { const seen = new Set(); st.history = [...st.history, ...c.history].sort((a, b) => b.at - a.at).filter(h => { const key = h.s + ":" + h.at; if (seen.has(key)) return false; seen.add(key); return true; }).slice(0, 200); }
      else if (k === "stats") Object.entries(c.stats).forEach(([d, v]) => st.stats[d] = Math.max(st.stats[d] || 0, v));
      else if (MERGE[k]) st[k] = MERGE[k](st[k], c[k]);
      else if (k === "tasbih") { const a = st.tasbih || {}, b = c.tasbih || {}; // keep whichever is further along
        st.tasbih = (a.day || "") > (b.day || "") ? a : (b.day || "") > (a.day || "") ? b : ((a.total || 0) > (b.total || 0) ? a : b); }
      else st[k] = c[k];
      LS.set(k, toStore(k)); });
    meta(); }
  Sync.pulled = true;
  // Redraw the open screen so it shows the account's data (e.g. the tasbih count)
  // instead of what was on screen before the data arrived.
  if (c) { st.route = ""; go(location.hash || "#home"); }
  await pushCloud();
}
function queuePush(delay) { if (!st.user) return; const due = Date.now() + delay; if (Sync.timer && Sync.due <= due) return; clearTimeout(Sync.timer); Sync.due = due; Sync.timer = setTimeout(pushCloud, delay); }
async function pushCloud() { clearTimeout(Sync.timer); Sync.timer = null; if (!st.user || !Sync.ready || !Sync.pulled) return; /* never save over the account before its data has loaded */ const data = {}; SYNC_KEYS.forEach(k => data[k] = toStore(k));
  try { await writeCloud(data); Sync.status = "Synced at " + new Date().toLocaleTimeString([], { hour: "numeric", minute: "2-digit" }); }
  catch (e) { Sync.status = e && e.code === "tilawah_suspended" ? e.message : "Sync failed, will retry"; } const s = $("#syncStatus"); if (s) s.textContent = Sync.status; }
async function signIn() {
  if (WPB) { try { document.cookie = "tilawah_return=1; max-age=900; path=/; SameSite=Lax" + (location.protocol === "https:" ? "; Secure" : ""); } catch (e) {}
    const t = topWin(); t.location.href = WPB.login + (WPB.login.includes("?") ? "&" : "?") + "redirect_to=" + encodeURIComponent(t.location.href); return; }
  if (!Sync.ready) { toast("Sign-in isn't set up yet. See the README to switch it on."); return; }
  if (Native && Native.googleSignIn) { Native.googleSignIn(); return; }
  const p = new firebase.auth.GoogleAuthProvider();
  try { await firebase.auth().signInWithPopup(p); closeDlg(); toast("Signed in"); }
  catch (e) { if (e && (e.code === "auth/popup-blocked" || e.code === "auth/operation-not-supported-in-this-environment")) return firebase.auth().signInWithRedirect(p); if (e && e.code !== "auth/popup-closed-by-user") toast("Sign-in failed: " + (e.code || e.message)); }
}
window.tilawahGoogleToken = async tok => { try { await firebase.auth().signInWithCredential(firebase.auth.GoogleAuthProvider.credential(tok)); closeDlg(); toast("Signed in"); } catch (e) { toast("Sign-in failed"); } };
window.tilawahGoogleError = m => toast(m || "Sign-in cancelled");
async function signOut() { await pushCloud(); if (WPB) { topWin().location.href = WPB.logout; return; } await firebase.auth().signOut(); if (Native && Native.googleSignOut) try { Native.googleSignOut(); } catch (e) {} toast("Signed out"); }
window.tilawahResume = () => { PT.key = ""; loadTimes().catch(() => {}); };

/* live clocks */
setInterval(() => { const np = PT.data ? nextPrayer() : null, el = $("#nextp"); if (el && np) el.textContent = np.name + " in " + left(np.at); }, 1000);

/* ---------- boot ---------- */
document.documentElement.lang = st.lang; document.documentElement.dir = st.lang === "ur" ? "rtl" : "ltr"; $$("[data-i]").forEach(n => n.textContent = L(n.dataset.i));
if (Native && Native.setTheme) try { Native.setTheme("night"); } catch (e) {}
/* Add-on modules: each is a function that receives this API and registers views, routes and menu items. */
(window.TilawahModules || []).forEach(m => { try { m({ V, ROUTES, PREFIXES, NAV, NAV_PARENT, AFTER, MERGE, SYNC_KEYS, IC, I18N, L, st, LS, save, go, esc, $, $$, toast, sbox, footer, SURAHS, surahData, getJSON, dayKey, CONFIG, isSim: () => SIM, clearSurahCache: () => cache.clear(), isOffline, cacheGet, cachePut, cacheFind, OFF, Native, loadTimes, PT, load, RS, openDlg, closeDlg, chrome }); } catch (e) { console.error("Tilawah module failed", e); } });
chrome(); meta(); paint(); renderBgs(); initSync();
probe().then(() => { go(location.hash || "#home", true); loadTimes().catch(() => {}); });
if (LS.get("bannerDay", "") !== dayKey()) setTimeout(() => setBanner(true), 2600);
if ("serviceWorker" in navigator && location.protocol === "https:" && !Native && !location.hostname.includes("claude") && (!WPB || WPB.sw)) navigator.serviceWorker.register(WPB ? WPB.sw : "sw.js", WPB ? { scope: WPB.scope } : undefined).catch(() => {});
}
