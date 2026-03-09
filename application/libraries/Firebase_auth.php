<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Firebase_auth Library — CodeIgniter 3
 * ══════════════════════════════════════════════════════════════════════════
 *
 * Integrates Firebase Authentication into the Sekenkoum CI3 application.
 *
 * ── What This Does ────────────────────────────────────────────────────────
 *
 *  1. Receives Firebase ID Token from the browser (after user signs in
 *     via the Firebase JS SDK on the frontend)
 *
 *  2. Verifies the token server-side using Google's public keys
 *     (RS256 signature + JWT claims validation)
 *
 *  3. Stores authenticated user in CI3 session
 *
 *  4. Provides helper methods: isLoggedIn(), getUser(), logout()
 *
 * ── How Firebase Auth Flow Works ──────────────────────────────────────────
 *
 *  BROWSER                          YOUR CI3 SERVER
 *  ───────                          ───────────────
 *  1. User clicks "Sign in with Google"
 *  2. Firebase SDK opens Google popup
 *  3. User approves → Firebase returns ID Token (JWT)
 *  4. JS sends token to: POST /auth/verify
 *                                   5. Firebase_auth->verifyToken($token)
 *                                   6. Validate signature with Google keys
 *                                   7. Check: exp, aud, iss, sub
 *                                   8. Store user in CI3 session
 *                                   9. Return JSON: {success: true}
 *  10. JS redirects to dashboard
 *
 * ── Usage in CI3 Controller ───────────────────────────────────────────────
 *
 *  $this->load->library('firebase_auth');
 *
 *  // Verify a token (called from Auth_controller)
 *  $user = $this->firebase_auth->verifyToken($idToken);
 *
 *  // Check if user is logged in (use in any controller)
 *  if (!$this->firebase_auth->isLoggedIn()) {
 *      redirect('auth/login');
 *  }
 *
 *  // Get current user data
 *  $user = $this->firebase_auth->getUser();
 *  echo $user['email']; // ahmed@example.com
 *  echo $user['uid'];   // Firebase UID
 *
 */
class Firebase_auth
{
    /** @var CI_Controller */
    private $CI;

    private string $projectId;
    private string $sessionKey;

    // Google's public signing keys endpoint
    private const JWKS_URI = 'https://www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com';
    private const ISSUER_PREFIX = 'https://securetoken.google.com/';

    // In-memory key cache (per request)
    private array $keyCache    = [];
    private int   $cacheExpiry = 0;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->config('firebase');

        $firebaseConfig   = $this->CI->config->item('firebase');
        $this->projectId  = $firebaseConfig['server_project_id'];
        $this->sessionKey = $firebaseConfig['session_key'];

        log_message('debug', 'Firebase_auth library loaded for project: ' . $this->projectId);
    }

    // ══════════════════════════════════════════════════════════════════════
    // PUBLIC METHODS
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Verify a Firebase ID Token and store user in session.
     *
     * Call this from your Auth controller when the browser sends
     * the token via POST /auth/verify
     *
     * @param  string $idToken  Raw JWT string from Firebase JS SDK
     * @return array            User data: [uid, email, name, picture, provider]
     * @throws RuntimeException On invalid/expired token
     */
    public function verifyToken(string $idToken): array
    {
        // 1. Decode JWT parts
        $parts = explode('.', trim($idToken));
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token format: expected 3 JWT segments.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header    = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload   = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature, false);

        if (!$header || !$payload) {
            throw new RuntimeException('Failed to decode JWT header or payload.');
        }

        // 2. Check algorithm
        if (($header['alg'] ?? '') !== 'RS256') {
            throw new RuntimeException('Invalid JWT algorithm. Expected RS256.');
        }

        // 3. Get signing key
        $kid = $header['kid'] ?? null;
        if (!$kid) {
            throw new RuntimeException('JWT missing key ID (kid).');
        }

        $publicKeys = $this->fetchPublicKeys();
        if (!isset($publicKeys[$kid])) {
            throw new RuntimeException('No matching public key found for kid: ' . $kid);
        }

        // 4. Verify signature
        $signingInput = $encodedHeader . '.' . $encodedPayload;
        $publicKey    = openssl_pkey_get_public($publicKeys[$kid]);

        if (!$publicKey) {
            throw new RuntimeException('Failed to load Firebase public key.');
        }

        $verified = openssl_verify($signingInput, $signature, $publicKey, OPENSSL_ALGO_SHA256);

        if ($verified !== 1) {
            throw new RuntimeException('Token signature verification failed. Token may be tampered.');
        }

        // 5. Validate claims
        $this->validateClaims($payload);

        // 6. Build user array
        $user = $this->buildUser($payload);

        // 7. Store in CI3 session
        $this->CI->session->set_userdata($this->sessionKey, $user);

        log_message('info', 'Firebase user authenticated: ' . $user['email']);

        return $user;
    }

    /**
     * Check if a user is currently logged in.
     * Use this in every protected controller.
     */
    public function isLoggedIn(): bool
    {
        return !empty($this->CI->session->userdata($this->sessionKey));
    }

    /**
     * Get the currently authenticated user from session.
     *
     * @return array|null  User data or null if not logged in
     */
    public function getUser(): ?array
    {
        return $this->CI->session->userdata($this->sessionKey) ?: null;
    }

    /**
     * Log the user out — destroy Firebase session data.
     */
    public function logout(): void
    {
        $this->CI->session->unset_userdata($this->sessionKey);
        log_message('info', 'Firebase user logged out.');
    }

    /**
     * Require authentication — redirect to login if not logged in.
     * Call this at the top of any protected controller method.
     *
     * Usage:
     *   public function dashboard() {
     *       $this->firebase_auth->requireAuth();
     *       // ... rest of method
     *   }
     */
    public function requireAuth(string $redirectTo = 'auth/login'): void
    {
        if (!$this->isLoggedIn()) {
            redirect($redirectTo);
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // PRIVATE — JWT VALIDATION
    // ══════════════════════════════════════════════════════════════════════

    private function validateClaims(array $payload): void
    {
        $now = time();

        // Token must not be expired
        if (empty($payload['exp']) || $payload['exp'] <= $now) {
            throw new RuntimeException('Token has expired. Client must refresh the ID token.');
        }

        // Token must not be issued in the future (allow 5 min clock skew)
        if (empty($payload['iat']) || $payload['iat'] > ($now + 300)) {
            throw new RuntimeException('Token issued-at (iat) is invalid.');
        }

        // Audience must be your Firebase project ID
        if (($payload['aud'] ?? '') !== $this->projectId) {
            throw new RuntimeException(
                'Token audience mismatch. Expected: ' . $this->projectId
            );
        }

        // Issuer must be Firebase's secure token endpoint
        $expectedIssuer = self::ISSUER_PREFIX . $this->projectId;
        if (($payload['iss'] ?? '') !== $expectedIssuer) {
            throw new RuntimeException('Token issuer is invalid.');
        }

        // Subject (Firebase UID) must be present
        if (empty($payload['sub'])) {
            throw new RuntimeException('Token subject (uid) is missing.');
        }
    }

    private function buildUser(array $payload): array
    {
        return [
            'uid'            => $payload['sub'],
            'email'          => $payload['email']          ?? null,
            'name'           => $payload['name']           ?? null,
            'picture'        => $payload['picture']        ?? null,
            'email_verified' => $payload['email_verified'] ?? false,
            'auth_provider'  => $payload['firebase']['sign_in_provider'] ?? 'unknown',
            'token_exp'      => $payload['exp'],
            'logged_in_at'   => time(),
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    // PRIVATE — PUBLIC KEY FETCHING
    // ══════════════════════════════════════════════════════════════════════

    private function fetchPublicKeys(): array
    {
        // Return in-memory cache if still valid
        if (!empty($this->keyCache) && time() < $this->cacheExpiry) {
            return $this->keyCache;
        }

        $context  = stream_context_create(['http' => ['timeout' => 5]]);
        $response = @file_get_contents(self::JWKS_URI, false, $context);

        if ($response === false) {
            throw new RuntimeException('Failed to fetch Firebase public keys from Google.');
        }

        $jwks = json_decode($response, true);
        $keys = [];

        foreach ($jwks['keys'] ?? [] as $jwk) {
            if (isset($jwk['kid'], $jwk['n'], $jwk['e'])) {
                $keys[$jwk['kid']] = $this->jwkToPem($jwk);
            }
        }

        // Cache for 1 hour (keys rotate weekly but let's be safe)
        $this->keyCache    = $keys;
        $this->cacheExpiry = time() + 3600;

        return $keys;
    }

    // ══════════════════════════════════════════════════════════════════════
    // PRIVATE — CRYPTO HELPERS
    // ══════════════════════════════════════════════════════════════════════

    private function jwkToPem(array $jwk): string
    {
        $mod = $this->base64UrlDecode($jwk['n'], false);
        $exp = $this->base64UrlDecode($jwk['e'], false);

        $modBytes = (ord($mod[0]) & 0x80) ? "\x00" . $mod : $mod;
        $expBytes = (ord($exp[0]) & 0x80) ? "\x00" . $exp : $exp;

        $rsaKey = "\x30" . $this->derLen(
            "\x02" . $this->derLen($modBytes) . $modBytes .
            "\x02" . $this->derLen($expBytes) . $expBytes
        );

        $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki  = "\x30" . $this->derLen($algId . "\x03" . $this->derLen("\x00" . $rsaKey));

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($spki), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derLen(string $data): string
    {
        $len = strlen($data);
        if ($len < 128) return chr($len) . $data;
        $bytes = ltrim(pack('N', $len), "\x00");
        return chr(0x80 | strlen($bytes)) . $bytes . $data;
    }

    private function base64UrlDecode(string $data, bool $asString = true): string
    {
        $padded  = str_pad(str_replace(['-', '_'], ['+', '/'], $data),
                           strlen($data) + (4 - strlen($data) % 4) % 4, '=');
        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            throw new RuntimeException('Failed to Base64URL decode JWT segment.');
        }

        return $decoded;
    }
}
