<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Citizen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApiEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_responses_use_success_envelope_without_status_key(): void
    {
        Citizen::query()->create([
            'nik' => '6301010101010999',
            'family_card_number' => '6301010101010998',
            'full_name' => 'Envelope Citizen',
            'whatsapp_number' => '081299999999',
            'pin' => bcrypt('123456'),
            'is_verified' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'nik' => '6301010101010999',
            'pin' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('status');
    }

    public function test_validation_errors_use_success_envelope_without_status_key(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('status')
            ->assertJsonStructure(['success', 'message', 'errors']);
    }
}
