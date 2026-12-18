<?php

namespace App\Http\Controllers\Api;

use App\Actions\Proposal\CorrectAcademicPeriod;
use App\Actions\Proposal\DecideRejectedProposalAction;
use App\Enums\ProposalStatus;
use App\Enums\ReportStatus;
use App\Livewire\Actions\ApproveProposalAction;
use App\Livewire\Actions\SubmitProposalAction;
use App\Models\CommunityService;
use App\Models\CommunityServiceScheme;
use App\Models\Faculty;
use App\Models\Proposal;
use App\Models\Research;
use App\Models\ResearchScheme;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Services\EligibilityService;
use App\Services\LecturerEligibilityService;
use App\Services\NotificationService;
use App\Support\AcademicPeriod;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ModernProposalController
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->get('search', '');
        $status = $request->get('status', 'all');
        $year = $request->get('year', '');
        $academicYear = $request->get('academic_year', '');
        $type = (string) $request->get('type', 'research');
        if (! in_array($type, ['research', 'community-service', 'all'], true)) {
            $type = 'research';
        }
        $roleFilter = $request->get('role', 'all');
        $facultyId = $request->get('faculty_id');
        $studyProgramId = $request->get('study_program_id');
        $schemeId = $request->get('scheme_id');
        $submodule = $request->get('submodule', '');

        $queryRelations = ['submitter.identity', 'focusArea', 'researchScheme', 'communityServiceScheme'];
        if ($submodule === 'daily-note') {
            $queryRelations[] = 'budgetItems';
            $queryRelations[] = 'dailyNotes';
        }
        if ($submodule === 'final-report') {
            $queryRelations[] = 'latestFinalReport';
        }

        // "all" = dashboard mode: both research and community service in one list,
        // limited to modules the user is actually allowed to open (module_penelitian
        // / module_pengabdian). Prevents a user who only has one module from seeing
        // the other module's rows through this shared endpoint.
        $query = Proposal::with($queryRelations);

        if ($type === 'all') {
            $allowedTypes = [];
            if ($user->can('module_penelitian')) {
                $allowedTypes[] = Research::class;
            }
            if ($user->can('module_pengabdian')) {
                $allowedTypes[] = CommunityService::class;
            }

            if ($allowedTypes === []) {
                $query->whereRaw('1=0');
            } else {
                $query->whereIn('detailable_type', $allowedTypes);
            }
        } else {
            $moduleAbility = $type === 'research' ? 'module_penelitian' : 'module_pengabdian';
            if (! $user->can($moduleAbility)) {
                $query->whereRaw('1=0');
            } else {
                $query->where('detailable_type', $type === 'research' ? Research::class : CommunityService::class);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('submitter', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('submitter.identity', fn ($i) => $i->where('identity_id', 'like', "%{$search}%"));
            });
        }
        if ($facultyId) {
            $query->whereHas('submitter.identity', fn ($si) => $si->where('faculty_id', $facultyId));
        }
        if ($studyProgramId) {
            $query->whereHas('submitter.identity', fn ($si) => $si->where('study_program_id', $studyProgramId));
        }
        if ($schemeId) {
            if ($type === 'all') {
                $query->where(function ($q) use ($schemeId) {
                    $q->where('research_scheme_id', $schemeId)
                        ->orWhere('community_service_scheme_id', $schemeId);
                });
            } else {
                $query->where($type === 'research' ? 'research_scheme_id' : 'community_service_scheme_id', $schemeId);
            }
        }
        if ($status && $status !== 'all') {
            // Untuk Laporan Akhir, "status" berarti status laporan (progress report),
            // bukan status proposal — paritas dengan tema klasik
            // (lihat App\Livewire\Traits\ReportData::applyStatusFilter()).
            if ($submodule !== 'final-report') {
                $query->where('status', $status);
            }
        }
        if ($year) {
            $query->whereYear('created_at', $year);
        }
        if ($academicYear) {
            // Paritas dengan tema klasik: filter tahun akademik memakai
            // start_year + semester (bukan tahun kalender created_at).
            Proposal::applyAcademicYearFilter($query, $academicYear);
        }

        // Submodule-specific filtering (Perbaikan Usulan, Laporan Akhir, Realisasi Anggaran)
        $statsBase = null;
        if ($submodule === 'revision') {
            $query->with(['reviewers' => function ($q) {
                $q->whereIn('status', ['completed', 'pending']);
            }]);
            $query->where(function ($q) {
                $q->whereIn('status', [ProposalStatus::REVISION_NEEDED->value, ProposalStatus::REVISION_SUBMITTED->value])
                    ->orWhereHas('reviewers', function ($rq) {
                        $rq->whereIn('status', ['completed', 'pending']);
                    });
            });
        } elseif ($submodule === 'final-report') {
            $query->where('status', ProposalStatus::COMPLETED->value);
            // Statistik kartu status dihitung sebelum filter status laporan diterapkan,
            // supaya angka tiap kartu tetap stabil saat filter diganti.
            $statsBase = clone $query;
            $query = $this->applyReportStatusFilter($query, (string) $status);
        } elseif ($submodule === 'daily-note') {
            $query->where('status', ProposalStatus::COMPLETED->value)
                ->has('dailyNotes');
        }

        if ($user->activeHasAnyRole(['admin lppm', 'kepala lppm', 'rektor', 'superadmin'])) {
            // global access
        } elseif ($user->activeHasRole('dekan')) {
            if ($user->identity?->faculty_id) {
                $query->whereHas('submitter.identity', fn ($si) => $si->where('faculty_id', $user->identity->faculty_id));
            } else {
                $query->whereRaw('1=0');
            }
        } else {
            $isReviewerOnly = $user->activeHasRole('reviewer') && ! $user->activeHasAnyRole(['dosen', 'kaprodi', 'dekan']);
            $query->where(function ($q) use ($user, $roleFilter, $isReviewerOnly) {
                if ($isReviewerOnly) {
                    $q->whereHas('reviewers', fn ($r) => $r->where('user_id', $user->id));

                    return;
                }
                if ($roleFilter === 'ketua') {
                    $q->where('submitter_id', $user->id);
                } elseif ($roleFilter === 'anggota') {
                    // Ketua juga tersimpan di pivot proposal_user (role = 'ketua'),
                    // jadi WAJIB filter role agar usulan sendiri tidak ikut tampil.
                    $q->whereHas('teamMembers', fn ($t) => $t->where('user_id', $user->id)
                        ->where('proposal_user.role', 'anggota'));
                } else {
                    $q->where('submitter_id', $user->id)
                        ->orWhereHas('teamMembers', fn ($t) => $t->where('user_id', $user->id))
                        ->orWhere(function ($q2) use ($user) {
                            if ($user->activeHasRole('kaprodi') && $user->identity?->study_program_id) {
                                $q2->whereHas('submitter.identity', fn ($si) => $si->where('study_program_id', $user->identity->study_program_id));
                            }
                        })
                        ->orWhereHas('reviewers', fn ($r) => $r->where('user_id', $user->id));
                }
            });
        }

        // Deterministic order: created_at desc, id as tiebreaker so numbering
        // in the UI stays stable when two rows share the same timestamp.
        $proposals = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15);

        $stats = $statsBase === null ? null : $this->finalReportStatistics($statsBase);

        return response()->json([
            'data' => $proposals->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'focus_area' => $p->focusArea?->name,
                'submitter' => $p->submitter->name,
                'identity_id' => $p->submitter->identity?->identity_id,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'status_color' => $p->status->color(),
                'created_at' => $p->created_at?->format('d M Y'),
                'report_status' => $submodule === 'final-report'
                    ? $this->finalReportStatusValue($p)
                    : null,
                'report_status_label' => $submodule === 'final-report'
                    ? $this->finalReportStatusLabel($p)
                    : null,
                'show_url' => $this->showUrl($submodule, $p),
                'budget_total' => $submodule === 'daily-note'
                    ? (float) $p->budgetItems->where('is_active', true)->sum('total_price')
                    : null,
                'actual_total' => $submodule === 'daily-note'
                    ? (float) $p->dailyNotes->sum('amount')
                    : null,
            ]),
            'meta' => [
                'current_page' => $proposals->currentPage(),
                'last_page' => $proposals->lastPage(),
                'per_page' => $proposals->perPage(),
                'total' => $proposals->total(),
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * Nilai status laporan akhir terbaru (null bila belum ada laporan).
     */
    /**
     * URL halaman detail sesuai sub-modul & modul.
     *
     * Sebelumnya selalu mengarah ke proposal.show, sehingga tautan "Lihat"
     * di halaman revision/final-report/daily-note salah sasaran.
     *
     * Prefix modul diturunkan dari detailable_type proposal, bukan dari
     * parameter `type` request: pada mode "all" (dashboard) satu halaman bisa
     * memuat penelitian dan pengabdian sekaligus (BC-03).
     */
    private function showUrl(string $submodule, Proposal $proposal): string
    {
        $prefix = $proposal->detailable_type === Research::class ? 'research' : 'community-service';
        $suffix = match ($submodule) {
            'daily-note' => 'daily-note.show',
            'final-report' => 'final-report.show',
            'revision' => 'proposal-revision.show',
            default => 'proposal.show',
        };

        return route($prefix.'.'.$suffix, $proposal);
    }

    private function finalReportStatusValue(Proposal $proposal): ?string
    {
        $status = $proposal->latestFinalReport?->status;

        return $status instanceof ReportStatus ? $status->value : null;
    }

    /**
     * Label status laporan akhir terbaru ("Belum Laporan" bila belum ada).
     */
    private function finalReportStatusLabel(Proposal $proposal): string
    {
        $status = $proposal->latestFinalReport?->status;

        return $status instanceof ReportStatus ? $status->label() : 'Belum Laporan';
    }

    /**
     * Filter Laporan Akhir berdasarkan status progress report (reporting_period = final).
     * Paritas perilaku dengan App\Livewire\Traits\ReportData::applyStatusFilter().
     *
     * @param  Builder<Proposal>  $query
     * @return Builder<Proposal>
     */
    private function applyReportStatusFilter(Builder $query, string $status): Builder
    {
        if ($status === '' || $status === 'all') {
            return $query;
        }

        if ($status === 'belum_laporan') {
            return $query->whereDoesntHave('progressReports', fn ($rq) => $rq->where('reporting_period', 'final'));
        }

        $statuses = $status === 'submitted'
            ? [ReportStatus::SUBMITTED->value, ReportStatus::APPROVED_BY_DEKAN->value]
            : [$status];

        return $query->whereHas('progressReports', fn ($rq) => $rq->where('reporting_period', 'final')->whereIn('status', $statuses));
    }

    /**
     * Statistik kartu status Laporan Akhir (Total, Disahkan, Dalam Proses, Belum Laporan).
     *
     * @param  Builder<Proposal>  $base
     * @return array<string, int>
     */
    private function finalReportStatistics(Builder $base): array
    {
        return [
            'total' => (clone $base)->count(),
            'approved' => (clone $base)->whereHas('progressReports', fn ($rq) => $rq->where('reporting_period', 'final')->where('status', ReportStatus::APPROVED->value))->count(),
            'in_review' => (clone $base)->whereHas('progressReports', fn ($rq) => $rq->where('reporting_period', 'final')->whereIn('status', [
                ReportStatus::SUBMITTED->value,
                ReportStatus::APPROVED_BY_DEKAN->value,
            ]))->count(),
            'belum_laporan' => (clone $base)->whereDoesntHave('progressReports', fn ($rq) => $rq->where('reporting_period', 'final'))->count(),
        ];
    }

    public function show(Request $request, string $id)
    {
        $user = Auth::user();
        $proposal = Proposal::with([
            'submitter.identity.faculty',
            'submitter.identity.studyProgram',
            'focusArea',
            'researchScheme',
            'communityServiceScheme',
            'theme',
            'topic',
            'clusterLevel1',
            'clusterLevel2',
            'clusterLevel3',
            'budgetItems.budgetGroup',
            'budgetItems.budgetComponent',
            'teamMembers.identity',
            'reviewers.user',
            'reviewers.scores.criteria',
            'statusLogs.user',
            'outputs',
        ])->find($id);

        if (! $proposal) {
            return response()->json(['message' => 'Proposal tidak ditemukan'], 404);
        }

        // Single source of truth: ProposalPolicy (parity klasik/modern/API)
        Gate::authorize('view', $proposal);

        $isResearch = $proposal->detailable_type === 'App\\Models\\Research';

        return response()->json([
            'id' => $proposal->id,
            'title' => $proposal->title,
            'status' => $proposal->status->value,
            'status_label' => $proposal->status->label(),
            'status_color' => $proposal->status->color(),
            'submitter' => [
                'id' => $proposal->submitter->id,
                'name' => $proposal->submitter->name,
                'identity_id' => $proposal->submitter->identity?->identity_id,
                'faculty' => $proposal->submitter->identity?->faculty?->name,
                'study_program' => $proposal->submitter->identity?->studyProgram?->name,
            ],
            'focus_area' => $proposal->focusArea?->name,
            'scheme' => $isResearch ? $proposal->researchScheme?->name : $proposal->communityServiceScheme?->name,
            'theme' => $proposal->theme?->name,
            'topic' => $proposal->topic?->name,
            'cluster_level1' => $proposal->clusterLevel1?->name,
            'cluster_level2' => $proposal->clusterLevel2?->name,
            'cluster_level3' => $proposal->clusterLevel3?->name,
            'duration_in_years' => $proposal->duration_in_years,
            'start_year' => $proposal->start_year,
            'semester' => $proposal->semester,
            'academic_year' => $proposal->academic_year,
            'needs_budget_adjustment' => (bool) $proposal->needs_budget_adjustment,
            'budget_adjustment_reason' => $proposal->budget_adjustment_reason,
            'summary' => $proposal->summary,
            'asta_cita' => $proposal->asta_cita,
            'contract_number' => $proposal->contract_number,
            'contract_date' => $proposal->contract_date ? Carbon::parse($proposal->contract_date)->format('Y-m-d') : null,
            'created_at' => $proposal->created_at?->format('d M Y'),
            'updated_at' => $proposal->updated_at?->format('d M Y'),
            'detailable_type' => $proposal->detailable_type,
            'can_edit' => $user->can('update', $proposal),
            'can_correct_academic_period' => $user->can('correctAcademicPeriod', $proposal),
            // BC-25: Kepala LPPM memutus usulan REJECTED rekomendasi reviewer di tema modern.
            'can_decide_rejected' => $user->can('decideReviewerRejected', $proposal),
            'can_delete' => $proposal->status->value === 'draft' && $proposal->submitter_id === $user->id,
            'budget_items' => $proposal->budgetItems->map(fn ($bi) => [
                'id' => $bi->id,
                'group' => $bi->group,
                'component' => $bi->component,
                'item_description' => $bi->item_description,
                'volume' => $bi->volume,
                'unit_price' => (float) $bi->unit_price,
                'total_price' => (float) $bi->total_price,
                'is_active' => $bi->is_active,
                'budget_group' => $bi->budgetGroup?->name,
            ]),
            'team_members' => $proposal->teamMembers->map(fn ($tm) => [
                'id' => $tm->id,
                'name' => $tm->name,
                'role' => $tm->pivot->role ?? 'anggota',
                'identity_id' => $tm->identity?->identity_id,
            ]),
            'reviewers' => $proposal->reviewers->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->user->name,
                'status' => $r->status,
                'recommendation' => $r->recommendation,
                // BC-22: rejected is a recommendation dimension, not a final
                // funding rejection — surface the same label as classic UI.
                'recommendation_label' => match ($r->recommendation) {
                    'approved' => 'Disetujui',
                    'revision_needed' => 'Perlu revisi',
                    'rejected' => 'Ditolak (wajib revisi)',
                    default => null,
                },
                'review_notes' => $r->review_notes,
                'completed_at' => $r->completed_at?->format('d M Y H:i'),
                'scores' => $r->scores->map(fn ($s) => [
                    'criteria' => $s->criteria?->criteria,
                    'score' => $s->score,
                    'weight' => (float) $s->weight_snapshot,
                    'value' => (float) $s->value,
                    'acuan' => $s->acuan,
                ]),
            ]),
            'status_logs' => $proposal->statusLogs->map(fn ($sl) => [
                'status_before' => $sl->status_before,
                'status_after' => $sl->status_after,
                'user' => $sl->user?->name,
                'at' => $sl->at?->format('d M Y H:i'),
                'notes' => $sl->notes,
            ]),
            'outputs' => $proposal->outputs->map(fn ($o) => [
                'id' => $o->id,
                'category' => $o->category,
                'type' => $o->type,
                'target_status' => $o->target_status,
            ]),
            'show_url' => $isResearch ? route('research.proposal.show', $proposal) : route('community-service.proposal.show', $proposal),
            'edit_url' => $isResearch ? route('research.proposal.edit', $proposal) : route('community-service.proposal.edit', $proposal),
            'preview_pdf_url' => route('proposals.preview-pdf', $proposal),
            'export_pdf_url' => route('proposals.export-pdf', $proposal),
        ]);
    }

    public function correctAcademicPeriod(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'string', 'in:ganjil,genap'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'budget_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $proposal = Proposal::find($id);
        if (! $proposal) {
            return response()->json(['message' => 'Proposal tidak ditemukan'], 404);
        }

        try {
            $updated = app(CorrectAcademicPeriod::class)(
                $request->user(),
                $proposal,
                $validated['academic_year'],
                $validated['semester'],
                $validated['reason'],
                $validated['budget_reason'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'message' => 'Periode akademik berhasil dikoreksi.',
            'academic_year' => $updated->academic_year,
            'semester' => $updated->semester,
            'start_year' => $updated->start_year,
            'needs_budget_adjustment' => (bool) $updated->needs_budget_adjustment,
        ]);
    }

    public function submit(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        $proposal = Proposal::find($id);
        if (! $proposal) {
            return response()->json(['message' => 'Proposal tidak ditemukan'], 404);
        }
        if ($proposal->submitter_id !== $user->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk mengajukan proposal ini.'], 403);
        }

        $result = app(SubmitProposalAction::class)->execute($proposal);

        $status = $result['success'] ? 200 : 422;

        return response()->json($result, $status);
    }

    public function decide(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user->activeHasAnyRole(['kepala lppm', 'admin lppm', 'superadmin'])) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk keputusan ini.'], 403);
        }

        $proposal = Proposal::find($id);
        if (! $proposal) {
            return response()->json(['message' => 'Proposal tidak ditemukan'], 404);
        }

        // BC-25: REJECTED rekomendasi reviewer diputus Kepala LPPM lewat
        // action khusus (kembalikan untuk perbaikan / tolak final tercatat),
        // bukan ApproveProposalAction generik tanpa cek asal-usul.
        if ($proposal->status === ProposalStatus::REJECTED) {
            $decision = strtolower((string) $request->input('decision', ''));
            $result = app(DecideRejectedProposalAction::class)->execute(
                $user,
                $proposal,
                $decision,
                (string) $request->input('notes', '')
            );

            if ($result['success']) {
                app(NotificationService::class)->notifyFinalDecision(
                    $proposal,
                    $decision,
                    $user,
                    [$proposal->submitter]
                );
            }

            return response()->json($result, $result['success'] ? 200 : 422);
        }

        $decision = (string) $request->input('decision', '');
        $result = app(ApproveProposalAction::class)->execute($proposal, $decision);

        $status = $result['success'] ? 200 : 422;

        return response()->json($result, $status);
    }

    public function availableFilters(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type', 'research');

        $years = Proposal::where('detailable_type', $type === 'research' ? Research::class : CommunityService::class)
            ->pluck('created_at')
            ->map(fn ($date) => $date?->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $schemes = $type === 'research'
            ? ResearchScheme::select('id', 'name')->get()
            : CommunityServiceScheme::select('id', 'name')->get();

        $statuses = collect(ProposalStatus::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ]);

        // Opsi tahun akademik (format "2024/2025") — paritas dengan tema klasik
        // yang memfilter memakai start_year + semester, bukan tahun kalender.
        $academicYears = collect(AcademicPeriod::optionsFromPeriods(
            Proposal::where('detailable_type', $type === 'research' ? Research::class : CommunityService::class)
                ->select('start_year', 'semester')
                ->distinct()
                ->get()
        ))->values();

        // Opsi status laporan akhir (progress report), bukan status proposal.
        $reportStatuses = collect([['value' => 'belum_laporan', 'label' => 'Belum Laporan']])
            ->concat(collect(ReportStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]))
            ->values();

        $faculties = [];
        $studyPrograms = [];
        if ($user->activeHasAnyRole(['admin lppm', 'kepala lppm', 'rektor', 'dekan', 'superadmin'])) {
            $faculties = Faculty::select('id', 'name')->orderBy('name')->get();
            if ($user->activeHasRole('dekan') && $user->identity?->faculty_id) {
                $studyPrograms = StudyProgram::where('faculty_id', $user->identity->faculty_id)->select('id', 'name')->orderBy('name')->get();
            } else {
                $studyPrograms = StudyProgram::select('id', 'name', 'faculty_id')->orderBy('name')->get();
            }
        } elseif ($user->activeHasRole('kaprodi') && $user->identity?->study_program_id) {
            $studyPrograms = StudyProgram::where('id', $user->identity->study_program_id)->select('id', 'name')->get();
        }

        return response()->json([
            'years' => $years,
            'academic_years' => $academicYears,
            'schemes' => $schemes,
            'statuses' => $statuses,
            'report_statuses' => $reportStatuses,
            'faculties' => $faculties,
            'study_programs' => $studyPrograms,
        ]);
    }

    public function eligibility(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type', 'research');
        $svc = app(LecturerEligibilityService::class);
        $eligibility = ['eligible' => true, 'reasons' => []];
        $scheduleInfo = ['research_open' => false, 'research_schemes' => [], 'pkm_open' => false, 'pkm_schemes' => []];
        if ($user && $user->activeHasRole('dosen')) {
            $eligibility = $svc->checkEligibility($user, $type);
            $scheduleInfo = $svc->getScheduleStatus($user);
        }
        $eligibilityService = app(EligibilityService::class);
        $canCreate = [];
        try {
            $canCreate = $eligibilityService->canCreateProposal($user, $type);
        } catch (\Throwable $e) {
            $canCreate = ['can_create' => false];
        }
        $isWithinSchedule = false;
        $startDate = Setting::where('key', ($type === 'research' ? 'research' : 'community_service').'_proposal_start_date')->value('value');
        $endDate = Setting::where('key', ($type === 'research' ? 'research' : 'community_service').'_proposal_end_date')->value('value');
        $isWithinSchedule = LecturerEligibilityService::isWithinSchedule($startDate, $endDate);

        return response()->json([
            'eligible' => $eligibility['eligible'] ?? true,
            'reasons' => $eligibility['reasons'] ?? [],
            'schedule_open' => $isWithinSchedule,
            'schedule_start' => $startDate,
            'schedule_end' => $endDate,
            'schemes' => $type === 'research' ? ($scheduleInfo['research_schemes'] ?? []) : ($scheduleInfo['pkm_schemes'] ?? []),
            'can_create' => $canCreate['can_create'] ?? false,
            'quota_tooltip' => $canCreate['quota_info'] ?? null,
        ]);
    }
}
