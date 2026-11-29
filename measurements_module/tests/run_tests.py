import json
import re
import urllib.error
import urllib.parse
import urllib.request
import http.cookiejar
import sys

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1/healthfitness_goals").rstrip("/")

class Client:
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.csrf = ""

    def request(self, method, path, body=None, headers=None):
        data = None
        request_headers = dict(headers or {})
        if body is not None:
            data = json.dumps(body).encode()
            request_headers["Content-Type"] = "application/json"
        request = urllib.request.Request(BASE + path, data=data, method=method, headers=request_headers)
        try:
            response = self.opener.open(request)
            return response.status, response.read().decode()
        except urllib.error.HTTPError as error:
            return error.code, error.read().decode()

    def login(self, email, password, page):
        data = urllib.parse.urlencode({"email": email, "password": password}).encode()
        request = urllib.request.Request(BASE + "/goals_module/public/login.php", data=data, method="POST", headers={
            "Content-Type": "application/x-www-form-urlencoded"
        })
        try:
            self.opener.open(request)
        except urllib.error.HTTPError as error:
            if error.code not in (302, 303):
                return
        status, html = self.request("GET", page)
        match = re.search(r'name="csrf-token" content="([0-9a-f]+)"', html)
        self.csrf = match.group(1) if match else ""

    def api(self, path, body=None, csrf=True):
        headers = {"X-CSRF-Token": self.csrf} if csrf else {}
        status, text = self.request("POST" if body is not None else "GET", path, body, headers)
        try:
            return status, json.loads(text)
        except json.JSONDecodeError:
            return status, {"_raw": text}

def check(name, condition, details=""):
    if condition:
        print("PASS", name)
        return True
    print("FAIL", name, details)
    return False

passed = []

anon = Client()
status, _ = anon.api("/measurements_module/api/history.php")
passed.append(check("anonymous history -> 401", status == 401))

user = Client()
user.login("amina@mail.com", "Test@1234", "/measurements_module/public/measurements.php")
status, data = user.api("/measurements_module/api/history.php")
passed.append(check("logged-in user sees history", status == 200))

status, data = user.api("/measurements_module/api/measurements.php", {"values": {"Weight": 72.5, "Height": 168}})
passed.append(check("valid measurements saved", status == 201))

status, data = user.api("/measurements_module/api/measurements.php", {"values": {"Weight": -1}})
passed.append(check("invalid weight rejected", status == 400))

status, data = user.api("/measurements_module/api/measurements.php", {"values": {"Heart rate": 500}})
passed.append(check("invalid heart rate rejected", status == 400))

status, data = user.api("/measurements_module/api/admin_measurements.php?action=list")
passed.append(check("normal user blocked from admin API", status == 403))

admin = Client()
admin.login("admin@healthfit.test", "Admin@123", "/measurements_module/admin/measurements.php")
status, data = admin.api("/measurements_module/api/admin_measurements.php?action=list")
passed.append(check("admin sees measurement types", status == 200))

status, data = admin.api("/measurements_module/api/admin_measurements.php?action=create", {"name": "Waist", "unit": "cm"})
passed.append(check("admin adds unused type", status == 201))

waist_id = data.get("type_id")
status, data = admin.api("/measurements_module/api/admin_measurements.php?action=list")
unused_id = next((row["type_id"] for row in data["types"] if row["name"] == "Waist"), None)
status, data = admin.api("/measurements_module/api/admin_measurements.php?action=delete", {"type_id": unused_id})
passed.append(check("admin removes unused type", status == 200))

status, data = admin.api("/measurements_module/api/admin_measurements.php?action=delete", {"type_id": 1})
passed.append(check("used type cannot be removed", status == 409))

print(f"{sum(passed)} passed")
sys.exit(0 if all(passed) else 1)
