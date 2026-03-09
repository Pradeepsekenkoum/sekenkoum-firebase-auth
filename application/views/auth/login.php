<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>

    <!-- Sekenkoum brand font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a1628 0%, #1a3a5c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 48px 40px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 24px 64px rgba(0,0,0,0.3);
        }

        .logo {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo img {
            height: 48px;
        }

        .logo-text {
            font-size: 22px;
            font-weight: 700;
            color: #1a3a5c;
            letter-spacing: -0.5px;
        }

        .logo-sub {
            font-size: 13px;
            color: #888;
            margin-top: 4px;
        }

        h1 {
            font-size: 24px;
            font-weight: 600;
            color: #1a3a5c;
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-bottom: 32px;
        }

        .btn {
            width: 100%;
            padding: 14px 20px;
            border-radius: 10px;
            border: none;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.2s;
            margin-bottom: 12px;
        }

        .btn-google {
            background: #ffffff;
            color: #333;
            border: 1.5px solid #e0e0e0;
        }

        .btn-google:hover { background: #f8f8f8; border-color: #bbb; }

        .btn-email {
            background: #1a3a5c;
            color: #ffffff;
        }

        .btn-email:hover { background: #142d47; }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
            color: #bbb;
            font-size: 13px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eee;
        }

        .email-form { display: none; }
        .email-form.active { display: block; }

        .form-group { margin-bottom: 16px; }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #444;
            margin-bottom: 6px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus { border-color: #1a3a5c; }

        .error-msg {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            color: #c53030;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            display: none;
        }

        .loading {
            text-align: center;
            color: #666;
            font-size: 14px;
            display: none;
            padding: 16px;
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #ddd;
            border-top-color: #1a3a5c;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .privacy-note {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-top: 24px;
            line-height: 1.6;
        }
    </style>
</head>
<body>

<div class="login-card">

    <div class="logo">
        <div class="logo-text">SEKENKOUM</div>
        <div class="logo-sub">Dubai Real Estate Investment</div>
    </div>

    <h1>Welcome Back</h1>
    <p class="subtitle">Sign in to access your property dashboard</p>

    <div id="errorMsg" class="error-msg"></div>
    <div id="loading" class="loading"><span class="spinner"></span> Signing you in...</div>

    <!-- Google Sign In -->
    <button class="btn btn-google" onclick="signInWithGoogle()">
        <svg width="18" height="18" viewBox="0 0 18 18">
            <path fill="#4285F4" d="M16.51 8H8.98v3h4.3c-.18 1-.74 1.48-1.6 2.04v2.01h2.6a7.8 7.8 0 002.38-5.88c0-.57-.05-.66-.15-1.18z"/>
            <path fill="#34A853" d="M8.98 17c2.16 0 3.97-.72 5.3-1.94l-2.6-2a4.8 4.8 0 01-7.18-2.54H1.83v2.07A8 8 0 008.98 17z"/>
            <path fill="#FBBC05" d="M4.5 10.52a4.8 4.8 0 010-3.04V5.41H1.83a8 8 0 000 7.18l2.67-2.07z"/>
            <path fill="#EA4335" d="M8.98 4.18c1.17 0 2.23.4 3.06 1.2l2.3-2.3A8 8 0 001.83 5.4L4.5 7.49a4.77 4.77 0 014.48-3.3z"/>
        </svg>
        Continue with Google
    </button>

    <div class="divider">or</div>

    <!-- Email Sign In Toggle -->
    <button class="btn btn-email" onclick="toggleEmailForm()">
        ✉️ Continue with Email
    </button>

    <!-- Email/Password Form (shown when user clicks email button) -->
    <div class="email-form" id="emailForm">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" id="emailInput" placeholder="ahmed@example.com">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" id="passwordInput" placeholder="Your password">
        </div>
        <button class="btn btn-email" onclick="signInWithEmail()">
            Sign In
        </button>
    </div>

    <p class="privacy-note">
        By signing in, you agree to our Terms of Service.<br>
        Your data is protected by Firebase Authentication.
    </p>

</div>

<!-- ══════════════════════════════════════════════════════════════════════ -->
<!-- FIREBASE SDK                                                           -->
<!-- ══════════════════════════════════════════════════════════════════════ -->

<!-- Firebase App (the core Firebase SDK) -->
<script type="module">

    // ── 1. Import Firebase SDK ─────────────────────────────────────────
    import { initializeApp }                      from 'https://www.gstatic.com/firebasejs/10.7.0/firebase-app.js';
    import { getAuth, signInWithPopup, GoogleAuthProvider, signInWithEmailAndPassword }
                                                  from 'https://www.gstatic.com/firebasejs/10.7.0/firebase-auth.js';

    // ── 2. Your Firebase Config ────────────────────────────────────────
    // These values come from application/config/firebase.php via PHP
    const firebaseConfig = {
        apiKey:            "<?= $firebase_config['api_key'] ?>",
        authDomain:        "<?= $firebase_config['auth_domain'] ?>",
        projectId:         "<?= $firebase_config['project_id'] ?>",
        storageBucket:     "<?= $firebase_config['storage_bucket'] ?>",
        messagingSenderId: "<?= $firebase_config['messaging_sender_id'] ?>",
        appId:             "<?= $firebase_config['app_id'] ?>"
    };

    // ── 3. Initialise Firebase ─────────────────────────────────────────
    const app  = initializeApp(firebaseConfig);
    const auth = getAuth(app);

    // ── 4. Helper: Send token to your CI3 PHP server ───────────────────
    async function sendTokenToServer(idToken) {
        showLoading(true);

        try {
            const response = await fetch('<?= base_url('auth/verify') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ idToken })
            });

            const data = await response.json();

            if (data.success) {
                // PHP stored user in session → redirect to dashboard
                window.location.href = data.redirect;
            } else {
                showError(data.message || 'Authentication failed. Please try again.');
                showLoading(false);
            }

        } catch (err) {
            showError('Network error. Please check your connection.');
            showLoading(false);
        }
    }

    // ── 5. Google Sign-In ──────────────────────────────────────────────
    window.signInWithGoogle = async function() {
        try {
            const provider = new GoogleAuthProvider();
            const result   = await signInWithPopup(auth, provider);
            const idToken  = await result.user.getIdToken();
            await sendTokenToServer(idToken);
        } catch (err) {
            if (err.code !== 'auth/popup-closed-by-user') {
                showError('Google sign-in failed: ' + err.message);
            }
        }
    };

    // ── 6. Email/Password Sign-In ──────────────────────────────────────
    window.signInWithEmail = async function() {
        const email    = document.getElementById('emailInput').value.trim();
        const password = document.getElementById('passwordInput').value;

        if (!email || !password) {
            showError('Please enter your email and password.');
            return;
        }

        try {
            const result  = await signInWithEmailAndPassword(auth, email, password);
            const idToken = await result.user.getIdToken();
            await sendTokenToServer(idToken);
        } catch (err) {
            const messages = {
                'auth/user-not-found':  'No account found with this email.',
                'auth/wrong-password':  'Incorrect password. Please try again.',
                'auth/invalid-email':   'Please enter a valid email address.',
                'auth/too-many-requests': 'Too many attempts. Please try again later.',
            };
            showError(messages[err.code] || 'Sign-in failed: ' + err.message);
        }
    };

    // ── 7. UI Helpers ──────────────────────────────────────────────────
    window.toggleEmailForm = function() {
        const form = document.getElementById('emailForm');
        form.classList.toggle('active');
    };

    function showError(message) {
        const el = document.getElementById('errorMsg');
        el.textContent = message;
        el.style.display = 'block';
    }

    function showLoading(show) {
        document.getElementById('loading').style.display = show ? 'block' : 'none';
    }

</script>

</body>
</html>
