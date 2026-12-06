// Ambil tangkapan layar + ukur layout web admin lewat Chrome DevTools Protocol.
// Tanpa dependensi: Node 22+ (fetch + WebSocket bawaan) dan Edge/Chrome headless.
//
// Pakai:  node docs/ux-visual/tools/cdp-shots.mjs <outDir> <email> <password> <totp> [lebar]x[tinggi]
//
// Hasil: <outDir>/<nama>.png  dan  <outDir>/<nama>.json (hasil audit layout).

import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [outDir = 'docs/ux-visual/pages/web', email = '', password = '', totp = '', size = '1440x900'] = process.argv.slice(2);
const [VW, VH] = size.split('x').map((n) => Number.parseInt(n, 10) || 0);
const IS_MOBILE = VW < 640;
const BASE = 'http://127.0.0.1:8000';
const PORT = 9333;
const PROFILE = join(tmpdir(), `ux-visual-edge-${Date.now()}`);
const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';

mkdirSync(outDir, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const getJson = async (url) => {
  const res = await fetch(url);
  return res.json();
};

async function waitFor(fn, timeout = 20000) {
  const start = Date.now();
  for (;;) {
    try {
      const value = await fn();
      if (value) return value;
    } catch {
      /* belum siap */
    }
    if (Date.now() - start > timeout) throw new Error('timeout menunggu browser');
    await sleep(250);
  }
}

class CDP {
  constructor(url) {
    this.ws = new WebSocket(url);
    this.id = 0;
    this.pending = new Map();
    this.listeners = new Map();
    this.ready = new Promise((resolve, reject) => {
      this.ws.addEventListener('open', () => resolve());
      this.ws.addEventListener('error', (e) => reject(e));
    });
    this.ws.addEventListener('message', (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
        return;
      }
      const handlers = this.listeners.get(msg.method) || [];
      handlers.forEach((h) => h(msg.params));
    });
  }

  send(method, params = {}) {
    const id = ++this.id;
    return new Promise((resolve, reject) => {
      this.pending.set(id, { resolve, reject });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }

  on(method, handler) {
    const list = this.listeners.get(method) || [];
    list.push(handler);
    this.listeners.set(method, list);
    return () => this.listeners.set(method, (this.listeners.get(method) || []).filter((h) => h !== handler));
  }

  once(method) {
    return new Promise((resolve) => {
      const off = this.on(method, (params) => {
        off();
        resolve(params);
      });
    });
  }
}

const AUDIT = `(() => {
  const vw = window.innerWidth, vh = window.innerHeight;
  const root = document.documentElement;
  // Catatan: `documentElement.scrollWidth` ikut menghitung elemen yang sudah
  // dipotong oleh induk `overflow-x: auto` (mis. tabel min-w-[680px]). Karena itu
  // ambang sebenarnya adalah `canScrollX`: kalau 0, halaman tidak bisa digeser.
  const visible = (el) => {
    const r = el.getBoundingClientRect();
    const s = getComputedStyle(el);
    return r.width > 1 && r.height > 1 && s.visibility !== 'hidden' && s.display !== 'none' && Number(s.opacity) > 0.05;
  };
  const overflows = [];
  document.querySelectorAll('h1,h2,h3,p,span,td,th,button,a,label,div').forEach((el) => {
    if (!visible(el) || el.children.length) return;
    if (el.scrollWidth - el.clientWidth > 2 && el.clientWidth > 0) {
      overflows.push({ tag: el.tagName.toLowerCase(), text: (el.textContent || '').trim().slice(0, 60), sw: el.scrollWidth, cw: el.clientWidth });
    }
  });
  const smallTargets = [];
  document.querySelectorAll('button,a[href],input,select').forEach((el) => {
    if (!visible(el)) return;
    const r = el.getBoundingClientRect();
    if (r.height < 32 || r.width < 32) {
      smallTargets.push({ tag: el.tagName.toLowerCase(), text: (el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 40), w: Math.round(r.width), h: Math.round(r.height) });
    }
  });
  const fonts = {};
  document.querySelectorAll('h1,h2,h3,p,td,th,span,label,button').forEach((el) => {
    if (!visible(el) || el.children.length) return;
    const size = getComputedStyle(el).fontSize;
    fonts[size] = (fonts[size] || 0) + 1;
  });
  const spill = [];
  document.querySelectorAll('table').forEach((t) => {
    const r = t.getBoundingClientRect();
    if (r.width > vw) spill.push({ table: t.className.slice(0, 40), w: Math.round(r.width) });
  });
  const main = document.querySelector('main');
  // Apakah halaman benar-benar bisa digeser ke kanan? (bukti, bukan dugaan)
  const beforeX = window.scrollX;
  window.scrollTo(400, window.scrollY);
  const canScrollX = Math.round(window.scrollX);
  window.scrollTo(beforeX, window.scrollY);
  // Siapa yang sebenarnya melebar? Ambil elemen dengan tepi kanan terjauh.
  const widest = [];
  document.querySelectorAll('body *').forEach((el) => {
    const r = el.getBoundingClientRect();
    if (r.width === 0 || r.right <= vw + 1) return;
    widest.push({
      tag: el.tagName.toLowerCase(),
      cls: (el.className || '').toString().slice(0, 70),
      right: Math.round(r.right),
      w: Math.round(r.width),
    });
  });
  widest.sort((a, b) => b.right - a.right);
  // Rantai induk elemen terlebar: menunjukkan siapa yang lupa dibatasi.
  const chain = [];
  if (widest[0]) {
    let node = document.querySelector('table');
    while (node && node !== document.body) {
      const r = node.getBoundingClientRect();
      const cs = getComputedStyle(node);
      chain.push({
        tag: node.tagName.toLowerCase(),
        cls: (node.className || '').toString().slice(0, 60),
        w: Math.round(r.width),
        overflowX: cs.overflowX,
        minWidth: cs.minWidth,
        display: cs.display,
      });
      node = node.parentElement;
    }
  }
  return {
    url: location.pathname + location.search,
    viewport: { vw, vh },
    pageScroll: { scrollHeight: root.scrollHeight, clientHeight: root.clientHeight, scrolls: root.scrollHeight > root.clientHeight + 2 },
    horizontalOverflow: root.scrollWidth - root.clientWidth,
    canScrollX,
    widest: widest.slice(0, 6),
    chain,
    tableSpill: spill,
    mainMaxWidth: main ? Math.round(main.getBoundingClientRect().width) : null,
    textOverflowCount: overflows.length,
    textOverflows: overflows.slice(0, 8),
    smallTargets: smallTargets.slice(0, 10),
    fontSizes: fonts,
    activeElement: document.activeElement ? document.activeElement.tagName : null,
  };
})()`;

const shots = [];
async function shot(cdp, name, { fullPage = false } = {}) {
  const png = await cdp.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: fullPage });
  writeFileSync(join(outDir, `${name}.png`), Buffer.from(png.data, 'base64'));
  const audit = await cdp.send('Runtime.evaluate', { expression: AUDIT, returnByValue: true });
  writeFileSync(join(outDir, `${name}.json`), JSON.stringify(audit.result.value, null, 2));
  shots.push({ name, audit: audit.result.value });
}

async function evaluate(cdp, expression) {
  return cdp.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
}

async function navigate(cdp, url) {
  const loaded = cdp.once('Page.loadEventFired');
  await cdp.send('Page.navigate', { url });
  await loaded;
  await sleep(700);
}

const browser = spawn(EDGE, [
  '--headless=new',
  `--remote-debugging-port=${PORT}`,
  `--user-data-dir=${PROFILE}`,
  '--no-first-run',
  '--no-default-browser-check',
  '--disable-gpu',
  '--hide-scrollbars',
  'about:blank',
], { stdio: 'ignore' });

let cdp;
try {
  await waitFor(async () => (await getJson(`http://127.0.0.1:${PORT}/json/version`)).webSocketDebuggerUrl);
  const target = await waitFor(async () => {
    const list = await getJson(`http://127.0.0.1:${PORT}/json/list`);
    return list.find((t) => t.type === 'page' && t.webSocketDebuggerUrl);
  });

  cdp = new CDP(target.webSocketDebuggerUrl);
  await cdp.ready;
  await cdp.send('Page.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Emulation.setDeviceMetricsOverride', {
    width: VW || 1440,
    height: VH || 900,
    deviceScaleFactor: 1,
    mobile: IS_MOBILE,
    screenWidth: VW || 1440,
    screenHeight: VH || 900,
  });

  // 1) Login (belum masuk).
  await navigate(cdp, `${BASE}/admin/login`);
  await shot(cdp, '01-login');

  // 2) Isi kredensial lalu lanjut ke langkah 2FA.
  await evaluate(cdp, `(() => {
    const set = (sel, val) => { const el = document.querySelector(sel); if (!el) return false; el.value = val; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); return true; };
    set('#email', ${JSON.stringify(email)});
    set('#password', ${JSON.stringify(password)});
    document.querySelector('form[method="post"]')?.submit();
    return true;
  })()`);
  await sleep(1500);
  await shot(cdp, '02-login-2fa');

  await evaluate(cdp, `(() => {
    const el = document.querySelector('#code');
    if (!el) return 'no-code-field';
    el.value = ${JSON.stringify(totp)};
    el.dispatchEvent(new Event('input', { bubbles: true }));
    document.querySelector('form[method="post"]')?.submit();
    return 'submitted';
  })()`);
  await sleep(2000);

  // 3) Halaman yang diaudit.
  await navigate(cdp, `${BASE}/admin/dashboard`);
  await shot(cdp, '03-dashboard');

  await navigate(cdp, `${BASE}/admin/bookings`);
  await shot(cdp, '04-bookings');

  await navigate(cdp, `${BASE}/admin/staff`);
  await shot(cdp, '05-staff');

  // 4) Dialog ganti cabang super admin (kata sandi + 2FA).
  await navigate(cdp, `${BASE}/admin/dashboard`);
  await evaluate(cdp, `(() => {
    const select = document.querySelector('#branch-switcher');
    if (!select) return 'no-select';
    if (select.options.length > 1) select.selectedIndex = 1;
    select.dispatchEvent(new Event('change', { bubbles: true }));
    return 'opened';
  })()`);
  await sleep(600);
  await shot(cdp, '06-branch-switch');
} catch (error) {
  console.error('GAGAL:', error.message);
  process.exitCode = 1;
} finally {
  try { await cdp?.send('Browser.close'); } catch { /* abaikan */ }
  await sleep(300);
  browser.kill();
  try { rmSync(PROFILE, { recursive: true, force: true }); } catch { /* abaikan */ }
  console.log(JSON.stringify(shots.map((s) => ({
    name: s.name,
    url: s.audit?.url,
    scrolls: s.audit?.pageScroll?.scrolls,
    scrollHeight: s.audit?.pageScroll?.scrollHeight,
    hOverflow: s.audit?.horizontalOverflow,
    textOverflow: s.audit?.textOverflowCount,
    smallTargets: s.audit?.smallTargets?.length,
    mainMaxWidth: s.audit?.mainMaxWidth,
  })), null, 2));
}
