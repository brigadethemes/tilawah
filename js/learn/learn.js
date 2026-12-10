/* Tilawah Learn — shared learning core, the Explore hub, and Quran & Tafseer.
   Registers itself through window.TilawahModules (see the end of app.js), so the
   existing app code doesn't change. Seerah and Learn Arabic (seerah.js, arabic.js)
   build on window.TilawahLearn defined here.

   Content sources (all free / open):
   - Quran text, translations, recitation: AlQuran Cloud API (Tanzil translations).
   - Tafseer: tafsir_api by spa5k (MIT), static JSON on jsDelivr / GitHub. Each tafsir is
     shown with its title, author and original source.
   - Background of revelation: Asbab al-Nuzul by al-Wahidi (from the same project). */
"use strict";
(window.TilawahModules = window.TilawahModules || []).push(function (T) {
  const { V, ROUTES, PREFIXES, NAV, NAV_PARENT, AFTER, MERGE, SYNC_KEYS, IC, I18N, L, st, LS, save, esc, $, $$, toast, footer, SURAHS, getJSON, dayKey, CONFIG } = T;

  /* ---------- icons, words, routes, menu ---------- */
  const svg = p => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
  Object.assign(IC, {
    explore: svg('<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>'),
    book: svg('<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>'),
    seerah: svg('<path d="M3 20h18M5 20V10l7-5 7 5v10"/><path d="M10 20v-5h4v5"/>'),
    arabic: svg('<path d="M4 6h10M9 6v2c0 4-2 7-5 9M7 12c1.5 2 4 3.5 7 4"/><path d="m14 21 3.5-9 3.5 9M15.2 18h4.6"/>'),
    bookmark: svg('<path d="M6 3h12v18l-6-4-6 4z"/>'),
    note: svg('<path d="M4 4h16v12l-4 4H4z"/><path d="M16 20v-4h4M8 9h8M8 13h5"/>'),
    check: svg('<path d="m5 12 4.5 4.5L19 7"/>'),
    flame: svg('<path d="M12 3s5 4.5 5 9.5A5 5 0 0 1 7 12.5C7 9 9.5 8 9.5 5.5 11 7 12 8 12 3z"/>'),
    spark: svg('<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>'),
    up: svg('<path d="m6 15 6-6 6 6"/>'),
  });
  Object.assign(I18N.en, { explore: "Explore", tafseer: "Quran & Tafseer", seerah: "Seerah", arabic: "Learn Arabic" });
  Object.assign(I18N.ur, { explore: "علم و فہم", tafseer: "قرآن و تفسیر", seerah: "سیرت النبی ﷺ", arabic: "عربی سیکھیں" });
  ROUTES.push("explore", "tafseer");
  PREFIXES.push("tafseer-");
  NAV.more.splice(Math.max(0, NAV.more.indexOf("islamic") + 1), 0, "explore");
  // Bottom bar (phones): Explore takes the Insights slot; Insights stays in Explore and the side menu.
  const bi = NAV.bottom.indexOf("insights"); if (bi >= 0) NAV.bottom[bi] = "explore"; else NAV.bottom.push("explore");
  Object.assign(NAV_PARENT, { tafseer: "explore", seerah: "explore", arabic: "explore" });

  /* ---------- learning state (synced with the user's account) ---------- */
  const blank = () => ({ v: 1, tf: { last: null, bm: {}, notes: {}, read: {}, src: "", tr: "" }, sr: { done: {}, bm: {}, quiz: {}, last: "" }, ar: { xp: 0, lessons: {}, words: {}, mine: {}, last: "" }, days: {} });
  const isObj = x => x && typeof x === "object" && !Array.isArray(x);
  function normalize(x) {
    const b = blank(); if (!isObj(x)) return b;
    for (const k of ["tf", "sr", "ar"]) if (isObj(x[k])) for (const kk of Object.keys(b[k])) if (x[k][kk] !== undefined && typeof x[k][kk] === typeof b[k][kk] || (kk === "last" && k === "tf")) b[k][kk] = x[k][kk];
    if (isObj(x.days)) b.days = x.days;
    if (typeof b.ar.xp !== "number") b.ar.xp = 0;
    return b;
  }
  // Read ayahs per surah are kept as compact ranges: "1-7,9,12-20".
  const toSet = r => { const s = new Set(); String(r || "").split(",").forEach(p => { const [a, b] = p.split("-").map(Number); if (a) for (let i = a; i <= (b || a) && i - a < 300; i++) s.add(i); }); return s; };
  const toRanges = set => { const a = [...set].filter(n => n > 0).sort((x, y) => x - y), out = []; for (let i = 0; i < a.length; i++) { let j = i; while (j + 1 < a.length && a[j + 1] === a[j] + 1) j++; out.push(j > i ? a[i] + "-" + a[j] : String(a[i])); i = j; } return out.join(","); };
  const newer = (a, b) => ((b && b.at) || b || 0) > ((a && a.at) || a || 0) ? b : a;
  function mergeMap(a, b) { const o = Object.assign({}, a); for (const k in b || {}) o[k] = o[k] === undefined ? b[k] : newer(o[k], b[k]); return o; }
  function mergeLearn(local, cloud) {
    const a = normalize(local), b = normalize(cloud), o = blank();
    o.tf.last = newer(a.tf.last, b.tf.last); o.tf.src = a.tf.src || b.tf.src; o.tf.tr = a.tf.tr || b.tf.tr;
    for (const k of ["bm", "notes"]) o.tf[k] = mergeMap(a.tf[k], b.tf[k]);
    // Deleted bookmarks/notes are kept as {del:at} tombstones so a deletion wins over an older copy.
    for (const s of new Set([...Object.keys(a.tf.read), ...Object.keys(b.tf.read)])) o.tf.read[s] = toRanges(new Set([...toSet(a.tf.read[s]), ...toSet(b.tf.read[s])]));
    for (const k of ["done", "bm"]) o.sr[k] = mergeMap(a.sr[k], b.sr[k]);
    o.sr.quiz = Object.assign({}, b.sr.quiz); for (const k in a.sr.quiz) o.sr.quiz[k] = Math.max(a.sr.quiz[k] || 0, b.sr.quiz[k] || 0);
    o.sr.last = a.sr.last || b.sr.last;
    o.ar.xp = Math.max(a.ar.xp, b.ar.xp); o.ar.last = a.ar.last || b.ar.last;
    for (const k of ["lessons", "mine"]) o.ar[k] = mergeMap(a.ar[k], b.ar[k]);
    o.ar.words = Object.assign({}, b.ar.words); for (const k in a.ar.words) { const x = a.ar.words[k], y = b.ar.words[k]; o.ar.words[k] = !y || (x.t || 0) >= (y.t || 0) ? x : y; }
    o.days = Object.assign({}, b.days); for (const d in a.days) { o.days[d] = Object.assign({}, b.days[d]); for (const k in a.days[d]) o.days[d][k] = Math.max(a.days[d][k] || 0, (b.days[d] || {})[k] || 0); }
    return o;
  }
  st.learn = normalize(LS.get("learn", null));
  if (!SYNC_KEYS.includes("learn")) SYNC_KEYS.push("learn");
  MERGE.learn = mergeLearn;

  let saveTimer = null;
  const persist = (now) => { clearTimeout(saveTimer); if (now) return save("learn"); saveTimer = setTimeout(() => save("learn"), 800); };
  function touch(kind) {
    const d = dayKey(), days = st.learn.days; days[d] = days[d] || {}; days[d][kind] = (days[d][kind] || 0) + 1;
    const keys = Object.keys(days).sort(); while (keys.length > 120) delete days[keys.shift()];
    persist();
  }
  function streak() {
    const days = st.learn.days; let n = 0; const d = new Date();
    if (!days[dayKey(d)]) d.setDate(d.getDate() - 1); // today not done yet: count up to yesterday
    while (days[dayKey(d)]) { n++; d.setDate(d.getDate() - 1); }
    return n;
  }
  const todayDone = () => st.learn.days[dayKey()] || {};
  // A stable "random" pick per day, so the daily items don't change on reload.
  const daySeed = (salt = 0) => { const k = dayKey() + ":" + salt; let h = 2166136261; for (const c of k) { h ^= c.charCodeAt(0); h = Math.imul(h, 16777619); } return h >>> 0; };

  /* ---------- small shared UI pieces ---------- */
  const back = (href) => `<a class="ib" href="${href}" aria-label="Back">${IC.back}</a>`;
  const bar = (pct, label) => `<div class="lbar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${Math.round(pct)}"${label ? ` aria-label="${esc(label)}"` : ""}><i style="width:${Math.max(0, Math.min(100, pct)).toFixed(1)}%"></i></div>`;
  const para = t => esc(t).split(/\n{2,}/).map(p => `<p>${p.replace(/\n/g, "<br>")}</p>`).join("");
  const skeleton = (n = 4) => `<div class="skwrap">${'<div class="skel" style="height:64px"></div>'.repeat(n)}</div>`;
  function speak(text, lang = "ar-SA") {
    if (!("speechSynthesis" in window)) { toast("This browser can't read text aloud"); return false; }
    speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(text); u.lang = lang; u.rate = .8;
    const v = speechSynthesis.getVoices().find(x => x.lang && x.lang.toLowerCase().startsWith(lang.slice(0, 2)));
    if (v) u.voice = v; else if (lang.startsWith("ar")) toast("No Arabic voice on this device; the sound may be off");
    speechSynthesis.speak(u); return true;
  }
  // Global ayah number (1..6236) for recitation audio URLs.
  const AYAH_BASE = []; SURAHS.reduce((n, s) => { AYAH_BASE[s.id] = n; return n + s.ayat; }, 0);
  const ayahAudio = (s, a, reciter = "ar.alafasy") => `https://cdn.islamic.network/quran/audio/128/${reciter}/${AYAH_BASE[s] + a}.mp3`;
  let clip = null;
  function playClip(url) { try { if (clip) clip.pause(); clip = new Audio(url); clip.play().catch(() => toast("Couldn't play the recitation")); } catch (e) {} }

  /* ---------- fetching with mirrors and a timeout ---------- */
  async function fetchJSON(urls, ms = 15000, cacheOnly = false) {
    let last; const key = [].concat(urls)[0];
    if (cacheOnly || T.isOffline()) { const c = await T.cacheGet(key); if (c) return c; throw new Error("Offline"); }
    for (const u of [].concat(urls)) {
      const ctl = new AbortController(), tm = setTimeout(() => ctl.abort(), ms);
      try { const r = await fetch(u, { signal: ctl.signal }); if (!r.ok) throw new Error("HTTP " + r.status); const j = await r.json(); T.cachePut(key, j); return j; }
      catch (e) { last = e; } finally { clearTimeout(tm); }
    }
    const c = await T.cacheGet(key); if (c) return c; // saved copy
    throw last || new Error("Network");
  }

  /* =====================================================================
     QURAN & TAFSEER
     ===================================================================== */
  const TF_REV = "311a038bf532fa84566ca1bb2cdbeb210da3d5ed"; // pinned tafsir_api version
  const TF_BASES = [`https://cdn.jsdelivr.net/gh/spa5k/tafsir_api@${TF_REV}/tafsir/`, `https://raw.githubusercontent.com/spa5k/tafsir_api/${TF_REV}/tafsir/`];
  /* Tafseer sources. "adapter" says how to load one; add more sources by pushing to
     window.TilawahTafsirSources before the app starts (same shape). */
  const TAFSIRS = [
    { id: "ur-tafsir-bayan-ul-quran", lang: "ur", name: "بیان القرآن", en: "Bayan-ul-Quran", by: "Dr. Israr Ahmad", origin: "quran.com", adapter: "cdn" },
    { id: "ur-tafseer-ibn-e-kaseer", lang: "ur", name: "تفسیر ابن کثیر", en: "Tafsir Ibn Kathir (Urdu)", by: "Hafiz Ibn Kathir", origin: "quran.com", adapter: "cdn" },
    { id: "ur-tazkirul-quran", lang: "ur", name: "تذکیر القرآن", en: "Tazkir-ul-Quran (Urdu)", by: "Maulana Wahiduddin Khan", origin: "quran.com", adapter: "cdn" },
    { id: "ur-tafsir-as-saadi-urdu", lang: "ur", name: "تفسیر السعدی", en: "Tafsir As-Saadi (Urdu)", by: "Abdur-Rahman as-Sa'di", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "en-tafsir-maarif-ul-quran", lang: "en", name: "Ma'arif-ul-Quran", by: "Mufti Muhammad Shafi", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "en-tafisr-ibn-kathir", lang: "en", name: "Tafsir Ibn Kathir (abridged)", by: "Hafiz Ibn Kathir", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "en-tafsir-al-mukhtasar", lang: "en", name: "Al-Mukhtasar", by: "Tafsir Center for Quranic Studies", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "en-tazkirul-quran", lang: "en", name: "Tazkir-ul-Quran", by: "Maulana Wahiduddin Khan", origin: "quran.com", adapter: "cdn" },
    { id: "ar-tafsir-muyassar", lang: "ar", name: "التفسير الميسر", en: "Al-Muyassar", by: "King Fahd Quran Complex", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "ar-tafseer-al-saddi", lang: "ar", name: "تفسير السعدي", en: "As-Saadi", by: "Abdur-Rahman as-Sa'di", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "ar-tafsir-ibn-kathir", lang: "ar", name: "تفسير ابن كثير", en: "Ibn Kathir", by: "Hafiz Ibn Kathir", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "ar-tafsir-al-tabari", lang: "ar", name: "تفسير الطبري", en: "Al-Tabari", by: "Ibn Jarir al-Tabari", origin: "qul.tarteel.ai", adapter: "cdn" },
    { id: "ar.jalalayn", lang: "ar", name: "تفسير الجلالين", en: "Al-Jalalayn", by: "al-Mahalli & al-Suyuti", origin: "AlQuran Cloud", adapter: "alquran" },
  ].concat(Array.isArray(window.TilawahTafsirSources) ? window.TilawahTafsirSources : []);
  const CONTEXT_SRC = { id: "en-asbab-al-nuzul-by-al-wahidi", name: "Asbab al-Nuzul", by: "Ali ibn Ahmad al-Wahidi", origin: "altafsir.com", adapter: "cdn" };
  const LANG_NAME = { ur: "اردو", en: "English", ar: "العربية" };
  const TRANS = { ur: (window.DATA && DATA.urEditions) || [["ur.maududi", "ابوالاعلیٰ مودودی"]], en: [["en.maududi", "Maududi (Tafheem)"]].concat((window.DATA && DATA.enEditions) || []) };
  const tfSrc = () => TAFSIRS.find(t => t.id === st.learn.tf.src) || TAFSIRS.find(t => t.lang === (st.lang === "ur" ? "ur" : "en")) || TAFSIRS[0];
  const trPair = () => { const p = (st.learn.tf.tr || "").split("|"); return { ur: p[0] || "ur.maududi", en: p[1] || "en.maududi" }; };

  const tfCache = new Map();
  const ADAPTERS = {
    async cdn(src, s) {
      const d = await fetchJSON(TF_BASES.map(b => `${b}${src.id}/${s}.json`));
      const list = Array.isArray(d) ? d : (d.ayahs || []);
      const out = {}; list.forEach(x => { if (x && x.ayah) out[+x.ayah] = String(x.text || ""); }); return out;
    },
    async alquran(src, s) {
      const d = await getJSON(`${CONFIG.quranApi}/surah/${s}/${src.id}`);
      const out = {}; (d.ayahs || []).forEach(a => out[a.numberInSurah] = a.text); return out;
    },
  };
  async function tafsirFor(src, s) {
    const key = src.id + "|" + s; if (tfCache.has(key)) return tfCache.get(key);
    const p = (ADAPTERS[src.adapter] || ADAPTERS.cdn)(src, s);
    tfCache.set(key, p); p.catch(() => tfCache.delete(key)); return p;
  }
  const textCache = new Map();
  async function surahText(s) {
    const tr = trPair(), key = [s, tr.ur, tr.en].join("|"); if (textCache.has(key)) return textCache.get(key);
    const p = (async () => {
      try {
        const d = await getJSON(`${CONFIG.quranApi}/surah/${s}/editions/quran-uthmani,${tr.ur},${tr.en}`);
        const [ar, ur, en] = d;
        return { s, type: ar.revelationType || "", name: ar.name, ayahs: ar.ayahs.map((a, i) => ({ n: a.numberInSurah, ar: a.text, ur: ur ? ur.ayahs[i].text : "", en: en ? en.ayahs[i].text : "", juz: a.juz, page: a.page })) };
      } catch (e) { // Offline preview: fall back to the app's own loader (sample surahs).
        const d = await T.surahData(s); return { s, type: "", name: "", ayahs: d.ayahs.map(a => ({ n: a.n, ar: a.ar, ur: a.ur, en: a.en })) };
      }
    })();
    textCache.set(key, p); p.catch(() => textCache.delete(key)); return p;
  }

  // Reading progress helpers
  const readSet = s => toSet(st.learn.tf.read[s]);
  const surahPct = s => SURAHS[s - 1] ? readSet(s).size / SURAHS[s - 1].ayat * 100 : 0;
  const totalRead = () => Object.keys(st.learn.tf.read).reduce((n, s) => n + readSet(s).size, 0);
  function markRead(s, a) {
    const set = readSet(s); if (set.has(a)) return false; set.add(a); st.learn.tf.read[s] = toRanges(set);
    st.learn.tf.last = { s, a, at: Date.now() }; persist(); return true;
  }
  const bmOn = k => { const b = st.learn.tf.bm[k]; return !!b && !b.del; };
  const noteOf = k => { const n = st.learn.tf.notes[k]; return n && !n.del && n.t ? n : null; };
  const liveEntries = m => Object.entries(m).filter(([, v]) => v && !v.del);

  const surahLink = (s, a) => `#tafseer-${s}${a ? "-" + a : ""}`;
  const sname = s => SURAHS[s - 1] ? SURAHS[s - 1].en : "Surah " + s;

  /* ---------- Tafseer home ---------- */
  ROUTES.includes("tafseer") || ROUTES.push("tafseer");
  let tfTab = "surahs";
  V.tafseer = async () => {
    if (st.param) return tafseerReader();
    const last = st.learn.tf.last, total = totalRead(), pct = total / 6236 * 100;
    const tabs = [["surahs", "Surahs"], ["bookmarks", `Bookmarks (${liveEntries(st.learn.tf.bm).length})`], ["notes", `Notes (${liveEntries(st.learn.tf.notes).length})`], ["search", "Search"]];
    return `<div class="lhead">${back("#explore")}<div><h1>${L("tafseer")}</h1><p class="muted">Read the Quran ayah by ayah with Urdu and English translation and the explanation of classical and modern scholars.</p></div></div>
<div class="lgrid2">
  <div class="card lcont">${last ? `<div class="k tsub">Continue reading</div><b>${esc(sname(last.s))}, ayah ${last.a}</b><div class="tsub">${esc(SURAHS[last.s - 1]?.tr || "")}</div><a class="pill sm" href="${surahLink(last.s, last.a)}" style="margin-top:10px">${IC.book} Continue</a>` : `<div class="k tsub">Start here</div><b>Al-Fatihah, the Opening</b><div class="tsub">Seven ayahs every Muslim recites in each prayer.</div><a class="pill sm" href="#tafseer-1" style="margin-top:10px">${IC.book} Start reading</a>`}</div>
  <div class="card"><div class="k tsub">Your progress</div><div class="v">${pct < 1 && total ? pct.toFixed(1) : Math.round(pct)}%</div>${bar(pct, "Quran read with tafseer")}<div class="tsub">${total.toLocaleString()} of 6,236 ayahs read · ${Object.keys(st.learn.tf.read).filter(s => surahPct(+s) >= 100).length} surahs completed</div></div>
</div>
<div class="tabs ltabs" role="tablist" aria-label="Tafseer sections">${tabs.map(([k, t]) => `<button role="tab" data-tftab="${k}" aria-selected="${tfTab === k}">${esc(t)}</button>`).join("")}</div>
<div id="tfpane">${tfPane()}</div>
<p class="tsub lsrc">${sourcesNote()}</p>${footer()}`;
  };
  function sourcesNote() {
    return `Quran text and translations: AlQuran Cloud (Tanzil). Tafseer: the open-source <a href="https://github.com/spa5k/tafsir_api" target="_blank" rel="noopener">tafsir_api</a> project (MIT licence), from ${[...new Set(TAFSIRS.map(t => t.origin))].map(esc).join(", ")}. Each passage names its tafsir and author.`;
  }
  function tfPane() {
    if (tfTab === "bookmarks") {
      const list = liveEntries(st.learn.tf.bm).sort((a, b) => b[1].at - a[1].at);
      return list.length ? `<div class="llist">${list.map(([k, v]) => { const [s, a] = k.split(":"); return `<a class="scard" href="${surahLink(s, a)}"><span class="num">${IC.bookmark}</span><div><div class="tname">${esc(sname(+s))} · ayah ${a}</div><div class="tsub">Saved ${new Date(v.at).toLocaleDateString()}</div></div><span class="ar">${esc(SURAHS[s - 1]?.ar || "")}</span></a>`; }).join("")}</div>` : `<p class="muted lempty">No bookmarks yet. Tap ${IC.bookmark} on any ayah to save it here.</p>`;
    }
    if (tfTab === "notes") {
      const list = liveEntries(st.learn.tf.notes).filter(([, v]) => v.t).sort((a, b) => b[1].at - a[1].at);
      return list.length ? `<div class="llist">${list.map(([k, v]) => { const [s, a] = k.split(":"); return `<a class="card lnote" href="${surahLink(s, a)}"><div class="tsub">${esc(sname(+s))} · ayah ${a} · ${new Date(v.at).toLocaleDateString()}</div><div class="lnote-t">${esc(v.t)}</div></a>`; }).join("")}</div>` : `<p class="muted lempty">No notes yet. Tap ${IC.note} on an ayah to write your reflection.</p>`;
    }
    if (tfTab === "search") {
      const src = tfSrc();
      return `<form class="lsearch" id="tfsearch" role="search"><div class="searchbox">${IC.search}<input class="field" id="tfq" name="q" placeholder="Search words like mercy, patience, صبر" aria-label="Search" required minlength="2"></div>
<div class="chips" role="radiogroup" aria-label="Search in">${[["tafsir", `Tafseer: ${src.en || src.name}`], ["trans", "Quran translation"], ["notes", "My notes"]].map(([k, t], i) => `<label class="chip"><input type="radio" name="scope" value="${k}"${i === 0 ? " checked" : ""}> ${esc(t)}</label>`).join("")}</div>
<button class="pill sm" type="submit">${IC.search} Search</button></form><div id="tfres" aria-live="polite"></div>`;
    }
    return `<div class="searchbox" style="margin-bottom:12px">${IC.search}<input class="field" id="tfsq" placeholder="Surah name or number" aria-label="Find a surah"></div>
<div class="sgrid" id="tfgrid">${SURAHS.map(s => { const p = surahPct(s.id); return `<a class="scard" href="#tafseer-${s.id}" data-name="${esc((s.en + " " + s.tr + " " + s.ar + " " + s.id).toLowerCase())}"><span class="num">${s.id}</span><div style="flex:1"><div class="tname">${esc(s.en)}</div><div class="tsub">${s.ayat} ayahs${p ? ` · ${Math.round(p)}% read` : ""}</div>${p ? bar(p) : ""}</div><span class="ar">${esc(s.ar)}</span></a>`; }).join("")}</div>`;
  }

  /* ---------- Tafseer reader ---------- */
  let openAll = false;
  async function tafseerReader() {
    const [sp, ap] = String(st.param).split("-"); const s = Math.min(114, Math.max(1, +sp || 1)), sur = SURAHS[s - 1];
    const src = tfSrc(), tr = trPair();
    let d; try { d = await surahText(s); } catch (e) { return `<div class="lhead">${back("#tafseer")}<h1>${esc(sur.en)}</h1></div><p class="muted">Couldn't load this surah. Check your connection and try again.</p>`; }
    const pct = surahPct(s), set = readSet(s);
    const opts = TAFSIRS.reduce((h, t) => h + (h.includes(`label="${LANG_NAME[t.lang]}"`) ? "" : `</optgroup><optgroup label="${LANG_NAME[t.lang]}">`) + `<option value="${esc(t.id)}"${t.id === src.id ? " selected" : ""}>${esc(t.name)}${t.en && t.lang !== "en" ? " · " + esc(t.en) : ""} — ${esc(t.by)}</option>`, "").replace(/^<\/optgroup>/, "") + "</optgroup>";
    const trOpts = (lang) => TRANS[lang].map(([id, n]) => `<option value="${esc(id)}"${id === tr[lang] ? " selected" : ""}>${esc(n)}</option>`).join("");
    const verses = d.ayahs.map(a => verseHtml(s, a, set.has(a.n))).join("");
    return `<div class="lhead">${back("#tafseer")}<div style="flex:1"><h1 style="margin-bottom:4px">${esc(sur.en)} <span class="ar" style="font-weight:400">${esc(sur.ar)}</span></h1><p class="muted" style="margin:0">${esc(sur.tr)} · ${sur.ayat} ayahs${d.type ? " · " + (d.type === "Meccan" ? "revealed in Makkah" : "revealed in Madinah") : ""}</p></div></div>
<section class="card tfctx" aria-label="About this surah">
  <div class="tfctx-row"><div><div class="k tsub">Your progress in this surah</div>${bar(pct)}<div class="tsub" id="tfpct">${set.size} of ${sur.ayat} ayahs read</div></div>
  <button class="pill ghost sm" data-surah="${s}" data-ai="0">${IC.play} Listen</button></div>
  <div class="tsub" id="tfctxbg">Looking for background notes on when ayahs of this surah were revealed…</div>
</section>
<div class="tfbar">
  <label><span class="tsub">Tafseer</span><select class="field" id="tfsrc">${opts}</select></label>
  <label><span class="tsub">Urdu translation</span><select class="field" id="tftrur">${trOpts("ur")}</select></label>
  <label><span class="tsub">English translation</span><select class="field" id="tftren">${trOpts("en")}</select></label>
  <label class="tfjump"><span class="tsub">Go to ayah</span><input class="field" id="tfgo" type="number" min="1" max="${sur.ayat}" inputmode="numeric" placeholder="1–${sur.ayat}"></label>
  <label class="tfjump"><span class="tsub">Find in this surah</span><input class="field" id="tffind" type="search" placeholder="Word in tafseer or translation"></label>
  <button class="pill ghost sm" id="tfall" aria-pressed="${openAll}">${openAll ? "Close all tafseer" : "Open all tafseer"}</button>
</div>
<p class="tsub tfattr" id="tfattr">${attr(src)}</p>
<div id="tfverses" data-s="${s}" data-target="${+ap || 0}">${verses}</div>
<nav class="tfnav" aria-label="Other surahs">${s > 1 ? `<a class="pill ghost" href="#tafseer-${s - 1}">${IC.back} ${esc(SURAHS[s - 2].en)}</a>` : "<span></span>"}${s < 114 ? `<a class="pill ghost" href="#tafseer-${s + 1}">${esc(SURAHS[s].en)} ${IC.fwd}</a>` : ""}</nav>
<p class="tsub lsrc">${sourcesNote()}</p>${footer()}`;
  }
  const attr = src => `Tafseer: <b>${esc(src.name)}</b>${src.en && src.lang !== "en" ? " (" + esc(src.en) + ")" : ""} by ${esc(src.by)} · source: ${esc(src.origin)}${src.adapter === "cdn" ? " via the open-source tafsir_api" : ""}. Translation: ${esc(TRANS.ur.find(x => x[0] === trPair().ur)?.[1] || trPair().ur)} · ${esc(TRANS.en.find(x => x[0] === trPair().en)?.[1] || trPair().en)} (Tanzil).`;
  function verseHtml(s, a, read) {
    const k = s + ":" + a.n, note = noteOf(k), src = tfSrc();
    return `<article class="verse tfv${read ? " read" : ""}" id="v-${a.n}" data-n="${a.n}">
<div class="tfv-head"><span class="aya-n" title="${read ? "Read" : ""}">${a.n}</span>
<div class="tfv-acts"><button class="ib" data-surah="${s}" data-ai="${a.n - 1}" aria-label="Listen from ayah ${a.n}">${IC.play}</button><button class="ib" data-tfbm="${a.n}" aria-pressed="${bmOn(k)}" aria-label="Bookmark ayah ${a.n}">${IC.bookmark}</button><button class="ib" data-tfnote="${a.n}" aria-label="${note ? "Edit" : "Write"} a note on ayah ${a.n}">${IC.note}</button></div></div>
<div class="ar" translate="no">${esc(a.ar)}</div>${a.ur ? `<p class="ur">${esc(a.ur)}</p>` : ""}${a.en ? `<p>${esc(a.en)}</p>` : ""}
<div class="tfbg" data-bg="${a.n}" hidden></div>
<details class="tfbox"${openAll ? " open" : ""} data-tf="${a.n}"><summary>${IC.book} <span>Tafseer · ${esc(src.name)}</span></summary><div class="tftext ${src.lang}" lang="${src.lang}" dir="${src.lang === "en" ? "ltr" : "rtl"}"><div class="skel" style="height:60px"></div></div></details>
<div class="tfnote"${note ? "" : " hidden"} data-notebox="${a.n}">${note ? `<div class="lnote-t">${esc(note.t)}</div>` : ""}</div>
</article>`;
  }
  async function fillTafsir(s) {
    const src = tfSrc(), box = $("#tfverses"); if (!box) return;
    let t; try { t = await tafsirFor(src, s); } catch (e) {
      $$(".tftext").forEach(x => x.innerHTML = `<p class="muted">${T.isOffline() ? `${esc(src.name)} for this surah isn't saved for offline. Save it from Downloads when you're online, or choose another tafseer.` : `Couldn't load ${esc(src.name)}. Check your connection, or choose another tafseer above.`}</p>`); return;
    }
    if (+box.dataset.s !== s) return;
    let lastWith = 0;
    $$("details[data-tf]").forEach(el => {
      const n = +el.dataset.tf, text = t[n];
      const tx = el.querySelector(".tftext");
      if (text && text.trim()) { lastWith = n; tx.innerHTML = para(text); }
      else tx.innerHTML = lastWith ? `<p class="muted">Explained together with ayah ${lastWith} above. <a href="#v-${lastWith}" data-jumpv="${lastWith}">Go to ayah ${lastWith}</a></p>` : `<p class="muted">${esc(src.name)} has no separate note on this ayah.</p>`;
    });
    if (tfFind) highlight(tfFind);
  }
  async function fillContext(s) {
    const el = $("#tfctxbg"); if (!el) return;
    try {
      const bg = await tafsirFor(CONTEXT_SRC, s); if (+($("#tfverses")?.dataset.s) !== s) return;
      const ns = Object.keys(bg).filter(n => bg[n] && bg[n].trim()).map(Number);
      el.innerHTML = ns.length ? `${IC.spark} Background of revelation (${esc(CONTEXT_SRC.name)}, ${esc(CONTEXT_SRC.by)}) is available for ${ns.length} ayah${ns.length > 1 ? "s" : ""}: ${ns.slice(0, 12).map(n => `<a href="#v-${n}" data-jumpv="${n}">${n}</a>`).join(", ")}${ns.length > 12 ? "…" : ""}` : `No recorded background of revelation (asbab al-nuzul) for this surah in ${esc(CONTEXT_SRC.name)}.`;
      ns.forEach(n => { const b = $(`.tfbg[data-bg="${n}"]`); if (b) { b.hidden = false; b.innerHTML = `<details><summary>${IC.spark} Background of revelation</summary><div class="tftext en">${para(bg[n])}<p class="tsub">${esc(CONTEXT_SRC.name)} by ${esc(CONTEXT_SRC.by)} (source: ${esc(CONTEXT_SRC.origin)}).</p></div></details>`; } });
    } catch (e) { el.textContent = "Background notes couldn't be loaded right now."; }
  }
  let tfFind = "";
  function highlight(q) {
    tfFind = q; const re = q && q.length > 1 ? new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), "gi") : null; let hits = 0, first = null;
    $$(".tfv").forEach(v => {
      v.querySelectorAll("mark.lhit").forEach(m => m.replaceWith(document.createTextNode(m.textContent)));
      v.querySelectorAll(".tftext,.ur,p:not(.tsub)").forEach(el => el.normalize());
      if (!re) { v.hidden = false; return; }
      let found = false;
      v.querySelectorAll(".tftext p, .verse > p, p.ur").forEach(p => { const w = document.createTreeWalker(p, NodeFilter.SHOW_TEXT); const nodes = []; while (w.nextNode()) nodes.push(w.currentNode);
        nodes.forEach(nd => { if (!re.test(nd.nodeValue)) return; re.lastIndex = 0; found = true; const f = document.createDocumentFragment(); let i = 0; nd.nodeValue.replace(re, (m, off) => { f.append(nd.nodeValue.slice(i, off)); const mk = document.createElement("mark"); mk.className = "lhit"; mk.textContent = m; f.append(mk); i = off + m.length; hits++; return m; }); f.append(nd.nodeValue.slice(i)); nd.replaceWith(f); re.lastIndex = 0; }); });
      v.hidden = !found; if (found) { const det = v.querySelector("details.tfbox"); if (det && det.querySelector("mark")) det.open = true; if (!first) first = v; }
    });
    const st2 = $("#tfpct"); if (st2 && re) st2.dataset.hits = hits;
    if (re) toast(hits ? `${hits} match${hits > 1 ? "es" : ""} in ${$$(".tfv:not([hidden])").length} ayahs` : "No matches in this surah");
  }

  let io = null;
  function wireReader() {
    const box = $("#tfverses"); if (!box) return; const s = +box.dataset.s, target = +box.dataset.target;
    fillTafsir(s); fillContext(s); touch("tf");
    if (target) { const el = $("#v-" + target); if (el) { el.scrollIntoView({ block: "start" }); el.classList.add("cur"); } }
    // Mark ayahs as read once they've been on screen for a moment.
    if (io) io.disconnect();
    const timers = new Map();
    io = new IntersectionObserver(es => es.forEach(e => { const n = +e.target.dataset.n;
      if (e.isIntersecting) timers.set(n, setTimeout(() => { if (markRead(s, n)) { e.target.classList.add("read"); const p = $("#tfpct"); if (p) p.textContent = `${readSet(s).size} of ${SURAHS[s - 1].ayat} ayahs read`; const b = $(".tfctx .lbar i"); if (b) b.style.width = surahPct(s).toFixed(1) + "%"; } }, 2500));
      else { clearTimeout(timers.get(n)); } }), { threshold: .6 });
    $$(".tfv").forEach(v => io.observe(v));
  }

  /* ---------- whole-tafseer / translation / notes search ---------- */
  let searchRun = 0;
  async function runSearch(q, scope) {
    const out = $("#tfres"); if (!out) return; const run = ++searchRun; q = q.trim(); if (q.length < 2) return;
    const re = new RegExp(q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), "i");
    const item = (s, a, text, tag) => { const i = text.search(re), from = Math.max(0, i - 80), snip = (from ? "…" : "") + text.slice(from, i + q.length + 140) + "…";
      return `<a class="card lres" href="${surahLink(s, a)}"><div class="tsub">${esc(sname(s))} · ayah ${a}${tag ? " · " + esc(tag) : ""}</div><div class="lres-t" dir="auto">${esc(snip).replace(new RegExp(esc(q).replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), "gi"), m => `<mark class="lhit">${m}</mark>`)}</div></a>`; };
    if (scope === "notes") {
      const hits = liveEntries(st.learn.tf.notes).filter(([, v]) => v.t && re.test(v.t));
      out.innerHTML = hits.length ? hits.map(([k, v]) => { const [s, a] = k.split(":"); return item(+s, +a, v.t, "your note"); }).join("") : `<p class="muted lempty">No notes contain “${esc(q)}”.</p>`; return;
    }
    if (scope === "trans") {
      out.innerHTML = skeleton(3); const tr = trPair(), eds = /[؀-ۿ]/.test(q) ? [tr.ur] : [tr.en];
      try { const d = await getJSON(`${CONFIG.quranApi}/search/${encodeURIComponent(q)}/all/${eds[0]}`); if (run !== searchRun) return;
        const m = (d.matches || []).slice(0, 60);
        out.innerHTML = m.length ? `<p class="tsub">${d.count} ayah${d.count > 1 ? "s" : ""} found${d.count > 60 ? "; showing the first 60" : ""}.</p>` + m.map(x => item(x.surah.number, x.numberInSurah, x.text, "translation")).join("") : `<p class="muted lempty">No ayahs found for “${esc(q)}”.</p>`;
      } catch (e) { out.innerHTML = `<p class="muted lempty">No ayahs found for “${esc(q)}”, or the search service can't be reached.</p>`; }
      return;
    }
    // Whole tafseer: load each surah's file in turn (cached afterwards) and show matches as they arrive.
    const src = tfSrc(); let found = 0;
    out.innerHTML = `<div class="card lprog"><div class="tsub" id="lsp">Searching ${esc(src.name)}… 0 of 114 surahs</div>${bar(0)}<button class="pill ghost sm" id="lstop" type="button">Stop</button></div><div id="lsr"></div>`;
    const lsr = $("#lsr");
    for (let s = 1; s <= 114; s++) {
      if (run !== searchRun) return;
      try { const t = await tafsirFor(src, s); for (const a in t) if (t[a] && re.test(t[a])) { found++; if (found <= 200) lsr.insertAdjacentHTML("beforeend", item(s, +a, t[a], src.name)); } } catch (e) {}
      const p = $("#lsp"); if (p) { p.textContent = `Searching ${src.name}… ${s} of 114 surahs · ${found} result${found === 1 ? "" : "s"}`; const b = $(".lprog .lbar i"); if (b) b.style.width = (s / 114 * 100) + "%"; }
    }
    const p = $("#lsp"); if (p) p.textContent = `${found} result${found === 1 ? "" : "s"} for “${q}” in ${src.name}${found > 200 ? " (showing the first 200)" : ""}.`;
    $("#lstop")?.remove(); if (!found) lsr.innerHTML = `<p class="muted lempty">No passages in ${esc(src.name)} contain “${esc(q)}”.</p>`;
  }

  /* ---------- events (delegated) ---------- */
  document.addEventListener("click", e => {
    const b = e.target.closest("button,a"); if (!b) return; const d = b.dataset;
    if (d.tftab) { tfTab = d.tftab; $$("[data-tftab]").forEach(x => x.setAttribute("aria-selected", x.dataset.tftab === tfTab)); $("#tfpane").innerHTML = tfPane(); return; }
    if (d.jumpv) { e.preventDefault(); const el = $("#v-" + d.jumpv); if (el) { el.scrollIntoView({ behavior: "smooth", block: "start" }); el.classList.add("cur"); setTimeout(() => el.classList.remove("cur"), 2400); } return; }
    if (d.tfbm) { const s = +$("#tfverses").dataset.s, k = s + ":" + d.tfbm, on = !bmOn(k);
      st.learn.tf.bm[k] = on ? { at: Date.now() } : { del: Date.now(), at: Date.now() }; b.setAttribute("aria-pressed", on); persist(true); toast(on ? "Bookmarked" : "Bookmark removed"); return; }
    if (d.tfnote) { const s = +$("#tfverses").dataset.s, n = d.tfnote, k = s + ":" + n, box = $(`[data-notebox="${n}"]`), cur = noteOf(k);
      if (box.querySelector("textarea")) { box.hidden = !cur; box.innerHTML = cur ? `<div class="lnote-t">${esc(cur.t)}</div>` : ""; return; }
      box.hidden = false; box.innerHTML = `<label class="sr" for="nt-${n}">Your note on ayah ${n}</label><textarea class="field" id="nt-${n}" rows="3" maxlength="2000" placeholder="Your reflection on this ayah…">${esc(cur ? cur.t : "")}</textarea><div class="acts"><button class="pill sm" data-notesave="${n}">Save note</button>${cur ? `<button class="pill ghost sm" data-notedel="${n}">Delete</button>` : ""}<button class="pill ghost sm" data-tfnote="${n}">Cancel</button></div>`;
      box.querySelector("textarea").focus(); return; }
    if (d.notesave || d.notedel) { const s = +$("#tfverses").dataset.s, n = d.notesave || d.notedel, k = s + ":" + n, box = $(`[data-notebox="${n}"]`);
      const t = d.notesave ? box.querySelector("textarea").value.trim().slice(0, 2000) : "";
      st.learn.tf.notes[k] = t ? { t, at: Date.now() } : { del: Date.now(), at: Date.now() }; persist(true); touch("tf");
      box.hidden = !t; box.innerHTML = t ? `<div class="lnote-t">${esc(t)}</div>` : ""; toast(t ? "Note saved" : "Note deleted"); return; }
    if (b.id === "tfall") { openAll = !openAll; $$("details.tfbox").forEach(x => x.open = openAll); b.textContent = openAll ? "Close all tafseer" : "Open all tafseer"; b.setAttribute("aria-pressed", openAll); return; }
    if (b.id === "lstop") { searchRun++; b.remove(); return; }
  });
  document.addEventListener("toggle", e => { const det = e.target; if (det.matches && det.matches("details.tfbox") && det.open) { const s = +$("#tfverses")?.dataset.s, n = +det.dataset.tf; if (s && markRead(s, n)) det.closest(".tfv")?.classList.add("read"); } }, true);
  document.addEventListener("change", e => {
    const t = e.target;
    if (t.id === "tfsrc") { st.learn.tf.src = t.value; persist(); const s = +$("#tfverses").dataset.s, src = tfSrc(); $("#tfattr").innerHTML = attr(src);
      $$("details.tfbox").forEach(det => { det.querySelector("summary span").textContent = "Tafseer · " + src.name; const tx = det.querySelector(".tftext"); tx.className = "tftext " + src.lang; tx.lang = src.lang; tx.dir = src.lang === "en" ? "ltr" : "rtl"; tx.innerHTML = '<div class="skel" style="height:60px"></div>'; });
      fillTafsir(s); return; }
    if (t.id === "tftrur" || t.id === "tftren") { const p = trPair(); p[t.id === "tftrur" ? "ur" : "en"] = t.value; st.learn.tf.tr = p.ur + "|" + p.en; persist(); st.route = ""; T.go(location.hash); return; }
  });
  document.addEventListener("input", e => {
    const t = e.target;
    if (t.id === "tfsq") { const q = t.value.trim().toLowerCase(); $$("#tfgrid .scard").forEach(c => c.hidden = q && !c.dataset.name.includes(q)); return; }
    if (t.id === "tffind") { clearTimeout(t._h); t._h = setTimeout(() => highlight(t.value.trim()), 350); return; }
  });
  document.addEventListener("keydown", e => { if (e.target.id === "tfgo" && e.key === "Enter") { const n = Math.round(+e.target.value), el = $("#v-" + n); if (el) { el.scrollIntoView({ behavior: "smooth", block: "start" }); el.classList.add("cur"); setTimeout(() => el.classList.remove("cur"), 2400); } else toast("No such ayah in this surah"); } });
  document.addEventListener("submit", e => { if (e.target.id !== "tfsearch") return; e.preventDefault(); const f = new FormData(e.target); touch("tf"); runSearch(String(f.get("q") || ""), String(f.get("scope") || "tafsir")); });

  // Learning pages mix English lesson text into the Urdu (right-to-left) layout: let each paragraph
  // take its direction from its own text.
  const LEARN_ROUTES = ["explore", "tafseer", "seerah", "arabic"];
  AFTER.push(route => { document.getElementById("main")?.classList.toggle("lview", LEARN_ROUTES.includes(route)); });
  AFTER.push(route => { tfFind = ""; if (route === "tafseer" && st.param) wireReader(); else if (io) { io.disconnect(); io = null; } });

  /* =====================================================================
     EXPLORE HUB
     ===================================================================== */
  const SECTIONS = []; // filled by seerah.js / arabic.js through TilawahLearn.section()
  V.explore = () => {
    const sk = streak(), today = todayDone(), sections = [{ id: "tafseer", icon: IC.book, title: L("tafseer"), sub: "Read and understand, ayah by ayah", progress: totalRead() / 6236 * 100, stat: `${totalRead().toLocaleString()} ayahs read` }].concat(SECTIONS.map(f => f()));
    const goals = [["tf", "Read tafseer", "#tafseer"], ["sr", "Seerah lesson", "#seerah"], ["ar", "Arabic practice", "#arabic"]];
    const daily = DAILY.map(f => { try { return f(); } catch (e) { return ""; } }).join("");
    const cont = continueItems(), recs = recommendations();
    return `<div class="lhero card">
  <div><div class="k tsub" style="color:var(--acc)">${new Date().toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" })}</div><h1 style="margin:4px 0 8px">Learn something today</h1><p class="muted" style="margin:0">Understand the Quran, walk through the life of the Prophet ﷺ, and learn the Arabic of the Quran, a little every day.</p></div>
  <div class="lstreak" aria-label="Learning streak: ${sk} day${sk === 1 ? "" : "s"}"><span class="lflame${today.tf || today.sr || today.ar ? " on" : ""}">${IC.flame}</span><b>${sk}</b><span class="tsub">day streak</span></div>
</div>
<div class="lgoals" aria-label="Today's learning">${goals.map(([k, t, h]) => `<a class="lgoal${today[k] ? " done" : ""}" href="${h}"><span class="lck">${today[k] ? IC.check : ""}</span>${esc(t)}</a>`).join("")}</div>
${cont.length ? `<h2 class="lh2">Continue learning</h2><div class="lrow">${cont.join("")}</div>` : ""}
<h2 class="lh2">Today's learning</h2><div class="ldaily">${daily}</div>
<h2 class="lh2">Learn</h2><div class="lsections">${sections.map(x => `<a class="card lsec" href="#${x.id}"><span class="lsec-i">${x.icon}</span><b>${esc(x.title)}</b><span class="tsub">${esc(x.sub)}</span>${bar(x.progress)}<span class="tsub">${esc(x.stat)}</span></a>`).join("")}</div>
${recs.length ? `<h2 class="lh2">Recommended for you</h2><div class="lrow">${recs.join("")}</div>` : ""}
<div class="card linsight"><div><b>Your listening</b><div class="tsub">Minutes listened, goals and history are in Insights.</div></div><a class="pill ghost sm" href="#insights">Open Insights</a></div>
${footer()}`;
  };
  const DAILY = [], CONTINUE = [], RECS = [];
  // Ayah of the day: a well-known ayah each day, opened in the tafseer reader.
  const AYAHS = [[1, 1], [2, 152], [2, 186], [2, 255], [2, 286], [3, 8], [3, 139], [3, 190], [5, 8], [6, 162], [7, 199], [9, 51], [10, 57], [13, 28], [14, 7], [16, 90], [16, 97], [17, 23], [17, 82], [18, 10], [20, 114], [21, 87], [23, 1], [24, 35], [25, 63], [29, 69], [31, 17], [33, 21], [39, 53], [40, 60], [41, 34], [42, 36], [49, 10], [49, 13], [55, 13], [57, 4], [59, 18], [64, 11], [65, 3], [67, 2], [93, 5], [94, 5], [103, 1], [112, 1]];
  DAILY.push(() => { const [s, a] = AYAHS[daySeed(1) % AYAHS.length]; const sur = SURAHS[s - 1];
    return `<a class="card ldcard" href="#tafseer-${s}-${a}"><span class="k tsub">Ayah of the day</span><b>${esc(sur.en)} ${s}:${a}</b><span class="ar" style="font-size:22px">${esc(sur.ar)}</span><span class="tsub">Read it with tafseer</span></a>`; });
  CONTINUE.push(() => { const l = st.learn.tf.last; if (!l) return "";
    if (surahPct(l.s) >= 100 && l.s < 114) return `<a class="card lccard" href="#tafseer-${l.s + 1}"><span class="lsec-i">${IC.book}</span><div><b>Next: ${esc(sname(l.s + 1))}</b><div class="tsub">Tafseer · you finished ${esc(sname(l.s))}</div></div></a>`;
    return `<a class="card lccard" href="${surahLink(l.s, l.a)}"><span class="lsec-i">${IC.book}</span><div><b>${esc(sname(l.s))}, ayah ${l.a}</b><div class="tsub">Tafseer · ${Math.round(surahPct(l.s))}% of the surah</div></div></a>`; });
  RECS.push(() => {
    // The surah they listen to most, if they haven't read much of its tafseer yet.
    const c = {}; (st.history || []).forEach(h => c[h.s] = (c[h.s] || 0) + 1);
    const s = +Object.keys(c).sort((a, b) => c[b] - c[a]).find(s => surahPct(+s) < 50);
    if (!s) return ""; const sur = SURAHS[s - 1];
    return `<a class="card lccard" href="#tafseer-${s}"><span class="lsec-i">${IC.spark}</span><div><b>Understand ${esc(sur.en)}</b><div class="tsub">You listen to it often; read its tafseer</div></div></a>`;
  });
  RECS.push(() => { const bm = liveEntries(st.learn.tf.bm).sort((a, b) => a[1].at - b[1].at)[0]; if (!bm) return ""; const [s, a] = bm[0].split(":");
    return `<a class="card lccard" href="${surahLink(s, a)}"><span class="lsec-i">${IC.bookmark}</span><div><b>Revisit ${esc(sname(+s))} ${s}:${a}</b><div class="tsub">An ayah you bookmarked</div></div></a>`; });
  const continueItems = () => CONTINUE.map(f => { try { return f(); } catch (e) { return ""; } }).filter(Boolean);
  const recommendations = () => RECS.map(f => { try { return f(); } catch (e) { return ""; } }).filter(Boolean).slice(0, 4);

  /* ---------- shared API for seerah.js and arabic.js ---------- */
  window.TilawahLearn = { T, TAFSIRS, tafsirFor, contextFor: s => tafsirFor(CONTEXT_SRC, s), surahText, mergeLearn, normalize, svg, bar, back, para, esc, skeleton, persist, touch, streak, daySeed, speak, playClip, ayahAudio, fetchJSON, section: f => SECTIONS.push(f), daily: f => DAILY.push(f), cont: f => CONTINUE.push(f), rec: f => RECS.push(f), surahLink, sname, liveEntries };
  (window.TilawahLearnModules || []).forEach(m => { try { m(window.TilawahLearn); } catch (e) { console.error("Tilawah learn module failed", e); } });
});
