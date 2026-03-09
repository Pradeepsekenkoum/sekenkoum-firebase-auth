<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth Controller — CodeIgniter 3
 * ══════════════════════════════════════════════════════════════════════════
 *
 * Handles all Firebase authentication routes for Sekenkoum.
 *
 * Routes:
 *   GET  /auth/login      → Show login page with Firebase UI
 *   POST /auth/verify     → Receive token from JS, verify server-side
 *   GET  /auth/logout     → Destroy session, redirect home
 *   GET  /auth/dashboard  → Protected page (example)
 *
 * Add to application/config/routes.php:
 *   $route['auth/login']   = 'auth/login';
 *   $route['auth/verify']  = 'auth/verify';
 *   $route['auth/logout']  = 'auth/logout';
 *   $route['dashboard']    = 'auth/dashboard';
 */
class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('firebase_auth');
        $this->load->library('session');
        $this->load->config('firebase');
    }

    // ── GET /auth/login ───────────────────────────────────────────────────

    /**
     * Show the login page.
     * If already logged in → redirect to dashboard.
     */
    public function login(): void
    {
        // Already logged in? Skip login page
        if ($this->firebase_auth->isLoggedIn()) {
            redirect('dashboard');
        }

        $firebaseConfig = $this->config->item('firebase');

        $data = [
            'title'          => 'Login — Sekenkoum Real Estate',
            'firebase_config' => $firebaseConfig,
        ];

        $this->load->view('auth/login', $data);
    }

    // ── POST /auth/verify ─────────────────────────────────────────────────

    /**
     * Receive Firebase ID Token from the browser JavaScript.
     * Verify it server-side and store user in session.
     *
     * Called automatically by the Firebase JS on the login page after
     * successful sign-in. Returns JSON.
     *
     * Expected POST body: { "idToken": "eyJhbGci..." }
     */
    public function verify(): void
    {
        // Only accept POST
        if ($this->input->method() !== 'post') {
            $this->outputJson(['success' => false, 'error' => 'Method not allowed'], 405);
            return;
        }

        // Get token from POST body (JSON)
        $rawBody = file_get_contents('php://input');
        $body    = json_decode($rawBody, true);
        $idToken = trim($body['idToken'] ?? $this->input->post('idToken') ?? '');

        if (empty($idToken)) {
            $this->outputJson(['success' => false, 'error' => 'No token provided'], 400);
            return;
        }

        try {
            $user = $this->firebase_auth->verifyToken($idToken);

            $this->outputJson([
                'success'  => true,
                'redirect' => base_url('dashboard'),
                'user'     => [
                    'name'    => $user['name'],
                    'email'   => $user['email'],
                    'picture' => $user['picture'],
                ],
            ]);

        } catch (RuntimeException $e) {
            log_message('error', 'Firebase token verification failed: ' . $e->getMessage());

            // Determine if it's an expiry issue
            $isExpired = str_contains($e->getMessage(), 'expired');

            $this->outputJson([
                'success' => false,
                'error'   => $isExpired ? 'token_expired' : 'token_invalid',
                'message' => $e->getMessage(),
            ], 401);
        }
    }

    // ── GET /auth/logout ──────────────────────────────────────────────────

    /**
     * Log the user out and redirect to homepage.
     */
    public function logout(): void
    {
        $this->firebase_auth->logout();
        redirect('/');
    }

    // ── GET /dashboard ────────────────────────────────────────────────────

    /**
     * Example protected page.
     * Any logged-in user can access this.
     */
    public function dashboard(): void
    {
        // This one line protects the entire method
        $this->firebase_auth->requireAuth();

        $user = $this->firebase_auth->getUser();

        $data = [
            'title' => 'Dashboard — Sekenkoum',
            'user'  => $user,
        ];

        $this->load->view('auth/dashboard', $data);
    }

    // ── Helper ────────────────────────────────────────────────────────────

    private function outputJson(array $data, int $statusCode = 200): void
    {
        set_status_header($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
