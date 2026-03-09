<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|==========================================================================
| FIREBASE CONFIGURATION — Sekenkoum Real Estate
|==========================================================================
|
| HOW TO GET THESE VALUES:
|
| 1. Go to https://console.firebase.google.com/
| 2. Click your project (or create one: "sekenkoum-auth")
| 3. Click the gear icon ⚙️ → Project Settings
| 4. Scroll down to "Your apps" → click </> (Web app)
| 5. Register app name: "Sekenkoum Website"
| 6. Copy the firebaseConfig values below
|
| For SERVER-SIDE (PHP token verification):
| 1. Project Settings → Service Accounts
| 2. Click "Generate new private key"
| 3. Save the JSON file as: application/config/firebase-service-account.json
| 4. NEVER commit this file to Git (already in .gitignore below)
|
*/

$config['firebase'] = [

    // ── Client-Side Config (safe to expose in JS) ─────────────────────
    // Get from: Firebase Console → Project Settings → Your Apps → Web App
    'api_key'              => 'YOUR_API_KEY',
    'auth_domain'          => 'YOUR_PROJECT_ID.firebaseapp.com',
    'project_id'           => 'YOUR_PROJECT_ID',
    'storage_bucket'       => 'YOUR_PROJECT_ID.appspot.com',
    'messaging_sender_id'  => 'YOUR_SENDER_ID',
    'app_id'               => 'YOUR_APP_ID',

    // ── Server-Side Config (PHP token verification) ───────────────────
    // This is your Firebase project ID — used to validate JWT tokens
    'server_project_id'    => 'YOUR_PROJECT_ID',

    // Path to your service account JSON file (for Admin SDK operations)
    // NEVER put this file in a public folder
    'service_account_path' => APPPATH . 'config/firebase-service-account.json',

    // ── Auth Settings ─────────────────────────────────────────────────
    // Which sign-in methods are enabled in your Firebase Console?
    'enabled_providers' => ['google', 'email', 'phone'],

    // After successful login, where should the user go?
    'redirect_after_login'  => 'dashboard',
    'redirect_after_logout' => '/',

    // Session key used to store the authenticated user
    'session_key' => 'firebase_user',
];
