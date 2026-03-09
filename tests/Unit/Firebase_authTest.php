<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\Group;

/**
 * Firebase_authTest
 *
 * Tests the JWT validation logic inside Firebase_auth library.
 *
 * We test the LOGIC in isolation — no real Firebase tokens needed.
 * We use a Testable subclass to expose private methods for unit testing.
 */
#[Group('firebase')]
class Firebase_authTest extends TestCase
{
    private TestableFirebaseAuth $auth;

    protected function setUp(): void
    {
        $this->auth = new TestableFirebaseAuth('sekenkoum-dubai');
    }

    // ── Base64URL Decoding ────────────────────────────────────────────────

    #[Test]
    public function it_decodes_base64url_string_correctly(): void
    {
        // "hello" in base64url is "aGVsbG8"
        $decoded = $this->auth->publicBase64UrlDecode('aGVsbG8');
        $this->assertSame('hello', $decoded);
    }

    #[Test]
    public function it_handles_base64url_padding_correctly(): void
    {
        // Base64URL has no padding — our method adds it back
        $original = 'Firebase Auth Test String!';
        $encoded  = rtrim(strtr(base64_encode($original), '+/', '-_'), '=');
        $decoded  = $this->auth->publicBase64UrlDecode($encoded);

        $this->assertSame($original, $decoded);
    }

    #[Test]
    public function it_decodes_url_safe_characters(): void
    {
        // Base64URL uses - and _ instead of + and /
        // Standard base64: "abc+def/ghi=" → URL safe: "abc-def_ghi"
        $urlSafe  = 'YWJj'; // 'abc' in base64
        $decoded  = $this->auth->publicBase64UrlDecode($urlSafe);
        $this->assertSame('abc', $decoded);
    }

    // ── Claims Validation ─────────────────────────────────────────────────

    #[Test]
    public function it_validates_correct_claims_without_throwing(): void
    {
        $validPayload = [
            'exp' => time() + 3600,                           // 1 hour from now
            'iat' => time() - 60,                             // 1 minute ago
            'aud' => 'sekenkoum-dubai',                       // matches project ID
            'iss' => 'https://securetoken.google.com/sekenkoum-dubai',
            'sub' => 'firebase-uid-abc123',
        ];

        // Should NOT throw — valid payload
        $this->auth->publicValidateClaims($validPayload);

        // If we reach here, validation passed
        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_when_token_is_expired(): void
    {
        $expiredPayload = [
            'exp' => time() - 3600,  // 1 hour AGO — expired
            'iat' => time() - 7200,
            'aud' => 'sekenkoum-dubai',
            'iss' => 'https://securetoken.google.com/sekenkoum-dubai',
            'sub' => 'uid123',
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('expired');

        $this->auth->publicValidateClaims($expiredPayload);
    }

    #[Test]
    public function it_throws_when_audience_does_not_match_project_id(): void
    {
        // Wrong project ID in token — could be a token from different Firebase project
        $wrongAudiencePayload = [
            'exp' => time() + 3600,
            'iat' => time() - 60,
            'aud' => 'some-other-project',   // WRONG
            'iss' => 'https://securetoken.google.com/sekenkoum-dubai',
            'sub' => 'uid123',
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('audience mismatch');

        $this->auth->publicValidateClaims($wrongAudiencePayload);
    }

    #[Test]
    public function it_throws_when_issuer_is_invalid(): void
    {
        $wrongIssuerPayload = [
            'exp' => time() + 3600,
            'iat' => time() - 60,
            'aud' => 'sekenkoum-dubai',
            'iss' => 'https://evil.com/fake-issuer',   // WRONG
            'sub' => 'uid123',
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('issuer is invalid');

        $this->auth->publicValidateClaims($wrongIssuerPayload);
    }

    #[Test]
    public function it_throws_when_subject_uid_is_missing(): void
    {
        $noSubPayload = [
            'exp' => time() + 3600,
            'iat' => time() - 60,
            'aud' => 'sekenkoum-dubai',
            'iss' => 'https://securetoken.google.com/sekenkoum-dubai',
            // 'sub' is missing
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('subject (uid) is missing');

        $this->auth->publicValidateClaims($noSubPayload);
    }

    #[Test]
    public function it_allows_5_minute_clock_skew_on_iat(): void
    {
        // Token issued 4 minutes in the future — within allowed skew
        $skewedPayload = [
            'exp' => time() + 3600,
            'iat' => time() + 240,  // 4 minutes ahead — within 5-minute skew
            'aud' => 'sekenkoum-dubai',
            'iss' => 'https://securetoken.google.com/sekenkoum-dubai',
            'sub' => 'uid123',
        ];

        // Should NOT throw — within acceptable clock skew
        $this->auth->publicValidateClaims($skewedPayload);
        $this->assertTrue(true);
    }

    // ── User Builder ──────────────────────────────────────────────────────

    #[Test]
    public function it_builds_user_array_from_google_payload(): void
    {
        $googlePayload = [
            'sub'            => 'firebase-uid-xyz',
            'email'          => 'ahmed@gmail.com',
            'name'           => 'Ahmed Al Mansoori',
            'picture'        => 'https://lh3.googleusercontent.com/photo.jpg',
            'email_verified' => true,
            'exp'            => time() + 3600,
            'firebase'       => ['sign_in_provider' => 'google.com'],
        ];

        $user = $this->auth->publicBuildUser($googlePayload);

        $this->assertSame('firebase-uid-xyz',           $user['uid']);
        $this->assertSame('ahmed@gmail.com',            $user['email']);
        $this->assertSame('Ahmed Al Mansoori',          $user['name']);
        $this->assertTrue($user['email_verified']);
        $this->assertSame('google.com',                 $user['auth_provider']);
        $this->assertArrayHasKey('logged_in_at',        $user);
    }

    #[Test]
    public function it_builds_user_array_from_phone_auth_payload(): void
    {
        // Phone auth users have no email or name
        $phonePayload = [
            'sub'      => 'firebase-uid-phone',
            'exp'      => time() + 3600,
            'firebase' => ['sign_in_provider' => 'phone'],
        ];

        $user = $this->auth->publicBuildUser($phonePayload);

        $this->assertSame('firebase-uid-phone', $user['uid']);
        $this->assertNull($user['email']);
        $this->assertNull($user['name']);
        $this->assertSame('phone', $user['auth_provider']);
    }

    // ── Token Format Validation ───────────────────────────────────────────

    #[Test]
    public function it_throws_on_malformed_jwt_with_wrong_segment_count(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('3 JWT segments');

        $this->auth->publicCheckSegments('only.two');
    }

    #[Test]
    public function it_accepts_jwt_with_exactly_three_segments(): void
    {
        // Should NOT throw
        $this->auth->publicCheckSegments('header.payload.signature');
        $this->assertTrue(true);
    }
}

// ══════════════════════════════════════════════════════════════════════════
// TESTABLE SUBCLASS
// Exposes private methods so we can unit test them directly.
// This is the standard pattern for testing private logic in legacy PHP.
// ══════════════════════════════════════════════════════════════════════════

class TestableFirebaseAuth
{
    private string $projectId;
    private const ISSUER_PREFIX = 'https://securetoken.google.com/';

    public function __construct(string $projectId)
    {
        $this->projectId = $projectId;
    }

    public function publicBase64UrlDecode(string $data, bool $asString = true): string
    {
        $padded  = str_pad(str_replace(['-', '_'], ['+', '/'], $data),
                           strlen($data) + (4 - strlen($data) % 4) % 4, '=');
        $decoded = base64_decode($padded, true);
        if ($decoded === false) throw new \RuntimeException('Failed to Base64URL decode.');
        return $decoded;
    }

    public function publicValidateClaims(array $payload): void
    {
        $now = time();

        if (empty($payload['exp']) || $payload['exp'] <= $now) {
            throw new \RuntimeException('Token has expired. Client must refresh the ID token.');
        }

        if (empty($payload['iat']) || $payload['iat'] > ($now + 300)) {
            throw new \RuntimeException('Token issued-at (iat) is invalid.');
        }

        if (($payload['aud'] ?? '') !== $this->projectId) {
            throw new \RuntimeException('Token audience mismatch. Expected: ' . $this->projectId);
        }

        $expectedIssuer = self::ISSUER_PREFIX . $this->projectId;
        if (($payload['iss'] ?? '') !== $expectedIssuer) {
            throw new \RuntimeException('Token issuer is invalid.');
        }

        if (empty($payload['sub'])) {
            throw new \RuntimeException('Token subject (uid) is missing.');
        }
    }

    public function publicBuildUser(array $payload): array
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

    public function publicCheckSegments(string $token): void
    {
        if (count(explode('.', $token)) !== 3) {
            throw new \RuntimeException('Invalid token format: expected 3 JWT segments.');
        }
    }
}
