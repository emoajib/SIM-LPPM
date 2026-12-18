<div>
    @if ($this->canDecide)
        @if ($this->reviewSummary->isNotEmpty())
            <div class="mb-3 card">
                <div class="card-header">
                    <h3 class="card-title">Ringkasan Review</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if ($this->reviewSummary->get('approved'))
                            <div class="col-md-4">
                                <div class="stat">
                                    <div class="stat-title">Disetujui</div>
                                    <div class="text-success stat-value">{{ $this->reviewSummary->get('approved', 0) }}
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if ($this->reviewSummary->get('revision_needed'))
                            <div class="col-md-4">
                                <div class="stat">
                                    <div class="stat-title">Butuh Revisi</div>
                                    <div class="text-warning stat-value">
                                        {{ $this->reviewSummary->get('revision_needed', 0) }}</div>
                                </div>
                            </div>
                        @endif
                        @if ($this->reviewSummary->get('rejected'))
                            <div class="col-md-4">
                                <div class="stat">
                                    <div class="stat-title">Ditolak</div>
                                    <div class="text-danger stat-value">{{ $this->reviewSummary->get('rejected', 0) }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($this->proposal->status === \App\Enums\ProposalStatus::REJECTED)
            {{-- BC-25: usulan ditolak rekomendasi reviewer menunggu keputusan final Kepala LPPM --}}
            <div class="alert alert-warning" role="alert">
                <h4 class="alert-title">
                    Keputusan Kepala LPPM — Usulan Ditolak Reviewer
                </h4>
                <div class="text-secondary">
                    Usulan ini berstatus <strong>Ditolak</strong> berdasarkan rekomendasi reviewer dan belum final.
                    Kembalikan untuk perbaikan agar pengusul dapat merevisi usulannya, atau tolak final untuk menutup usulan secara permanen.
                </div>
            </div>

            <div class="btn-list">
                <button type="button" class="btn btn-warning d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#finalDecisionModal"
                    wire:click="$set('decision', 'revision_needed')">
                    <i class="ti ti-tool me-1" aria-hidden="true"></i>
                    Kembalikan untuk Perbaikan
                </button>
                <button type="button" class="btn btn-danger d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#finalDecisionModal"
                    wire:click="$set('decision', 'rejected')">
                    <i class="ti ti-trash me-1" aria-hidden="true"></i>
                    Tolak Final
                </button>
            </div>
        @else
            <div class="alert alert-purple" role="alert">
                <h4 class="alert-title">

                    Keputusan Final — Revisi Telah Diajukan
                </h4>
                <div class="text-secondary">
                    Pengusul telah mengajukan revisi proposal. Silakan tinjau dan berikan keputusan akhir (Setujui / Perbaikan Lanjutan / Tolak).
                </div>
            </div>

            <div class="btn-list">
                <button type="button" class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#finalDecisionModal"
                    wire:click="$set('decision', 'completed')">
                    <i class="ti ti-check me-1" aria-hidden="true"></i>
                    Setujui Proposal
                </button>
                <button type="button" class="btn btn-warning d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#finalDecisionModal"
                    wire:click="$set('decision', 'revision_needed')">

                    Minta Perbaikan Lanjutan
                </button>
                <button type="button" class="btn btn-danger d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#finalDecisionModal"
                    wire:click="$set('decision', 'rejected')">
                    <i class="ti ti-trash me-1" aria-hidden="true"></i>
                    Tolak Proposal
                </button>
            </div>
        @endif
    @elseif ($this->pendingReviewers->count() > 0)
        <div class="alert alert-warning" role="alert">
            <strong>Menunggu Review:</strong> {{ $this->pendingReviewers->count() }} reviewer belum menyelesaikan review
        </div>
    @endif

    <x-tabler.alert />

    <!-- Decision Confirmation Modal -->
    @teleport('body')
        <x-tabler.modal id="finalDecisionModal" title="Konfirmasi Keputusan Akhir">
            <x-slot:body>
                <div class="py-3">
                    @if ($decision === 'completed')
                        <div class="mb-3 text-center">
                            
                            <h3><i class="ti ti-check me-1" aria-hidden="true"></i>
Setujui Proposal?</h3>
                            <div class="text-secondary">
                                Proposal akan disetujui dan statusnya akan berubah menjadi <strong>Selesai</strong>.
                            </div>
                        </div>
                    @elseif ($decision === 'rejected')
                        <div class="mb-3 text-center">
                            
                            <h3><i class="ti ti-trash me-1" aria-hidden="true"></i>
Tolak Proposal?</h3>
                            <div class="text-secondary">
                                Proposal akan <strong>ditolak secara permanen</strong>. Tindakan ini tidak dapat dibatalkan.
                            </div>
                        </div>
                    @else
                        <div class="mb-3 text-center">
                            
                            <h3>Minta Perbaikan Lanjutan?</h3>
                            <div class="text-secondary">
                                Proposal akan dikembalikan ke pengusul untuk melakukan perbaikan lanjutan.
                            </div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">
                            Catatan
                            @if ($decision === 'revision_needed')
                                <span class="text-danger">*</span> <span class="text-muted small">(Wajib)</span>
                            @elseif ($decision === 'rejected')
                                <span class="text-danger">*</span> <span class="text-muted small">(Wajib)</span>
                            @else
                                <span class="text-muted small">(Opsional)</span>
                            @endif
                        </label>
                        <textarea class="form-control" rows="4" wire:model="notes" placeholder="Tambahkan catatan atau komentar..."></textarea>
                        @if ($decision === 'revision_needed')
                            <small class="form-hint">
                                <strong>Wajib diisi.</strong> Jelaskan secara rinci perbaikan yang diperlukan agar dosen dapat melakukan revisi dengan tepat.
                            </small>
                        @elseif ($decision === 'rejected')
                            <small class="form-hint">
                                <strong>Wajib diisi.</strong> Jelaskan alasan penolakan proposal.
                            </small>
                        @endif
                    </div>
                </div>
            </x-slot:body>

            <x-slot:footer>
                <div class="w-100">
                    <div class="row">
                        <div class="col">
                            <button type="button" class="w-100 btn btn-white d-flex align-items-center gap-2" data-bs-dismiss="modal">
                                <i class="ti ti-x me-1" aria-hidden="true"></i>
                                Batal
                            </button>
                        </div>
                        <div class="col">
                            @php
                                $btnClass = match($decision) {
                                    'completed' => 'btn-success',
                                    'rejected' => 'btn-danger',
                                    default => 'btn-warning',
                                };
                            @endphp
                            <button type="button" wire:click="processDecision"
                                class="w-100 btn {{ $btnClass }} d-flex align-items-center gap-2"
                                data-bs-dismiss="modal">
                                @if ($decision === 'completed')
                                    
                                    Ya, Setujui
                                @elseif ($decision === 'rejected')
                                    
                                    Ya, Tolak
                                @else
                                    
                                    Ya, Minta Perbaikan
                                @endif
                            </button>
                        </div>
                    </div>
                </div>
            </x-slot:footer>
        </x-tabler.modal>
    @endteleport
</div>
