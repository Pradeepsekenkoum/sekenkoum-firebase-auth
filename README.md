# 🔐 Sekenkoum Firebase Auth — CodeIgniter 3

> Firebase Authentication integration for [sekenkoum.com](https://sekenkoum.com) — a Dubai real estate platform built on **CodeIgniter 3 (PHP)**.
> Supports Google OAuth, Email/Password sign-in, server-side JWT verification, and CI3 session management.

---

## 🏗️ How It Works

```
BROWSER (sekenkoum.com)              PHP SERVER (CI3)
────────────────────────             ─────────────────────────────
1. User clicks "Sign in with Google"
2. Firebase JS SDK → Google popup
3. User approves
4. Firebase returns ID Token (JWT)
5. JS sends token →              POST /auth/verify
                                 6. Firebase_auth->verifyToken()
                                 7. Fetch Google public JWKS keys
                                 8. Verify RS256 signature
                                 9. Validate: exp · aud · iss · sub
                                 10. Store user in CI3 session
                                 ← Return { success: true }
11. Redirect to /dashboard
```

---

## 📂 Project Structure

```
sekenkoum-firebase-auth/
├── application/
│   ├── config/
│   │   └── firebase.php              ← Firebase config (put your project ID here)
│   ├── controllers/
│   │   └── Auth.php                  ← login / verify / logout / dashboard routes
│   ├── libraries/
│   │   └── Firebase_auth.php         ← Core: JWT verification + session management
│   └── views/auth/
│       ├── login.php                 ← Login page with Google + Email sign-in buttons
│       └── dashboard.php            ← Protected page shown after login
├── tests/Unit/
│   └── Firebase_authTest.php        ← 11 PHPUnit tests (no real Firebase needed)
├── composer.json
├── phpunit.xml
├── GIT_SETUP_GUIDE.md               ← Complete Git + GitHub setup for beginners
└── README.md
```

---

## ⚙️ Installation (5 Steps)

### Step 1: Copy files into your CI3 app
```bash
cp application/config/firebase.php       YOUR_CI3/application/config/
cp application/libraries/Firebase_auth.php  YOUR_CI3/application/libraries/
cp application/controllers/Auth.php      YOUR_CI3/application/controllers/
cp application/views/auth/login.php      YOUR_CI3/application/views/auth/
cp application/views/auth/dashboard.php  YOUR_CI3/application/views/auth/
```

### Step 2: Add routes to `application/config/routes.php`
```php
$route['auth/login']   = 'auth/login';
$route['auth/verify']  = 'auth/verify';
$route['auth/logout']  = 'auth/logout';
$route['dashboard']    = 'auth/dashboard';
```

### Step 3: Configure Firebase
Edit `application/config/firebase.php` and fill in your Firebase project values.
Get them from: https://console.firebase.google.com/ → Project Settings → Your Apps

### Step 4: Enable Firebase Auth providers
In Firebase Console → Authentication → Sign-in method:
- ✅ Enable **Google**
- ✅ Enable **Email/Password**

### Step 5: Load the library in protected controllers
```php
$this->load->library('firebase_auth');
$this->firebase_auth->requireAuth(); // Redirects to login if not authenticated
$user = $this->firebase_auth->getUser(); // Get current user
```

---

## 🔒 Protecting Any CI3 Controller

```php
class Property extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->library('firebase_auth');
    }

    public function saved() {
        // One line protects the whole method
        $this->firebase_auth->requireAuth();

        $user = $this->firebase_auth->getUser();
        // $user['uid'], $user['email'], $user['name'] available here
    }
}
```

---

## 🧪 Run Tests

```bash
composer install
composer test
```

Expected:
```
Firebase_authTest
 ✔ It decodes base64url string correctly
 ✔ It validates correct claims without throwing
 ✔ It throws when token is expired
 ✔ It throws when audience does not match project id
 ✔ It throws when issuer is invalid
 ✔ It throws when subject uid is missing
 ✔ It builds user array from google payload
 ...

OK (11 tests, 18 assertions)
```

---

## 👤 Author

**Pradeep Oorakkattil** — Full Stack PHP Developer (Technical Lead)
Sekenkoum Real Estate LLC, Dubai, UAE · [pradeepo.com](https://pradeepo.com)
