'use strict';
// Gemeinsame Helfer für ACP-Skripte gegen Testinstanzen.
// throttlePosts(context, base, gapMs): POST-Anfragen an base serialisieren (Mindestabstand gapMs);
// serverseitige Apache-403 (WAF, keine WoltLab-Antwort) bis zu 3-mal nach 20 s wiederholen.
// Multipart-Uploads werden nur verzögert und unverändert durchgereicht (route.fetch() beschädigte sie).
// watchSteps(page, action): beobachtet die JSON-Antworten von install-package/ bzw. uninstall-package/;
// fertig erst bei "step":"success" (InstallPackageAction/UninstallPackageAction).
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const log = (...a) => console.log(new Date().toISOString().slice(11, 19), ...a);

async function throttlePosts(context, base, GAP) {
  const origin = new URL(base).origin;
  let lastPost = 0;
  let chain = Promise.resolve();
  await context.route('**/*', (route) => {
    const req = route.request();
    if (req.method() !== 'POST' || new URL(req.url()).origin !== origin) return route.continue();
    const run = async () => {
      for (let attempt = 1; ; attempt++) {
        const wait = lastPost + GAP - Date.now();
        if (wait > 0) await sleep(wait);
        lastPost = Date.now();
        const path0 = req.url().replace(origin, '');
        if (/multipart\/form-data/i.test(req.headers()['content-type'] || '')) {
          // Datei-Uploads unverändert durchreichen (route.fetch() beschädigte den Multipart-Body);
          // ein WAF-403 hier bricht vor der Installation ab, ohne Wiederholung.
          log(`POST (multipart, passed through) ${path0}`);
          return route.continue();
        }
        const resp = await route.fetch();
        const body = await resp.body();
        const path = req.url().replace(origin, '').replace(/([?&]t=)[^&]+/, '$1…');
        if (resp.status() === 403 && /You don't have permission/.test(body.toString()) && attempt <= 3) {
          log(`POST 403 (WAF) ${path} – retry ${attempt}/3 in 20 s`);
          lastPost = Date.now() + 20000 - GAP;
          continue;
        }
        log(`POST ${resp.status()} ${path}`);
        return route.fulfill({ response: resp, body });
      }
    };
    chain = chain.then(run).catch((e) => { log('POST handler error:', e.message); return route.abort().catch(() => {}); });
    return chain;
  });
}


function watchSteps(page, action) {
  const state = { finished: false, failure: '' };
  page.on('response', async (r) => {
    if (!r.url().includes(`${action}/`) || r.request().method() !== 'POST') return;
    if (r.status() !== 200) { state.failure = `${action} HTTP ${r.status()}`; return; }
    try {
      const data = JSON.parse(await r.text());
      log(`${action} step=${data.step}${data.progress !== undefined ? ` progress=${data.progress}` : ''}`);
      if (data.step === 'success') state.finished = true;
    } catch (e) { state.failure = `${action}: non-JSON response`; }
  });
  return state;
}

async function waitFor(page, state, maxWait) {
  for (let waited = 0; !state.finished && !state.failure && waited < maxWait; waited += 1000) await page.waitForTimeout(1000);
  if (state.failure) throw new Error(state.failure);
  if (!state.finished) throw new Error(`no success step within ${maxWait / 1000} s`);
}

module.exports = { sleep, log, throttlePosts, watchSteps, waitFor };
