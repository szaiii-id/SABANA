<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Auth;

use App\Models\Admin;
use App\Models\Citizen;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * HttpOnly cookie sessions (Sanctum stateful) alongside bearer tokens:
 * a browser session established at login must authenticate API requests
 * from the SPA origin without any Authorization header, while bearer
 * tokens keep working for non-browser clients.
 */
final class CookieSessionAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'sanctum.stateful' => ['localhost:5173'],
            'sanctum.guard' => ['citizen-web', 'admin-web'],
        ]);
    }

    private function createCitizen(): Citizen
    {
        return Citizen::query()->create([
            'nik' => '6301010101010999',
            'family_card_number' => '6301010101011999',
            'full_name' => 'Cookie Warga',
            'whatsapp_number' => '6282158935167',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);
    }

    private function createAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'nip' => '123456789012345678',
            'name' => 'Cookie Admin',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $admin->forceFill([
            'totp_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
            'totp_confirmed_at' => now(),
            'mfa_recovery_codes' => [],
            'totp_last_counter' => null,
        ])->save();

        return $admin;
    }

    public function test_citizen_session_cookie_authenticates_profile_without_bearer(): void
    {
        $citizen = $this->createCitizen();

        $this->actingAs($citizen, 'citizen-web');

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/v1/citizen/profile')
            ->assertOk()
            ->assertJsonPath('data.nik', '6301010101010999');
    }

    public function test_admin_session_cookie_authenticates_without_bearer(): void
    {
        $admin = $this->createAdmin();
        $prefix = config('sabana.portal_prefix');

        $this->actingAs($admin, 'admin-web');

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson("/api/v1/{$prefix}/profile")
            ->assertOk()
            ->assertJsonPath('data.nip', '123456789012345678');
    }

    public function test_sessions_table_accepts_uuid_user_ids(): void
    {
        // Regression: sessions.user_id was bigint while citizens/admins use
        // UUIDs, so PostgreSQL rejected every database-backed session write
        // (SQLSTATE 22P02) and cookie logins returned 500.
        $sessionId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'pest',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => $userId,
        ]);
    }

    public function test_citizen_login_establishes_session_cookie(): void
    {
        $this->createCitizen();

        // The real CSRF ceremony (csrf-cookie + X-XSRF-TOKEN) is exercised
        // by the browser E2E flow; here we disable it to assert issuance.
        $this->withoutMiddleware([
            ValidateCsrfToken::class,
            VerifyCsrfToken::class,
        ]);

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->postJson('/api/v1/auth/login', [
                'nik' => '6301010101010999',
                'pin' => '123456',
            ])
            ->assertOk()
            ->assertCookie(config('session.cookie'));
    }
}
