/* Tilawah Learn — Learn Arabic (levels, lessons, alphabet, vocabulary, practice, word of the day,
   personal word list with spaced review, XP). Content: arabic-data.js. Builds on window.TilawahLearn. */
"use strict";
(window.TilawahLearnModules = window.TilawahLearnModules || []).push(function (K) {
  const A = window.TilawahArabic; if (!A) return;
  const { T, bar, back, para, esc, persist, touch, daySeed, speak, playClip, ayahAudio, streak } = K;
  const { V, ROUTES, PREFIXES, IC, st, toast, footer, $, $$, SURAHS } = T;
  ROUTES.push("arabic"); PREFIXES.push("arabic-");
  const R = () => st.learn.ar, ur = () => st.lang === "ur";
  const W = A.words, byLem = Object.fromEntries(W.map(w => [w[0], w]));
  const LESSONS = A.lessons, byId = Object.fromEntries(LESSONS.map(x => [x.id, x]));
  const mean = w => ur() ? w[2] : w[1], mean2 = w => ur() ? w[1] : w[2];
  const done = id => !!(R().lessons[id] && !R().lessons[id].del);
  const levelOf = k => A.levels.find(l => l[0] === k);
  const lvLessons = k => LESSONS.filter(x => x.lv === k);
  const xp = n => { R().xp = (R().xp || 0) + n; };
  const mine = lem => { const m = R().mine[lem]; return !!m && !m.del; };
  const box = lem => (R().words[lem] || {}).b || 0;
  const strip = s => s.replace(/[ً-ٰٟۖ-ۭ]/g, "");
  const shuffle = (a, seed) => K.shuffle ? K.shuffle(a, seed) : a.slice().sort(() => Math.random() - .5);
  const refLink = (r, label) => { const [s, a] = r.split(":"); return `<a class="chip" href="#tafseer-${s}-${a}">${IC.book} ${esc(label || (SURAHS[s - 1] ? SURAHS[s - 1].en : "") + " " + r)}</a>`; };
  const playBtn = r => { const [s, a] = r.split(":").map(Number); return `<button class="ib" data-arplay="${s}:${a}" aria-label="Listen to ${s}:${a}">${IC.play}</button>`; };
  const sayBtn = (t, label) => `<button class="ib" data-say="${esc(t)}" aria-label="${esc(label || "Pronounce")}">${IC.sound}</button>`;

  // Spaced review: box 0..5, next review after 0,1,2,4,8,16 days.
  const GAP = [0, 1, 2, 4, 8, 16].map(d => d * 864e5);
  const due = lem => { const r = R().words[lem]; return !r || Date.now() - (r.t || 0) >= GAP[r.b || 0]; };
  function grade(lem, ok) { const r = R().words[lem] || { b: 0, t: 0 }; r.b = ok ? Math.min(5, (r.b || 0) + 1) : Math.max(0, (r.b || 0) - 1); r.t = Date.now(); R().words[lem] = r; if (ok) xp(1); }
  const known = () => W.filter(w => box(w[0]) >= 3).length;
  const myWords = () => W.filter(w => mine(w[0]));
  const dueMine = () => myWords().filter(w => due(w[0]));
  const wordOfDay = () => W[daySeed(3) % W.length];

  function lessonWords(x) {
    let l = W.filter(w => x.vl.includes(w[6]) && (!x.pos || w[7] === x.pos) && (!x.notpos || w[7] !== x.notpos));
    if (x.part) l = l.slice(x.part[0], x.part[1]);
    return l;
  }
  const pctLv = k => { const l = lvLessons(k); return l.length ? l.filter(x => done(x.id)).length / l.length * 100 : 0; };
  const pctAll = () => LESSONS.filter(x => done(x.id)).length / LESSONS.length * 100;
  const nextLesson = () => LESSONS.find(x => !done(x.id));

  /* ---------- home ---------- */
  V.arabic = () => {
    if (st.param === "practice") return practice();
    if (st.param === "words") return wordsPage();
    if (st.param) return lessonPage(st.param);
    const w = wordOfDay(), nx = nextLesson(), dm = dueMine().length, sk = streak();
    return `<div class="lhead">${back("#explore")}<div><h1>${T.L("arabic")}</h1><p class="muted">Learn the Arabic of the Quran step by step: letters and sounds, everyday Quranic words, grammar with real ayahs, then whole verses word by word.</p></div></div>
<div class="lstats">
  <div class="card"><div class="k tsub">XP</div><div class="v">${R().xp || 0}</div></div>
  <div class="card"><div class="k tsub">Streak</div><div class="v">${sk} <span class="tsub">day${sk === 1 ? "" : "s"}</span></div></div>
  <div class="card"><div class="k tsub">Words known</div><div class="v">${known()}<span class="tsub">/${W.length}</span></div></div>
  <div class="card"><div class="k tsub">Course</div><div class="v">${Math.round(pctAll())}%</div>${bar(pctAll(), "Course progress")}</div>
</div>
<div class="lgrid2">
  ${wotdCard(w)}
  <div class="card lcont"><div class="k tsub">${nx ? "Next lesson" : "Course complete"}</div>${nx ? `<b>${esc(nx.t)}</b><div class="tsub">${esc(levelOf(nx.lv)[1])} · about 5 minutes</div><a class="pill sm" href="#arabic-${nx.id}" style="margin-top:10px">${IC.arabic} Start</a>` : `<b>All lessons done, ma sha Allah.</b><div class="tsub">Keep your words fresh with practice.</div>`}
  <div class="acts" style="margin-top:10px"><a class="pill ghost sm" href="#arabic-practice">Practise${dm ? ` · ${dm} due` : ""}</a><a class="pill ghost sm" href="#arabic-words">My words (${myWords().length})</a></div></div>
</div>
${A.levels.map(([k, en, u, d]) => `<section class="arlv"><div class="arlv-h"><h2 class="lh2">${esc(ur() ? u : en)} <span class="tsub">${esc(d)}</span></h2>${bar(pctLv(k))}</div>
<div class="llist">${lvLessons(k).map(x => `<a class="scard${done(x.id) ? " done" : ""}" href="#arabic-${x.id}"><span class="num">${done(x.id) ? IC.check : LESSONS.indexOf(x) + 1}</span><div style="flex:1"><div class="tname">${esc(x.t)}</div><div class="tsub u-inline">${esc(x.ur)}</div></div>${x.type === "vocab" ? `<span class="tsub">${lessonWords(x).length} words</span>` : ""}</a>`).join("")}</div></section>`).join("")}
<p class="tsub lsrc">Word counts, roots and first occurrences come from the Quranic Arabic Corpus (corpus.quran.com, GNU GPL). Meanings and lessons are written for Tilawah. Pronunciation uses your device's Arabic voice; ayah audio is Mishary Alafasy via AlQuran Cloud.</p>${footer()}`;
  };
  function wotdCard(w) {
    const [s, a] = w[5].split(":");
    return `<div class="card arwotd"><div class="k tsub">Quranic word of the day</div>
<div class="arw-row"><span class="ar arw" translate="no">${esc(w[0])}</span>${sayBtn(strip(w[0]), "Pronounce the word")}</div>
<b>${esc(mean(w))}</b><div class="tsub ${ur() ? "" : "u-inline"}">${esc(mean2(w))}</div>
<div class="tsub">Appears ${w[3].toLocaleString()} times${w[4] ? ` · root ${esc(w[4].split("").join(" "))}` : ""}</div>
<div class="acts">${playBtn(w[5])}${refLink(w[5], `First in ${SURAHS[s - 1].en} ${s}:${a}`)}<button class="pill ghost sm" data-armine="${esc(w[0])}" aria-pressed="${mine(w[0])}">${mine(w[0]) ? "Saved" : "Save word"}</button></div></div>`;
  }

  /* ---------- lesson pages ---------- */
  function lessonPage(id) {
    const x = byId[id]; if (!x) return `<div class="lhead">${back("#arabic")}<h1>Lesson not found</h1></div><p class="muted"><a href="#arabic">Back to Learn Arabic</a></p>`;
    const i = LESSONS.indexOf(x), prev = LESSONS[i - 1], next = LESSONS[i + 1]; R().last = x.id; persist();
    let body = "";
    if (x.type === "letters") body = `<div class="argrid">${A.letters.map((l, n) => `<button class="arl" data-letter="${n}" aria-label="${esc(l[1])}"><span class="ar">${l[0]}</span><span class="tsub">${esc(l[1])}</span></button>`).join("")}</div><div class="card ardetail" id="ardetail" aria-live="polite"><p class="muted">Tap a letter above.</p></div>`;
    else if (x.type === "harakat") body = `<div class="argrid">${A.harakat.map((h, n) => `<button class="arl" data-hk="${n}"><span class="ar">${h[0]}</span><span class="tsub">${esc(h[1])}</span></button>`).join("")}</div><div class="card ardetail" id="ardetail" aria-live="polite"><p class="muted">Tap a sign above to hear it.</p></div>`;
    else if (x.type === "vocab") { const ws = lessonWords(x);
      body = `<div class="acts"><button class="pill sm" data-arpractice="match" data-pool="${x.id}">Match these words</button><button class="pill ghost sm" data-arpractice="quiz" data-pool="${x.id}">Meaning quiz</button><button class="pill ghost sm" data-armineall="${x.id}">Save all to my words</button></div><div id="arpr"></div><div class="arwords">${ws.map(wordCard).join("")}</div>`; }
    else if (x.type === "verse") body = x.v.map(([r, ws]) => `<section class="card arverse"><div class="arverse-h"><b>${esc(SURAHS[r.split(":")[0] - 1].en)} ${r}</b>${playBtn(r)}${refLink(r, "Tafseer")}</div>
<div class="arwbw" dir="rtl">${ws.map(([a, m, g]) => `<div class="arwb"><span class="ar" translate="no">${esc(a)}</span><span class="arwb-m" dir="ltr">${esc(m)}</span>${g ? `<span class="tsub" dir="ltr">${esc(g)}</span>` : ""}</div>`).join("")}</div></section>`).join("");
    if (x.ex) body += `<section class="card srsec"><h2 class="lh3">Examples from the Quran</h2>${x.ex.map(([a, m, r]) => `<div class="arex"><div class="arex-a"><span class="ar" translate="no">${esc(a)}</span>${sayBtn(strip(a), "Pronounce")}</div><div>${esc(m)}</div>${r ? `<div class="acts">${playBtn(r)}${refLink(r)}</div>` : ""}</div>`).join("")}</section>`;
    let quiz = "";
    if (x.qz === "letters") quiz = K.quizHtml(shuffle(A.letters).slice(0, 6).map(l => { const opts = shuffle([l].concat(shuffle(A.letters.filter(o => o !== l)).slice(0, 3))); return { q: [`Which letter is ${l[1]} (${l[2]})?`, opts.map(o => o[0]), opts.indexOf(l)] }; }), "ar:" + x.id, p => finish(x, p));
    else if (Array.isArray(x.qz)) quiz = K.quizHtml(x.qz.map(q => ({ q, why: q[3] })), "ar:" + x.id, p => finish(x, p));
    return `<div class="lhead">${back("#arabic")}<div style="flex:1"><div class="k tsub" style="color:var(--acc)">${esc(levelOf(x.lv)[1])} · Lesson ${i + 1} of ${LESSONS.length}</div><h1 style="margin:4px 0">${esc(x.t)}</h1><div class="u muted">${esc(x.ur)}</div></div></div>
<article class="card srbody">${para(x.b)}</article>${body}
${quiz ? `<section class="card srsec"><h2 class="lh3">Check your understanding</h2>${quiz}</section>` : ""}
<div class="acts srdone"><button class="pill" data-ardone="${x.id}" aria-pressed="${done(x.id)}">${done(x.id) ? IC.check + " Completed" : "Mark lesson as complete"}</button></div>
<nav class="tfnav" aria-label="Other lessons">${prev ? `<a class="pill ghost" href="#arabic-${prev.id}">${IC.back} ${esc(prev.t)}</a>` : "<span></span>"}${next ? `<a class="pill ghost" href="#arabic-${next.id}">${esc(next.t)} ${IC.fwd}</a>` : ""}</nav>${footer()}`;
  }
  function wordCard(w) {
    return `<div class="card arword"><div class="arw-row"><span class="ar arw" translate="no">${esc(w[0])}</span>${sayBtn(strip(w[0]), "Pronounce")}<button class="ib" data-armine="${esc(w[0])}" aria-pressed="${mine(w[0])}" aria-label="Save to my words">${IC.bookmark}</button></div>
<b>${esc(mean(w))}</b><div class="tsub">${esc(mean2(w))}</div><div class="tsub">${w[3].toLocaleString()}× in the Quran${w[4] ? ` · root ${esc(w[4].split("").join(" "))}` : ""}</div>
<div class="acts">${playBtn(w[5])}${refLink(w[5], "First: " + w[5])}</div>${box(w[0]) ? `<div class="tsub">Strength ${"●".repeat(box(w[0]))}${"○".repeat(5 - box(w[0]))}</div>` : ""}</div>`;
  }
  function finish(x, p) {
    if (p >= 60 && !done(x.id)) { R().lessons[x.id] = { at: Date.now(), s: p }; xp(10); markBtn(x.id, true); toast("Lesson completed · +10 XP"); }
    touch("ar");
  }
  const markBtn = (id, on) => { const b = $(`[data-ardone="${id}"]`); if (b) { b.setAttribute("aria-pressed", on); b.innerHTML = on ? IC.check + " Completed" : "Mark lesson as complete"; } };

  /* ---------- practice ---------- */
  let prPool = null;
  function practice() {
    const dm = dueMine().length;
    return `<div class="lhead">${back("#arabic")}<div><h1>Practice</h1><p class="muted">Short games with Quranic words. Words you get right come back less often; words you miss come back sooner.</p></div></div>
<div class="argames">
  <button class="card argame" data-arpractice="match"><b>Match words</b><span class="tsub">Pair five words with their meanings</span></button>
  <button class="card argame" data-arpractice="quiz"><b>Meaning quiz</b><span class="tsub">Ten words, four choices each</span></button>
  <button class="card argame" data-arpractice="listen"><b>Listen and choose</b><span class="tsub">Hear a word and pick it</span></button>
  <button class="card argame" data-arpractice="review"${dm ? "" : " disabled"}><b>Review my words</b><span class="tsub">${dm ? `${dm} word${dm > 1 ? "s" : ""} due` : "Nothing due right now"}</span></button>
</div><div id="arpr"></div>${footer()}`;
  }
  function pool(key) {
    if (key && byId[key]) return lessonWords(byId[key]);
    if (key === "review") return dueMine();
    // Default: words from vocabulary lessons done or started, weighted to due and weak words; fall back to level 1.
    const started = LESSONS.filter(x => x.type === "vocab" && (done(x.id) || R().last === x.id)).flatMap(lessonWords);
    const base = started.length >= 8 ? started : W.filter(w => w[6] === 1).slice(0, 40);
    return base.slice().sort((a, b) => (due(b[0]) - due(a[0])) || (box(a[0]) - box(b[0])));
  }
  function startGame(kind, key) {
    const out = $("#arpr"); if (!out) return; let p = pool(kind === "review" ? "review" : key);
    if (p.length < 4) p = p.concat(W.filter(w => !p.includes(w) && w[6] === 1)).slice(0, Math.max(p.length, 8));
    if (kind === "match") { const ws = shuffle(p.slice(0, 15)).slice(0, 5); prPool = { kind, key, ws, sel: null, ok: 0, miss: 0 };
      out.innerHTML = `<div class="card armatch"><p class="tsub">Tap an Arabic word, then its meaning.</p><div class="armatch-cols"><div>${ws.map((w, i) => `<button class="arm" data-mx="a${i}" dir="rtl"><span class="ar">${esc(w[0])}</span></button>`).join("")}</div><div>${shuffle(ws.map((w, i) => [w, i])).map(([w, i]) => `<button class="arm" data-mx="m${i}">${esc(mean(w))}</button>`).join("")}</div></div><p class="lqscore" aria-live="polite"></p></div>`;
      out.scrollIntoView({ behavior: "smooth", block: "start" }); return; }
    const ws = shuffle(p.slice(0, 30)).slice(0, kind === "review" ? Math.min(10, p.length) : 10);
    const items = ws.map(w => { const others = shuffle(W.filter(o => o !== w && o[7] === w[7])).slice(0, 3); const opts = shuffle([w].concat(others));
      return kind === "listen" ? { q: ["Which word did you hear?", opts.map(o => o[0]), opts.indexOf(w)], w, say: strip(w[0]) } : { q: [`What does ${w[0]} mean?`, opts.map(mean), opts.indexOf(w)], w }; });
    prPool = { kind, items };
    out.innerHTML = `<div class="card">${kind === "listen" ? `<p class="tsub">Tap ${IC.sound} to hear each word.</p>` : ""}${K.quizHtml(items, "arp:" + Date.now(), p => { xp(Math.round(p / 10)); touch("ar"); persist(true); })}</div>`;
    // Speak buttons and word grading on each answer.
    out.querySelectorAll(".lq").forEach((fs, n) => { const it = items[n]; fs.dataset.lem = it.w[0];
      if (kind === "listen") { fs.querySelector("legend").insertAdjacentHTML("beforeend", ` ${sayBtn(it.say, "Play the word")}`); fs.querySelectorAll(".lqo").forEach(b => { b.classList.add("ar"); b.dir = "rtl"; }); } });
    out.scrollIntoView({ behavior: "smooth", block: "start" });
    if (kind === "listen" && items[0]) speak(items[0].say);
  }

  /* ---------- my words ---------- */
  let wq = "", wtab = "mine";
  function wordsPage() {
    return `<div class="lhead">${back("#arabic")}<div><h1>My words</h1><p class="muted">Your personal vocabulary. Save words from any lesson, then review them when they're due.</p></div></div>
<div class="tabs ltabs" role="tablist">${[["mine", `Saved (${myWords().length})`], ["all", `All words (${W.length})`]].map(([k, t]) => `<button role="tab" data-wtab="${k}" aria-selected="${wtab === k}">${t}</button>`).join("")}</div>
<div class="searchbox" style="margin:12px 0">${IC.search}<input class="field" id="arwq" type="search" placeholder="Search Arabic, English or Urdu" aria-label="Search words" value="${esc(wq)}"></div>
<div class="arwords" id="arwl">${wordList()}</div>${footer()}`;
  }
  function wordList() {
    const q = wq.trim().toLowerCase(), qs = strip(q);
    const l = (wtab === "mine" ? myWords() : W).filter(w => !q || strip(w[0]).includes(qs) || w[1].toLowerCase().includes(q) || w[2].includes(q) || w[4].includes(qs));
    if (!l.length) return `<p class="muted lempty">${wtab === "mine" && !q ? `No saved words yet. Tap ${IC.bookmark} on any word to add it.` : "No words match that search."}</p>`;
    return l.map(wordCard).join("");
  }

  /* ---------- events ---------- */
  document.addEventListener("click", e => {
    const b = e.target.closest("button,a"); if (!b) return; const d = b.dataset;
    if (d.say) { speak(d.say); return; }
    if (d.arplay) { const [s, a] = d.arplay.split(":").map(Number); playClip(ayahAudio(s, a)); return; }
    if (d.letter !== undefined) { const l = A.letters[+d.letter]; speak(l[0]);
      $$(".arl").forEach(x => x.setAttribute("aria-pressed", x === b));
      $("#ardetail").innerHTML = `<div class="arw-row"><span class="ar arw">${l[0]}</span>${sayBtn(l[0], "Hear " + l[1])}</div><b>${esc(l[1])}</b> <span class="tsub">(${esc(l[2])})</span><p>${esc(l[3])}</p>
<div class="arforms" dir="rtl">${(l[4] ? [[l[0], "Alone"], [l[0] + "ـ", "Start"], ["ـ" + l[0] + "ـ", "Middle"], ["ـ" + l[0], "End"]] : [[l[0], "Alone"], ["ـ" + l[0], "End (doesn't join the next letter)"]]).map(([f, n]) => `<div><span class="ar">${f}</span><span class="tsub" dir="ltr">${n}</span></div>`).join("")}</div>
<div class="tsub">Practise with the vowels: <span class="ar">${l[0]}َ ${l[0]}ِ ${l[0]}ُ</span> ${sayBtn(l[0] + "َ " + l[0] + "ِ " + l[0] + "ُ", "Hear with vowels")}</div>`;
      touch("ar"); return; }
    if (d.hk !== undefined) { const h = A.harakat[+d.hk]; speak(h[0]); $$(".arl").forEach(x => x.setAttribute("aria-pressed", x === b));
      $("#ardetail").innerHTML = `<div class="arw-row"><span class="ar arw">${h[0]}</span>${sayBtn(h[0], "Hear")}</div><b>${esc(h[1])}</b> <span class="tsub">read "${esc(h[2])}"</span><p>${esc(h[3])}</p>`; return; }
    if (d.armine) { const on = !mine(d.armine); R().mine[d.armine] = on ? { at: Date.now() } : { del: Date.now(), at: Date.now() }; persist(true);
      $$(`[data-armine="${CSS.escape(d.armine)}"]`).forEach(x => { x.setAttribute("aria-pressed", on); if (x.classList.contains("pill")) x.textContent = on ? "Saved" : "Save word"; }); toast(on ? "Added to my words" : "Removed from my words"); return; }
    if (d.armineall) { lessonWords(byId[d.armineall]).forEach(w => { if (!mine(w[0])) R().mine[w[0]] = { at: Date.now() }; }); persist(true); $$("[data-armine]").forEach(x => x.setAttribute("aria-pressed", true)); toast("All words saved to my words"); return; }
    if (d.ardone) { const on = !done(d.ardone); if (on) { R().lessons[d.ardone] = { at: Date.now() }; xp(10); touch("ar"); } else { R().lessons[d.ardone] = { del: Date.now(), at: Date.now() }; persist(true); } markBtn(d.ardone, on); toast(on ? "Lesson completed · +10 XP" : "Marked as not complete"); return; }
    if (d.arpractice) { startGame(d.arpractice, d.pool); return; }
    if (d.wtab) { wtab = d.wtab; $$("[data-wtab]").forEach(x => x.setAttribute("aria-selected", x.dataset.wtab === wtab)); $("#arwl").innerHTML = wordList(); return; }
    if (d.mx && prPool && prPool.kind === "match") {
      const G = prPool; if (b.disabled) return;
      if (d.mx[0] === "a") { $$('[data-mx^="a"]').forEach(x => x.classList.toggle("sel", x === b)); G.sel = d.mx.slice(1); speak(strip(G.ws[+G.sel][0])); return; }
      if (G.sel === null) { toast("Tap an Arabic word first"); return; }
      const ai = +G.sel, mi = +d.mx.slice(1), a = $(`[data-mx="a${ai}"]`);
      if (ai === mi) { a.disabled = b.disabled = true; a.classList.add("ok"); b.classList.add("ok"); a.classList.remove("sel"); grade(G.ws[ai][0], true); G.ok++; G.sel = null;
        if (G.ok === G.ws.length) { const p = Math.round(G.ok / (G.ok + G.miss) * 100); b.closest(".armatch").querySelector(".lqscore").innerHTML = `<b>All matched!</b> ${G.miss ? `${G.miss} wrong tr${G.miss > 1 ? "ies" : "y"}.` : "No mistakes."} +${G.ws.length} XP <button class="pill ghost sm" data-arpractice="match"${G.key ? ` data-pool="${esc(G.key)}"` : ""}>Play again</button>`;
          const pk = G.key; if (pk && byId[pk] && !done(pk) && p >= 60) { R().lessons[pk] = { at: Date.now(), s: p }; xp(10); markBtn(pk, true); toast("Lesson completed · +10 XP"); }
          touch("ar"); persist(true); } }
      else { b.classList.add("no"); setTimeout(() => b.classList.remove("no"), 600); grade(G.ws[ai][0], false); G.miss++; }
      return;
    }
    if (d.qo !== undefined) { const fs = b.closest(".lq"); if (fs && fs.dataset.lem && !fs.dataset.graded) { fs.dataset.graded = 1; const it = prPool && prPool.items && prPool.items[+fs.dataset.qn]; if (it) grade(it.w[0], +d.qo === it.q[2]); persist(); } }
  });
  document.addEventListener("input", e => { if (e.target.id === "arwq") { wq = e.target.value; $("#arwl").innerHTML = wordList(); } });
  T.AFTER.push(route => { if (route === "arabic" && st.param) touch("ar"); });

  /* ---------- Explore hub ---------- */
  K.section(() => ({ id: "arabic", icon: IC.arabic, title: T.L("arabic"), sub: "Letters to verses, a little every day", progress: pctAll(), stat: `${LESSONS.filter(x => done(x.id)).length} of ${LESSONS.length} lessons · ${R().xp || 0} XP` }));
  K.daily(() => { const w = wordOfDay(); return `<a class="card ldcard" href="#arabic"><span class="k tsub">Quranic word of the day</span><span class="ar" style="font-size:28px">${esc(w[0])}</span><b>${esc(mean(w))}</b><span class="tsub">${w[3].toLocaleString()} times in the Quran</span></a>`; });
  K.cont(() => { const x = byId[R().last]; return x && !done(x.id) ? `<a class="card lccard" href="#arabic-${x.id}"><span class="lsec-i">${IC.arabic}</span><div><b>${esc(x.t)}</b><div class="tsub">Learn Arabic · ${esc(levelOf(x.lv)[1])}</div></div></a>` : ""; });
  K.rec(() => { const n = dueMine().length; return n ? `<a class="card lccard" href="#arabic-practice"><span class="lsec-i">${IC.spark}</span><div><b>Review ${n} word${n > 1 ? "s" : ""}</b><div class="tsub">Due today in your word list</div></div></a>` : ""; });
  K.rec(() => { const x = nextLesson(); return x && done("alphabet") ? `<a class="card lccard" href="#arabic-${x.id}"><span class="lsec-i">${IC.arabic}</span><div><b>Next: ${esc(x.t)}</b><div class="tsub">Learn Arabic</div></div></a>` : ""; });
});
