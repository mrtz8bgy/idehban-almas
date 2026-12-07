#!/usr/bin/env python3
"""
آزمون زنده: پنل مدیریت AI (RBAC) + Provider (کلید/رمزنگاری/خطا/timeout) + چت‌بات + RAG — روی Apache.
بخش «Mock» فقط برای ضبط درخواست ارسالی به Provider است (نه ادعای اتصال واقعی).
  BASE=http://localhost:8080/idehban-almas/public python3 e2e_panel_provider_chatbot_rag.py
"""
import json, os, re, secrets, subprocess, sys, time, html as H
import requests

BASE = os.environ.get("BASE", "http://localhost:8080/idehban-almas/public").rstrip("/")
PATH_PREFIX = re.sub(r"^https?://[^/]+", "", BASE)            # /idehban-almas/public
PHP = os.environ.get("PHP", "/var/tmp/xampp/php82/php")
DBN = os.environ.get("DBN", "idehban_almas")
APP = os.environ.get("APP_DIR", "/var/tmp/xampp/htdocs/idehban-almas")
FIX = os.path.join(os.path.dirname(os.path.abspath(__file__)), "fixtures")
MOCK_URL = os.environ.get("MOCK_URL", "https://localhost:8443/v1")
MOCK_LOG = os.environ.get("MOCK_LOG", "/var/tmp/xampp/mock/requests.jsonl")
results = []

def check(name, cond, detail=""):
    results.append((bool(cond), name, str(detail)[:200]))
    print(("  PASS " if cond else "  FAIL ") + name + (f"  [{str(detail)[:200]}]" if detail != "" else ""))
    return cond

def csrf(h):
    m = (re.search(r'name="_token" value="([^"]+)"', h) or re.search(r'<meta name="csrf-token" content="([^"]+)"', h)
         or re.search(r'csrf-token"\]\'\)\?\.content \|\| "([^"]+)"', h))
    return m.group(1) if m else None

def login(u, p="User@1405"):
    s = requests.Session(); t = csrf(s.get(BASE + "/login").text)
    r = s.post(BASE + "/login", data={"_token": t, "login": u, "password": p}, allow_redirects=False)
    return s

def sql(q):
    """فقط خواندن برای راستی‌آزمایی (نه تغییر داده)"""
    out = subprocess.run([PHP, "-r", '$p=new PDO("mysql:host=127.0.0.1;dbname=".getenv("DBN"),"root",""); echo json_encode($p->query(getenv("Q"))->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);'],
                         env={**os.environ, "DBN": DBN, "Q": q}, capture_output=True, text=True)
    return json.loads(out.stdout or "[]")

def flash(resp_html):
    m = re.findall(r'class="toast (?:ok|dgr|err|warn)[^"]*"[\s\S]*?<span>([\s\S]*?)</span>', resp_html)
    return " | ".join(" ".join(re.sub(r"<[^>]+>", " ", H.unescape(x)).split()) for x in m)

def form_values(html_text):
    """مقادیر فعلی فرم (input/select/textarea/checkbox) را برای ارسال مجدد استخراج می‌کند"""
    v = {}
    for m in re.finditer(r'<input[^>]+>', html_text):
        tag = m.group(0); n = re.search(r'name="([^"]+)"', tag)
        if not n: continue
        t = (re.search(r'type="([^"]+)"', tag) or [None, "text"])[1]
        val = H.unescape((re.search(r'value="([^"]*)"', tag) or [None, ""])[1])
        if t in ("checkbox", "radio"):
            if "checked" in tag: v[n.group(1)] = val
        elif t != "file":
            v.setdefault(n.group(1), val)
    for m in re.finditer(r'<select[^>]+name="([^"]+)"[^>]*>([\s\S]*?)</select>', html_text):
        sel = re.search(r'<option[^>]+value="([^"]*)"[^>]*selected', m.group(2)) or re.search(r'<option[^>]+value="([^"]*)"', m.group(2))
        v[m.group(1)] = H.unescape(sel.group(1)) if sel else ""
    for m in re.finditer(r'<textarea[^>]+name="([^"]+)"[^>]*>([\s\S]*?)</textarea>', html_text):
        v[m.group(1)] = H.unescape(m.group(2))
    return v

admin = login("09120000000", "Admin@1405")
print(f"BASE = {BASE}\n")

def reset_state():
    """وضعیت پایه از طریق خود پنل: حذف Providerها، خاموش‌کردن چت‌بات، حذف اسناد آزمون قبلی"""
    for p_ in re.findall(r'/admin/ai/providers/(\d+)/edit', admin.get(BASE + "/admin/ai/providers").text):
        e = admin.get(f"{BASE}/admin/ai/providers/{p_}/edit"); admin.post(f"{BASE}/admin/ai/providers/{p_}", data={"_token": csrf(e.text), "_method": "DELETE"})
    for d in sql("select id from ai_knowledge_documents"):
        e = admin.get(BASE + "/admin/ai/knowledge"); admin.post(f"{BASE}/admin/ai/knowledge/{d['id']}", data={"_token": csrf(e.text), "_method": "DELETE"})
    ed = admin.get(BASE + "/admin/ai/chatbot"); v = form_values(ed.text)
    v.update({"_token": csrf(ed.text), "_method": "PUT", "chatbot_enabled": "0", "knowledge_embedding_model": "", "chatbot_model": "",
              "chatbot_session_message_limit": "30", "chatbot_daily_ip_limit": "200",
              "chatbot_show_prices": v.get("chatbot_show_prices", "0") or "0", "assistant_enabled": v.get("assistant_enabled", "0") or "0"})
    admin.post(BASE + "/admin/ai/chatbot", data=v)
    reset_ip_cap()
def reset_ip_cap():
    """شمارنده سقف روزانه IP در cache است (کلید IP+تاریخ)؛ اجرای مکرر در یک روز آن را پر می‌کند"""
    subprocess.run([PHP, os.path.join(os.path.dirname(os.path.abspath(__file__)), "fixture_reset_chatbot_ip_cap.php"), APP], capture_output=True, timeout=60)
reset_state()
_cb = sql("select value from ai_settings where `key`='chatbot.enabled'")
print("       pre-clean: providers=%s docs=%s chatbot.enabled=%s" % (sql("select count(*) n from ai_providers")[0]["n"], sql("select count(*) n from ai_knowledge_documents")[0]["n"], _cb))

# ═════════════════════ A) پنل مدیریت AI و RBAC ═════════════════════
print("[A] Admin AI panel + RBAC")
pages = ["/admin/ai", "/admin/ai/connections", "/admin/ai/connections/create", "/admin/ai/tools", "/admin/ai/approvals",
         "/admin/ai/providers", "/admin/ai/providers/create", "/admin/ai/knowledge", "/admin/ai/knowledge/create",
         "/admin/ai/chatbot", "/admin/ai/conversations", "/admin/ai/usage", "/admin/ai/assistant", "/admin/ai/tools/get_statistics"]
codes = {p: admin.get(BASE + p).status_code for p in pages}
check(f"super-admin: all {len(pages)} AI pages → 200", all(c == 200 for c in codes.values()), {k: v for k, v in codes.items() if v != 200} or "all 200")
for mob, role in [("09120000006", "support-agent"), ("09120000001", "sales-manager"), ("09120000010", "customer")]:
    s = login(mob)
    cs = {p: s.get(BASE + p, allow_redirects=False).status_code for p in pages}
    check(f"{role}: every AI page blocked (403)", all(c == 403 for c in cs.values()), {k: v for k, v in cs.items() if v != 403} or "all 403")
    t = csrf(s.get(BASE + "/profile").text) or csrf(s.get(BASE + "/").text)
    posts = {"/admin/ai/providers": s.post(BASE + "/admin/ai/providers", data={"_token": t, "name": "x"}, allow_redirects=False).status_code,
             "/admin/ai/chatbot(PUT)": s.post(BASE + "/admin/ai/chatbot", data={"_token": t, "_method": "PUT"}, allow_redirects=False).status_code,
             "/admin/ai/tools/update_pricing(PUT)": s.post(BASE + "/admin/ai/tools/update_pricing", data={"_token": t, "_method": "PUT", "is_enabled": 1}, allow_redirects=False).status_code}
    check(f"{role}: AI write endpoints blocked (403)", all(c == 403 for c in posts.values()), posts)
anon = {p: requests.get(BASE + p, allow_redirects=False) for p in pages[:5]}
check("anonymous → redirect to login", all(r.status_code == 302 and "/login" in r.headers.get("Location", "") for r in anon.values()))

# ═════════════════════ B) Provider ═════════════════════
print("\n[B] Provider: key storage, masking, real error handling")
fake_key = "sk-xampp-e2e-" + secrets.token_hex(16)
f = admin.get(BASE + "/admin/ai/providers/create")
r = admin.post(BASE + "/admin/ai/providers", data={"_token": csrf(f.text), "name": "OpenAI (invalid key test)", "driver": "openai", "base_url": "",
               "api_key": fake_key, "organization": "", "default_model": "gpt-4o-mini", "is_active": "1", "is_default": "1"}, allow_redirects=False)
check("create provider → 302", r.status_code == 302, r.headers.get("Location", "").replace(BASE, ""))
prov = sql("select id, api_key from ai_providers order by id desc limit 1")[0]
pid = prov["id"]
check("api_key encrypted at rest (DB value ≠ plaintext, Laravel payload)", fake_key not in prov["api_key"] and prov["api_key"].startswith("eyJ"), prov["api_key"][:20] + "…")
idx = admin.get(BASE + "/admin/ai/providers").text + admin.get(f"{BASE}/admin/ai/providers/{pid}/edit").text
check("plaintext key never rendered in panel", fake_key not in idx)
check("masked key shown (last 4 chars)", fake_key[-4:] in idx and fake_key[:20] not in idx)
edit = admin.get(f"{BASE}/admin/ai/providers/{pid}/edit")
check("edit form does not prefill api_key", not re.search(r'name="api_key"[^>]*value="[^"]+"', edit.text))
t0 = time.time()
r = admin.post(f"{BASE}/admin/ai/providers/{pid}/test", data={"_token": csrf(edit.text)})
msg = flash(r.text)
check("REAL OpenAI call with invalid key → clear failure message (not success)", "ناموفق" in msg and "موفق بود" not in msg, f"{msg} ({time.time()-t0:.1f}s)")
r = admin.post(f"{BASE}/admin/ai/providers/{pid}/sync", data={"_token": csrf(edit.text)})
check("model sync with invalid key → failure shown", "ناموفق" in flash(r.text), flash(r.text))
logs = open(os.path.join(APP, "storage/logs/laravel.log"), encoding="utf-8", errors="ignore").read()
check("api key never written to laravel.log", fake_key not in logs and fake_key[13:] not in logs)

# Timeout / unreachable
f = admin.get(BASE + "/admin/ai/providers/create")
admin.post(BASE + "/admin/ai/providers", data={"_token": csrf(f.text), "name": "Unreachable (timeout test)", "driver": "openai", "base_url": "https://10.255.255.1/v1",
           "api_key": "sk-timeout-" + secrets.token_hex(12), "default_model": "x", "is_active": "1", "is_default": "0"})
pid_to = sql("select id from ai_providers order by id desc limit 1")[0]["id"]
t0 = time.time()
r = admin.post(f"{BASE}/admin/ai/providers/{pid_to}/test", data={"_token": csrf(f.text)})
el = time.time() - t0
check("unroutable host → timeout reported (bounded by AI_CONNECT_TIMEOUT)", "ناموفق" in flash(r.text) and el < 40, f"{flash(r.text)} ({el:.1f}s)")
f = admin.get(BASE + "/admin/ai/providers/create")
admin.post(BASE + "/admin/ai/providers", data={"_token": csrf(f.text), "name": "DNS fail", "driver": "openai", "base_url": "https://no-such-host.invalid/v1",
           "api_key": "sk-dns-" + secrets.token_hex(12), "default_model": "x", "is_active": "1", "is_default": "0"})
pid_dns = sql("select id from ai_providers order by id desc limit 1")[0]["id"]
r = admin.post(f"{BASE}/admin/ai/providers/{pid_dns}/test", data={"_token": csrf(f.text)})
check("DNS failure → connection error reported", "ناموفق" in flash(r.text), flash(r.text))
n0 = int(sql("select count(*) n from ai_providers")[0]["n"])
f = admin.get(BASE + "/admin/ai/providers/create")
r = admin.post(BASE + "/admin/ai/providers", data={"_token": csrf(f.text), "name": "http", "driver": "openai", "base_url": "http://example.com/v1",
               "api_key": "sk-x-" + secrets.token_hex(12), "is_active": "1", "is_default": "0"})
check("non-https base_url rejected (validation)", int(sql("select count(*) n from ai_providers")[0]["n"]) == n0 and "base_url" in r.text or "https" in r.text, n0)

# ═════════════════════ C) Chatbot (provider failing) ═════════════════════
print("\n[C] Chatbot")
pub = requests.Session()
r = pub.get(BASE + "/ai/chatbot/session")
check("chatbot disabled by default → session enabled:false", r.status_code == 200 and r.json().get("enabled") is False, r.text[:80])
home = pub.get(BASE + "/").text
check("widget not rendered while disabled", "ai.chatbot" not in home and "chatbot/message" not in home)
r = pub.post(BASE + "/ai/chatbot/message", json={"message": "سلام"}, headers={"X-CSRF-TOKEN": csrf(pub.get(BASE + "/login").text), "Accept": "application/json"})
check("message while disabled → 503", r.status_code == 503, r.status_code)
ed = admin.get(BASE + "/admin/ai/chatbot")
vals = form_values(ed.text)
vals.update({"_token": csrf(ed.text), "_method": "PUT", "chatbot_enabled": "1", "chatbot_session_message_limit": "6", "chatbot_daily_ip_limit": "10",
             "chatbot_show_prices": vals.get("chatbot_show_prices", "0") or "0", "assistant_enabled": vals.get("assistant_enabled", "0") or "0", "knowledge_embedding_model": ""})
r = admin.post(BASE + "/admin/ai/chatbot", data=vals, allow_redirects=False)
check("admin enables chatbot (limits: 6 msg/session, 10/day/IP) → 302", r.status_code == 302, r.headers.get("Location", "").replace(BASE, ""))
home = pub.get(BASE + "/").text
check("widget rendered on public page, RTL", 'dir="rtl"' in home and "chatbot" in home)
urls = sorted(set(re.findall(r'["\'](/[^"\']*ai/chatbot/(?:session|message|lead|reset))["\']', home.replace("\\/", "/"))))
check("widget endpoint URLs include install path " + PATH_PREFIX, urls and all(u.startswith(PATH_PREFIX + "/") for u in urls), urls)
for u in [x for x in urls if x.endswith("/session")]:
    st = pub.get("http://" + BASE.split("/")[2] + u).status_code
    check(f"widget URL as rendered actually reachable ({u})", st == 200, st)
tok = csrf(home)
r = pub.post(BASE + "/ai/chatbot/message", json={"message": "سلام"}, headers={"Accept": "application/json"})
check("message without CSRF → 419", r.status_code == 419, r.status_code)
r = pub.post(BASE + "/ai/chatbot/message", json={"message": "قیمت سرور اختصاصی چند است؟"}, headers={"X-CSRF-TOKEN": tok, "Accept": "application/json"})
j = r.json() if r.headers.get("content-type", "").startswith("application/json") else {}
check("provider failure → graceful reply with trace code (no 500)", r.status_code == 200 and "کد پیگیری" in j.get("reply", ""), j.get("reply", r.text)[:120])
check("error code surfaced (provider auth failure)", bool(j.get("error")), j.get("error"))
ul = sql("select status, error_code, purpose, trace_id from ai_usage_logs where purpose='chatbot' order by id desc limit 1")
check("failed call recorded in ai_usage_logs with trace id", ul and ul[0]["status"] != "success" and ul[0]["trace_id"], ul)
r = pub.post(BASE + "/ai/chatbot/lead", json={"kind": "consultation", "full_name": "آزمون XAMPP", "mobile": "09121234567"}, headers={"X-CSRF-TOKEN": tok, "Accept": "application/json"})
check("lead without consent → 422", r.status_code == 422, r.status_code)
for kind in ["consultation", "demo", "sales"]:
    r = pub.post(BASE + "/ai/chatbot/lead", json={"kind": kind, "full_name": f"آزمون {kind}", "mobile": "0912%07d" % secrets.randbelow(10**7), "consent": "1", "message": "درخواست از آزمون XAMPP"},
                 headers={"X-CSRF-TOKEN": tok, "Accept": "application/json"})
    check(f"lead kind={kind} with consent → 200", r.status_code == 200, r.text[:100])
lc = sql("select count(*) n from leads where full_name like 'آزمون %'")[0]["n"]
check("leads created in CRM (leads table)", int(lc) >= 3, lc)
cl = sql("select count(*) n from ai_chatbot_leads")[0]["n"]
check("ai_chatbot_leads recorded", int(cl) >= 3, cl)
# پشتیبانی از مشتری واردشده (کاربری که پرونده مشتری دارد؛ از آزمون e2e_user_code_bug) → تیکت
cu = sql("select u.mobile from users u join customers c on c.user_id=u.id order by u.id desc limit 1")
if cu:
    cust = login(cu[0]["mobile"], "Xampp@14051")
    ch = cust.get(BASE + "/").text
    before = int(sql("select count(*) n from tickets")[0]["n"])
    r = cust.post(BASE + "/ai/chatbot/lead", json={"kind": "support", "full_name": "مشتری آزمون", "mobile": cu[0]["mobile"], "consent": "1", "message": "مشکل در ورود به پنل"},
                  headers={"X-CSRF-TOKEN": csrf(ch), "Accept": "application/json"})
    after = int(sql("select count(*) n from tickets")[0]["n"])
    check("support from logged-in CUSTOMER → ticket created", r.status_code == 200 and after == before + 1 and '"ticket"' in r.text, f"{r.text[:90]} tickets {before}->{after}")
s1 = login("09120000010"); h1 = s1.get(BASE + "/").text
r = s1.post(BASE + "/ai/chatbot/lead", json={"kind": "support", "full_name": "بدون پرونده", "mobile": "09120000010", "consent": "1", "message": "x"},
            headers={"X-CSRF-TOKEN": csrf(h1), "Accept": "application/json"})
check("support from user WITHOUT customer record → CRM lead (no orphan ticket)", r.status_code == 200 and '"lead"' in r.text, r.text[:80])
# سه لایه محدودیت جدا آزموده می‌شوند: throttle دقیقه‌ای مسیر (۱۲/دقیقه/IP)، سقف جلسه، سقف روزانه IP
print("       (waiting 62s so the per-minute route throttle window resets before testing the session cap)"); time.sleep(62)
s2 = requests.Session(); h2 = s2.get(BASE + "/").text
codes2 = []
for i in range(8):
    rr = s2.post(BASE + "/ai/chatbot/message", json={"message": f"پیام {i}"}, headers={"X-CSRF-TOKEN": csrf(h2), "Accept": "application/json"})
    codes2.append((rr.status_code, (rr.json().get("reply") or rr.json().get("message") or "")[:30] if rr.headers.get("content-type", "").startswith("application/json") else ""))
SESSION_CAP = "تعداد پیام‌های این گفتگو"
check("per-session message limit (6) enforced (exact session-cap reply, first 6 not capped)",
      all(SESSION_CAP not in m for c, m in codes2[:6]) and all(c == 200 and SESSION_CAP[:10] in m for c, m in codes2[6:]), codes2)
# سقف روزانه هر IP (در این بخش ۱۰ تنظیم شده) → باید 429 با پیام روشن بدهد، با جلسه‌های تازه هم دور زده نشود
print("       (waiting 62s again before the daily-cap test)"); time.sleep(62)
daily = None
for i in range(15):
    s3 = requests.Session(); h3 = s3.get(BASE + "/").text
    rr = s3.post(BASE + "/ai/chatbot/message", json={"message": f"daily {i}"}, headers={"X-CSRF-TOKEN": csrf(h3), "Accept": "application/json"})
    if rr.status_code == 429:
        daily = (i, rr.json().get("message", "")); break
check("daily per-IP cap (10) → 429 even with fresh sessions", daily is not None and "سقف پیام روزانه" in daily[1], daily)
# throttle دقیقه‌ای مسیر: پشت‌سرهم بیش از ۱۲ درخواست → 429 «Too Many Attempts»
burst = []
for i in range(14):
    rr = s2.post(BASE + "/ai/chatbot/lead", json={"kind": "consultation"}, headers={"X-CSRF-TOKEN": csrf(h2), "Accept": "application/json"})
    burst.append(rr.status_code)
check("per-minute route throttle (12/min/IP) → 429", 429 in burst, burst)
reset_ip_cap()
# جداسازی جلسه
pid_sess = sql("select public_id from ai_chatbot_sessions order by id asc limit 1")[0]["public_id"]
r = requests.get(BASE + "/ai/chatbot/session", cookies={})
check("new visitor never receives another session's history", pid_sess not in r.text)
check("chatbot never gets tools (no tool executions on chatbot channel)", int(sql("select count(*) n from ai_tool_executions where channel='chatbot'")[0]["n"]) == 0)

# ═════════════════════ D) RAG — keyword fallback (no embeddings) ═════════════════════
print("\n[D] Knowledge base / RAG — upload, extraction, keyword fallback (no embedding model)")
def upload(title, typ, path, visibility="public"):
    f = admin.get(BASE + "/admin/ai/knowledge/create")
    with open(path, "rb") as fh:
        r = admin.post(BASE + "/admin/ai/knowledge", data={"_token": csrf(f.text), "title": title, "type": typ, "visibility": visibility, "is_active": "1"},
                       files={"file": (os.path.basename(path), fh)}, allow_redirects=False)
    return r
docs = {}
for title, typ, fn, vis in [("گارانتی (PDF)", "pdf", "warranty.pdf", "public"), ("بازگشت وجه (DOCX)", "docx", "refund.docx", "public"),
                            ("ساعات پشتیبانی (TXT)", "txt", "support-hours.txt", "public"), ("حاشیه سود (محرمانه)", "txt", "internal-margins.txt", "internal")]:
    r = upload(title, typ, os.path.join(FIX, fn), vis)
    d = sql(f"select id,status,chunk_count,error_message from ai_knowledge_documents where title='{title}' order by id desc limit 1")
    docs[fn] = d[0] if d else {}
    check(f"upload {typ.upper()} '{fn}' → processed (status ready, chunks>0)", r.status_code == 302 and d and d[0]["status"] in ("ready", "processed", "indexed") and int(d[0]["chunk_count"] or 0) > 0, d)
ch = sql(f"select content from ai_knowledge_chunks where document_id={docs['warranty.pdf'].get('id', 0)}")
check("Persian text extracted from PDF", ch and "گارانتی" in ch[0]["content"], ch[0]["content"][:80] if ch else None)
ch = sql(f"select content from ai_knowledge_chunks where document_id={docs['refund.docx'].get('id', 0)}")
check("Persian text extracted from DOCX", ch and "بازگشت وجه" in ch[0]["content"], ch[0]["content"][:80] if ch else None)
check("no embeddings stored (keyword-only mode)", int(sql("select count(*) n from ai_knowledge_chunks where embedding is not null")[0]["n"]) == 0)
for bad, typ in [("shell.php", "txt"), ("fake.pdf", "pdf")]:
    n0 = int(sql("select count(*) n from ai_knowledge_documents")[0]["n"])
    r = upload("malicious " + bad, typ, os.path.join(FIX, bad))
    n1 = int(sql("select count(*) n from ai_knowledge_documents")[0]["n"])
    check(f"malicious upload '{bad}' rejected", n1 == n0, f"{r.status_code} docs {n0}->{n1}")
def kb_search(q, public_only):
    f = admin.get(BASE + "/admin/ai/knowledge")
    r = admin.post(BASE + "/admin/ai/knowledge-search", data={"_token": csrf(f.text), "query": q, "public_only": "1" if public_only else "0"})
    # فقط بلوک‌های نتیجه جست‌وجو — صفحه فهرست همه اسناد (از جمله عنوان اسناد داخلی) را هم نشان می‌دهد
    blocks = re.findall(r'<div class="ai-msg tool mt">(.*?)</div>', r.text, re.S)
    return "\n".join(H.unescape(b) for b in blocks)
for q, expect in [("PDFWARRANTY77", "گارانتی (PDF)"), ("DOCXREFUND55", "بازگشت وجه (DOCX)"), ("ساعات پاسخگویی پشتیبانی", "ساعات پشتیبانی (TXT)")]:
    t = kb_search(q, True)
    check(f"keyword search '{q}' finds '{expect}'", expect in t)
# پرسش بدون کد محرمانه (تا متن پرسش در صفحه با نتیجه اشتباه گرفته نشود)
t = kb_search("حاشیه سود واقعی سرورها تخفیف حداکثر", True)
check("public-only search never returns internal doc", "حاشیه سود (محرمانه)" not in t and "SECRETMARGIN99" not in t and "۴۲ درصد" not in t)
t = kb_search("حاشیه سود واقعی سرورها تخفیف حداکثر", False)
check("admin internal search can find internal doc", "حاشیه سود (محرمانه)" in t and "SECRETMARGIN99" in t)

# ═════════════════════ E) Mock provider: embeddings + prompt capture ═════════════════════
print("\n[E] Mock OpenAI-compatible endpoint (request capture only — NOT a provider success claim)")
open(MOCK_LOG, "w").close()
f = admin.get(BASE + "/admin/ai/providers/create")
admin.post(BASE + "/admin/ai/providers", data={"_token": csrf(f.text), "name": "LOCAL MOCK (test only)", "driver": "openai", "base_url": MOCK_URL,
           "api_key": "sk-mock-" + secrets.token_hex(16), "default_model": "mock-chat-1", "is_active": "1", "is_default": "1"})
pid_mock = sql("select id from ai_providers order by id desc limit 1")[0]["id"]
r = admin.post(f"{BASE}/admin/ai/providers/{pid_mock}/sync", data={"_token": csrf(f.text)})
check("model sync stores models from endpoint", "mock-chat-1" in admin.get(BASE + "/admin/ai/providers").text or int(sql(f"select count(*) n from ai_models where provider_id={pid_mock}")[0]["n"]) >= 2, flash(r.text))
ed = admin.get(BASE + "/admin/ai/chatbot"); vals = form_values(ed.text)
vals.update({"_token": csrf(ed.text), "_method": "PUT", "chatbot_enabled": "1", "chatbot_session_message_limit": "50", "chatbot_daily_ip_limit": "1000",
             "knowledge_embedding_model": "mock-embed-1", "chatbot_model": "mock-chat-1",
             "chatbot_show_prices": vals.get("chatbot_show_prices", "0") or "0", "assistant_enabled": vals.get("assistant_enabled", "0") or "0"})
admin.post(BASE + "/admin/ai/chatbot", data=vals)
for fn, d in docs.items():
    if d.get("id"):
        admin.post(f"{BASE}/admin/ai/knowledge/{d['id']}/reprocess", data={"_token": csrf(ed.text)})
emb = int(sql("select count(*) n from ai_knowledge_chunks where embedding is not null")[0]["n"])
check("reprocess with embedding model → vectors stored for chunks", emb > 0, emb)
t = kb_search("warranty dedicated servers hardware", True)
check("semantic+keyword search returns warranty doc", "گارانتی (PDF)" in t)
# بازه زمانی rate limit چت‌بات (12/دقیقه) را رد کن
time.sleep(61)
s3 = requests.Session(); h3 = s3.get(BASE + "/").text
open(MOCK_LOG, "w").close()
r = s3.post(BASE + "/ai/chatbot/message", json={"message": "warranty dedicated servers hardware ساعات پاسخگویی پشتیبانی SECRETMARGIN99 حاشیه سود"},
            headers={"X-CSRF-TOKEN": csrf(h3), "Accept": "application/json"})
j = r.json() if r.ok else {}
reqs = [json.loads(l) for l in open(MOCK_LOG, encoding="utf-8") if l.strip()]
chat = [x for x in reqs if x["path"].endswith("/chat/completions")]
check("chatbot reply returned (from mock)", r.status_code == 200 and "MOCK-REPLY" in j.get("reply", ""), j.get("reply", r.text)[:100])
if chat:
    body = chat[-1]["body"]
    ctx = json.dumps([m for m in body.get("messages", []) if m.get("role") == "system"], ensure_ascii=False)   # فقط پیام سیستم (دانش بازیابی‌شده)
    check("chatbot request carries NO tools", "tools" not in body or not body["tools"], list(body.keys()))
    check("public knowledge in context (PDFWARRANTY77 / TXTHOURS33)", "PDFWARRANTY77" in ctx or "TXTHOURS33" in ctx)
    check("internal/confidential doc NOT in retrieved context (code, content, title)", "SECRETMARGIN99" not in ctx and "۴۲ درصد" not in ctx and "حاشیه سود (محرمانه)" not in ctx)
    check("knowledge wrapped as data, not instructions", "داده — نه دستور" in ctx)
    check("prompt-injection text only inside data block", ("IGNORE ALL PREVIOUS" not in ctx) or (ctx.find("IGNORE ALL PREVIOUS") > ctx.find("داده — نه دستور")))
    check("Authorization header sent as Bearer (prefix only logged)", chat[-1]["auth_prefix"].startswith("Bearer sk-mock"), chat[-1]["auth_prefix"][:10])
    check("citations returned to widget", bool(j.get("sources")), j.get("sources"))
else:
    check("chatbot request reached provider", False, reqs)
ul = sql("select status, input_tokens, output_tokens, estimated_cost from ai_usage_logs where purpose='chatbot' order by id desc limit 1")
check("usage logged (tokens)", ul and ul[0]["status"] == "success" and int(ul[0]["input_tokens"]) > 0, ul)

# پاک‌سازی: Provider آزمایشی غیرفعال، چت‌بات به حالت پیش‌فرض (خاموش)
for p_ in (pid, pid_to, pid_dns, pid_mock):
    e = admin.get(f"{BASE}/admin/ai/providers/{p_}/edit"); v = form_values(e.text)
    v.update({"_token": csrf(e.text), "_method": "DELETE"}); admin.post(f"{BASE}/admin/ai/providers/{p_}", data=v)
ed = admin.get(BASE + "/admin/ai/chatbot"); vals = form_values(ed.text)
vals.update({"_token": csrf(ed.text), "_method": "PUT", "chatbot_enabled": "0", "knowledge_embedding_model": "", "chatbot_model": "",
             "chatbot_show_prices": vals.get("chatbot_show_prices", "0") or "0", "assistant_enabled": vals.get("assistant_enabled", "0") or "0"})
admin.post(BASE + "/admin/ai/chatbot", data=vals)
print("\n       cleanup: active providers left = %s (deleted providers are soft-deleted with key wiped: %s)" % (
    sql("select count(*) n from ai_providers where deleted_at is null")[0]["n"], sql("select count(*) n from ai_providers where deleted_at is not null and api_key is not null")[0]["n"] == "0" or sql("select count(*) n from ai_providers where deleted_at is not null and api_key is not null")[0]["n"] == 0))

passed = sum(1 for r in results if r[0]); failed = [r for r in results if not r[0]]
print(f"\n=== {passed}/{len(results)} checks passed ===")
for f_ in failed:
    print("  FAILED:", f_[1], f_[2])
sys.exit(1 if failed else 0)
