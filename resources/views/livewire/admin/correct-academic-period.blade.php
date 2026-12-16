<div>
    @can('correctAcademicPeriod', $proposal)
        <button type="button" class="btn btn-outline-primary" wire:click="open">
            <i class="ti ti-calendar-edit me-1"></i> Koreksi Tahun Akademik
        </button>
    @endcan

    @if($showModal)
        <div class="modal modal-blur show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Koreksi Periode Akademik</h5>
                        <button type="button" class="btn-close" wire:click="$set('showModal', false)" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            Usulan: <strong>{{ $proposal?->title }}</strong><br>
                            Periode saat ini: <strong>{{ $proposal?->academic_year }} — {{ ucfirst($proposal?->semester ?: 'ganjil') }}</strong>
                            @if($proposal?->needs_budget_adjustment)
                                <span class="badge bg-warning text-dark ms-1">Perlu Penyesuaian Anggaran</span>
                            @endif
                        </p>

                        <div class="mb-3">
                            <label class="form-label" for="correct-academic-year">Tahun Akademik</label>
                            <select id="correct-academic-year" class="form-select" wire:model.live="academicYear">
                                @foreach($academicYears as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                            @error('academicYear') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <span class="form-label">Semester</span>
                            <div class="d-flex gap-3">
                                <label class="form-check">
                                    <input type="radio" class="form-check-input" value="ganjil" wire:model.live="semester">
                                    <span class="form-check-label">Ganjil</span>
                                </label>
                                <label class="form-check">
                                    <input type="radio" class="form-check-input" value="genap" wire:model.live="semester">
                                    <span class="form-check-label">Genap</span>
                                </label>
                            </div>
                            @error('semester') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <p class="small text-muted">Pratinjau: <strong>{{ $previewLabel }}</strong></p>

                        <div class="mb-3">
                            <label class="form-label" for="correct-period-reason">Alasan koreksi</label>
                            <textarea id="correct-period-reason" class="form-control" rows="3" wire:model="reason" placeholder="Contoh: Pengusul salah memilih semester saat pengajuan; sesuai surat keterangan prodi …"></textarea>
                            @error('reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="correct-budget-reason">Alasan khusus anggaran <span class="text-muted">(wajib bila melanggar pagu periode baru)</span></label>
                            <textarea id="correct-budget-reason" class="form-control" rows="2" wire:model="budgetReason" placeholder="Bila diisi, usulan ditandai perlu penyesuaian anggaran."></textarea>
                            @error('budget_reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        @if($proposal?->needs_budget_adjustment)
                            <hr>
                            <div class="mb-2">
                                <label class="form-label" for="clear-budget-note">Catatan penyesuaian anggaran telah dilakukan</label>
                                <textarea id="clear-budget-note" class="form-control" rows="2" wire:model="clearNote"></textarea>
                                @error('clearNote') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm" wire:click="clearBudgetAdjustment" wire:loading.attr="disabled">
                                Tandai Anggaran Sudah Disesuaikan
                            </button>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-ghost-secondary" wire:click="$set('showModal', false)">Batal</button>
                        <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                            Simpan Koreksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
