#!/usr/bin/env python3
"""
آزمون زنده OAuth 2.1 + MCP روی Apache (نسخه شبیه‌سازی‌شده XAMPP).
فقط HTTP واقعی؛ مسیرها از route:list استخراج شده‌اند و هیچ دسترسی مستقیمی به پایگاه داده ندارد.
  BASE=http://localhost:8080/idehban-almas/public python3 e2e_oauth_mcp.py
"""
import base64, hashlib, json, os, re, secrets, sys, urllib.parse as up
import requests

BASE = os.environ.get("BASE", "http://localhost:8080/idehban-almas/public").rstrip("/")
ADMIN = (os.environ.get("ADMIN_LOGIN", "09120000000"), os.environ.get("ADMIN_PASSWORD", "Admin@1405"))
REDIRECT = "https://chatgpt.com/connector_platform_oauth_redirect"
MCP = BASE + "/mcp"
results = []
RL_HITS = []

# اندپوینت‌های OAuth محدودیت نرخ دارند (ai-oauth، ۲۰ درخواست در دقیقه برای هر IP). در صورت 429 طبق Retry-After صبر و تکرار می‌کنیم
import time
_orig_request = requests.Session.request
def _rl_request(self, method, url, *a, **kw):
    r = _orig_request(self, method, url, *a, **kw)
    if r.status_code == 429 and "/oauth/" in url:
        wait = int(r.headers.get("Retry-After", "60")) + 1
        RL_HITS.append((url.split("/public")[-1], wait, r.headers.get("content-type")))
        print(f"       (429 on {url.split('/public')[-1]} → Retry-After {wait-1}s; waiting)")
        time.sleep(wait)
        r = _orig_request(self, method, url, *a, **kw)
    return r
requests.Session.request = _rl_request

def check(name, cond, detail=""):
    results.append((bool(cond), name, detail))
    print(("  PASS " if cond else "  FAIL ") + name + (f"  [{detail}]" if detail else ""))
    return cond

def csrf(html):
    m = re.search(r'name="_token" value="([^"]+)"', html) or re.search(r'<meta name="csrf-token" content="([^"]+)"', html)
    return m.group(1) if m else None

def login(login_, pwd):
    s = requests.Session()
    t = csrf(s.get(BASE + "/login").text)
    r = s.post(BASE + "/login", data={"_token": t, "login": login_, "password": pwd}, allow_redirects=False)
    return s, r

def pkce():
    v = secrets.token_urlsafe(48)
    c = base64.urlsafe_b64encode(hashlib.sha256(v.encode()).digest()).rstrip(b"=").decode()
    return v, c

def mcp(token, method, params=None, rid=1, headers=None, raw_url=None):
    h = {"Accept": "application/json, text/event-stream", "Content-Type": "application/json", "MCP-Protocol-Version": "2025-06-18"}
    if token:
        h["Authorization"] = "Bearer " + token
    h.update(headers or {})
    return requests.post(raw_url or MCP, headers=h, data=json.dumps({"jsonrpc": "2.0", "id": rid, "method": method, "params": params or {}}))

def body(r):
    """JSON یا SSE (data: …) را به dict تبدیل می‌کند"""
    t = r.text.strip()
    if t.startswith("{"):
        return r.json()
    for line in t.splitlines():
        if line.startswith("data:"):
            return json.loads(line[5:].strip())
    return {}

print(f"BASE = {BASE}\n")
# ───────────────────────── ۱) Discovery ─────────────────────────
print("[1] Discovery / well-known")
pr = requests.get(BASE + "/.well-known/oauth-protected-resource")
check("protected-resource 200 JSON", pr.status_code == 200 and pr.headers.get("content-type", "").startswith("application/json"), pr.status_code)
prj = pr.json() if pr.ok else {}
check("resource == BASE/mcp (follows install path)", prj.get("resource") == MCP, prj.get("resource"))
check("authorization_servers == [BASE]", prj.get("authorization_servers") == [BASE], prj.get("authorization_servers"))
pr2 = requests.get(BASE + "/.well-known/oauth-protected-resource/mcp")
check("protected-resource/mcp (RFC 9728 path-suffix) 200", pr2.status_code == 200 and pr2.json().get("resource") == MCP)
asm = requests.get(BASE + "/.well-known/oauth-authorization-server").json()
check("AS issuer == BASE", asm.get("issuer") == BASE, asm.get("issuer"))
for k, path in [("authorization_endpoint", "/oauth/authorize"), ("token_endpoint", "/oauth/token"), ("registration_endpoint", "/oauth/register"), ("revocation_endpoint", "/oauth/revoke")]:
    check(f"AS {k} == BASE{path}", asm.get(k) == BASE + path, asm.get(k))
check("PKCE: only S256 advertised", asm.get("code_challenge_methods_supported") == ["S256"], asm.get("code_challenge_methods_supported"))
oidc = requests.get(BASE + "/.well-known/openid-configuration")
check("openid-configuration 200", oidc.status_code == 200 and oidc.json().get("issuer") == BASE)
# دسترسی بدون توکن
r = mcp(None, "tools/list")
www = r.headers.get("WWW-Authenticate", "")
check("MCP without token → 401", r.status_code == 401, r.status_code)
check("WWW-Authenticate has resource_metadata under BASE", f'resource_metadata="{BASE}/.well-known/oauth-protected-resource' in www, www[:120])

# ───────────────────────── ۲) DCR ─────────────────────────
print("\n[2] Dynamic Client Registration")
r = requests.post(BASE + "/oauth/register", json={"redirect_uris": ["http://evil.example/cb"]})
check("DCR rejects non-https non-localhost redirect", r.status_code == 400 and r.json().get("error") == "invalid_redirect_uri", f"{r.status_code} {r.text[:80]}")
r = requests.post(BASE + "/oauth/register", json={"client_name": "XAMPP-E2E", "redirect_uris": [REDIRECT], "token_endpoint_auth_method": "none"})
check("DCR → 201", r.status_code == 201, r.status_code)
client_id = r.json().get("client_id")
check("client_id issued, no secret for public client", bool(client_id) and "client_secret" not in r.json())

admin, r = login(*ADMIN)
check("admin login → 302", r.status_code == 302, r.headers.get("Location"))
v, c = pkce()
auth_params = {"response_type": "code", "client_id": client_id, "redirect_uri": REDIRECT, "code_challenge": c,
               "code_challenge_method": "S256", "state": "st-" + secrets.token_hex(4), "scope": "mcp offline_access", "resource": MCP}
r = admin.get(BASE + "/oauth/authorize", params=auth_params, allow_redirects=False)
check("pending (unapproved) DCR client cannot authorize → 400", r.status_code == 400, r.status_code)

# مدیر اتصال را از پنل فعال می‌کند (همان مسیر واقعی پنل)
idx = admin.get(BASE + "/admin/ai/connections").text
ids = re.findall(re.escape(BASE) + r"/admin/ai/connections/(\d+)\"", idx)
conn_id = max(map(int, ids)) if ids else None
check("connection visible in admin panel", conn_id is not None, conn_id)
show = admin.get(f"{BASE}/admin/ai/connections/{conn_id}")
check("connection page shows our client", client_id in show.text or "XAMPP-E2E" in show.text)
r = admin.post(f"{BASE}/admin/ai/connections/{conn_id}/status", data={"_token": csrf(show.text), "status": "active"}, allow_redirects=False)
check("admin activates connection → 302", r.status_code == 302, r.status_code)

# ───────────────────────── ۳) Authorize + PKCE ─────────────────────────
print("\n[3] Authorization code + PKCE S256")
r = requests.get(BASE + "/oauth/authorize", params=auth_params, allow_redirects=False)
check("anonymous authorize → redirect to login", r.status_code == 302 and "/login" in r.headers.get("Location", ""), r.headers.get("Location"))
r = admin.get(BASE + "/oauth/authorize", params=dict(auth_params, redirect_uri="https://evil.example/cb"), allow_redirects=False)
check("unregistered redirect_uri → 400 (no redirect to attacker)", r.status_code == 400, r.status_code)
r = admin.get(BASE + "/oauth/authorize", params=dict(auth_params, code_challenge_method="plain"), allow_redirects=False)
check("PKCE plain rejected", r.status_code in (302, 400) and ("invalid_request" in r.headers.get("Location", "") or r.status_code == 400), r.headers.get("Location", r.status_code))
consent = admin.get(BASE + "/oauth/authorize", params=auth_params)
check("consent page 200 with approve button", consent.status_code == 200 and "اجازه می‌دهم" in consent.text, consent.status_code)
form_action = re.search(r'<form[^>]+action="([^"]+)"', consent.text)
check("consent form posts to BASE/oauth/authorize", form_action and form_action.group(1) == BASE + "/oauth/authorize", form_action and form_action.group(1))
r = admin.post(BASE + "/oauth/authorize", data=dict(auth_params, decision="approve"), allow_redirects=False)
check("approve without CSRF → 419", r.status_code == 419, r.status_code)
r = admin.post(BASE + "/oauth/authorize", data=dict(auth_params, decision="approve", _token=csrf(consent.text)), allow_redirects=False)
loc = r.headers.get("Location", "")
q = dict(up.parse_qsl(up.urlparse(loc).query))
check("approve → 302 to registered redirect_uri", r.status_code == 302 and loc.startswith(REDIRECT), loc[:60])
check("state echoed back", q.get("state") == auth_params["state"])
check("iss == BASE (RFC 9207)", q.get("iss") in (None, BASE), q.get("iss"))
code = q.get("code")

# ───────────────────────── ۴) Token ─────────────────────────
print("\n[4] Token endpoint")
tok_req = {"grant_type": "authorization_code", "client_id": client_id, "code": code, "redirect_uri": REDIRECT, "code_verifier": v, "resource": MCP}
r = requests.post(BASE + "/oauth/token", data=dict(tok_req, code_verifier=pkce()[0]))
check("wrong code_verifier → 400 invalid_grant", r.status_code == 400 and r.json().get("error") == "invalid_grant", r.text[:80])
r = requests.post(BASE + "/oauth/token", data=dict(tok_req, resource="https://evil.example/mcp"))
check("foreign resource (audience) → 400", r.status_code == 400, f"{r.status_code} {r.json().get('error')}")
r = requests.post(BASE + "/oauth/token", data=tok_req)
tokens = r.json() if r.ok else {}
if not check("correct verifier → 200 tokens", r.status_code == 200 and "access_token" in tokens, f"{r.status_code} {r.text[:120]}"):
    # کد ممکن است پس از تلاش ناموفق باطل شده باشد (رفتار امن) — یک کد تازه می‌گیریم
    v, c = pkce(); auth_params.update(code_challenge=c)
    consent = admin.get(BASE + "/oauth/authorize", params=auth_params)
    r = admin.post(BASE + "/oauth/authorize", data=dict(auth_params, decision="approve", _token=csrf(consent.text)), allow_redirects=False)
    code = dict(up.parse_qsl(up.urlparse(r.headers["Location"]).query))["code"]
    tok_req.update(code=code, code_verifier=v)
    r = requests.post(BASE + "/oauth/token", data=tok_req); tokens = r.json()
    check("  (after fresh code) correct verifier → 200 tokens", r.status_code == 200 and "access_token" in tokens, r.status_code)
check("token_type Bearer, expires_in 3600", tokens.get("token_type") == "Bearer" and tokens.get("expires_in") == 3600, (tokens.get("token_type"), tokens.get("expires_in")))
check("prefixes iam_at_ / iam_rt_", str(tokens.get("access_token", "")).startswith("iam_at_") and str(tokens.get("refresh_token", "")).startswith("iam_rt_"))
check("Cache-Control: no-store on token response", "no-store" in r.headers.get("Cache-Control", ""), r.headers.get("Cache-Control"))
r = requests.post(BASE + "/oauth/token", data=tok_req)
check("authorization code reuse → 400 invalid_grant", r.status_code == 400 and r.json().get("error") == "invalid_grant", r.text[:80])
check("code replay revokes tokens issued from it (RFC 6749 §4.1.2)", mcp(tokens.get("access_token"), "tools/list").status_code == 401)

def fresh_tokens(state):
    v, c = pkce(); p = dict(auth_params, code_challenge=c, state=state)
    cs = admin.get(BASE + "/oauth/authorize", params=p)
    rr = admin.post(BASE + "/oauth/authorize", data=dict(p, decision="approve", _token=csrf(cs.text)), allow_redirects=False)
    cd = dict(up.parse_qsl(up.urlparse(rr.headers["Location"]).query))["code"]
    return requests.post(BASE + "/oauth/token", data=dict(tok_req, code=cd, code_verifier=v)).json()

tokens = fresh_tokens("s-mcp")
AT, RT = tokens.get("access_token"), tokens.get("refresh_token")
check("fresh code → new token pair", bool(AT and RT))

# ───────────────────────── ۵) MCP ─────────────────────────
print("\n[5] MCP over Apache")
r = mcp(AT, "initialize", {"protocolVersion": "2025-06-18", "capabilities": {}, "clientInfo": {"name": "xampp-e2e", "version": "1"}})
init = body(r)
check("initialize 200", r.status_code == 200 and "result" in init, r.status_code)
check("serverInfo present", bool(init.get("result", {}).get("serverInfo")), init.get("result", {}).get("serverInfo"))
r = mcp(AT, "tools/list", rid=2, headers={"Mcp-Method": "tools/list"})
tl = body(r).get("result", {}).get("tools", [])
names = [t["name"] for t in tl]
ro = [t["name"] for t in tl if t.get("annotations", {}).get("readOnlyHint")]
check("tools/list 200 with tools", r.status_code == 200 and len(tl) > 0, f"{len(tl)} tools, readOnly={len(ro)}")
check("read-only connection lists no write tools", len(ro) == len(tl), f"non-RO: {[n for n in names if n not in ro][:5]}")
print(f"       tools ({len(names)}): {', '.join(names)}")
r = mcp(AT, "tools/call", {"name": "get_statistics", "arguments": {"topic": "customers"}}, 3, {"Mcp-Method": "tools/call", "Mcp-Name": "get_statistics"})
res = body(r).get("result", {})
check("tools/call get_statistics → success", r.status_code == 200 and not res.get("isError") and res.get("content"), json.dumps(res, ensure_ascii=False)[:120])
r = mcp(AT, "tools/call", {"name": "update_pricing", "arguments": {}}, 4)
b = body(r)
denied = b.get("error") or b.get("result", {}).get("isError")
check("write tool on read connection denied", bool(denied), json.dumps(b, ensure_ascii=False)[:140])
r = mcp(None, "tools/list", raw_url=MCP + "?access_token=" + AT)
check("token in query string rejected → 401", r.status_code == 401, r.status_code)
r = mcp(AT, "tools/list", headers={"Origin": "https://evil.example"})
check("foreign Origin rejected → 403", r.status_code == 403, r.status_code)
r = mcp(AT, "tools/list", headers={"Origin": "https://chatgpt.com"})
check("Origin https://chatgpt.com allowed", r.status_code == 200, r.status_code)
r = mcp("iam_at_" + secrets.token_hex(20), "tools/list")
check("forged token → 401", r.status_code == 401, r.status_code)

# ───────────────────────── ۶) Approval flow (sensitive tool) ─────────────────────────
print("\n[6] Sensitive tool → approval queue → explicit admin confirm")
show = admin.get(f"{BASE}/admin/ai/connections/{conn_id}")
upd = {"_token": csrf(show.text), "_method": "PUT", "name": "XAMPP-E2E", "redirect_uris_text": REDIRECT, "access_level": "read_write", "tool_scope": "all"}
r = admin.post(f"{BASE}/admin/ai/connections/{conn_id}", data=upd, allow_redirects=False)
check("admin upgrades connection to read_write → 302", r.status_code == 302, r.status_code)
r = mcp(AT, "tools/list", rid=5)
names_rw = [t["name"] for t in body(r).get("result", {}).get("tools", [])]
check("read_write connection now lists write tools", len(names_rw) > len(names), f"{len(names)} → {len(names_rw)}")
pl = mcp(AT, "tools/call", {"name": "list_products", "arguments": {}}, 6)
def tool_data(resp):
    """متن خروجی ابزار MCP (JSON داخل content[0].text) را parse می‌کند"""
    try:
        return json.loads(body(resp)["result"]["content"][0]["text"])
    except Exception:
        return {}
def find_dicts(o):
    if isinstance(o, dict):
        yield o
        for v in o.values(): yield from find_dicts(v)
    elif isinstance(o, list):
        for v in o: yield from find_dicts(v)
prods = [d for d in find_dicts(tool_data(pl)) if "id" in d and "published" in d]
pid = next((d["id"] for d in prods if d["published"]), None)
check("list_products returns a product id", pid is not None, pid)
r = mcp(AT, "tools/call", {"name": "set_product_published", "arguments": {"id": pid, "published": False}}, 7)
txt = json.dumps(body(r), ensure_ascii=False)
apr = re.search(r"APR-[A-Z0-9]{8}", txt)
check("sensitive tool not executed; approval APR-XXXXXXXX created", bool(apr), txt[:160])
if apr:
    lst = admin.get(BASE + "/admin/ai/approvals").text
    aid = re.search(re.escape(BASE) + r"/admin/ai/approvals/(\d+)\"", lst)
    aid = aid.group(1) if aid else None
    sh = admin.get(f"{BASE}/admin/ai/approvals/{aid}")
    check("approval visible in admin panel", sh.status_code == 200 and apr.group(0) in sh.text, aid)
    r = admin.post(f"{BASE}/admin/ai/approvals/{aid}/approve", data={"_token": csrf(sh.text)}, allow_redirects=False)
    after = admin.get(f"{BASE}/admin/ai/approvals/{aid}").text
    check("approve without confirm checkbox does NOT execute", r.status_code in (302, 422) and apr.group(0) in after and "pending" in after.lower() or "در انتظار" in after, r.status_code)
    r = admin.post(f"{BASE}/admin/ai/approvals/{aid}/approve", data={"_token": csrf(sh.text), "confirm": "1", "note": "xampp e2e"}, allow_redirects=False)
    check("approve with confirm → 302", r.status_code == 302, r.status_code)
    r = mcp(AT, "tools/call", {"name": "get_product", "arguments": {"id": pid}}, 8)
    pd = next((d for d in find_dicts(tool_data(r)) if d.get("id") == pid and ("published" in d or "is_published" in d)), {})
    check("product actually unpublished after approval", pd.get("published", pd.get("is_published")) is False, pd)
    # بازگردانی وضعیت (یک تأیید دیگر)
    r = mcp(AT, "tools/call", {"name": "set_product_published", "arguments": {"id": pid, "published": True}}, 9)
    apr2 = re.search(r"APR-[A-Z0-9]{8}", json.dumps(body(r), ensure_ascii=False))
    lst = admin.get(BASE + "/admin/ai/approvals").text
    aid2 = re.search(re.escape(BASE) + r"/admin/ai/approvals/(\d+)\"", lst).group(1)
    sh = admin.get(f"{BASE}/admin/ai/approvals/{aid2}")
    admin.post(f"{BASE}/admin/ai/approvals/{aid2}/approve", data={"_token": csrf(sh.text), "confirm": "1"}, allow_redirects=False)
    pd = next((d for d in find_dicts(tool_data(mcp(AT, "tools/call", {"name": "get_product", "arguments": {"id": pid}}, 10))) if d.get("id") == pid and ("published" in d or "is_published" in d)), {})
    check("restore: product re-published via second approval", bool(apr2) and pd.get("published", pd.get("is_published")) is True, pd.get("published"))

# ───────────────────────── ۷) Refresh rotation / reuse ─────────────────────────
print("\n[7] Refresh token rotation + reuse detection")
r = requests.post(BASE + "/oauth/token", data={"grant_type": "refresh_token", "client_id": client_id, "refresh_token": RT, "resource": MCP})
t2 = r.json() if r.ok else {}
check("refresh → 200 new pair", r.status_code == 200 and t2.get("refresh_token") not in (None, RT), r.status_code)
check("new access token works", mcp(t2.get("access_token"), "tools/list").status_code == 200)
r = requests.post(BASE + "/oauth/token", data={"grant_type": "refresh_token", "client_id": client_id, "refresh_token": RT, "resource": MCP})
check("old refresh token reuse → 400 invalid_grant", r.status_code == 400 and r.json().get("error") == "invalid_grant", r.text[:80])
check("reuse revokes whole family: new access token now 401", mcp(t2.get("access_token"), "tools/list").status_code == 401)
r = requests.post(BASE + "/oauth/token", data={"grant_type": "refresh_token", "client_id": client_id, "refresh_token": t2.get("refresh_token"), "resource": MCP})
check("…and the rotated refresh token is dead too", r.status_code == 400, r.status_code)

# ───────────────────────── ۸) Revoke ─────────────────────────
print("\n[8] Revocation")
v, c = pkce(); auth_params.update(code_challenge=c, state="s2")
consent = admin.get(BASE + "/oauth/authorize", params=auth_params)
r = admin.post(BASE + "/oauth/authorize", data=dict(auth_params, decision="approve", _token=csrf(consent.text)), allow_redirects=False)
code = dict(up.parse_qsl(up.urlparse(r.headers["Location"]).query))["code"]
t3 = requests.post(BASE + "/oauth/token", data=dict(tok_req, code=code, code_verifier=v)).json()
check("fresh token works", mcp(t3["access_token"], "tools/list").status_code == 200)
r = requests.post(BASE + "/oauth/revoke", data={"token": t3["access_token"], "client_id": client_id})
check("revoke → 200", r.status_code == 200, r.status_code)
check("revoked access token → 401", mcp(t3["access_token"], "tools/list").status_code == 401)
r = requests.post(BASE + "/oauth/revoke", data={"token": "garbage", "client_id": client_id})
check("revoke unknown token → 200 (RFC 7009, no oracle)", r.status_code == 200, r.status_code)

# ───────────────────────── ۹) disable connection kills tokens ─────────────────────────
print("\n[9] Disabling the connection")
t4 = requests.post(BASE + "/oauth/token", data={"grant_type": "refresh_token", "client_id": client_id, "refresh_token": t3["refresh_token"], "resource": MCP}).json()
ok_before = mcp(t4.get("access_token"), "tools/list").status_code
show = admin.get(f"{BASE}/admin/ai/connections/{conn_id}")
admin.post(f"{BASE}/admin/ai/connections/{conn_id}/status", data={"_token": csrf(show.text), "status": "disabled"}, allow_redirects=False)
check("disable connection → its tokens 401", ok_before == 200 and mcp(t4.get("access_token"), "tools/list").status_code == 401, ok_before)

print(f"\n[i] rate-limit (429) hits on OAuth endpoints during run: {len(RL_HITS)}  content-type: {set(h[2] for h in RL_HITS)}")
passed = sum(1 for r in results if r[0]); failed = [r for r in results if not r[0]]
print(f"\n=== {passed}/{len(results)} checks passed ===")
for f in failed:
    print("  FAILED:", f[1], f[2])
sys.exit(1 if failed else 0)
