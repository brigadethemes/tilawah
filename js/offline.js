/* Tilawah — offline downloads. Saves the Quran text, tafseers and recitation audio so the app
   works without internet. Text and tafseer go to Cache Storage (through getJSON / the tafseer
   loader, which keep a copy of every response). Audio is stored by the Android app in its private
   storage (window.TilawahAndroid.downloadAudio); in a browser it goes to Cache Storage when the
   recitation server allows it. Registers through window.TilawahModules (see the end of app.js). */
"use strict";
(window.TilawahModules = window.TilawahModules || []).push(function (T) {
  const { V, ROUTES, PREFIXES, NAV, IC, I18N, L, st, LS, esc, $, $$, toast, footer, SURAHS, getJSON, CONFIG, OFF, Native, AFTER } = T;
  IC.download = IC.download || '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 19h14"/></svg>';
  Object.assign(I18N.en, { downloads: "Offline & downloads" });
  Object.assign(I18N.ur, { downloads: "آف لائن اور ڈاؤن لوڈ" });
  ROUTES.push("downloads");
  NAV.more.push("downloads");

  const rec = () => OFF.rec();
  const setRec = r => LS.set("offline", r);
  const surahUrl = id => `${CONFIG.quranApi}/surah/${id}/editions/${["quran-uthmani", st.urEd, st.enEd, st.reciter.slug].join(",")}`;
  const mb = b => b >= 1e9 ? (b / 1e9).toFixed(1) + " GB" : (b / 1e6).toFixed(b >= 1e7 ? 0 : 1) + " MB";
  let job = null; // { kind, id, total, done, failed, cancel }

  async function savedTextCount() {
    try { const keys = await (await caches.open("tilawah-data-v1")).keys(); return new Set(keys.map(r => (r.url.match(/\/surah\/(\d+)\/editions\/quran-uthmani,/) || [])[1]).filter(Boolean)).size; } catch (e) { return 0; }
  }
  async function storageUsed() {
    let used = 0; try { if (navigator.storage && navigator.storage.estimate) used = (await navigator.storage.estimate()).usage || 0; } catch (e) {}
    try { if (Native && Native.offlineBytes) used += Number(Native.offlineBytes()) || 0; } catch (e) {}
    return used;
  }
  const persist = () => { try { navigator.storage && navigator.storage.persist && navigator.storage.persist(); } catch (e) {} };

  V.downloads = async () => {
    const r = rec(), audio = Object.entries(r.audio).filter(([, v]) => v.done).sort((a, b) => b[1].at - a[1].at);
    const K = window.TilawahLearn, tfs = K ? K.TAFSIRS : [], cur = st.learn && st.learn.tf.src;
    const [nText, used] = await Promise.all([savedTextCount(), storageUsed()]);
    return `<div class="lhead"><div><h1>${L("downloads")}</h1><p class="muted">Save the Quran, tafseer and recitations on this device so they work without internet. Seerah, Learn Arabic, duas and tools always work offline.</p></div></div>
<div class="lstats">
  <div class="card"><div class="k tsub">Connection</div><div class="v" style="font-size:20px">${T.isOffline() ? "Offline" : "Online"}</div></div>
  <div class="card"><div class="k tsub">Surahs saved (text)</div><div class="v">${nText}<span class="tsub">/114</span></div></div>
  <div class="card"><div class="k tsub">Surahs saved (audio)</div><div class="v">${audio.length}</div></div>
  <div class="card"><div class="k tsub">Space used</div><div class="v" style="font-size:20px">${used ? mb(used) : "—"}</div></div>
</div>
<div id="dljob" aria-live="polite">${jobHtml()}</div>
<section class="card srsec"><h2 class="lh3">${IC.book} Quran text and translations</h2>
<p class="tsub">All 114 surahs in Arabic with your chosen Urdu and English translations (about 15 MB). Surahs you open are also saved automatically.</p>
<div class="acts"><button class="pill sm" data-dl="text"${nText >= 114 ? "" : ""}>${nText >= 114 ? "Update saved Quran" : nText ? `Save the remaining ${114 - nText} surahs` : "Save the whole Quran"}</button></div></section>
<section class="card srsec"><h2 class="lh3">${IC.sound} Recitation audio · ${esc(st.reciter.name)}</h2>
<p class="tsub">Audio is large: a long surah like Al-Baqarah is around 30–60 MB. Save the surahs you listen to most.${Native ? "" : " In a browser this works only if the recitation server allows it; the Android app can always save audio."}</p>
<div class="dlrow"><label class="sr" for="dlsurah">Surah</label><select class="field" id="dlsurah">${SURAHS.map(s => `<option value="${s.id}"${st.surah && st.surah.id === s.id ? " selected" : ""}>${s.id}. ${esc(s.en)} · ${s.ayat} ayahs${OFF.saved(st.reciter.slug, s.id) ? " · saved" : ""}</option>`).join("")}</select>
<button class="pill sm" data-dl="audio">${IC.download} Save audio</button><button class="pill ghost sm" data-dl="short">Save the last 10 surahs (78–114)</button></div>
${audio.length ? `<div class="llist" style="margin-top:12px">${audio.map(([k, v]) => { const [rc, id] = k.split(":"); const s = SURAHS[id - 1]; return `<div class="scard"><span class="num">${id}</span><div style="flex:1"><div class="tname">${esc(s.en)}</div><div class="tsub">${esc(rc)} · ${v.n} ayahs${v.bytes ? " · " + mb(v.bytes) : ""}</div></div><button class="ib" data-dldel="${esc(k)}" aria-label="Delete saved audio of ${esc(s.en)}">${IC.close || "×"}</button></div>`; }).join("")}</div>` : ""}
</section>
${tfs.length ? `<section class="card srsec"><h2 class="lh3">${IC.book} Tafseer</h2><p class="tsub">Save a complete tafseer for reading offline (about 5–25 MB each). Background of revelation is saved with it.</p>
<div class="dlrow"><label class="sr" for="dltf">Tafseer</label><select class="field" id="dltf">${tfs.map(t => `<option value="${esc(t.id)}"${t.id === cur ? " selected" : ""}>${esc(t.name)} — ${esc(t.by)}</option>`).join("")}</select><button class="pill sm" data-dl="tafsir">${IC.download} Save tafseer</button></div></section>` : ""}
<section class="card srsec"><h2 class="lh3">Prayer times</h2><p class="tsub">This month and next month are saved for your location whenever you're online. If they're missing, times are calculated on the device with the same method.</p></section>
${footer()}`;
  };
  function jobHtml() {
    if (!job) return "";
    const p = job.total ? job.done / job.total * 100 : 0;
    return `<div class="card lprog"><b>${esc(job.label)}</b><div class="tsub">${job.done} of ${job.total}${job.failed ? ` · ${job.failed} failed` : ""}${job.finished ? " · finished" : ""}</div><div class="lbar"><i style="width:${p.toFixed(1)}%"></i></div>${job.finished ? "" : `<button class="pill ghost sm" data-dl="cancel">Stop</button>`}${job.note ? `<p class="tsub">${esc(job.note)}</p>` : ""}</div>`;
  }
  const showJob = () => { const el = $("#dljob"); if (el) el.innerHTML = jobHtml(); };
  function finish(note) { job.finished = true; if (note) job.note = note; showJob(); T.clearSurahCache(); setTimeout(() => { if (st.route === "downloads" && job && job.finished) { job = null; T.go(location.hash); } }, 2500); }

  async function run(label, list, worker) {
    if (job && !job.finished) { toast("A download is already running"); return; }
    if (T.isOffline()) { toast("You're offline. Connect to the internet to download."); return; }
    persist(); job = { label, total: list.length, done: 0, failed: 0 }; const me = job; showJob();
    for (const x of list) { if (me.cancel) break; try { await worker(x); } catch (e) { me.failed++; } me.done++; if (me.done % 3 === 0 || me.done === me.total) showJob(); }
    if (me === job) finish(me.cancel ? "Stopped." : me.failed ? "Some items couldn't be saved. Try again to fill the gaps." : "Saved. You can use it offline now.");
  }

  /* ---------- audio ---------- */
  async function audioList(id) {
    const d = await getJSON(surahUrl(id), 20000); const au = d[3]; if (!au || !au.ayahs || !au.ayahs[0].audio) throw new Error("No audio");
    const m = au.ayahs[0].audio.match(/^(.*\/)(\d+)\.mp3$/); if (!m) throw new Error("Unknown audio address");
    return { base: m[1], first: +m[2], urls: au.ayahs.map(a => a.audio), n: au.ayahs.length };
  }
  const relOf = u => { const m = u.match(/\/audio\/(?:\d+\/)?([a-z0-9.\-]+)\/(\d+)\.mp3$/i); return m ? `audio/${m[1]}/${m[2]}.mp3` : ""; };
  window.tilawahDl = (id, done, total, failed, finished) => { const w = nativeWait[id]; if (w) w(done, total, failed, finished); };
  const nativeWait = {};
  async function saveAudio(ids) {
    if (T.isOffline()) { toast("You're offline. Connect to the internet to download."); return; }
    if (job && !job.finished) { toast("A download is already running"); return; }
    persist(); const rc = st.reciter.slug, label = ids.length > 1 ? `Saving audio of ${ids.length} surahs · ${st.reciter.name}` : `Saving audio of ${SURAHS[ids[0] - 1].en} · ${st.reciter.name}`;
    job = { label, total: 0, done: 0, failed: 0 }; const me = job; showJob();
    let lists; try { lists = []; for (const id of ids) lists.push([id, await audioList(id)]); } catch (e) { finish("Couldn't get the list of audio files. Check your connection and try again."); return; }
    me.total = lists.reduce((n, [, l]) => n + l.urls.length, 0) + 1; showJob();
    const bism = lists[0][1].base + "1.mp3";
    if (Native && Native.downloadAudio) {
      const items = [{ url: bism, rel: relOf(bism) }].concat(lists.flatMap(([, l]) => l.urls.map(u => ({ url: u, rel: relOf(u) })))).filter(x => x.rel);
      const jid = "a" + Date.now(); me.native = jid;
      const res = await new Promise(resolve => { nativeWait[jid] = (done, total, failed, fin) => { me.done = done; me.total = total; me.failed = failed; showJob(); if (fin) { delete nativeWait[jid]; resolve(failed); } }; Native.downloadAudio(jid, JSON.stringify(items)); });
      if (!me.cancel) lists.forEach(([id, l]) => { const r = rec(); r.audio[OFF.key(rc, id)] = { done: res === 0 ? 1 : 0, base: l.base, first: l.first, n: l.n, at: Date.now() }; setRec(r); });
      finish(me.cancel ? "Stopped." : res ? `${res} files couldn't be saved. Try again to fill the gaps.` : "Saved. This audio now plays offline.");
      return;
    }
    // Browser: Cache Storage. A recitation server that doesn't allow it stops this early with a clear message.
    let cacheA; try { cacheA = await caches.open(OFF.audioCache); } catch (e) { finish("This browser can't save audio. Use the Android app for offline audio."); return; }
    const one = async u => { if (await cacheA.match(u)) return; const r = await fetch(u, { mode: "cors" }); if (!r.ok) throw new Error("HTTP " + r.status); await cacheA.put(u, r); };
    try { await one(bism); me.done++; } catch (e) { finish("The recitation server doesn't allow saving audio in a browser. Use the Android app for offline audio."); return; }
    for (const [id, l] of lists) {
      let bad = 0;
      for (const u of l.urls) { if (me.cancel) break; try { await one(u); } catch (e) { bad++; me.failed++; } me.done++; if (me.done % 3 === 0) showJob(); }
      if (me.cancel) break;
      const r = rec(); r.audio[OFF.key(rc, id)] = { done: bad ? 0 : 1, base: l.base, first: l.first, n: l.n, at: Date.now() }; setRec(r);
    }
    finish(me.cancel ? "Stopped." : me.failed ? "Some files couldn't be saved. Try again to fill the gaps." : "Saved. This audio now plays offline.");
  }
  async function deleteAudio(k) {
    const r = rec(), v = r.audio[k]; if (!v) return; const [rc, id] = k.split(":");
    const urls = Array.from({ length: v.n }, (_, i) => v.base + (v.first + i) + ".mp3").filter(u => +id === 1 || !/\/1\.mp3$/.test(u));
    try { if (Native && Native.deleteOffline) Native.deleteOffline(JSON.stringify(urls.map(relOf).filter(Boolean))); } catch (e) {}
    try { const c = await caches.open(OFF.audioCache); await Promise.all(urls.map(u => c.delete(u))); } catch (e) {}
    delete r.audio[k]; setRec(r); T.clearSurahCache(); toast(`Deleted saved audio of ${SURAHS[id - 1].en}`); T.go(location.hash);
  }

  /* ---------- events ---------- */
  document.addEventListener("click", e => {
    const b = e.target.closest("button"); if (!b) return; const d = b.dataset;
    if (d.dl === "cancel") { if (job) { job.cancel = true; if (job.native && Native && Native.cancelDownload) Native.cancelDownload(job.native); } return; }
    if (d.dl === "text") { run("Saving the Quran text", SURAHS.map(s => s.id), id => getJSON(surahUrl(id), 20000)); return; }
    if (d.dl === "audio") { saveAudio([+$("#dlsurah").value]); return; }
    if (d.dl === "short") { saveAudio(Array.from({ length: 37 }, (_, i) => 78 + i)); return; }
    if (d.dl === "tafsir") { const K = window.TilawahLearn, src = K.TAFSIRS.find(t => t.id === $("#dltf").value); if (!src) return;
      run(`Saving ${src.name}`, SURAHS.map(s => s.id), async id => { await K.tafsirFor(src, id); if (K.contextFor) await K.contextFor(id).catch(() => {}); }); return; }
    if (d.dldel) { deleteAudio(d.dldel); return; }
    if (d.offsave) { saveAudio([+d.offsave]); T.go("#downloads"); return; }
  });

  // A "Save for offline" button on each surah page.
  AFTER.push(route => {
    if (route !== "surah") return; const id = +st.param || 1, m = $("#main"); if (!m || m.querySelector("[data-offsave]")) return;
    const listen = m.querySelector(`[data-act="readListen"][data-s="${id}"]`) || m.querySelector(`[data-surah="${id}"]`); if (!listen) return;
    const saved = OFF.saved(st.reciter.slug, id);
    listen.insertAdjacentHTML("afterend", saved ? ` <span class="chip" title="Audio saved for offline">${IC.check || ""} Saved offline</span>` : ` <button class="pill ghost sm" data-offsave="${id}">${IC.download} Save for offline</button>`);
  });
});
