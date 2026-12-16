<x-slot:title>{{ $proposal->title }}</x-slot:title>
<x-slot:pageTitle>{{ $proposal->title }}</x-slot:pageTitle>
<x-slot:pageSubtitle>Detail Revisi Proposal Pengabdian Masyarakat</x-slot:pageSubtitle>
<x-slot:pageActions>
    <div class="btn-list">
        <a href="{{ route('community-service.proposal-revision.index') }}" class="btn-outline-secondary btn"
            wire:navigate.hover>
            
            Kembali
        </a>
    </div>
</x-slot:pageActions>

<div class="row">
    <div class="col-md-12">
        <x-tabler.alert />
    </div>

    @php
        $latestRevisionLog = $proposal->statusLogs()
            ->where('status_after', \App\Enums\ProposalStatus::REVISION_NEEDED)
            ->latest('at')
            ->first();
        $completedReviewers = $proposal->reviewers->where('status', 'completed');
        $hasRevisionNeeded = $completedReviewers->contains('recommendation', 'revision_needed');
        $hasRejected       = $completedReviewers->contains('recommendation', 'rejected');
        $allApproved       = $completedReviewers->isNotEmpty() && !$hasRevisionNeeded && !$hasRejected;
    @endphp

    {{-- Banner Mode Hanya Lihat jika Jadwal Tutup atau Tidak Memiliki Akses Edit --}}
    @if (!$this->canEdit())
        <div class="col-md-12 mb-3">
            <div class="alert alert-important alert-info shadow-sm border-0">
                <div class="d-flex align-items-center">
                    
                    <div>
                        <h4 class="alert-title mb-0">Mode Hanya Lihat (Read-Only)</h4>
                        <div class="text-secondary small mt-1">
                            Masa perbaikan usulan saat ini telah ditutup atau Anda tidak memiliki akses ubah. Dokumen usulan dan rincian RAB tetap dapat ditinjau.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- BC-22 (§3 langkah 2): jendela revisi + sisa hari --}}
    @php
        $revisionWindow = $revisionWindow ?? [];
    @endphp
    <div class="col-md-12 mb-3">
        <div class="alert {{ ($revisionWindow['is_open'] ?? true) ? 'alert-success' : 'alert-warning' }} shadow-sm border-0">
            <div>
                <h4 class="alert-title mb-0">Jendela Perbaikan Usulan</h4>
                <div class="text-secondary small mt-1">
                    @if (!($revisionWindow['has_schedule'] ?? false))
                        Masa perbaikan tidak dibatasi jadwal oleh Admin LPPM. Anda tetap dapat memperbaiki dan mengajukan ulang usulan selama berstatus “Perlu Revisi”.
                    @elseif ($revisionWindow['is_open'] ?? false)
                        Perbaikan dibuka {{ ($revisionWindow['start'] ?? null)?->format('d F Y') ?? 'sejak awal' }}
                        s.d. {{ ($revisionWindow['end'] ?? null)?->format('d F Y H:i') ?? 'tanpa batas akhir' }}.
                        @if (($revisionWindow['remaining_days'] ?? null) !== null)
                            Sisa waktu perbaikan: ±{{ $revisionWindow['remaining_days'] }} hari.
                        @endif
                        Unggah PDF substansi baru beserta RAB yang diperbaiki, simpan sebagai draf, lalu klik Ajukan Revisi.
                    @elseif ($revisionWindow['not_started'] ?? false)
                        Perbaikan belum dibuka — jadwal: {{ ($revisionWindow['start'] ?? null)?->format('d F Y') ?? '-' }} s.d. {{ ($revisionWindow['end'] ?? null)?->format('d F Y H:i') ?? '-' }}. Silakan hubungi Admin LPPM bila perlu percepatan.
                    @else
                        Masa perbaikan telah ditutup pada {{ ($revisionWindow['end'] ?? null)?->format('d F Y H:i') ?? '-' }}. Halaman ini hanya untuk meninjau; hubungi Admin LPPM untuk perpanjangan masa perbaikan.
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Catatan Kepala LPPM --}}
    @if ($latestRevisionLog && $latestRevisionLog->notes)
        <div class="col-md-12 mb-3">
            <div class="alert alert-important alert-warning shadow-sm border-0">
                <div class="d-flex align-items-start">
                    
                    <div>
                        <h4 class="alert-title fw-bold">Catatan Perbaikan dari Kepala LPPM:</h4>
                        <div class="text-secondary small mt-1" style="white-space: pre-wrap; font-size: 10.5pt; color: #495057 !important;">
                            {{ $latestRevisionLog->notes }}
                        </div>
                        <small class="text-muted d-block mt-2" style="font-size: 8pt;">Ditulis oleh: {{ $latestRevisionLog->user?->name ?? 'Kepala LPPM' }} pada {{ $latestRevisionLog->at->format('d M Y H:i') }}</small>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Ringkasan Rekomendasi Reviewer --}}
    @if ($completedReviewers->isNotEmpty())
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-header">
                    <h3 class="card-title">
                        
                        Ringkasan Rekomendasi Reviewer
                    </h3>
                </div>
                <div class="card-body">
                    @if ($allApproved)
                        <div class="alert alert-success mb-3 py-2">
                            
                            <strong>Semua reviewer menyetujui usulan Anda.</strong>
                            Baca catatan reviewer di bawah, lalu klik <strong>"Kirim Perbaikan"</strong> untuk mengajukan ke Kepala LPPM.
                            Upload dokumen PDF baru bersifat <strong>opsional</strong> jika tidak ada perubahan substansi.
                        </div>
                    @elseif ($hasRejected)
                        <div class="alert alert-warning mb-3 py-2">
                            
                            <strong>Rekomendasi reviewer: belum layak dalam bentuk saat ini.</strong>
                            Ini <strong>bukan penolakan final</strong>. Sesuai aturan kampus, usulan tetap dapat didanai setelah Anda
                            memperbaiki sesuai catatan reviewer dan perbaikan disetujui Kepala LPPM. Baca catatan reviewer,
                            unggah dokumen PDF baru beserta RAB yang diperbaiki, lalu kirim perbaikan secara eksplisit.
                        </div>
                    @else
                        <div class="alert alert-warning mb-3 py-2">
                            
                            <strong>Ada reviewer yang meminta revisi.</strong>
                            Lakukan perbaikan sesuai catatan reviewer, upload dokumen PDF baru, lalu kirim ulang ke Kepala LPPM.
                        </div>
                    @endif

                    <div class="row g-2">
                        @foreach ($completedReviewers as $idx => $reviewer)
                            <div class="col-md-4">
                                <div class="card border h-100">
                                    <div class="card-body py-2 px-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center">
                                                @php
                                                    $isOwnerOrMember = $proposal->submitter_id === auth()->id() || $proposal->teamMembers->contains('id', auth()->id());
                                                    $canSeeIdentity = !$isOwnerOrMember && active_has_any_role(['admin lppm','kepala lppm','dekan','reviewer']);
                                                @endphp
                                                
                                                <span class="fw-semibold small">
                                                    {{ $canSeeIdentity ? ($reviewer->user?->name ?? 'Reviewer') : 'Pereview #'.($idx+1) }}
                                                </span>
                                            </div>
                                            @php
                                                $recColor = match($reviewer->recommendation) {
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    default    => 'warning',
                                                };
                                                $recLabel = match($reviewer->recommendation) {
                                                    'approved' => 'Disetujui',
                                                    'rejected' => 'Ditolak (wajib revisi)',
                                                    default    => 'Perlu Revisi',
                                                };
                                            @endphp
                                            <x-tabler.badge :color="$recColor" class="small">{{ $recLabel }}</x-tabler.badge>
                                        </div>
                                        @if ($reviewer->review_notes)
                                            <div class="mt-2 text-muted small" style="white-space: pre-wrap; font-size: 9pt; border-left: 3px solid var(--tblr-{{ $recColor }}); padding-left: 8px;">
                                                {{ Str::limit($reviewer->review_notes, 120) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Steps Indicator -->
    <div class="mb-3 col-md-12">
        <div class="card">
            <div class="card-body">
                <ul class="my-4 steps steps-green steps-counter">
                    <li class="step-item {{ $currentStep === 1 ? 'active' : '' }}">
                        <a href="#" wire:click.prevent="setStep(1)" class="text-decoration-none">Substansi
                            Usulan</a>
                    </li>
                    <li class="step-item {{ $currentStep === 2 ? 'active' : '' }}">
                        <a href="#" wire:click.prevent="setStep(2)" class="text-decoration-none">RAB</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Content Sections -->
    <div class="col-md-12">
        <!-- Section 1: Substansi Usulan -->
        @if ($currentStep === 1)
            <div id="section-substansi">
            <!-- Basic Info Card -->
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">Informasi Dasar</h3>
                </div>
                <div class="card-body">
                    <div class="mb-3 row">
                        <div class="col-md-6">
                            <label class="form-label">Judul</label>
                            <p class="text-reset">{{ $proposal->title }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <p>
                                <x-tabler.badge :color="$proposal->status->color()" class="fw-normal">
                                    {{ $proposal->status->label() }}
                                </x-tabler.badge>
                            </p>
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <div class="col-md-3">
                            <label class="form-label">Author</label>
                            <p class="text-reset">{{ $proposal->submitter?->name }}</p>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label {{ $this->canEdit() ? 'required' : '' }}">Skema
                                Pengabdian</label>
                            @if ($this->canEdit())
                                <select wire:model="communityServiceSchemeId" class="form-select form-select-sm @error('communityServiceSchemeId') is-invalid @enderror">
                                    <option value="">Pilih Skema</option>
                                    @foreach ($this->communityServiceSchemes as $scheme)
                                        <option value="{{ $scheme->id }}">{{ $scheme->name }}</option>
                                    @endforeach
                                </select>
                                @error('communityServiceSchemeId')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @else
                                <p class="text-reset">{{ $proposal->communityServiceScheme?->name ?? '—' }}</p>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <label class="form-label {{ $this->canEdit() ? 'required' : '' }}">Tahun Akademik</label>
                            @if ($this->canEdit())
                                <select wire:model="form.academic_year" class="form-select form-select-sm @error('form.academic_year') is-invalid @enderror">
                                    <option value="">Pilih Tahun Akademik</option>
                                    @foreach ($form->academicYearOptions() as $academicYearOption)
                                        <option value="{{ $academicYearOption }}">{{ $academicYearOption }}</option>
                                    @endforeach
                                </select>
                                @error('form.academic_year')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @else
                                <p class="text-reset">{{ $proposal->academic_year ?? '—' }}</p>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <label class="form-label {{ $this->canEdit() ? 'required' : '' }}">Semester</label>
                            @if ($this->canEdit())
                                <select wire:model="form.semester" class="form-select form-select-sm @error('form.semester') is-invalid @enderror">
                                    <option value="">Pilih Semester</option>
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                </select>
                                @error('form.semester')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @else
                                <p class="text-reset">{{ ucfirst($proposal->semester) ?? '—' }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @include('livewire.proposals.components.identitas-usulan-detail', [
                'proposal' => $proposal,
                'type' => 'community-service',
                'mode' => 'revision',
            ])

            <!-- Partner/Mitra Card -->
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">1.1 Mitra Pengabdian</h3>
                    @if ($this->canEdit())
                        <div class="card-actions">
                            <x-tabler.badge color="info">
                                
                                Dapat Diedit
                            </x-tabler.badge>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @php $communityService = $proposal->detailable; @endphp

                    @if ($this->canEdit())
                        <div class="mb-3">
                            <label class="form-label required">
                                
                                Pilih Mitra
                            </label>
                            <select wire:model="partnerId" class="form-select @error('partnerId') is-invalid @enderror">
                                <option value="">Pilih Mitra</option>
                                @foreach ($this->partners as $partner)
                                    <option value="{{ $partner->id }}">
                                        {{ $partner->name }}
                                        @if ($partner->institution)
                                            - {{ $partner->institution }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('partnerId')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if ($partnerId)
                                @php
                                    $selectedPartner = $this->partners->firstWhere('id', $partnerId);
                                @endphp
                                @if ($selectedPartner)
                                    <div class="mt-2">
                                        <small class="text-muted form-hint">
                                            @if ($selectedPartner->email)
                                                
                                                {{ $selectedPartner->email }}
                                            @endif
                                            @if ($selectedPartner->country)
                                                
                                                {{ $selectedPartner->country }}
                                            @endif
                                        </small>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Mitra</label>
                            @if ($communityService?->partner)
                                <p class="text-reset fw-bold">{{ $communityService->partner->name }}</p>
                                @if ($communityService->partner->institution)
                                    <p class="mb-1 text-muted">
                                        
                                        {{ $communityService->partner->institution }}
                                    </p>
                                @endif
                                @if ($communityService->partner->email)
                                    <p class="mb-1 text-muted">
                                        
                                        {{ $communityService->partner->email }}
                                    </p>
                                @endif
                                @if ($communityService->partner->country)
                                    <p class="mb-0 text-muted">
                                        
                                        {{ $communityService->partner->country }}
                                    </p>
                                @endif
                            @else
                                <p class="text-reset">—</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Partner Issue Summary Card -->
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">1.2 Ringkasan Masalah Mitra</h3>
                    @if ($this->canEdit())
                        <div class="card-actions">
                            <x-tabler.badge color="info">
                                
                                Dapat Diedit
                            </x-tabler.badge>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @if ($this->canEdit())
                        <div class="mb-3">
                            <label class="form-label required">
                                
                                Ringkasan Masalah Mitra
                            </label>
                            <textarea wire:model="partnerIssueSummary" rows="6"
                                class="form-control @error('partnerIssueSummary') is-invalid @enderror"
                                placeholder="Jelaskan permasalahan yang dihadapi mitra (minimal 50 karakter)"></textarea>
                            @error('partnerIssueSummary')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-hint">
                                Minimal 50 karakter. Saat ini: {{ strlen($partnerIssueSummary) }} karakter
                            </small>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Ringkasan Masalah
                                Mitra</label>
                            <p class="text-reset">{{ $communityService?->partner_issue_summary ?? '—' }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Solution Offered Card -->
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">1.3 Solusi yang Ditawarkan</h3>
                    @if ($this->canEdit())
                        <div class="card-actions">
                            <x-tabler.badge color="info">
                                
                                Dapat Diedit
                            </x-tabler.badge>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @if ($this->canEdit())
                        <div class="mb-3">
                            <label class="form-label required">
                                
                                Solusi yang Ditawarkan
                            </label>
                            <textarea wire:model="solutionOffered" rows="6"
                                class="form-control @error('solutionOffered') is-invalid @enderror"
                                placeholder="Jelaskan solusi yang ditawarkan untuk mengatasi masalah mitra (minimal 50 karakter)"></textarea>
                            @error('solutionOffered')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-hint">
                                Minimal 50 karakter. Saat ini: {{ strlen($solutionOffered) }} karakter
                            </small>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Solusi yang
                                Ditawarkan</label>
                            <p class="text-reset">{{ $communityService?->solution_offered ?? '—' }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- File Substansi Card -->
            <div class="mb-3 card" data-field="File Substansi">
                <div class="card-header">
                    <h3 class="card-title">1.4 File Substansi</h3>
                    @if ($this->canEdit())
                        <div class="card-actions">
                            <x-tabler.badge color="info">
                                
                                Dapat Diedit
                            </x-tabler.badge>
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <!-- Current File -->
                    <div class="mb-3">
                        <label class="form-label">File Substansi Saat Ini</label>
                        @if ($communityService && $communityService->hasMedia('substance_file'))
                            @php $media = $communityService->getFirstMedia('substance_file'); @endphp
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('media.download', now()->addMinutes(config('media-library.temporary_url_default_lifetime', 5)), ['media' => $media]) }}"
                                    class="btn-outline-primary btn btn-sm">
                                    
                                    Download
                                </a>
                                <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('media.download', now()->addMinutes(config('media-library.temporary_url_default_lifetime', 5)), ['media' => $media, 'view' => 1]) }}" target="_blank"
                                    class="btn-outline-info btn btn-sm">
                                    
                                    Lihat PDF
                                </a>
                                <small class="text-muted ms-2">
                                    
                                    File tersedia ({{ $media->file_name }})
                                </small>
                            </div>
                        @else
                            <p class="mb-0 text-muted text-reset">Tidak ada file substansi</p>
                        @endif
                    </div>

                    <!-- Upload New File (Only for submitter) -->
                    @if ($this->canEdit())
                        @if ($allApproved)
                            <div class="alert alert-info mb-3">
                                <div class="d-flex align-items-start">
                                    
                                    <div>
                                        <strong>Catatan:</strong> Semua reviewer telah menyetujui usulan Anda. Pengunggahan dokumen PDF baru bersifat <strong>opsional</strong> jika tidak ada perubahan substansi usulan.
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-3">
                                <div class="d-flex align-items-start">
                                    
                                    <div>
                                        <strong>Perhatian:</strong> Untuk melakukan perbaikan usulan sesuai masukan reviewer, Anda <strong>wajib</strong> mengunggah kembali Dokumen PDF Substansi Usulan yang telah direvisi.
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label">
                                
                                Upload File Substansi Baru
                            </label>
                            <input type="file" wire:model="substanceFile"
                                class="form-control @error('substanceFile') is-invalid @enderror"
                                accept=".pdf" />
                            @error('substanceFile')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-hint">
                                Format: PDF. Maksimal: 10MB.
                                @if ($communityService && $communityService->hasMedia('substance_file'))
                                    File lama akan diganti dengan file baru.
                                @endif
                            </small>

                            <!-- Loading indicator -->
                            <div wire:loading wire:target="substanceFile" class="mt-2">
                                <div class="d-flex align-items-center text-primary">
                                    <span class="me-2 spinner-border spinner-border-sm"></span>
                                    <small>Mengunggah file...</small>
                                </div>
                            </div>

                            <!-- Success indicator -->
                            @if ($substanceFile && !$errors->has('substanceFile'))
                                <div class="mt-2">
                                    <small class="text-success">
                                        
                                        File siap diunggah: {{ $substanceFile->getClientOriginalName() }}
                                    </small>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Scoring Summary & Reviewer Notes Card -->
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">1.5 Penilaian dan Catatan Reviewer</h3>
                </div>
                @php
                    $completedReviewers = $proposal->reviewers->where('status', 'completed');
                    $isOwnerOrMember = $proposal->submitter_id === auth()->id() || $proposal->teamMembers->contains('id', auth()->id());
                    $canSeeReviewerIdentity = !$isOwnerOrMember && (
                        active_has_role('admin lppm')
                        || active_has_role('kepala lppm')
                        || active_has_role('dekan')
                        || active_has_role('reviewer')
                    );
                @endphp
                @if ($completedReviewers->isEmpty())
                    <div class="card-body">
                        <p class="text-muted">Belum ada penilaian dari reviewer</p>
                    </div>
                @else
                    <div class="divide-y">
                        @foreach ($completedReviewers as $reviewer)
                            <div class="p-3">
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center">
                                            
                                            <div class="fw-bold">{{ $canSeeReviewerIdentity ? ($reviewer->user?->name ?? 'Reviewer') : 'Pereview #' . $loop->iteration }}</div>
                                        </div>
                                        <div class="text-end">
                                            <x-tabler.badge :color="$reviewer->recommendation === 'approved' ? 'success' : ($reviewer->recommendation === 'rejected' ? 'danger' : 'warning')">
                                                {{ $reviewer->recommendation === 'approved' ? 'Disetujui' : ($reviewer->recommendation === 'rejected' ? 'Ditolak (wajib revisi)' : 'Perlu Revisi') }}
                                            </x-tabler.badge>
                                            <div class="mt-1 text-muted small">
                                                {{ $reviewer->completed_at?->format('d M Y H:i') }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Scoring Details Table -->
                                    <div class="table-responsive mb-3 border rounded-2">
                                        <table class="table table-vcenter mb-0">
                                            <thead class="bg-body-tertiary">
                                                <tr>
                                                    <th class="py-2">Kriteria</th>
                                                    <th class="py-2">Catatan Reviewer</th>
                                                    <th class="py-2 w-1 text-center">Skor</th>
                                                    <th class="py-2 w-1 text-center">Bobot</th>
                                                    <th class="py-2 w-1 text-end">Nilai</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($reviewer->scores->where('round', $reviewer->round) as $s)
                                                    <tr>
                                                        <td class="py-2 fw-bold" style="font-size: 10pt;">
                                                            {{ $s->criteria->criteria }}</td>
                                                        <td class="py-2 text-secondary italic"
                                                            style="font-size: 10pt;">{{ $s->acuan }}</td>
                                                        <td class="py-2 text-center" style="font-size: 10pt;">
                                                            {{ $s->score }}</td>
                                                        <td class="py-2 text-muted text-center"
                                                            style="font-size: 10pt;">
                                                            {{ number_format($s->weight_snapshot, 0) }}%</td>
                                                        <td class="py-2 text-end fw-bold" style="font-size: 10pt;">
                                                            {{ number_format($s->value, 0) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot class="bg-body-tertiary fw-bold">
                                                <tr>
                                                    <td colspan="2" class="py-2 text-end">TOTAL:</td>
                                                    <td class="py-2 text-center">
                                                        {{ $reviewer->scores->where('round', $reviewer->round)->sum('score') }}
                                                    </td>
                                                    <td class="py-2 text-center">
                                                        {{ number_format($reviewer->scores->where('round', $reviewer->round)->sum('weight_snapshot'), 0) }}%
                                                    </td>
                                                    <td class="py-2 text-primary text-end">
                                                        {{ number_format($reviewer->scores->where('round', $reviewer->round)->sum('value'), 0) }}
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    <div class="mb-3 text-secondary small">
                                        
                                        Total nilai dihitung otomatis: (Skor × Bobot). Passing Grade: 300.
                                    </div>

                                    @if ($reviewer->review_notes)
                                        <div class="mb-0">
                                            <label class="mb-1 form-label fw-bold small">
                                                
                                                Catatan Review Keseluruhan:
                                            </label>
                                            <div class="bg-body-tertiary p-3 border rounded">
                                                <p class="mb-0 text-reset small" style="white-space: pre-wrap;">
                                                    {{ $reviewer->review_notes }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Review History Logs -->
            @if ($proposal->reviewLogs->isNotEmpty())
                <div class="mb-3 card">
                    <div class="card-header">
                        <h3 class="card-title">
                            
                            Riwayat Review Sebelumnya
                        </h3>
                    </div>
                    <div class="p-0 card-body">
                        <div class="accordion" id="reviewHistoryAccordion">
                            @foreach ($proposal->reviewLogs->groupBy('round') as $round => $logs)
                                <div class="border-0 border-bottom accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="py-2 accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#historyRound{{ $round }}">
                                            
                                            Round #{{ $round }}
                                            <span class="bg-secondary-lt ms-2 badge">{{ $logs->count() }}
                                                review</span>
                                        </button>
                                    </h2>
                                    <div id="historyRound{{ $round }}" class="accordion-collapse collapse"
                                        data-bs-parent="#reviewHistoryAccordion">
                                        <div class="p-0 accordion-body">
                                            <div class="divide-y">
                                                @foreach ($logs as $log)
                                                    <div class="bg-body-tertiary p-3">
                                                        <div
                                                            class="d-flex align-items-center justify-content-between mb-2">
                                                            <div class="fw-bold small">
                                                                {{ $canSeeReviewerIdentity ? ($log->user?->name ?? 'Reviewer') : 'Pereview' }}</div>
                                                            <x-tabler.badge :color="$log->recommendation_color" class="small">
                                                                {{ $log->recommendation_label }}
                                                            </x-tabler.badge>
                                                        </div>
                                                        @if ($log->total_score)
                                                            <div class="mb-2 text-dark small fw-bold">Total Skor:
                                                                {{ number_format($log->total_score, 0) }}</div>
                                                        @endif

                                                        <!-- History Scores Small Table -->
                                                        <div class="table-responsive mb-2">
                                                            <table
                                                                class="table table-borderless table-vcenter mb-0 border rounded"
                                                                style="font-size: 9pt;">
                                                                <thead class="bg-body-tertiary">
                                                                    <tr>
                                                                        <th class="px-2 py-1">Kriteria</th>
                                                                        <th class="px-2 py-1 text-center">Skor</th>
                                                                        <th class="px-2 py-1 text-end">Nilai</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach ($log->scores->where('round', $log->round) as $ls)
                                                                        <tr>
                                                                            <td class="px-2 py-1">
                                                                                {{ $ls->criteria->criteria }}</td>
                                                                            <td class="px-2 py-1 text-center">
                                                                                {{ $ls->score }}</td>
                                                                            <td class="px-2 py-1 text-end fw-bold">
                                                                                {{ number_format($ls->value, 0) }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>

                                                        <div class="p-2 border rounded text-muted italic small">
                                                            {{ $log->review_notes }}
                                                        </div>
                                                        <div class="mt-1 text-end">
                                                            <small
                                                                class="text-muted">{{ $log->completed_at?->format('d M Y H:i') }}</small>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Save Button for Submitter -->
            @if ($this->canEdit())
                <div class="mb-3 card">
                    <div class="card-body">
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="save" class="btn btn-primary"
                                wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">
                                    
                                    Simpan Perubahan
                                </span>
                                <span wire:loading wire:target="save">
                                    <span class="me-2 spinner-border spinner-border-sm"></span>
                                    Menyimpan...
                                </span>
                            </button>
                        </div>
                            Pastikan Anda telah memilih mitra dan mengisi ringkasan masalah serta solusi yang ditawarkan sebelum menyimpan.
                        </small>
                    </div>
                </div>
            @endif
        </div>
        @endif

        <!-- Section 2: RAB -->
        @if ($currentStep === 2)
        <div id="section-rab">
            @if ($this->canEdit())
                @include('livewire.community-service.proposal.steps.rab')
            @else
                <div class="mb-3 card">
                    <div class="card-header">
                        <h3 class="card-title">2.1 Rencana Anggaran Biaya (RAB)</h3>
                        <div class="card-actions">
                            <x-tabler.badge color="info">Read-Only</x-tabler.badge>
                        </div>
                    </div>
                    @if ($proposal->budgetItems->isEmpty())
                        <div class="card-body">
                            <div class="py-4 text-muted text-center">
                                
                                <p>Belum ada item anggaran</p>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="card-table table table-bordered table-vcenter">
                                <thead>
                                    <tr>
                                        <th width="20%">Kelompok</th>
                                        <th width="25%">Komponen</th>
                                        <th width="10%">Volume</th>
                                        <th width="10%">Unit</th>
                                        <th width="15%">Harga Satuan</th>
                                        <th width="20%">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($proposal->budgetItems as $item)
                                        <tr>
                                            <td>{{ $item->budgetGroup?->name ?? ($item->group ?? '-') }}</td>
                                            <td>{{ $item->budgetComponent?->name ?? ($item->component ?? '-') }}</td>
                                            <td class="text-center">{{ $item->volume }}</td>
                                            <td class="text-center">
                                                <x-tabler.badge variant="outline">
                                                    {{ $item->budgetComponent?->unit ?? '-' }}
                                                </x-tabler.badge>
                                            </td>
                                            <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end fw-bold">Rp
                                                {{ number_format($item->total_price, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-active">
                                        <th colspan="5" class="text-end">Total Anggaran:</th>
                                        <th class="text-end">
                                            <span class="text-primary">
                                                Rp
                                                {{ number_format($proposal->activeBudgetItems->sum('total_price'), 0, ',', '.') }}
                                            </span>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- Summary Card -->
                <div class="mb-3 card">
                    <div class="card-header">
                        <h3 class="card-title">Ringkasan Anggaran</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Jumlah Item Anggaran</label>
                                    <p class="text-reset h4">{{ $proposal->budgetItems->count() }} item</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Anggaran</label>
                                    <p class="text-primary text-reset h4">
                                        Rp {{ number_format($proposal->activeBudgetItems->sum('total_price'), 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
        @endif

        <!-- Navigation Buttons -->
        <div class="mt-4">
            <div class="d-flex justify-content-between">
                @if ($currentStep > 1)
                    <button type="button" class="btn" wire:click="setStep({{ $currentStep - 1 }})">
                        
                        Kembali
                    </button>
                @else
                    <div></div>
                @endif
                @if ($currentStep < 2)
                    <button type="button" class="btn btn-primary" wire:click="setStep({{ $currentStep + 1 }})">
                        Selanjutnya
                        
                    </button>
                @endif
            </div>
        </div>

        <!-- Save Button for Submitter -->
        @if ($this->canEdit())
            <div class="mt-3 card">
                <div class="card-body">
                    <div class="d-flex justify-content-end gap-2 align-items-start">
                        <livewire:community-service.proposal.submit-button :proposalId="$proposal->id" :key="'submit-button-' . $proposal->id" />
                        <button type="button" wire:click="save" class="position-relative btn btn-primary"
                            wire:loading.attr="disabled" wire:target="save" wire:loading.class="btn-loading">
                            <span wire:loading.remove wire:target="save">
                                
                                Simpan Perubahan
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="me-2 spinner-border spinner-border-sm"></span>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                    <small class="d-block mt-2 text-muted">
                        
                        Pastikan Anda telah memilih skema pengabdian, mitra, mengunggah file substansi baru, dan/atau memperbarui RAB sebelum menyimpan.
                    </small>
                </div>
            </div>
        @endif
    </div>
</div>
