#!/usr/bin/env python3
"""Artikel-Slideshow in WebKit, der Engine von Safari (docs/slideshow-package.md): Nach jedem Wechsel muss der Slide zu sehen
sein, den der Auswahlbalken anzeigt, und die Höhe muss zu ihm passen. Chromium zeigt den Fehler aus 0.2.0 nicht.

    apt-get install webkit2gtk-driver xvfb
    xvfb-run -a python3 -I scripts/testenv/check-slideshow-webkit.py <baseUrl> [slideshow.js] [Breite] [Bildschirmfoto.png]

[slideshow.js] ersetzt das installierte Skript („-“: installiertes). Nur GET-Anfragen: Eine örtliche Weiterleitung holt die Seite
mit curl (WebKitGTK kommt nicht durch jeden Proxy) und verwirft POST. Braucht 5 Slides auf dem Dashboard.
"""
import base64
import functools
import http.server
import json
import subprocess
import sys
import threading
import time
import urllib.request

if len(sys.argv) < 2:
    sys.exit("usage: check-slideshow-webkit.py <baseUrl> [slideshow.js] [width] [screenshot.png]")
ORIGIN = sys.argv[1].rstrip("/")
SCRIPT = sys.argv[2] if len(sys.argv) > 2 and sys.argv[2] != "-" else None
WIDTH = int(sys.argv[3]) if len(sys.argv) > 3 else 440
SHOT = sys.argv[4] if len(sys.argv) > 4 else None


@functools.lru_cache(None)
def fetch(path):
    if SCRIPT and path.startswith("/js/lootandorder/slideshow.js"):
        return 200, "text/javascript", open(SCRIPT, "rb").read()
    r = subprocess.run(["curl", "-sS", "-m", "30", "--compressed", "-w", "%{stderr}%{http_code} %{content_type}", ORIGIN + path], capture_output=True)
    code, _, kind = r.stderr.decode().strip().split("\n")[-1].partition(" ")
    body = r.stdout
    if any(t in kind for t in ("text", "javascript", "json")):
        for a, b in ((ORIGIN, LOCAL), (ORIGIN.replace("/", "\\/"), LOCAL.replace("/", "\\/"))):
            body = body.replace(a.encode(), b.encode())
    return int(code) if code.isdigit() and int(code) else 502, kind or "application/octet-stream", body


class Forward(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        code, kind, body = fetch(self.path)
        self.send_response(code)
        self.send_header("Content-Type", kind)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_POST(self):
        self.send_response(204)
        self.end_headers()

    def log_message(self, *args):
        pass


server = http.server.ThreadingHTTPServer(("127.0.0.1", 0), Forward)
LOCAL = f"http://localhost:{server.server_port}"
threading.Thread(target=server.serve_forever, daemon=True).start()
PORT = server.server_port + 1 if server.server_port < 65535 else 4444
driver = subprocess.Popen(["WebKitWebDriver", f"--port={PORT}"], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))


def call(method, path, body=None):
    data = None if body is None else json.dumps(body).encode()
    request = urllib.request.Request(f"http://127.0.0.1:{PORT}{path}", method=method, data=data, headers={"Content-Type": "application/json"})
    return json.load(opener.open(request, timeout=60))["value"]


checks = failed = 0


def ok(good, label):
    global checks, failed
    checks += 1
    if not good:
        failed += 1
        print("FAIL", label)


STATE = """const u = document.querySelector('.loSlideshow .slideshowPro'), r = (e) => e.getBoundingClientRect(), L = r(u);
const active = [...document.querySelectorAll('.loSlideshow .slideshowProItemIndicator > div')].findIndex((e) => e.classList.contains('active'));
return {active: active + 1, shown: [...u.children].findIndex((l) => Math.abs(r(l).left - L.left) < 3) + 1,
    height: Math.round(L.height), rest: Math.round(L.bottom - r(u.children[active]).bottom)};"""

session = None
try:
    time.sleep(1)
    binary = subprocess.run("ls /usr/lib/*/webkit2gtk-4.*/MiniBrowser | tail -1", shell=True, capture_output=True, text=True).stdout.strip()
    session = "/session/" + call("POST", "/session", {"capabilities": {"alwaysMatch": {"webkitgtk:browserOptions": {"binary": binary, "args": ["--automation"]}}}})["sessionId"]

    def run(js, *args):
        return call("POST", session + "/execute/sync", {"script": js, "args": list(args)})

    def state(label):
        s = run(STATE)
        ok(s["active"] == s["shown"], f"{label}: Balken {s['active']}, zu sehen {s['shown']}")
        ok(abs(s["rest"]) <= 1, f"{label}: Höhe {s['height']}, unter dem Slide übrig {s['rest']}")
        return s

    def view():
        run("scrollTo({top: document.querySelector('.loSlideshow').getBoundingClientRect().top + scrollY - 120, behavior: 'instant'})")

    call("POST", session + "/window/rect", {"width": WIDTH, "height": 900})
    call("POST", session + "/url", {"url": LOCAL + "/"})
    time.sleep(3)
    view()
    time.sleep(0.6)
    heights = {}
    for i in (2, 3, 4, 5, 1, 5, 2, 5, 4, 5, 1, 3):
        run("document.querySelectorAll('.loSlideshow .slideshowProItemIndicator a')[arguments[0]].click()", i - 1)
        time.sleep(1.8)
        heights[i] = state(f"Klick {i}")["height"]
        if i == 5 and SHOT:
            open(SHOT, "wb").write(base64.b64decode(call("GET", session + "/screenshot")))
    seen = set()
    for _ in range(11):  # selbsttätiger Wechsel alle 5 s
        time.sleep(2.5)
        s = run(STATE)
        seen.add(s["active"])
        ok(s["active"] == s["shown"], f"Automatik: Balken {s['active']}, zu sehen {s['shown']}")
    ok(len(seen) >= 4, f"Automatik: nur Slides {sorted(seen)}")
    # Gerät gedreht; vorher ein Klick, damit der selbsttätige Wechsel nicht in die Messung fällt
    run("document.querySelectorAll('.loSlideshow .slideshowProItemIndicator a')[3].click()")
    time.sleep(1.8)
    call("POST", session + "/window/rect", {"width": WIDTH + 200, "height": 900})
    time.sleep(0.8)
    state("andere Breite")
    print(run("return innerWidth"), "px, Höhe je Slide", " ".join(str(heights[i]) for i in sorted(heights)))
    print(f"webkit: {checks} Prüfungen, {failed} Fehler")
finally:
    if session:
        call("DELETE", session)
    driver.terminate()
sys.exit(1 if failed else 0)
