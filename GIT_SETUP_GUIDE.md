# 🚀 Complete Git + GitHub Setup Guide
## For Sekenkoum Firebase Auth Project
### Step-by-step for beginners — Windows, Mac, or Linux

---

## PART 1 — Install Git (Skip if already installed)

### Windows
1. Download from: https://git-scm.com/download/win
2. Install with all defaults
3. Open **Git Bash** (search in Start menu)

### Mac
```bash
# Open Terminal and run:
xcode-select --install
```

### Ubuntu / Linux
```bash
sudo apt update && sudo apt install git -y
```

---

## PART 2 — Configure Git (Do this once, ever)

Open Git Bash (Windows) or Terminal (Mac/Linux):

```bash
git config --global user.name "Pradeep Oorakkattil"
git config --global user.email "pradeepo654@gmail.com"
git config --global core.autocrlf input
```

Verify it worked:
```bash
git config --list
# Should show your name and email
```

---

## PART 3 — Create GitHub Account & Repository

### Step 1: Create account
Go to → https://github.com/join
Use email: pradeepo654@gmail.com

### Step 2: Create the repository
1. Go to → https://github.com/new
2. Fill in:
   - Repository name: `sekenkoum-firebase-auth`
   - Description: `Firebase Authentication for Sekenkoum Real Estate CI3`
   - Visibility: ✅ Public (so recruiters can see it)
   - ❌ Do NOT check "Add README" (we already have one)
3. Click **"Create repository"**
4. Copy the HTTPS URL shown: `https://github.com/YOUR_USERNAME/sekenkoum-firebase-auth.git`

---

## PART 4 — Get GitHub Personal Access Token (IMPORTANT)

GitHub no longer accepts passwords for Git push.
You need a Personal Access Token (PAT) instead.

1. Go to → https://github.com/settings/tokens
2. Click **"Generate new token (classic)"**
3. Note (name): `sekenkoum-push`
4. Expiration: 90 days
5. Scopes: ✅ check **repo** (that's all you need)
6. Click **"Generate token"**
7. **COPY THE TOKEN NOW** — it starts with `ghp_...`
   ⚠️ You CANNOT see it again after leaving the page!

Save it somewhere safe (Notepad, Notes app).

---

## PART 5 — Push Your Code to GitHub

Open Git Bash in the project folder:

```bash
# Step 1: Go into the project folder
cd sekenkoum-firebase-auth

# Step 2: Initialise Git
git init

# Step 3: Create .gitignore FIRST (protects secret files)
cat > .gitignore << 'EOF'
vendor/
.env
application/config/firebase-service-account.json
AppData/
*.log
.DS_Store
EOF

# Step 4: Stage all files
git add .

# Step 5: Check what will be committed
git status
# You should see green files — NO firebase-service-account.json

# Step 6: Create first commit
git commit -m "Initial commit: Firebase Auth integration for Sekenkoum CI3"

# Step 7: Set main branch name
git branch -M main

# Step 8: Connect to GitHub (replace YOUR_USERNAME)
git remote add origin https://github.com/YOUR_USERNAME/sekenkoum-firebase-auth.git

# Step 9: Push!
git push -u origin main
```

When asked for credentials:
- **Username:** your GitHub username (e.g. Pradeepsekenkoum)
- **Password:** paste your token (ghp_xxxxxxxxxxxx)

---

## PART 6 — Save Credentials (So You Don't Re-Enter Every Time)

```bash
git config --global credential.helper store
```

Then push once more and enter credentials — Git will remember them forever.

---

## PART 7 — Verify It Worked

Go to:
```
https://github.com/YOUR_USERNAME/sekenkoum-firebase-auth
```

You should see all your files there! ✅

---

## PART 8 — Day-to-Day Git Commands (Save This)

```bash
# Check what changed
git status

# Stage specific file
git add application/libraries/Firebase_auth.php

# Stage ALL changes
git add .

# Commit with message
git commit -m "Add Firebase Google sign-in support"

# Push to GitHub
git push

# Pull latest changes (if working on multiple computers)
git pull

# See commit history
git log --oneline
```

---

## PART 9 — Fix the AppData Warning (Windows Only)

If you see: `warning: could not open directory 'AppData/...'`

```bash
echo "AppData/" >> ~/.gitignore_global
git config --global core.excludesfile ~/.gitignore_global
```

This is harmless but the fix stops the warning permanently.

---

## PART 10 — Connect Firebase Console to Your Project

After pushing to GitHub, configure Firebase:

1. Go to → https://console.firebase.google.com/
2. Click **"Add project"** → name it `sekenkoum-auth`
3. Click **Authentication** in left menu
4. Click **"Get started"**
5. Enable: **Google** and **Email/Password**
6. Go to **Project Settings** → **Your apps** → **</>** Web
7. Register app: `sekenkoum-website`
8. Copy the config values
9. Paste them into: `application/config/firebase.php`

---

## Troubleshooting

| Error | Fix |
|---|---|
| `Permission denied (publickey)` | Use HTTPS URL not SSH. See Part 3. |
| `AppData permission warning` | See Part 9. Harmless, just cosmetic. |
| `fatal: not a git repository` | Run `git init` first |
| `rejected — fetch first` | Run `git pull origin main --allow-unrelated-histories` then push |
| `token: bad credentials` | Your PAT expired. Generate a new one at github.com/settings/tokens |

---

*Created for Pradeep Oorakkattil — Sekenkoum Real Estate LLC, Dubai*
