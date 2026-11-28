#!/usr/bin/env python3
"""Step 6 - automated test of the Goals API (normal use + bad input + security).
Usage:  python3 tests/run_tests.py [base_url]     (default http://127.0.0.1:8080)
Reload the database first (01_schema.sql, 02_seed.sql) so the results match.
"""
import json, re, sys, urllib.request, urllib.error, http.cookiejar, datetime

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8080").rstrip("/")
passed = failed = 0

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.csrf = ""
    def raw(self, method, path, body=None, headers=None, form=None):
        data = None; h = dict(headers or {})
        if form is not None:
            data = urllib.parse.urlencode(form).encode(); h["Content-Type"] = "application/x-www-form-urlencoded"
        elif body is not None:
            data = body if isinstance(body, bytes) else json.dumps(body).encode(); h["Content-Type"] = "application/json"
        req = urllib.request.Request(BASE + path, data=data, method=method, headers=h)
        try:
            r = self.op.open(req); return r.status, r.read().decode()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode()
    def login(self, email, pw):
        s, _ = self.raw("POST", "/public/login.php", form={"email": email, "password": pw})
        s, page = self.raw("GET", "/admin/goals.php" if "admin" in email else "/public/goals.php")
        m = re.search(r'name="csrf-token" content="([0-9a-f]+)"', page)
        self.csrf = m.group(1) if m else ""
        return s
    def api(self, path, body=None, csrf=True):
        h = {"X-CSRF-Token": self.csrf} if csrf else {}
        s, t = self.raw("POST" if body is not None else "GET", path, body, h)
        try: return s, json.loads(t)
        except Exception: return s, {"_raw": t[:200]}

import urllib.parse
def check(name, cond, extra=""):
    global passed, failed
    if cond: passed += 1; print(f"  PASS  {name}")
    else:    failed += 1; print(f"  FAIL  {name}  {extra}")

today = datetime.date.today()
future = (today + datetime.timedelta(days=60)).isoformat()
past = (today - datetime.timedelta(days=3)).isoformat()

print("\n[A] Login / access control")
anon = Client()
s, j = anon.api("/api/goals.php?action=list"); check("anonymous list -> 401", s == 401, s)
s, j = anon.api("/api/admin_goals.php?action=list"); check("anonymous admin list -> 401", s == 401, s)
g = Client(); s = g.login("grace@mail.com", "Test@1234")
s, j = g.api("/api/goals.php?action=list"); check("blocked user cannot log in / use API", s == 401, s)
bad = Client(); bad.login("amina@mail.com", "wrong")
s, j = bad.api("/api/goals.php?action=list"); check("wrong password -> no session", s == 401, s)
amina = Client(); amina.login("amina@mail.com", "Test@1234")
s, j = amina.api("/api/admin_goals.php?action=list"); check("normal user blocked from admin API -> 403", s == 403, s)
s, t = amina.raw("GET", "/admin/goals.php"); check("normal user blocked from admin page -> 403", s == 403, s)

print("\n[B] Normal use (Amina - matches the mock-up)")
s, j = amina.api("/api/goals.php?action=list")
goals = {x["goal_type"]: x for x in j.get("goals", [])}
check("list returns 2 goals", s == 200 and len(goals) == 2, j)
w = goals.get("weight", {}); r = goals.get("weekly_distance", {})
check("weight goal = 60% (75 -> 72, target 70)", w.get("percent") == 60, w.get("percent"))
check("weight detail says '3 kg lost'", w.get("detail") == "3 kg lost", w.get("detail"))
check("run goal = 85% (17 of 20 km)", r.get("percent") == 85 and r.get("current_value") == 17.0, r)
s, j = amina.api("/api/weight_history.php")
check("chart data: 5 readings + target 70", s == 200 and len(j["points"]) == 5 and j["target"] == 70.0, j)
s, t = amina.raw("GET", "/api/export.php")
check("export is CSV with header + 2 rows", s == 200 and t.lstrip("﻿").startswith("Goal,Type") and len(t.strip().splitlines()) == 3, t[:120])

print("\n[C] Bad input on create")
def create(c, **kw): return c.api("/api/goals.php?action=create", kw)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=""); check("empty target rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_active_minutes", target_value="abc"); check("text target rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=-5); check("negative target rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=0); check("zero target rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=99999); check("absurd target rejected", s == 400, j)
s, j = create(amina, goal_type="nonsense", target_value=10); check("unknown goal type rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=150, title="x" * 101); check("101-char title rejected", s == 400, j)
s, j = create(amina, goal_type="weekly_distance", target_value=30); check("duplicate active type -> 409", s == 409, (s, j))
s, j = create(amina, goal_type="weight", target_value=68, deadline=""); check("weight goal without deadline rejected", s == 400, j)
s, j = create(amina, goal_type="weight", target_value=68, deadline=past); check("past deadline rejected", s == 400, j)
s, j = create(amina, goal_type="weight", target_value=68, deadline="2026-02-30"); check("impossible date rejected", s == 400, j)
s, j = amina.api("/api/goals.php?action=delete", {"goal_id": 1}); check("(setup) weight goal removed", s == 200, j)
s, j = create(amina, goal_type="weight", target_value=72, deadline=future); check("target == current weight rejected", s == 400, j)
s, j = create(amina, goal_type="weight", target_value=1e999 if False else 10**400, deadline=future); check("huge number rejected", s == 400, j)
s, j = amina.api("/api/goals.php?action=create", None);
s, t = amina.raw("POST", "/api/goals.php?action=create", b"{not json", {"X-CSRF-Token": amina.csrf}); check("malformed JSON -> 400 (not a crash)", s == 400, t[:100])
s, j = create(amina, goal_type="weekly_active_minutes", target_value=150, title="=HYPERLINK(\"http://evil\")")
check("formula-looking title accepted as text", s == 201, j)
formula_id = j.get("goal", {}).get("goal_id")
s, t = amina.raw("GET", "/api/export.php"); check("export neutralises =formula title", "'=HYPERLINK" in t and ',=HYPERLINK' not in t, t)

print("\n[D] Good input")
s, j = create(amina, goal_type="weight", target_value=68.5, deadline=future)
check("weight goal created, auto title 'Lose 3.5 kg'", s == 201 and j["goal"]["title"] == "Lose 3.5 kg" and j["goal"]["start_value"] == 72.0, j)
gid = j.get("goal", {}).get("goal_id")
s, j = amina.api("/api/goals.php?action=update", {"goal_id": gid, "target_value": 70})
check("edit target to 70 -> 2 kg to go (0% so far)", s == 200 and j["goal"]["target_value"] == 70.0 and j["goal"]["percent"] == 0, j)
s, j = amina.api("/api/goals.php?action=update", {"goal_id": gid, "target_value": -1}); check("edit to negative rejected", s == 400, j)
s, j = amina.api("/api/goals.php?action=update", {"goal_id": 99999, "target_value": 70}); check("edit missing goal -> 404", s == 404, j)

print("\n[E] Security")
john = Client(); john.login("john@mail.com", "Test@1234")
s, j = john.api("/api/goals.php?action=update", {"goal_id": gid, "target_value": 71}); check("John cannot edit Amina's goal -> 404", s == 404, j)
s, j = john.api("/api/goals.php?action=delete", {"goal_id": gid}); check("John cannot delete Amina's goal -> 404", s == 404, j)
s, j = john.api("/api/goals.php?action=list"); check("John only sees his own goal", [x["user_id"] for x in j["goals"]] == [3], j)
s, j = amina.api("/api/goals.php?action=create", {"goal_type": "weekly_active_minutes", "target_value": 100}, csrf=False)
check("POST without CSRF token -> 403", s == 403, (s, j))
s, j = amina.api("/api/goals.php?action=list'%20OR%201=1--"); check("SQL-injection in action param is harmless", s == 400, (s, j))
amina.api("/api/goals.php?action=delete", {"goal_id": formula_id})   # free the slot (one active goal per type)
s, j = create(amina, goal_type="weekly_active_minutes", target_value=60, title="<script>alert(1)</script>")
check("<script> title stored as plain text (escaped on display)", s == 201 and j["goal"]["title"] == "<script>alert(1)</script>", j)

print("\n[F] Progress logic")
s, j = john.api("/api/goals.php?action=list"); jw = j["goals"][0]
check("weight GAIN goal: 60 -> 62, target 65 = 40%", jw["percent"] == 40 and jw["detail"] == "2 kg gained", jw)
import subprocess
def sql(q): subprocess.run(["mariadb", "-uroot", "healthfitness", "-e", q], check=True)
sql("INSERT INTO measurements (user_id,type_id,value,measured_at) VALUES (3,1,66.0,NOW())")
s, j = john.api("/api/goals.php?action=list"); jw = j["goals"][0] if j["goals"] else {}
check("passing the target caps at 100% and auto-marks achieved", jw.get("percent") == 100 and jw.get("status") == "achieved", jw)
sql("INSERT INTO measurements (user_id,type_id,value,measured_at) VALUES (2,1,74.0,NOW())")
s, j = amina.api("/api/goals.php?action=list"); wg = [x for x in j["goals"] if x["goal_type"] == "weight"][0]
check("weight moving the wrong way never goes negative", wg["percent"] == 0 and "off track" in wg["detail"], wg)
sql("DELETE FROM measurements WHERE user_id=2 AND value=74.0")

print("\n[G] Admin panel")
adm = Client(); adm.login("admin@healthfit.test", "Admin@123")
s, j = adm.api("/api/admin_goals.php?action=list"); check("admin sees every user's goals", s == 200 and len({x["user_id"] for x in j["goals"]}) >= 3, s)
s, j = adm.api("/api/admin_goals.php?action=stats"); check("admin stats work", s == 200 and j["stats"]["total"] >= 4, j)
s, j = adm.api("/api/admin_goals.php?action=list&status=achieved"); check("filter by status works", all(x["status"] == "achieved" for x in j["goals"]), j)
s, j = adm.api("/api/admin_goals.php?action=set_status", {"goal_id": 4, "status": "achieved"}); check("admin marks goal achieved", s == 200, j)
s, j = adm.api("/api/admin_goals.php?action=set_status", {"goal_id": 4, "status": "bogus"}); check("invalid status rejected", s == 400, j)
s, j = adm.api("/api/admin_goals.php?action=set_status", {"goal_id": 99999, "status": "active"}); check("set_status on missing goal -> 404", s == 404, j)
s, j = adm.api("/api/admin_goals.php?action=delete", {"goal_id": 4}); check("admin deletes a goal", s == 200, j)
s, j = adm.api("/api/admin_goals.php?action=delete", {"goal_id": 4}); check("deleting twice -> 404", s == 404, j)

print(f"\n{passed} passed, {failed} failed")
sys.exit(1 if failed else 0)
