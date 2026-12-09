/* Tilawah Learn — Seerah study (timeline, lessons, search, daily lesson, quizzes, progress).
   Content: seerah-data.js. Builds on window.TilawahLearn (learn.js). */
"use strict";
(window.TilawahLearnModules = window.TilawahLearnModules || []).push(function (K) {
  const D = window.TilawahSeerah; if (!D) return;
  const { T, bar, back, para, esc, persist, touch, daySeed, liveEntries } = K;
  const { V, ROUTES, PREFIXES, IC, st, toast, footer, $, $$ } = T;
  ROUTES.push("seerah"); PREFIXES.push("seerah-");
  const LS_ = D.lessons, byId = Object.fromEntries(LS_.map(x => [x.id, x]));
  const S = () => st.learn.sr;
  const done = id => { const d = S().done[id]; return !!d && !d.del; };
  const bm = id => { const b = S().bm[id]; return !!b && !b.del; };
  const nDone = () => LS_.filter(x => done(x.id)).length;
  const pct = () => nDone() / LS_.length * 100;
  const period = p => D.periods.find(x => x[0] === p) || [p, p, p];
  const isUr = () => st.lang === "ur";
  const title = x => isUr() ? `${esc(x.ur)}<span class="tsub" style="display:block">${esc(x.t)}</span>` : esc(x.t);

  // Daily lesson: the first lesson not yet done, in order; once all are done, a daily pick for review.
  const daily = () => LS_.find(x => !done(x.id)) || LS_[daySeed(2) % LS_.length];

  function refHtml(r) {
    if (r.q) { const [s, a] = r.q.split(":"), a1 = (a || "").split("-")[0]; return `<a class="chip" href="#tafseer-${s}${a1 ? "-" + a1 : ""}">${IC.book} Quran ${esc(r.q)}</a>`; }
    if (r.b) return `<a class="chip" href="https://sunnah.com/bukhari:${r.b}" target="_blank" rel="noopener">Sahih al-Bukhari ${r.b}</a>`;
    if (r.m) return `<a class="chip" href="https://sunnah.com/muslim:${r.m}" target="_blank" rel="noopener">Sahih Muslim ${r.m}</a>`;
    return `<span class="chip">${esc(r.t)}</span>`;
  }
  const card = x => `<a class="scard srcard${done(x.id) ? " done" : ""}" href="#seerah-${x.id}" data-sr="${esc((x.t + " " + x.ur + " " + x.y + " " + x.s + " " + x.pe.join(" ") + " " + x.pl.join(" ")).toLowerCase())}">
<span class="num">${done(x.id) ? IC.check : LS_.indexOf(x) + 1}</span><div style="flex:1"><div class="tname">${title(x)}</div><div class="tsub">${esc(x.y)}${bm(x.id) ? " · saved" : ""}</div></div></a>`;

  let tab = "timeline", filter = "";
  V.seerah = () => {
    if (st.param) return lesson(st.param);
    const d = daily(), n = nDone();
    const tabs = [["timeline", "Timeline"], ["saved", `Saved (${LS_.filter(x => bm(x.id)).length})`], ["quiz", "Knowledge check"]];
    return `<div class="lhead">${back("#explore")}<div><h1>${T.L("seerah")}</h1><p class="muted">The life of the Prophet Muhammad ﷺ in ${LS_.length} short lessons, in order: what happened, what it teaches, and one thing to practise.</p></div></div>
<div class="lgrid2">
  <a class="card lcont" href="#seerah-${d.id}"><div class="k tsub">${n === LS_.length ? "Review of the day" : "Today's lesson"}</div><b>${title(d)}</b><div class="tsub">${esc(period(d.p)[1])} · ${esc(d.y)}</div><span class="pill sm" style="margin-top:10px">${IC.seerah} ${done(d.id) ? "Review" : "Start lesson"}</span></a>
  <div class="card"><div class="k tsub">Your progress</div><div class="v">${n}/${LS_.length}</div>${bar(pct(), "Seerah lessons completed")}<div class="tsub">${n === LS_.length ? "All lessons completed, ma sha Allah." : `${LS_.length - n} lessons to go`}</div></div>
</div>
<div class="tabs ltabs" role="tablist" aria-label="Seerah sections">${tabs.map(([k, t]) => `<button role="tab" data-srtab="${k}" aria-selected="${tab === k}">${esc(t)}</button>`).join("")}</div>
<div id="srpane">${pane()}</div>
<p class="tsub lsrc">Lessons written for Tilawah from the Quran, Sahih al-Bukhari, Sahih Muslim and the Sirah of Ibn Ishaq (ed. Ibn Hisham). Where reports differ, the lesson says so. Hadith numbers follow sunnah.com.</p>${footer()}`;
  };
  function pane() {
    if (tab === "saved") { const l = LS_.filter(x => bm(x.id)); return l.length ? `<div class="llist">${l.map(card).join("")}</div>` : `<p class="muted lempty">No saved lessons yet. Tap ${IC.bookmark} on a lesson to keep it here.</p>`; }
    if (tab === "quiz") return quizIntro();
    return `<div class="searchbox" style="margin-bottom:10px">${IC.search}<input class="field" id="srq" type="search" placeholder="Search people, places or events: Badr, Bilal, Ta'if…" aria-label="Search the Seerah" value="${esc(filter)}"></div>
<div class="chips" style="margin-bottom:14px" role="group" aria-label="Periods">${D.periods.map(([k, en, ur]) => `<a class="chip" href="#sr-${k}" data-srper="${k}">${esc(isUr() ? ur : en)}</a>`).join("")}</div>
<p class="muted lempty" id="srnone" hidden>No lessons match that search.</p>
<div class="srline">${D.periods.map(([k, en, ur]) => { const l = LS_.filter(x => x.p === k); return `<section class="srper" id="sr-${k}"><h2 class="lh2">${esc(isUr() ? ur : en)} <span class="tsub">${l.filter(x => done(x.id)).length}/${l.length}</span></h2><div class="llist">${l.map(card).join("")}</div></section>`; }).join("")}</div>`;
  }

  function lesson(id) {
    const x = byId[id]; if (!x) return `<div class="lhead">${back("#seerah")}<h1>Lesson not found</h1></div><p class="muted">This lesson doesn't exist. <a href="#seerah">Back to the Seerah</a></p>`;
    const i = LS_.indexOf(x), prev = LS_[i - 1], next = LS_[i + 1];
    S().last = x.id; persist();
    return `<div class="lhead">${back("#seerah")}<div style="flex:1"><div class="k tsub" style="color:var(--acc)">${esc(period(x.p)[1])} · ${esc(x.y)} · Lesson ${i + 1} of ${LS_.length}</div><h1 style="margin:4px 0">${esc(x.t)}</h1><div class="u muted">${esc(x.ur)}</div></div>
<button class="ib" data-srbm="${x.id}" aria-pressed="${bm(x.id)}" aria-label="Save this lesson">${IC.bookmark}</button></div>
<article class="card srbody">${para(x.s)}</article>
<section class="card srsec"><h2 class="lh3">${IC.spark} Lessons</h2><ul>${x.l.map(t => `<li>${esc(t)}</li>`).join("")}</ul></section>
<section class="card srsec srapply"><h2 class="lh3">${IC.check} Apply today</h2><p>${esc(x.a)}</p></section>
<section class="card srsec"><h2 class="lh3">People and places</h2><div class="chips">${x.pe.concat(x.pl).map(n => `<button class="chip" data-srfind="${esc(n)}">${esc(n)}</button>`).join("")}</div></section>
<section class="card srsec"><h2 class="lh3">References</h2><div class="chips">${x.r.map(refHtml).join("")}</div><p class="tsub">Quran references open in the Tafseer reader. Hadith references open on sunnah.com.</p></section>
<section class="card srsec" id="srquiz"><h2 class="lh3">Check your understanding</h2>${quizHtml(x.qz.map(q => ({ q, id: x.id })), "l:" + x.id)}</section>
<div class="acts srdone"><button class="pill" data-srdone="${x.id}" aria-pressed="${done(x.id)}">${done(x.id) ? IC.check + " Completed" : "Mark lesson as complete"}</button></div>
<nav class="tfnav" aria-label="Other lessons">${prev ? `<a class="pill ghost" href="#seerah-${prev.id}">${IC.back} ${esc(prev.t)}</a>` : "<span></span>"}${next ? `<a class="pill ghost" href="#seerah-${next.id}">${esc(next.t)} ${IC.fwd}</a>` : ""}</nav>${footer()}`;
  }

  /* ---------- quizzes (shared by lessons and the knowledge check) ---------- */
  const shuffle = (a, seed) => { a = a.slice(); let s = seed || Date.now(); for (let i = a.length - 1; i > 0; i--) { s = (s * 9301 + 49297) % 233280; const j = Math.floor(s / 233280 * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  const quizzes = {};
  function quizHtml(items, key, onDone) {
    quizzes[key] = { items, right: 0, answered: 0, onDone };
    return `<div class="lquiz" data-quiz="${esc(key)}">${items.map(({ q }, n) => `<fieldset class="lq" data-qn="${n}"><legend>${n + 1}. ${esc(q[0])}</legend><div class="lqopts">${q[1].map((o, k) => `<button type="button" class="lqo" data-qo="${k}">${esc(o)}</button>`).join("")}</div><p class="tsub lqfb" aria-live="polite"></p></fieldset>`).join("")}<p class="lqscore" aria-live="polite"></p></div>`;
  }
  function quizIntro() {
    const pool = LS_.filter(x => done(x.id)), best = S().quiz.mixed || 0;
    if (pool.length < 2) return `<p class="muted lempty">Complete at least two lessons to unlock a mixed knowledge check. Each lesson also has its own short quiz.</p>`;
    return `<div class="card"><p>Ten questions drawn from the ${pool.length} lessons you've completed.${best ? ` Your best score: <b>${best}%</b>.` : ""}</p><button class="pill sm" data-srmix>Start knowledge check</button><div id="srmix"></div></div>`;
  }
  document.addEventListener("click", e => {
    const b = e.target.closest("button,a"); if (!b) return; const d = b.dataset;
    if (d.srtab) { tab = d.srtab; $$("[data-srtab]").forEach(x => x.setAttribute("aria-selected", x.dataset.srtab === tab)); $("#srpane").innerHTML = pane(); return; }
    if (d.srper) { e.preventDefault(); $("#sr-" + d.srper)?.scrollIntoView({ behavior: "smooth", block: "start" }); return; }
    if (d.srbm) { const on = !bm(d.srbm); S().bm[d.srbm] = on ? { at: Date.now() } : { del: Date.now(), at: Date.now() }; b.setAttribute("aria-pressed", on); persist(true); toast(on ? "Lesson saved" : "Removed from saved"); return; }
    if (d.srdone) { const on = !done(d.srdone); S().done[d.srdone] = on ? { at: Date.now() } : { del: Date.now(), at: Date.now() }; if (on) touch("sr"); else persist(true);
      b.setAttribute("aria-pressed", on); b.innerHTML = on ? IC.check + " Completed" : "Mark lesson as complete"; toast(on ? "Lesson completed. Well done!" : "Marked as not complete"); return; }
    if (d.srfind) { filter = d.srfind; tab = "timeline"; location.hash = "#seerah"; return; }
    if (d.srmix !== undefined) { const pool = LS_.filter(x => done(x.id)).flatMap(x => x.qz.map(q => ({ q, id: x.id }))); $("#srmix").innerHTML = quizHtml(shuffle(pool).slice(0, 10), "mixed"); b.remove(); return; }
    if (d.qo !== undefined) {
      const fs = b.closest(".lq"), wrap = b.closest(".lquiz"), key = wrap.dataset.quiz, Q = quizzes[key]; if (!Q || fs.dataset.done) return;
      const it = Q.items[+fs.dataset.qn], right = +d.qo === it.q[2]; fs.dataset.done = 1; Q.answered++; if (right) Q.right++;
      fs.querySelectorAll(".lqo").forEach((o, k) => { o.disabled = true; if (k === it.q[2]) o.classList.add("ok"); else if (o === b) o.classList.add("no"); });
      fs.querySelector(".lqfb").innerHTML = right ? "Correct." + (it.why ? " " + esc(it.why) : "") : `Not quite. The answer is “${esc(it.q[1][it.q[2]])}”.${it.why ? " " + esc(it.why) : ""}${key === "mixed" ? ` <a href="#seerah-${it.id}">Review the lesson</a>` : ""}`;
      if (Q.answered === Q.items.length) {
        const p = Math.round(Q.right / Q.items.length * 100), k = key === "mixed" ? "mixed" : key.slice(2);
        if (Q.onDone) { wrap.querySelector(".lqscore").innerHTML = `<b>${Q.right} of ${Q.items.length} correct (${p}%).</b> ${p === 100 ? "Excellent!" : p >= 60 ? "Good work." : "Try again to strengthen it."}`; Q.onDone(p, Q.right, wrap); return; }
        S().quiz[k] = Math.max(S().quiz[k] || 0, p); touch("sr");
        wrap.querySelector(".lqscore").innerHTML = `<b>${Q.right} of ${Q.items.length} correct (${p}%).</b> ${p === 100 ? "Excellent!" : p >= 60 ? "Good work." : "Read the lesson again and try once more."}`;
        if (key !== "mixed" && p >= 60 && !done(k)) { S().done[k] = { at: Date.now() }; persist(true); const btn = $(`[data-srdone="${k}"]`); if (btn) { btn.setAttribute("aria-pressed", true); btn.innerHTML = IC.check + " Completed"; } toast("Lesson completed"); }
      }
      return;
    }
  });
  document.addEventListener("input", e => {
    if (e.target.id !== "srq") return; filter = e.target.value; const q = filter.trim().toLowerCase(); let shown = 0;
    $$(".srcard").forEach(c => { const m = !q || c.dataset.sr.includes(q); c.hidden = !m; if (m) shown++; });
    $$(".srper").forEach(s => s.hidden = !!q && !s.querySelector(".srcard:not([hidden])"));
    const nn = $("#srnone"); if (nn) nn.hidden = shown > 0;
  });
  T.AFTER.push(route => { if (route === "seerah" && !st.param && filter) { const i = $("#srq"); if (i) i.dispatchEvent(new Event("input", { bubbles: true })); } if (route === "seerah" && st.param) touch("sr"); });

  /* ---------- Explore hub entries ---------- */
  K.section(() => ({ id: "seerah", icon: IC.seerah, title: T.L("seerah"), sub: "The Prophet's life, lesson by lesson", progress: pct(), stat: `${nDone()} of ${LS_.length} lessons` }));
  K.daily(() => { const d = daily(); return `<a class="card ldcard" href="#seerah-${d.id}"><span class="k tsub">Seerah lesson</span><b>${esc(d.t)}</b><span class="tsub">${esc(period(d.p)[1])} · ${esc(d.y)}</span><span class="tsub">About 3 minutes</span></a>`; });
  K.cont(() => { const x = byId[S().last]; return x && !done(x.id) ? `<a class="card lccard" href="#seerah-${x.id}"><span class="lsec-i">${IC.seerah}</span><div><b>${esc(x.t)}</b><div class="tsub">Seerah · lesson ${LS_.indexOf(x) + 1}</div></div></a>` : ""; });
  K.rec(() => { const x = LS_.find(y => done(y.id) && (S().quiz[y.id] || 0) < 60 && S().quiz[y.id] !== undefined); return x ? `<a class="card lccard" href="#seerah-${x.id}"><span class="lsec-i">${IC.spark}</span><div><b>Revise: ${esc(x.t)}</b><div class="tsub">Try its quiz again</div></div></a>` : ""; });
  K.quizHtml = quizHtml; K.shuffle = shuffle; K.quizzes = quizzes;
});
