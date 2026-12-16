{{-- Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager --}}
<div>
    <div class="page-header d-print-none mb-3">
        <div class="container-xl">
            <div class="align-items-center row g-2">
                <div class="col">
                    <h2 class="page-title text-primary fw-bold">
                        Laporan Penugasan & Reviewer
                    </h2>
                    <div class="text-muted mt-1">
                        Rekapitulasi beban penugasan, status review, dan rincian komponen penilaian usulan dosen.
                    </div>
                </div>
                <div class="col-auto ms-auto d-flex gap-2">
                    <a href="{{ route('reports.reviewer.pdf', ['period' => $yearFilter, 'semester' => $semesterFilter, 'type' => $typeFilter, 'search' => $search, 'status' => $statusFilter, 'faculty_id' => $facultyFilter, 'study_program_id' => $studyProgramFilter, 'recommendation' => $recommendationFilter, 'preview' => 1]) }}" 
                       class="btn btn-outline-danger d-flex align-items-center gap-1 shadow-sm" target="_blank">
                        
                        <span>Tinjau PDF</span>
                    </a>
                    <a href="{{ route('reports.reviewer.pdf', ['period' => $yearFilter, 'semester' => $semesterFilter, 'type' => $typeFilter, 'search' => $search, 'status' => $statusFilter, 'faculty_id' => $facultyFilter, 'study_program_id' => $studyProgramFilter, 'recommendation' => $recommendationFilter]) }}" 
                       class="btn btn-danger d-flex align-items-center gap-1 shadow-sm" target="_blank">
                        
                        <span>Unduh PDF</span>
                    </a>
                    <a href="{{ route('reports.reviewer.excel', ['period' => $yearFilter, 'semester' => $semesterFilter, 'type' => $typeFilter, 'search' => $search, 'status' => $statusFilter, 'faculty_id' => $facultyFilter, 'study_program_id' => $studyProgramFilter, 'recommendation' => $recommendationFilter]) }}" 
                       class="btn btn-success d-flex align-items-center gap-1 shadow-sm">
                        
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </div>

            <!-- Workflow Status Banner -->
            @php $report = $this->institutionalReport; @endphp
            <div class="mt-3">
                <div class="card bg-primary-lt border-0 shadow-sm overflow-hidden">
                    <div class="card-body py-2 px-3">
                        <div class="row align-items-center g-3">
                            <div class="col">
                                <div class="d-flex align-items-center gap-2">
                                    
                                    <div>
                                        <span class="fw-bold">Status Pelaporan Institutional:</span>
                                        @if($report)
                                            <x-tabler.badge :color="$report->status->color()" class="ms-1">{{ $report->status->label() }}</x-tabler.badge>
                                            <small class="text-muted ms-2">
                                                @if($report->status->value === 'submitted')
                                                    Diajukan oleh {{ $report->submitter->name }} pada {{ $report->submitted_at->translatedFormat('d M Y H:i') }}
                                                @elseif($report->status->value === 'approved')
                                                    Disetujui oleh {{ $report->approver->name ?? '-' }} pada {{ $report->approved_at?->translatedFormat('d M Y H:i') }}
                                                @endif
                                            </small>
                                        @else
                                            <span class="badge bg-secondary-lt ms-1">Belum Diajukan</span>
                                            <small class="text-muted ms-2">Laporan untuk tahun {{ $yearFilter }} belum diserahkan secara formal ke Rektor.</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-auto">
                                @if(active_role_is('kepala lppm'))
                                    @if(!$report || $report->status->value === 'rejected')
                                        <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" 
                                                wire:click="submitToRektor"
                                                wire:confirm="Anda akan mengajukan laporan penugasan reviewer tahun {{ $yearFilter }} secara formal kepada Rektor. Lanjutkan?">
                                             Ajukan ke Rektor
                                        </button>
                                    @elseif($report->status->value === 'submitted')
                                        <button class="btn btn-ghost-danger btn-sm" wire:click="resetReport" wire:confirm="Batalkan pengajuan laporan ini?">
                                             Reset Pengajuan
                                        </button>
                                    @endif
                                @elseif(active_role_is('rektor') && $report && $report->status->value === 'submitted')
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="text" class="form-control form-control-sm" placeholder="Catatan perbaikan..." wire:model="approvalNotes">
                                        <button class="btn btn-danger btn-sm" wire:click="rejectReport" wire:confirm="Kembalikan laporan ini ke Kepala LPPM?">
                                            Tolak
                                        </button>
                                        <button class="btn btn-success btn-sm" wire:click="approveReport" wire:confirm="Setujui laporan ini secara formal?">
                                            Setujui
                                        </button>
                                    </div>
                                @endif
                                
                                @if($report && $report->status->value === 'approved')
                                    <a href="{{ route('reports.monitoring') }}" class="btn btn-ghost-primary btn-sm" wire:navigate>
                                         Cek TTD Barcode
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Metrics Cards Section -->
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-3">
            <div class="card card-sm border-0 shadow-sm glass-card" style="border-left: 4px solid #206bc4 !important;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-primary text-white avatar shadow-sm border-0">
                                
                            </span>
                        </div>
                        <div class="col">
                            <div class="subheader text-muted fw-bold">Total Usulan</div>
                            <div class="h2 mb-0 fw-bold">{{ $this->summaryStats['total_proposals'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-sm border-0 shadow-sm glass-card" style="border-left: 4px solid #f59f00 !important;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-warning text-white avatar shadow-sm border-0">
                                
                            </span>
                        </div>
                        <div class="col">
                            <div class="subheader text-muted fw-bold">Terplot Reviewer</div>
                            <div class="h2 mb-0 fw-bold">{{ $this->summaryStats['assigned'] }} <span class="small text-muted font-weight-normal">/ {{ $this->summaryStats['total_proposals'] }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-sm border-0 shadow-sm glass-card" style="border-left: 4px solid #0ca678 !important;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-teal text-white avatar shadow-sm border-0">
                                
                            </span>
                        </div>
                        <div class="col">
                            <div class="subheader text-muted fw-bold">Review Selesai</div>
                            <div class="h2 mb-0 fw-bold">{{ $this->summaryStats['progress_percent'] }}%</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-sm border-0 shadow-sm glass-card" style="border-left: 4px solid #ae3ec9 !important;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-purple text-white avatar shadow-sm border-0">
                                
                            </span>
                        </div>
                        <div class="col">
                            <div class="subheader text-muted fw-bold">Rata-rata Skor</div>
                            <div class="h2 mb-0 fw-bold">{{ $this->summaryStats['avg_score'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation & Filter Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Tabs -->
                <ul class="nav nav-tabs border-0 gap-1" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link border-0 px-3 py-2 fw-bold d-flex align-items-center gap-1 {{ $activeTab === 'assignment' ? 'active text-primary bg-light' : 'text-muted' }}" 
                                wire:click="$set('activeTab', 'assignment')">
                             Ikhtisar Penugasan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link border-0 px-3 py-2 fw-bold d-flex align-items-center gap-1 {{ $activeTab === 'workload' ? 'active text-primary bg-light' : 'text-muted' }}" 
                                wire:click="$set('activeTab', 'workload')">
                             Beban Kerja Reviewer
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link border-0 px-3 py-2 fw-bold d-flex align-items-center gap-1 {{ $activeTab === 'scoring' ? 'active text-primary bg-light' : 'text-muted' }}" 
                                wire:click="$set('activeTab', 'scoring')">
                             Rekap Nilai Penilaian
                        </button>
                    </li>
                </ul>

                <!-- Filter Controls -->
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1 flex-md-grow-0">
                    <div class="input-icon flex-grow-1">
                        <span class="input-icon-addon">
                            
                        </span>
                        <input type="text" class="form-control" placeholder="Cari dosen / judul..." wire:model.live.debounce.350ms="search">
                    </div>
                    <select class="form-select w-auto" wire:model.live="typeFilter" aria-label="Filter jenis usulan">
                        <option value="all">Semua Jenis</option>
                        <option value="research">Penelitian</option>
                        <option value="community_service">PKM</option>
                    </select>
                    <select class="form-select w-auto" wire:model.live="yearFilter" aria-label="Filter tahun akademik">
                        @foreach ($this->availableYears as $year)
                            <option value="{{ $year }}">Tahun: {{ $year }}</option>
                        @endforeach
                    </select>
                    <select class="form-select w-auto" wire:model.live="semesterFilter" aria-label="Filter semester">
                        <option value="all">Semua Semester</option>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                    <select class="form-select w-auto" wire:model.live="statusFilter" aria-label="Filter status usulan">
                        <option value="all">Semua Status</option>
                        @foreach ($this->statusOptions as $option)
                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    <select class="form-select w-auto" wire:model.live="facultyFilter" aria-label="Filter fakultas pengusul">
                        <option value="all">Semua Fakultas</option>
                        @foreach ($this->faculties as $faculty)
                            <option value="{{ $faculty->id }}">{{ $faculty->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select w-auto" wire:model.live="studyProgramFilter" aria-label="Filter program studi pengusul">
                        <option value="all">Semua Prodi</option>
                        @foreach ($this->studyPrograms as $program)
                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select w-auto" wire:model.live="recommendationFilter" aria-label="Filter hasil rekomendasi reviewer" title="Hasil rekomendasi reviewer ronde terakhir">
                        <option value="all">Semua Hasil Reviewer</option>
                        <option value="approved">Disetujui reviewer</option>
                        <option value="revision_needed">Perlu revisi (reviewer)</option>
                        <option value="rejected">Ditolak reviewer (wajib revisi)</option>
                    </select>
                    @if ($search || $typeFilter !== 'all' || $statusFilter !== 'all' || $facultyFilter !== 'all' || $studyProgramFilter !== 'all' || $recommendationFilter !== 'all' || $semesterFilter !== 'all')
                        <button class="btn btn-ghost-danger p-2" wire:click="resetFilters" title="Reset filter"><i class="ti ti-refresh me-1" aria-hidden="true"></i>
                            
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Data Tables Container -->
    <div class="card border-0 shadow-sm overflow-hidden">
        @if ($activeTab === 'assignment')
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover table-borderless">
                    <thead class="bg-light-lt">
                        <tr>
                            <th class="ps-4">Judul & Pengaju</th>
                            <th>Jenis Usulan</th>
                            <th>Skema</th>
                            <th>Reviewer Terpilih</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->proposals as $proposal)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-wrap lh-base">{{ $proposal->title }}</div>
                                    <div class="small text-muted mt-1 d-flex align-items-center">
                                        <x-user-avatar :user="$proposal->submitter" size="avatar-xs" class="me-2 border-0" />
                                        {{ $proposal->submitter->name }} ({{ $proposal->submitter->identity->faculty->name ?? '-' }})
                                    </div>
                                </td>
                                <td>
                                    @if ($proposal->detailable_type === 'App\Models\Research')
                                        <span class="badge bg-blue-lt fw-normal">Penelitian</span>
                                    @else
                                        <span class="badge bg-teal-lt fw-normal">PKM</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted small">{{ $proposal->researchScheme->name ?? $proposal->communityServiceScheme->name ?? '-' }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        @forelse ($proposal->reviewers as $rev)
                                            <div class="d-flex align-items-center small">
                                                
                                                <span class="fw-medium">{{ $rev->user->name }}</span>
                                            </div>
                                        @empty
                                            <span class="text-danger small fw-medium">Belum ada reviewer</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-center">
                                    @php
                                        $reqReviewers = (int) \App\Models\Setting::get('reviewer_count_required', 1);
                                    @endphp
                                    @if ($proposal->reviewers->count() === 0)
                                        <span class="badge bg-danger-lt">Belum Diplot</span>
                                    @elseif ($proposal->reviewers->count() < $reqReviewers)
                                        <span class="badge bg-warning-lt">Kurang {{ $reqReviewers - $proposal->reviewers->count() }} Reviewer</span>
                                    @else
                                        <span class="badge bg-success-lt">Lengkap</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <div class="empty">
                                        <p class="empty-title">Tidak ada data penugasan ditemukan</p>
                                        <p class="empty-subtitle">Coba sesuaikan filter pencarian atau tahun anggaran Anda.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent border-0 py-3">
                {{ $this->proposals->links() }}
            </div>

        @elseif ($activeTab === 'workload')
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover table-borderless">
                    <thead class="bg-light-lt">
                        <tr>
                            <th class="ps-4">Nama Reviewer</th>
                            <th>Fakultas / Instansi</th>
                            <th class="text-center">Total Penugasan</th>
                            <th class="text-center">Tinjauan Selesai</th>
                            <th class="text-center">Tinjauan Pending</th>
                            <th>Beban Kerja</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->reviewersWorkload as $rev)
                            <tr>
                                <td class="ps-4 fw-bold">
                                    {{ $rev->name }}
                                </td>
                                <td>
                                    <span class="text-muted">{{ $rev->identity->faculty->name ?? '-' }}</span>
                                </td>
                                <td class="text-center fw-bold">{{ $rev->total_assigned }}</td>
                                <td class="text-center text-success fw-bold">{{ $rev->completed_count }}</td>
                                <td class="text-center text-warning fw-bold">{{ $rev->pending_count }}</td>
                                <td class="pe-4" style="width: 250px;">
                                    @php
                                        $percentage = $rev->total_assigned > 0 ? round(($rev->completed_count / $rev->total_assigned) * 100) : 0;
                                        $barColor = $percentage === 100 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger');
                                    @endphp
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress progress-sm flex-grow-1 shadow-none rounded-pill" style="height: 6px;">
                                            <div class="progress-bar {{ $barColor }}" style="width: {{ $percentage }}%" role="progressbar"></div>
                                        </div>
                                        <span class="small fw-bold text-muted">{{ $percentage }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <p class="empty-title">Tidak ada reviewer terdaftar</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif ($activeTab === 'scoring')
            @php
                $requiredReviewers = (int) \App\Models\Setting::get('reviewer_count_required', 1);
            @endphp
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover table-borderless">
                    <thead class="bg-light-lt">
                        <tr>
                            <th class="ps-4">Judul & Dosen Pengaju</th>
                            @for ($i = 0; $i < $requiredReviewers; $i++)
                                <th class="text-center">Skor Rev {{ $i + 1 }}</th>
                            @endfor
                            <th class="text-center">Nilai Rata-rata</th>
                            <th class="text-center">Status Review</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->proposals as $proposal)
                            @php
                                // Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager
                                $reviewersList = $proposal->reviewers;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-wrap lh-base">{{ $proposal->title }}</div>
                                    <div class="small text-muted mt-1">
                                        <span class="fw-medium text-dark">{{ $proposal->submitter->name }}</span> ({{ $proposal->submitter->identity->faculty->name ?? '-' }} · {{ $proposal->submitter->identity->studyProgram->name ?? '-' }})
                                    </div>
                                </td>
                                @for ($i = 0; $i < $requiredReviewers; $i++)
                                    @php
                                        $r = $reviewersList[$i] ?? null;
                                        $rScore = $r && $r->isCompleted() ? ($r->latestLog()->total_score ?? '-') : '-';
                                    @endphp
                                    <td class="text-center font-monospace">{{ $rScore }}</td>
                                @endfor
                                <td class="text-center font-monospace fw-bold text-primary">
                                    {{ $proposal->score ?? '-' }}
                                </td>
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        @if (in_array($proposal->status, [\App\Enums\ProposalStatus::REVIEWED, \App\Enums\ProposalStatus::REVISION_NEEDED]))
                                            <span class="badge bg-success-lt">Selesai Direview</span>
                                        @elseif ($proposal->status === \App\Enums\ProposalStatus::UNDER_REVIEW)
                                            <span class="badge bg-warning-lt">Proses Review</span>
                                        @else
                                            <span class="badge bg-secondary-lt">{{ $proposal->status->label() }}</span>
                                        @endif
                                        {{-- BC-22: dimensi rekomendasi reviewer ronde terakhir — "rejected" bukan penolakan final --}}
                                        @php
                                            $completedReviewers = $proposal->reviewers->filter(
                                                fn ($r) => ($r->status instanceof \BackedEnum ? $r->status->value : $r->status) === 'completed'
                                            );
                                            $latestRound = $completedReviewers->max('round');
                                            $latestRecommendations = $completedReviewers->where('round', $latestRound)->pluck('recommendation')->filter();
                                        @endphp
                                        @if ($latestRecommendations->contains('rejected'))
                                            <span class="badge bg-warning-lt" title="Usulan dikembalikan untuk perbaikan sesuai masukan reviewer; bukan penolakan final dan tetap dapat didanai setelah perbaikan disetujui Kepala LPPM">Ditolak reviewer — wajib revisi</span>
                                        @elseif ($latestRecommendations->contains('revision_needed'))
                                            <span class="badge bg-warning-lt">Perlu revisi (reviewer)</span>
                                        @elseif ($latestRecommendations->isNotEmpty())
                                            <span class="badge bg-success-lt">Disetujui reviewer</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center pe-4">
                                    <button class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm" 
                                            wire:click="selectProposal('{{ $proposal->id }}')" 
                                            data-bs-toggle="modal" data-bs-target="#modal-detail-skor">
                                         Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <div class="empty">
                                        <p class="empty-title">Tidak ada data rekapitulasi nilai</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-transparent border-0 py-3">
                {{ $this->proposals->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Skor Component Kriteria -->
    <div class="modal modal-blur fade" id="modal-detail-skor" tabindex="-1" role="dialog" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"> Rincian Komponen Nilai Kriteria</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" wire:click="selectProposal(null)"></button>
                </div>
                <div class="modal-body py-3">
                    @if ($selectedProposal)
                        <div class="mb-3 border-bottom pb-2">
                            <h4 class="fw-bold text-dark mb-1">{{ $selectedProposal->title }}</h4>
                            <p class="text-muted small mb-0">
                                Dosen Pengaju: <span class="fw-bold text-dark">{{ $selectedProposal->submitter->name }}</span> | 
                                Fakultas: <span class="fw-bold text-dark">{{ $selectedProposal->submitter->identity->faculty->name ?? '-' }}</span>
                            </p>
                        </div>

                        <!-- Reviewers scoring grid -->
                        @foreach ($selectedProposal->reviewers as $index => $reviewer)
                            <div class="card border border-light shadow-sm mb-3">
                                <div class="card-header bg-light py-2">
                                    <h4 class="card-title fw-bold mb-0 text-primary">
                                         Reviewer {{ $index + 1 }}: {{ $reviewer->user->name }}
                                    </h4>
                                    <div class="ms-auto small">
                                        Status: 
                                        @if ($reviewer->isCompleted())
                                            <span class="badge bg-success-lt font-weight-normal">Selesai</span>
                                        @else
                                            <span class="badge bg-warning-lt font-weight-normal">Dalam Proses</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-vcenter card-table table-borderless">
                                        <thead>
                                            <tr class="text-muted small">
                                                <th class="ps-3">Kriteria Penilaian</th>
                                                <th class="text-center">Bobot</th>
                                                <th class="text-center">Skor (1-100)</th>
                                                <th class="text-center">Nilai Terbobot</th>
                                                <th class="pe-3">Catatan / Acuan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $calculatedTotal = 0; @endphp
                                            @forelse ($reviewer->scores as $score)
                                                @php
                                                    $weighted = ($score->score * $score->weight_snapshot) / 100;
                                                    $calculatedTotal += $weighted;
                                                @endphp
                                                <tr class="border-bottom-0">
                                                    <td class="ps-3 fw-medium">
                                                        {{ $score->criteria->criteria }}
                                                        <div class="small text-muted text-wrap font-weight-normal mt-0.5">{{ $score->criteria->description }}</div>
                                                    </td>
                                                    <td class="text-center">{{ $score->weight_snapshot }}%</td>
                                                    <td class="text-center font-monospace">{{ $score->score ?? '-' }}</td>
                                                    <td class="text-center font-monospace fw-bold text-dark">{{ number_format($weighted, 2) }}</td>
                                                    <td class="pe-3 text-muted small text-wrap" style="max-width: 200px;">
                                                        {{ $score->acuan ?: '-' }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center py-3 text-muted small">Belum ada skor kriteria diisi.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        @if ($reviewer->scores->count() > 0)
                                            <tfoot class="bg-light-lt fw-bold border-top">
                                                <tr>
                                                    <td class="ps-3">Total Nilai Akhir</td>
                                                    <td class="text-center">100%</td>
                                                    <td colspan="2" class="text-center font-monospace text-primary h3 mb-0">{{ number_format($calculatedTotal, 2) }}</td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>
                                <div class="card-footer bg-transparent py-2 border-top">
                                    <div class="small text-muted">
                                        <strong>Rekomendasi Reviewer:</strong>
                                        <span class="badge {{ $reviewer->recommendation === 'approved' ? 'bg-success-lt' : 'bg-warning-lt' }}">{{ match ($reviewer->recommendation) {
                                            'approved' => 'Disetujui',
                                            'revision_needed' => 'Perlu Revisi',
                                            'rejected' => 'Ditolak (wajib revisi)',
                                            default => '-',
                                        } }}</span>
                                    </div>
                                    @if ($reviewer->review_notes)
                                        <div class="small text-muted mt-1">
                                            <strong>Catatan Reviewer:</strong> 
                                            <p class="mb-0 text-dark italic">{{ $reviewer->review_notes }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-5 text-muted">
                            <span class="spinner-border spinner-border-sm me-2" role="status"></span> Memuat data rincian...
                        </div>
                    @endif
                </div>
                <div class="modal-footer bg-light-lt">
                    <button type="button" class="btn btn-secondary shadow-sm" data-bs-dismiss="modal" wire:click="selectProposal(null)">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
