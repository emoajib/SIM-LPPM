{{-- Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager --}}
<div>
    {{-- Toolbar: exports carry the same active filters as the screen --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="text-muted small">
                    Peta pipeline &amp; pendanaan usulan. Halaman ini bersifat baca-saja dan tidak menambah
                    kewenangan persetujuan.
                </div>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="resetFilters">
                        Reset Filter
                    </button>
                    <a href="{{ route('reports.rektor.pdf', array_merge($this->exportQuery(), ['preview' => 1])) }}"
                       class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener">Tinjau PDF</a>
                    <a href="{{ route('reports.rektor.pdf', $this->exportQuery()) }}"
                       class="btn btn-sm btn-danger" target="_blank" rel="noopener">Unduh PDF</a>
                    <a href="{{ route('reports.rektor.excel', $this->exportQuery()) }}"
                       class="btn btn-sm btn-success">Ekspor Excel</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Tahun Akademik</label>
                    <select class="form-select" wire:model.live="academicYear">
                        <option value="">Semua</option>
                        @foreach($this->academicYears as $year)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Semester</label>
                    <select class="form-select" wire:model.live="semester">
                        <option value="all">Semua</option>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Jenis</label>
                    <select class="form-select" wire:model.live="type">
                        <option value="all">Semua</option>
                        <option value="research">Penelitian</option>
                        <option value="community">Pengabdian</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Fakultas</label>
                    <select class="form-select" wire:model.live="facultyId">
                        <option value="">Semua</option>
                        @foreach($this->faculties as $faculty)
                            <option value="{{ $faculty->id }}">{{ $faculty->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Program Studi</label>
                    <select class="form-select" wire:model.live="studyProgramId">
                        <option value="">Semua</option>
                        @foreach($this->studyPrograms as $program)
                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Skema</label>
                    <select class="form-select" wire:model.live="schemeId">
                        <option value="">Semua</option>
                        @foreach($this->schemes as $scheme)
                            <option value="{{ $scheme['value'] }}">{{ $scheme['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Tahap Pipeline</label>
                    <select class="form-select" wire:model.live="pipeline">
                        <option value="all">Semua Tahap</option>
                        @foreach(\App\Exports\RektorRecapExport::pipelineLabels() as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Rekomendasi Reviewer</label>
                    <select class="form-select" wire:model.live="reviewerOutcome">
                        <option value="all">Semua</option>
                        <option value="approved">Disetujui reviewer</option>
                        <option value="revision_needed">Perlu revisi</option>
                        <option value="rejected">Ditolak (wajib revisi)</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label">Perlu Penyesuaian Anggaran</label>
                    <select class="form-select" wire:model.live="needsBudget">
                        <option value="all">Semua</option>
                        <option value="1">Ya</option>
                        <option value="0">Tidak</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label">Cari Judul / Pengusul</label>
                    <input type="text" class="form-control" placeholder="Ketik judul atau nama pengusul…"
                           wire:model.live.debounce.300ms="search">
                </div>
            </div>
        </div>
    </div>

    {{-- Pipeline cards (click = filter) --}}
    <div class="row g-2 mb-3">
        @foreach(\App\Exports\RektorRecapExport::pipelineLabels() as $key => $label)
            <div class="col-6 col-md-4 col-xl-3">
                <button type="button" wire:click="selectPipeline('{{ $key }}')"
                        class="card card-sm w-100 text-start {{ $pipeline === $key ? 'border-primary shadow-sm' : '' }}"
                        style="cursor: pointer;">
                    <div class="card-body py-2">
                        <div class="text-muted small text-truncate">{{ $label }}</div>
                        <div class="h2 mb-0 {{ $pipeline === $key ? 'text-primary' : '' }}">
                            {{ number_format($this->pipelineCounts[$key] ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </button>
            </div>
        @endforeach
    </div>

    {{-- Two-dimension highlights --}}
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card bg-warning-lt h-100">
                <div class="card-body">
                    <div class="text-muted small">Pernah direkomendasikan ditolak reviewer — menunggu perbaikan dosen</div>
                    <div class="h1 mb-1">{{ number_format($this->recoveryCounts['waiting_revision'], 0, ',', '.') }}</div>
                    <div class="text-muted small">
                        Usulan ini dikembalikan untuk revisi (bukan penolakan final). Admin LPPM dapat menindaklanjuti
                        usulan yang mandek melalui daftar pemulihan.
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-success-lt h-100">
                <div class="card-body">
                    <div class="text-muted small">Pernah direkomendasikan ditolak reviewer — kini disetujui/didanai</div>
                    <div class="h1 mb-1">{{ number_format($this->recoveryCounts['rejected_to_funded'], 0, ',', '.') }}</div>
                    <div class="text-muted small">
                        Irisan dua dimensi: status pendanaan disetujui/selesai &times; rekomendasi reviewer pernah
                        ditolak. Sesuai aturan kampus, usulan tetap didanai setelah perbaikan disetujui Kepala LPPM.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Budget summary --}}
    @php
        $budget = $this->budgetSummary;
    @endphp
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">Total Anggaran per Skema</h3>
                    <div class="card-actions text-muted small">
                        Total: Rp {{ number_format($budget['grand_total'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm card-table">
                        <thead>
                            <tr><th>Skema</th><th class="text-end">Anggaran (Rp)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($budget['by_scheme'] as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-end">{{ number_format($row['total'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">Belum ada data anggaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-muted small">
                    Definisi anggaran: nilai SBK bila terisi, jika tidak total RAB aktif (sama dengan dashboard).
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">Total Anggaran per Fakultas</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm card-table">
                        <thead>
                            <tr><th>Fakultas</th><th class="text-end">Anggaran (Rp)</th></tr>
                        </thead>
                        <tbody>
                            @forelse($budget['by_faculty'] as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td class="text-end">{{ number_format($row['total'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">Belum ada data anggaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Two-dimension list --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Usulan (Status Pendanaan &times; Rekomendasi Reviewer)</h3>
            <div class="card-actions text-muted small">{{ $proposals->total() }} usulan</div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>Usulan</th>
                        <th>Fakultas / Prodi</th>
                        <th>Jenis / Skema</th>
                        <th>Periode</th>
                        <th>Status Pendanaan</th>
                        <th>Rekomendasi Reviewer Terakhir</th>
                        <th class="text-end">Anggaran (Rp)</th>
                        <th class="text-center">Perlu Penyesuaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($proposals as $proposal)
                        @php
                            $isResearch = $proposal->detailable_type === \App\Models\Research::class;
                            $latestReviewer = $proposal->reviewers->firstWhere('recommendation', '!==', null);
                            $recommendation = $latestReviewer?->recommendation;
                            $recommendationLabel = match ($recommendation) {
                                'approved' => 'Disetujui reviewer',
                                'revision_needed' => 'Perlu revisi',
                                'rejected' => 'Ditolak (wajib revisi)',
                                default => 'Belum ada',
                            };
                            $recommendationColor = match ($recommendation) {
                                'approved' => 'bg-green-lt text-green',
                                'revision_needed' => 'bg-yellow-lt text-yellow',
                                'rejected' => 'bg-orange-lt text-orange',
                                default => 'bg-secondary-lt text-secondary',
                            };
                            $budgetTotal = (float) ($proposal->sbk_value ?? 0) > 0
                                ? (float) $proposal->sbk_value
                                : (float) ($proposal->active_budget_total ?? 0);
                            $statusColor = 'bg-'.$proposal->status->color().'-lt text-'.$proposal->status->color();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $proposal->title }}</div>
                                <div class="text-muted small">{{ $proposal->submitter?->name }}</div>
                            </td>
                            <td>
                                <div>{{ $proposal->submitter?->identity?->faculty?->name ?? '-' }}</div>
                                <div class="text-muted small">{{ $proposal->submitter?->identity?->studyProgram?->name ?? '-' }}</div>
                            </td>
                            <td>
                                <div>{{ $isResearch ? 'Penelitian' : 'Pengabdian' }}</div>
                                <div class="text-muted small">
                                    {{ $isResearch ? ($proposal->researchScheme?->name ?? '-') : ($proposal->communityServiceScheme?->name ?? '-') }}
                                </div>
                            </td>
                            <td>
                                <div>{{ $proposal->academic_year }}</div>
                                <div class="text-muted small">{{ ucfirst($proposal->semester ?: 'ganjil') }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $statusColor }}">{{ $proposal->status->label() }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $recommendationColor }}">{{ $recommendationLabel }}</span>
                            </td>
                            <td class="text-end">{{ number_format($budgetTotal, 0, ',', '.') }}</td>
                            <td class="text-center">
                                @if($proposal->needs_budget_adjustment)
                                    <span class="badge bg-red-lt text-red">Ya</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Tidak ada usulan yang cocok dengan filter aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center">
            <div class="text-muted small">
                Dihitung dari kueri yang sama dengan ekspor PDF/Excel — jumlah baris ekspor mengikuti filter layar.
            </div>
            <div class="ms-auto">{{ $proposals->links() }}</div>
        </div>
    </div>
</div>
