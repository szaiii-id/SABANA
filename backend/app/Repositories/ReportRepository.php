<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Admin;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\CitizenRegistrationLog;
use App\Models\Disbursement;
use App\Models\EvaluationLog;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\Admin\AdminRegionScope;
use Illuminate\Database\Eloquent\Builder;

final class ReportRepository implements ReportRepositoryInterface
{
    public function __construct(
        private readonly AdminRegionScope $regionScope,
    ) {}

    // ===== LAPORAN 1: RINGKASAN ANGGARAN PROGRAM =====

    public function budgetSummary(array $filters, Admin $admin): array
    {
        return AssistanceProgram::query()
            ->when(isset($filters['program_id']), fn ($q) => $q->where('id', $filters['program_id']))
            ->get()
            ->map(function (AssistanceProgram $program) use ($filters, $admin): array {
                $tersalurkan = $this->applySubmissionScope(
                    Disbursement::query()
                        ->join('assistance_submissions as s', 'disbursements.submission_id', '=', 's.id')
                        ->where('disbursements.program_id', $program->id)
                        ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '>=', $filters['tgl_mulai']))
                        ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '<=', $filters['tgl_akhir'])),
                    $admin,
                    's.'
                )->sum('disbursements.amount');

                return [
                    'program' => $program->name,
                    'benefit_amount' => (float) $program->benefit_amount,
                    'quota_total' => (int) $program->quota_total,
                    'total_anggaran' => (float) $program->total_anggaran,
                    'tersalurkan' => (float) $tersalurkan,
                    'sisa' => (float) ($program->total_anggaran - $tersalurkan),
                ];
            })
            ->toArray();
    }

    // ===== LAPORAN 2: DAFTAR PENERIMA PER PROGRAM =====

    public function programRecipients(array $filters, Admin $admin): array
    {
        return $this->applySubmissionScope(
            Disbursement::query()
                ->join('assistance_submissions as s', 'disbursements.submission_id', '=', 's.id')
                ->select('disbursements.*')
                ->with(['citizen', 'program', 'submission.village', 'submission.district'])
                ->when(isset($filters['program_id']), fn ($q) => $q->where('disbursements.program_id', $filters['program_id']))
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '<=', $filters['tgl_akhir']))
                ->orderBy('disbursements.disbursed_at', 'desc'),
            $admin,
            's.'
        )
            ->get()
            ->map(fn (Disbursement $d): array => [
                'nik' => $d->citizen?->nik,
                'full_name' => $d->citizen?->full_name,
                'desa' => $d->submission?->village?->name,
                'kecamatan' => $d->submission?->district?->name,
                'program' => $d->program?->name,
                'amount' => (float) $d->amount,
                'disbursed_at' => $d->disbursed_at?->toDateString(),
                'reference_number' => $d->reference_number,
                'method' => $d->method,
            ])
            ->toArray();
    }

    // ===== LAPORAN 3: PROGRAM PALING BANYAK DIMINATI =====

    public function mostAppliedPrograms(array $filters, Admin $admin): array
    {
        return $this->applySubmissionScope(
            AssistanceSubmission::query()
                ->join('assistance_programs as p', 'assistance_submissions.program_id', '=', 'p.id')
                ->selectRaw('p.name as program, p.quota_total, COUNT(DISTINCT assistance_submissions.citizen_id) as total_pendaftar_unik')
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('assistance_submissions.created_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('assistance_submissions.created_at', '<=', $filters['tgl_akhir']))
                ->whereNull('assistance_submissions.deleted_at')
                ->whereNull('p.deleted_at')
                ->groupBy('assistance_submissions.program_id', 'p.name', 'p.quota_total')
                ->orderByDesc('total_pendaftar_unik'),
            $admin,
            'assistance_submissions.'
        )
            ->get()
            ->toArray();
    }

    // ===== LAPORAN 4: WARGA DIDAFTARKAN OLEH ADMIN =====

    public function citizenRegisteredByAdmin(array $filters, Admin $admin): array
    {
        return $this->applyAdminScope(
            CitizenRegistrationLog::query()
                ->join('admins as a', 'citizen_registration_logs.admin_id', '=', 'a.id')
                ->select('citizen_registration_logs.*')
                ->with(['admin', 'citizen'])
                ->whereIn('citizen_registration_logs.action', ['register_with_pin', 'register_without_pin'])
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('citizen_registration_logs.created_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('citizen_registration_logs.created_at', '<=', $filters['tgl_akhir']))
                ->orderBy('citizen_registration_logs.created_at', 'desc'),
            $admin,
            'a.'
        )
            ->get()
            ->map(fn (CitizenRegistrationLog $log): array => [
                'admin_name' => $log->admin?->name,
                'admin_role' => $log->admin?->role,
                'nik' => $log->citizen?->nik,
                'full_name' => $log->citizen?->full_name,
                'action' => $log->action,
                'created_at' => $log->created_at?->toDateTimeString(),
            ])
            ->toArray();
    }

    // ===== LAPORAN 5: DATA WARGA SIAP DISALURKAN =====

    public function readyForDisbursement(array $filters, Admin $admin): array
    {
        return $this->applySubmissionScope(
            AssistanceSubmission::query()
                ->with(['citizen', 'program', 'village', 'verifications' => fn ($q) => $q->where('action_type', 'approved')->latest()])
                ->where('assistance_submissions.status', 'validated')
                ->when(isset($filters['program_id']), fn ($q) => $q->where('assistance_submissions.program_id', $filters['program_id']))
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereHas('verifications', fn ($v) => $v->whereDate('created_at', '>=', $filters['tgl_mulai'])->where('action_type', 'approved')))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereHas('verifications', fn ($v) => $v->whereDate('created_at', '<=', $filters['tgl_akhir'])->where('action_type', 'approved')))
                ->orderBy('assistance_submissions.created_at', 'asc'),
            $admin,
            'assistance_submissions.'
        )
            ->get()
            ->map(function (AssistanceSubmission $s): array {
                $approved = $s->verifications->first();

                return [
                    'nik' => $s->citizen?->nik,
                    'full_name' => $s->citizen?->full_name,
                    'desa' => $s->village?->name,
                    'program' => $s->program?->name,
                    'benefit_amount' => (float) $s->program?->benefit_amount,
                    'tgl_divalidasi' => $approved?->created_at?->toDateString(),
                    'validator' => $approved?->admin_name,
                ];
            })
            ->toArray();
    }

    // ===== LAPORAN 6: DATA WARGA AKAN DIEVALUASI =====

    public function pendingEvaluation(array $filters, Admin $admin): array
    {
        return $this->applyEvaluationScope(
            EvaluationLog::query()
                ->with(['citizen', 'program', 'submission.disbursement', 'submission.village'])
                ->where('status', 'triggered')
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('triggered_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('triggered_at', '<=', $filters['tgl_akhir']))
                ->orderBy('triggered_at', 'asc'),
            $admin
        )
            ->get()
            ->map(fn (EvaluationLog $e): array => [
                'nik' => $e->citizen?->nik,
                'full_name' => $e->citizen?->full_name,
                'desa' => $e->submission?->village?->name,
                'program' => $e->program?->name,
                'amount' => (float) ($e->submission?->disbursement?->amount ?? 0),
                'tgl_penyaluran' => $e->submission?->disbursement?->disbursed_at?->toDateString(),
                'triggered_at' => $e->triggered_at?->toDateString(),
            ])
            ->toArray();
    }

    // ===== LAPORAN 7: DATA WARGA BANTUAN DIHENTIKAN =====

    public function revokedRecipients(array $filters, Admin $admin): array
    {
        return $this->applyEvaluationScope(
            EvaluationLog::query()
                ->with(['citizen', 'program', 'submission.village', 'decider', 'submission.disbursement'])
                ->where('status', 'revoked')
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('decided_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('decided_at', '<=', $filters['tgl_akhir']))
                ->orderBy('decided_at', 'desc'),
            $admin
        )
            ->get()
            ->map(fn (EvaluationLog $e): array => [
                'nik' => $e->citizen?->nik,
                'full_name' => $e->citizen?->full_name,
                'desa' => $e->submission?->village?->name,
                'program' => $e->program?->name,
                'jumlah_sebelumnya' => (float) ($e->submission?->disbursement?->amount ?? 0),
                'alasan' => $e->decision_notes,
                'tgl_keputusan' => $e->decided_at?->toDateString(),
                'pemutus' => $e->decider?->name,
            ])
            ->toArray();
    }

    // ===== LAPORAN 8: DATA WARGA TETAP MENERIMA BANTUAN =====

    public function approvedRecipients(array $filters, Admin $admin): array
    {
        return $this->applyEvaluationScope(
            EvaluationLog::query()
                ->with(['citizen', 'program', 'submission.village', 'decider', 'newSubmission.disbursement'])
                ->where('status', 'approved')
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('decided_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('decided_at', '<=', $filters['tgl_akhir']))
                ->orderBy('decided_at', 'desc'),
            $admin
        )
            ->get()
            ->map(fn (EvaluationLog $e): array => [
                'nik' => $e->citizen?->nik,
                'full_name' => $e->citizen?->full_name,
                'desa' => $e->submission?->village?->name,
                'program' => $e->program?->name,
                'amount' => (float) ($e->newSubmission?->disbursement?->amount ?? 0),
                'tgl_keputusan' => $e->decided_at?->toDateString(),
                'pemutus' => $e->decider?->name,
            ])
            ->toArray();
    }

    // ===== LAPORAN 9: DATA WARGA SUDAH DISALURKAN =====

    public function disbursedRecipients(array $filters, Admin $admin): array
    {
        return $this->applySubmissionScope(
            Disbursement::query()
                ->join('assistance_submissions as s', 'disbursements.submission_id', '=', 's.id')
                ->select('disbursements.*')
                ->with(['citizen', 'program', 'submission.village', 'submission.district'])
                ->when(isset($filters['program_id']), fn ($q) => $q->where('disbursements.program_id', $filters['program_id']))
                ->when(isset($filters['tgl_mulai']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '>=', $filters['tgl_mulai']))
                ->when(isset($filters['tgl_akhir']), fn ($q) => $q->whereDate('disbursements.disbursed_at', '<=', $filters['tgl_akhir']))
                ->orderBy('disbursements.disbursed_at', 'desc'),
            $admin,
            's.'
        )
            ->get()
            ->map(fn (Disbursement $d): array => [
                'nik' => $d->citizen?->nik,
                'full_name' => $d->citizen?->full_name,
                'desa' => $d->submission?->village?->name,
                'kecamatan' => $d->submission?->district?->name,
                'program' => $d->program?->name,
                'amount' => (float) $d->amount,
                'disbursed_at' => $d->disbursed_at?->toDateString(),
                'reference_number' => $d->reference_number,
                'method' => $d->method,
            ])
            ->toArray();
    }

    // ===== SCOPE HELPERS =====

    private function applySubmissionScope(Builder $query, Admin $admin, string $prefix = ''): Builder
    {
        return $this->regionScope->apply(
            $query,
            $admin,
            $prefix.'regency_id',
            $prefix.'district_id',
            $prefix.'village_id'
        );
    }

    private function applyEvaluationScope(Builder $query, Admin $admin, string $prefix = ''): Builder
    {
        return $this->regionScope->apply(
            $query,
            $admin,
            $prefix.'regency_id',
            $prefix.'district_id',
            $prefix.'village_id'
        );
    }

    private function applyAdminScope(Builder $query, Admin $admin, string $prefix = ''): Builder
    {
        return $this->regionScope->apply(
            $query,
            $admin,
            $prefix.'regency_id',
            $prefix.'district_id',
            $prefix.'village_id'
        );
    }
}
