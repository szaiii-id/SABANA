<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Admin;

use App\Models\Admin;
use App\Services\Admin\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class AdminMfaTest extends TestCase
{
    use RefreshDatabase;

    private TotpService $totp;

    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->totp = new TotpService;
        config(['sabana.admin_mfa_required' => true]);
    }

    private function createAdmin(array $overrides = []): Admin
    {
        return Admin::query()->create(array_merge([
            'nip' => '123456789012345678',
            'name' => 'Test Admin',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'is_active' => true,
        ], $overrides));
    }

    private function prefix(): string
    {
        return '/api/v1/'.config('sabana.portal_prefix', 'sabana-center-63');
    }

    private function login(): array
    {
        return $this->postJson($this->prefix().'/gate/verify-nip', [
            'nip' => '123456789012345678',
            'password' => 'password123',
        ])->assertOk()->json('data');
    }

    private function enrollAdmin(Admin $admin): array
    {
        $admin->forceFill([
            'totp_secret' => self::SECRET,
            'totp_confirmed_at' => now(),
            'mfa_recovery_codes' => [Hash::make('recovery-code-1')],
            'totp_last_counter' => null,
        ])->save();

        return $this->login();
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_login_without_mfa_returns_enrollment_challenge_not_full_token(): void
    {
        $this->createAdmin();

        $data = $this->login();

        $this->assertTrue($data['mfa_enrollment_required']);
        $this->assertArrayHasKey('challenge_token', $data);
        $this->assertArrayNotHasKey('token', $data);

        // The challenge token must not unlock the admin API (abilities gate).
        $challengeId = explode('|', $data['challenge_token'])[0];
        $challenge = PersonalAccessToken::find($challengeId);
        $this->assertSame(['mfa-challenge'], $challenge->abilities);

        $this->withHeaders($this->bearer($data['challenge_token']))
            ->getJson($this->prefix().'/dashboard/regency/x/stats')
            ->assertForbidden();
    }

    public function test_login_with_mfa_enrolled_returns_verification_challenge(): void
    {
        $admin = $this->createAdmin();
        $data = $this->enrollAdmin($admin);

        $this->assertTrue($data['mfa_required']);
        $this->assertArrayNotHasKey('token', $data);
    }

    public function test_enrollment_flow_confirms_and_issues_full_token_and_recovery_codes(): void
    {
        $this->createAdmin();
        $challenge = $this->login()['challenge_token'];

        $start = $this->withHeaders($this->bearer($challenge))
            ->postJson($this->prefix().'/gate/mfa/enroll/start')
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($start['secret']);
        $this->assertStringStartsWith('otpauth://totp/', $start['uri']);

        $code = $this->totp->codeAt($start['secret'], now()->timestamp);
        $confirm = $this->withHeaders($this->bearer($challenge))
            ->postJson($this->prefix().'/gate/mfa/enroll/confirm', ['code' => $code]);

        $confirm->assertOk();
        $confirm->assertJsonPath('data.mfa_enrolled', true);
        $this->assertArrayHasKey('token', $confirm->json('data'));
        $this->assertCount(8, $confirm->json('data.recovery_codes'));

        // The issued token carries the admin ability and works.
        $token = $confirm->json('data.token');
        $tokenId = explode('|', $token)[0];
        $this->assertSame(['admin'], PersonalAccessToken::find($tokenId)->abilities);
    }

    public function test_verify_with_valid_totp_issues_full_token(): void
    {
        $admin = $this->createAdmin();
        $data = $this->enrollAdmin($admin);

        $code = $this->totp->codeAt(self::SECRET, now()->timestamp);
        $verify = $this->withHeaders($this->bearer($data['challenge_token']))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => $code]);

        $verify->assertOk();
        $this->assertArrayHasKey('token', $verify->json('data'));
    }

    public function test_verify_rejects_wrong_code_and_replayed_code(): void
    {
        $admin = $this->createAdmin();
        $data = $this->enrollAdmin($admin);
        $challenge = $data['challenge_token'];

        $wrong = $this->totp->codeAt('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', now()->timestamp);
        $this->withHeaders($this->bearer($challenge))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => $wrong])
            ->assertStatus(422);

        $code = $this->totp->codeAt(self::SECRET, now()->timestamp);
        $this->withHeaders($this->bearer($challenge))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => $code])
            ->assertOk();

        // A fresh challenge replaying the same timestep must fail.
        $secondChallenge = $this->login()['challenge_token'];
        $this->withHeaders($this->bearer($secondChallenge))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => $code])
            ->assertStatus(422);
    }

    public function test_recovery_code_logs_in_once_only(): void
    {
        $admin = $this->createAdmin();
        $data = $this->enrollAdmin($admin);

        $this->withHeaders($this->bearer($data['challenge_token']))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => 'recovery-code-1'])
            ->assertOk();

        $admin->refresh();
        $this->assertCount(0, $admin->mfa_recovery_codes ?? []);

        $secondChallenge = $this->login()['challenge_token'];
        $this->withHeaders($this->bearer($secondChallenge))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => 'recovery-code-1'])
            ->assertStatus(422);
    }

    public function test_enrolled_admin_can_disable_mfa_with_password_and_code(): void
    {
        $admin = $this->createAdmin();
        $this->enrollAdmin($admin);
        $fullToken = $admin->createToken('AdminToken', ['admin'], now()->addHours(12))->plainTextToken;

        $code = $this->totp->codeAt(self::SECRET, now()->timestamp);
        $this->withHeaders($this->bearer($fullToken))
            ->postJson($this->prefix().'/profile/mfa/disable', [
                'password' => 'password123',
                'code' => $code,
            ])
            ->assertOk()
            ->assertJsonPath('data.mfa_enrolled', false);

        $admin->refresh();
        $this->assertNull($admin->totp_confirmed_at);
        $this->assertNull($admin->totp_secret);
    }

    public function test_mfa_endpoints_require_authentication(): void
    {
        $this->postJson($this->prefix().'/gate/mfa/verify', ['code' => '123456'])
            ->assertUnauthorized();
    }

    public function test_full_token_cannot_be_used_for_challenge_verify(): void
    {
        $admin = $this->createAdmin();
        $this->enrollAdmin($admin);
        $fullToken = $admin->createToken('AdminToken', ['admin'], now()->addHours(12))->plainTextToken;

        $this->withHeaders($this->bearer($fullToken))
            ->postJson($this->prefix().'/gate/mfa/verify', ['code' => '123456'])
            ->assertForbidden();
    }
}
