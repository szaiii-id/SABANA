<?php

namespace App\Services\Admin;

use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\Citizen;
use App\Models\CitizenRegistrationLog;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\CitizenRegistrationRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CitizenRegistrationService
{
    public function __construct(
        private CitizenRegistrationRepositoryInterface $repository,
        private readonly CitizenSearchService $searchService,
    ) {}

    // ===== REGISTER WITH PIN =====

    public function registerWithPin(array $data, Admin $admin): array
    {
        $this->searchService->ensureIndexExists();

        $result = DB::transaction(function () use ($data, $admin) {

            $existing = $this->repository->findByNikWithLock($data['nik']);

            if ($existing && $existing->is_verified) {
                throw new DomainException('NIK ini sudah terdaftar dan aktif.');
            }

            if (empty($data['whatsapp_number'])) {
                throw new DomainException('Nomor WhatsApp wajib diisi untuk mengirim PIN akses.');
            }

            $accessPin = (string) random_int(100000, 999999);

            $citizenData = [
                'nik' => $data['nik'],
                'full_name' => $data['full_name'],
                'family_card_number' => $data['family_card_number'],
                'whatsapp_number' => $data['whatsapp_number'],
                'is_verified' => true,
                'pin' => Hash::make($accessPin),
                'temporary_pin' => null,
                'temporary_pin_expired_at' => null,
            ];

            if ($existing) {
                $citizen = $this->repository->update($existing, $citizenData);
            } else {
                $citizen = $this->repository->create($citizenData);
            }

            $message = "*[SABANA KALSEL]*\n\n"
                    ."Halo {$citizen->full_name},\n\n"
                    ."Akun Anda telah didaftarkan oleh Admin.\n\n"
                    ."PIN Akses: *{$accessPin}*\n\n"
                    ."Gunakan PIN ini untuk login ke aplikasi SABANA.\n"
                    .'Segera ganti PIN Anda setelah login.';

            CitizenRegistrationLog::create([
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin?->name,
                'admin_role' => $admin?->role,
                'action' => 'register_with_pin',
                'metadata' => [
                    'nik' => $data['nik'],
                    'whatsapp_number' => $data['whatsapp_number'],
                ],
            ]);

            Log::info('CitizenRegistration: Registered with PIN', [
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
            ]);

            return [
                'citizen' => $citizen,
                'access_pin' => $accessPin,
                'whatsapp' => $citizen->whatsapp_number,
                'message' => $message,
            ];
        });

        // === POST-COMMIT: Async jobs ===
        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => $result['whatsapp'],
            'message' => $result['message'],
        ]);
        OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, [
            'citizen_id' => $result['citizen']->id,
        ], $result['citizen']);

        return [
            'citizen' => $result['citizen'],
            'access_pin' => $result['access_pin'],
        ];
    }

    // ===== REGISTER WITHOUT PIN =====

    public function registerWithoutPin(array $data, Admin $admin): array
    {
        $this->searchService->ensureIndexExists();

        $result = DB::transaction(function () use ($data, $admin) {

            $existing = $this->repository->findByNikWithLock($data['nik']);

            if ($existing && $existing->is_verified) {
                throw new DomainException('NIK ini sudah terdaftar dan aktif.');
            }

            $randomPin = (string) random_int(100000, 999999);

            $citizenData = [
                'nik' => $data['nik'],
                'full_name' => $data['full_name'],
                'family_card_number' => $data['family_card_number'],
                'whatsapp_number' => $data['whatsapp_number'] ?? null,
                'is_verified' => true,
                'pin' => Hash::make($randomPin),
                'temporary_pin' => null,
                'temporary_pin_expired_at' => null,
            ];

            if ($existing) {
                $citizen = $this->repository->update($existing, $citizenData);
            } else {
                $citizen = $this->repository->create($citizenData);
            }

            CitizenRegistrationLog::create([
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin?->name,
                'admin_role' => $admin?->role,
                'action' => 'register_without_pin',
                'metadata' => [
                    'nik' => $data['nik'],
                    'whatsapp_number' => $data['whatsapp_number'] ?? null,
                ],
            ]);

            Log::info('CitizenRegistration: Registered without PIN', [
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
            ]);

            return [
                'citizen' => $citizen,
                'access_pin' => $randomPin,
            ];
        });

        // === POST-COMMIT: Async indexing ===
        OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, [
            'citizen_id' => $result['citizen']->id,
        ], $result['citizen']);

        return [
            'citizen' => $result['citizen'],
            'access_pin' => $result['access_pin'],
        ];
    }

    // ===== RESEND ACCESS PIN =====

    public function resendAccessPin(string $citizenId, Admin $admin): array
    {
        $result = DB::transaction(function () use ($citizenId, $admin) {
            $citizen = Citizen::findOrFail($citizenId);

            $this->assertCitizenAccessible($citizen, $admin);

            if (! $citizen->whatsapp_number) {
                throw new DomainException('Warga tidak memiliki nomor WhatsApp.');
            }

            $newPin = (string) random_int(100000, 999999);

            $this->repository->update($citizen, [
                'pin' => Hash::make($newPin),
            ]);

            $message = "*[SABANA KALSEL - PIN BARU]*\n\n"
                    ."Halo {$citizen->full_name},\n\n"
                    ."PIN Akses baru Anda: *{$newPin}*\n\n"
                    .'Gunakan PIN ini untuk login ke aplikasi SABANA.';

            CitizenRegistrationLog::create([
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin?->name,
                'admin_role' => $admin?->role,
                'action' => 'resend_pin',
                'metadata' => [
                    'whatsapp_number' => $citizen->whatsapp_number,
                ],
            ]);

            Log::info('CitizenRegistration: PIN resent', ['citizen_id' => $citizen->id]);

            return [
                'access_pin' => $newPin,
                'whatsapp' => $citizen->whatsapp_number,
                'message' => $message,
            ];
        });

        // === POST-COMMIT ===
        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => $result['whatsapp'],
            'message' => $result['message'],
        ]);

        return [
            'access_pin' => $result['access_pin'],
        ];
    }

    // ===== UPDATE CITIZEN =====

    public function updateCitizen(string $citizenId, array $data, Admin $admin): Citizen
    {
        $result = DB::transaction(function () use ($citizenId, $data, $admin) {

            $citizen = Citizen::findOrFail($citizenId);

            $this->assertCitizenAccessible($citizen, $admin);

            if (! empty($data['nik']) && $data['nik'] !== $citizen->nik) {
                $exists = $this->repository->findByNik($data['nik']);
                if ($exists && $exists->id !== $citizen->id) {
                    throw new DomainException('NIK sudah digunakan oleh warga lain.');
                }
            }

            $updateData = [
                'full_name' => $data['full_name'] ?? $citizen->full_name,
                'family_card_number' => $data['family_card_number'] ?? $citizen->family_card_number,
                'whatsapp_number' => $data['whatsapp_number'] ?? $citizen->whatsapp_number,
            ];

            if (! empty($data['nik'])) {
                $updateData['nik'] = $data['nik'];
            }

            $oldData = [
                'nik' => $citizen->nik,
                'full_name' => $citizen->full_name,
                'family_card_number' => $citizen->family_card_number,
                'whatsapp_number' => $citizen->whatsapp_number,
            ];

            $citizen = $this->repository->update($citizen, $updateData);

            CitizenRegistrationLog::create([
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin?->name,
                'admin_role' => $admin?->role,
                'action' => 'update_data',
                'metadata' => [
                    'old' => $oldData,
                    'new' => $updateData,
                ],
            ]);

            Log::info('CitizenRegistration: Citizen updated', [
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
            ]);

            return $citizen;
        });

        // === POST-COMMIT ===
        OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, [
            'citizen_id' => $result->id,
        ], $result);

        return $result;
    }

    // ===== RESET PIN AND GET CARD DATA =====

    public function resetPinAndGetCardData(string $citizenId, Admin $admin): array
    {
        $result = DB::transaction(function () use ($citizenId, $admin) {
            $citizen = Citizen::findOrFail($citizenId);

            $this->assertCitizenAccessible($citizen, $admin);
            $newPin = (string) random_int(100000, 999999);

            $this->repository->update($citizen, [
                'pin' => Hash::make($newPin),
            ]);

            $message = null;
            if ($citizen->whatsapp_number) {
                $message = "*[SABANA KALSEL - PIN BARU]*\n\n"
                        ."Halo {$citizen->full_name},\n\n"
                        ."PIN Akses baru Anda: *{$newPin}*\n\n"
                        .'Gunakan PIN ini untuk login ke aplikasi SABANA.';
            }

            CitizenRegistrationLog::create([
                'citizen_id' => $citizen->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin?->name,
                'admin_role' => $admin?->role,
                'action' => 'resend_pin',
                'metadata' => [
                    'whatsapp_number' => $citizen->whatsapp_number,
                    'printed' => true,
                ],
            ]);

            Log::info('CitizenRegistration: PIN reset and card printed', ['citizen_id' => $citizen->id]);

            return [
                'citizen' => $citizen->fresh(),
                'access_pin' => $newPin,
                'whatsapp' => $citizen->whatsapp_number,
                'message' => $message,
            ];
        });

        // === POST-COMMIT ===
        if ($result['whatsapp'] && $result['message']) {
            OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
                'target' => $result['whatsapp'],
                'message' => $result['message'],
            ]);
        }

        return [
            'citizen' => $result['citizen'],
            'access_pin' => $result['access_pin'],
        ];
    }

    // ===== SEARCH METHODS =====

    public function searchCitizen(string $query, Admin $admin): array
    {
        $this->searchService->ensureIndexExists();

        return $this->repository->search($query, $admin);
    }

    public function getCitizenList(array $filters, Admin $admin, int $perPage = 15)
    {
        return $this->repository->getList($filters, $perPage, $admin);
    }

    public function searchCitizenPaginated(string $query, Admin $admin, int $page = 1, int $perPage = 10): array
    {
        $this->searchService->ensureIndexExists();

        return $this->repository->searchPaginated($query, $page, $perPage, $admin);
    }

    public function getCitizenDetail(string $citizenId, Admin $admin): Citizen
    {
        $citizen = Citizen::findOrFail($citizenId);
        $this->assertCitizenAccessible($citizen, $admin);

        return $citizen;
    }

    private function assertCitizenAccessible(Citizen $citizen, Admin $admin): void
    {
        if (! $this->repository->citizenAccessibleBy($admin, $citizen)) {
            throw new AccessDeniedHttpException(
                'Anda tidak memiliki akses ke data warga di luar wilayah kerja Anda.'
            );
        }
    }
}
