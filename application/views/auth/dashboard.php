<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f4f7fb; min-height: 100vh; }

        .topbar {
            background: #1a3a5c;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .topbar-brand { color: white; font-weight: 700; font-size: 18px; }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-size: 14px;
        }

        .topbar-user img {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.3);
        }

        .logout-btn {
            background: rgba(255,255,255,0.15);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
        }

        .logout-btn:hover { background: rgba(255,255,255,0.25); }

        .container { max-width: 1000px; margin: 40px auto; padding: 0 24px; }

        .welcome-card {
            background: white;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }

        .welcome-card h1 { color: #1a3a5c; font-size: 24px; margin-bottom: 8px; }
        .welcome-card p  { color: #666; font-size: 15px; }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        .info-item {
            background: #f8fafc;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid #e8edf3;
        }

        .info-item label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .info-item span { font-size: 14px; color: #333; }

        .verified-badge {
            display: inline-block;
            background: #dcfce7;
            color: #16a34a;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 20px;
        }

        .provider-badge {
            display: inline-block;
            background: #e0e7ff;
            color: #3730a3;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 20px;
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-brand">SEKENKOUM — Dashboard</div>
    <div class="topbar-user">
        <?php if (!empty($user['picture'])): ?>
            <img src="<?= htmlspecialchars($user['picture']) ?>" alt="Profile">
        <?php endif; ?>
        <span><?= htmlspecialchars($user['name'] ?? $user['email'] ?? 'User') ?></span>
        <a href="<?= base_url('auth/logout') ?>" class="logout-btn">Sign Out</a>
    </div>
</div>

<div class="container">
    <div class="welcome-card">
        <h1>Welcome, <?= htmlspecialchars($user['name'] ?? 'Investor') ?>! 👋</h1>
        <p>You are securely authenticated via Firebase. Here is your session information:</p>

        <div class="info-grid">
            <div class="info-item">
                <label>Firebase UID</label>
                <span><?= htmlspecialchars($user['uid']) ?></span>
            </div>
            <div class="info-item">
                <label>Email</label>
                <span><?= htmlspecialchars($user['email'] ?? '—') ?></span>
            </div>
            <div class="info-item">
                <label>Email Verified</label>
                <span>
                    <?php if ($user['email_verified']): ?>
                        <span class="verified-badge">✓ Verified</span>
                    <?php else: ?>
                        Not verified
                    <?php endif; ?>
                </span>
            </div>
            <div class="info-item">
                <label>Sign-In Provider</label>
                <span class="provider-badge"><?= htmlspecialchars($user['auth_provider']) ?></span>
            </div>
            <div class="info-item">
                <label>Session Started</label>
                <span><?= date('d M Y, H:i', $user['logged_in_at']) ?></span>
            </div>
            <div class="info-item">
                <label>Token Expires</label>
                <span><?= date('d M Y, H:i', $user['token_exp']) ?></span>
            </div>
        </div>
    </div>
</div>

</body>
</html>
