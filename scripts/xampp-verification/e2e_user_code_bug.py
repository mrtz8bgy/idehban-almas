#!/usr/bin/env python3
"""
اثبات/رد باگ «Unknown column 'code'» (ستون users.code وجود ندارد) روی MySQL/MariaDB با رفتار واقعی HTTP.
مراحل: مدیر پرونده مشتری می‌سازد (UI) → مشتری ثبت‌نام می‌کند (UI) → [fixture: اتصال کاربر↔مشتری با SQL؛ پنل UI ندارد]
       → مشتری تیکت می‌سازد (UI) → صفحه تیکت مشتری و مدیر.
"""
import os, re, sys, random, subprocess, requests
BASE = os.environ.get("BASE", "http://localhost:8080/idehban-almas/public").rstrip("/")
PHP = os.environ.get("PHP", "/var/tmp/xampp/php82/php")
DBN = os.environ.get("DBN", "idehban_almas")

def csrf(h):
    m = re.search(r'name="_token" value="([^"]+)"', h); return m and m.group(1)

def login(u, p):
    s = requests.Session(); t = csrf(s.get(BASE + "/login").text)
    s.post(BASE + "/login", data={"_token": t, "login": u, "password": p}, allow_redirects=False); return s

mobile = "0935%07d" % random.randint(0, 9999999)
admin = login("09120000000", "Admin@1405")
f = admin.get(BASE + "/admin/customers/create")
r = admin.post(BASE + "/admin/customers", data={"_token": csrf(f.text), "type": "individual", "display_name": "مشتری آزمون XAMPP",
               "mobile": mobile, "status": "active"}, allow_redirects=False)
print("admin creates customer :", r.status_code, r.headers.get("Location", "").replace(BASE, ""))

cust = requests.Session(); reg = cust.get(BASE + "/register")
r = cust.post(BASE + "/register", data={"_token": csrf(reg.text), "fullname": "مشتری آزمون XAMPP", "mobile": mobile,
              "password": "Xampp@14051", "password_confirmation": "Xampp@14051"}, allow_redirects=False)
print("customer registers     :", r.status_code, r.headers.get("Location", "").replace(BASE, ""))

fx = subprocess.run([PHP, os.path.join(os.path.dirname(os.path.abspath(__file__)), "fixture_link_customer.php"), DBN, mobile],
                    capture_output=True, text=True)
print("fixture                :", (fx.stdout or fx.stderr).strip())

form = cust.get(BASE + "/portal/tickets/new")
cat = re.search(r'name="category_id"[\s\S]*?<option value="(\d+)"', form.text)
r = cust.post(BASE + "/portal/tickets", data={"_token": csrf(form.text), "subject": "آزمون سازگاری XAMPP",
              "body": "این تیکت برای آزمون سازگاری MySQL ساخته شد.", **({"category_id": cat.group(1)} if cat else {})}, allow_redirects=False)
loc = r.headers.get("Location", "")
tid = re.search(r"/portal/tickets/(\d+)", loc)
print("customer creates ticket:", r.status_code, loc.replace(BASE, ""))
if not tid:
    sys.exit("could not create ticket (form status %s)" % form.status_code)
tid = tid.group(1)
r1 = cust.get(f"{BASE}/portal/tickets/{tid}")
r2 = admin.get(f"{BASE}/admin/tickets/{tid}")
print("GET /portal/tickets/%s  → %s" % (tid, r1.status_code))
print("GET /admin/tickets/%s   → %s" % (tid, r2.status_code))
ok = r1.status_code == 200 and r2.status_code == 200
print("RESULT:", "OK (200)" if ok else "BROKEN (500)")
sys.exit(0 if ok else 1)
