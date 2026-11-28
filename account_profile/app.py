
from flask import Flask, request, redirect, url_for, session, render_template_string, flash
from werkzeug.security import generate_password_hash, check_password_hash
import sqlite3
import os
from functools import wraps

app = Flask(__name__)
app.secret_key = "health_fitness_project_secret_2026"

DATABASE = os.path.join(os.path.dirname(__file__), "account_profile.db")

def get_db():
    db = sqlite3.connect(DATABASE)
    db.row_factory = sqlite3.Row
    return db

def setup_database():
    db = get_db()
    db.execute("""
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            age INTEGER DEFAULT 0,
            gender TEXT DEFAULT '',
            height REAL DEFAULT 0,
            weight REAL DEFAULT 0,
            role TEXT DEFAULT 'user',
            status TEXT DEFAULT 'Active'
        )
    """)
    admin = db.execute(
        "SELECT id FROM users WHERE email = ?",
        ("admin@healthfit.local",)
    ).fetchone()

        if not admin:
        admin_password = os.environ.get("ADMIN_PASSWORD")

        if admin_password:
            db.execute("""
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, ?)
            """, (
                "Administrator",
                "admin@healthfit.local",
                generate_password_hash(admin_password),
                "admin"
            ))
    db.commit()
    db.close()

setup_database()

BASE = """
<!DOCTYPE html>
<html>
<head>
<title>{{ title }}</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #eef4f0;
    margin: 0;
    color: #26352d;
}
header {
    background: #205c46;
    color: white;
    padding: 20px;
    text-align: center;
}
nav {
    background: #174533;
    padding: 14px;
    text-align: center;
}
nav a {
    color: white;
    margin: 12px;
    text-decoration: none;
}
.card {
    background: white;
    max-width: 550px;
    margin: 35px auto;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #0001;
}
input, select {
    width: 100%;
    padding: 11px;
    margin: 8px 0 16px;
    box-sizing: border-box;
}
button {
    background: #205c46;
    color: white;
    border: none;
    padding: 12px 20px;
    cursor: pointer;
    border-radius: 5px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
td, th {
    padding: 10px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
.message { color: #205c46; }
</style>
</head>
<body>
<header>
<h1>Health and Fitness System</h1>
<p>Account Profile Module</p>
</header>
<nav>
<a href="/">Home</a>
<a href="/register">Register</a>
<a href="/login">Login</a>
<a href="/profile">My Profile</a>
<a href="/admin">Admin</a>
<a href="/logout">Logout</a>
</nav>
{% with messages = get_flashed_messages() %}
{% for message in messages %}
<p class="message" style="text-align:center">{{ message }}</p>
{% endfor %}
{% endwith %}
{{ content|safe }}
</body>
</html>
"""

def page(title, content, **data):
    return render_template_string(
        BASE, title=title, content=content, **data
    )

def login_required(function):
    @wraps(function)
    def wrapper(*args, **kwargs):
        if "user_id" not in session:
            flash("Please log in first.")
            return redirect(url_for("login"))
        return function(*args, **kwargs)
    return wrapper

def admin_required(function):
    @wraps(function)
    def wrapper(*args, **kwargs):
        if session.get("role") != "admin":
            flash("Administrator access required.")
            return redirect(url_for("login"))
        return function(*args, **kwargs)
    return wrapper

@app.route("/")
def home():
    content = """
    <div class="card">
    <h2>Welcome to Health and Fitness!</h2>
    <p>Manage your personal account and health profile.</p>
    <p>Create an account or log in to get started.</p>
    <a href="/register"><button>Create Account</button></a>
    <a href="/login"><button>Login</button></a>
    </div>
    """
    return page("Home", content)

@app.route("/register", methods=["GET", "POST"])
def register():
    if request.method == "POST":
        name = request.form["name"].strip()
        email = request.form["email"].strip().lower()
        password = request.form["password"]

        if not name or not email or len(password) < 6:
            flash("Enter your name and email. Password must be at least 6 characters.")
            return redirect(url_for("register"))

        db = get_db()
        try:
            db.execute("""
                INSERT INTO users (name, email, password)
                VALUES (?, ?, ?)
            """, (name, email, generate_password_hash(password)))
            db.commit()
            flash("Account created successfully. Please log in.")
            return redirect(url_for("login"))
        except sqlite3.IntegrityError:
            flash("That email address is already registered.")
        finally:
            db.close()

    content = """
    <div class="card">
    <h2>Create Your Account</h2>
    <form method="POST">
    Full Name
    <input name="name" required>
    Email Address
    <input type="email" name="email" required>
    Password
    <input type="password" name="password" minlength="6" required>
    <button type="submit">Register</button>
    </form>
    <p>Already registered? <a href="/login">Login here</a></p>
    </div>
    """
    return page("Register", content)

@app.route("/login", methods=["GET", "POST"])
def login():
    if request.method == "POST":
        email = request.form["email"].strip().lower()
        password = request.form["password"]

        db = get_db()
        user = db.execute(
            "SELECT * FROM users WHERE email = ?", (email,)
        ).fetchone()
        db.close()

        if user and check_password_hash(user["password"], password):
            if user["status"] != "Active":
                flash("Your account has been deactivated.")
                return redirect(url_for("login"))

            session["user_id"] = user["id"]
            session["name"] = user["name"]
            session["role"] = user["role"]

            if user["role"] == "admin":
                return redirect(url_for("admin"))

            return redirect(url_for("profile"))

        flash("Incorrect email or password.")

    content = """
    <div class="card">
    <h2>Login</h2>
    <form method="POST">
    Email Address
    <input type="email" name="email" required>
    Password
    <input type="password" name="password" required>
    <button type="submit">Login</button>
    </form>
    </div>
    """
    return page("Login", content)

@app.route("/profile", methods=["GET", "POST"])
@login_required
def profile():
    db = get_db()

    if request.method == "POST":
        db.execute("""
            UPDATE users
            SET name=?, age=?, gender=?, height=?, weight=?
            WHERE id=?
        """, (
            request.form["name"],
            int(request.form["age"] or 0),
            request.form["gender"],
            float(request.form["height"] or 0),
            float(request.form["weight"] or 0),
            session["user_id"]
        ))
        db.commit()
        session["name"] = request.form["name"]
        flash("Your profile has been updated!")

    user = db.execute(
        "SELECT * FROM users WHERE id=?",
        (session["user_id"],)
    ).fetchone()
    db.close()

    content = """
    <div class="card">
    <h2>My Account Profile</h2>
    <form method="POST">
    Full Name
    <input name="name" value="{{ user['name'] }}" required>
    Email Address
    <input value="{{ user['email'] }}" disabled>
    Age
    <input type="number" name="age" min="0" value="{{ user['age'] }}">
    Gender
    <select name="gender">
      <option value="">Select gender</option>
      <option value="Female" {% if user['gender']=='Female' %}selected{% endif %}>Female</option>
      <option value="Male" {% if user['gender']=='Male' %}selected{% endif %}>Male</option>
      <option value="Other" {% if user['gender']=='Other' %}selected{% endif %}>Other</option>
      <option value="Prefer not to say" {% if user['gender']=='Prefer not to say' %}selected{% endif %}>Prefer not to say</option>
    </select>
    Height (cm)
    <input type="number" step="0.1" name="height" min="0" value="{{ user['height'] }}">
    Weight (kg)
    <input type="number" step="0.1" name="weight" min="0" value="{{ user['weight'] }}">
    <button type="submit">Save Profile</button>
    </form>
    </div>
    """
    return render_template_string(
        BASE, title="My Profile",
        content=render_template_string(content, user=user)
    )

@app.route("/admin")
@login_required
@admin_required
def admin():
    db = get_db()
    users = db.execute(
        "SELECT id, name, email, role, status FROM users ORDER BY id"
    ).fetchall()
    db.close()

    content = """
    <div class="card" style="max-width:950px">
    <h2>Administrator Dashboard</h2>
    <p>Manage registered accounts below.</p>
    <table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
    {% for user in users %}
    <tr>
    <td>{{ user['id'] }}</td>
    <td>{{ user['name'] }}</td>
    <td>{{ user['email'] }}</td>
    <td>{{ user['role'] }}</td>
    <td>{{ user['status'] }}</td>
    <td>
    {% if user['role'] != 'admin' %}
    <form method="POST" action="/admin/toggle/{{ user['id'] }}">
    <button type="submit">
    {% if user['status']=='Active' %}Deactivate{% else %}Activate{% endif %}
    </button>
    </form>
    {% else %}Administrator{% endif %}
    </td>
    </tr>
    {% endfor %}
    </table>
    </div>
    """
    return render_template_string(
        BASE, title="Admin Dashboard",
        content=render_template_string(content, users=users)
    )

@app.route("/admin/toggle/<int:user_id>", methods=["POST"])
@login_required
@admin_required
def toggle_user(user_id):
    db = get_db()
    user = db.execute(
        "SELECT * FROM users WHERE id=? AND role='user'",
        (user_id,)
    ).fetchone()

    if user:
        new_status = "Inactive" if user["status"] == "Active" else "Active"
        db.execute(
            "UPDATE users SET status=? WHERE id=?",
            (new_status, user_id)
        )
        db.commit()
        flash("Account status updated.")

    db.close()
    return redirect(url_for("admin"))

@app.route("/logout")
def logout():
    session.clear()
    flash("You have been logged out.")
    return redirect(url_for("home"))

if __name__ == "__main__":
    app.run(debug=True)
