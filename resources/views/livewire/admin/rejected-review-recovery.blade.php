<div>
    <div class="page-header d-print-none mb-3">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Pulihkan Usulan Ditolak Reviewer</h2>
                <p class="text-muted mt-1">
                    Usulan yang terlanjur berstatus ditolak karena rekomendasi reviewer. Pembukaan kembali dilakukan
                    satu per satu dengan alasan dan tercatat di riwayat status — bukan migrasi massal.
                </p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-5">
            <input type="text" class="form-control" placeholder="Cari judul atau pengusul…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="col-md-3">
            <select class="form-select" wire:model.live="academicYear">
                <option value="">Semua Tahun Akademik</option>
                @foreach($academicYears as $year)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>Usulan</th>
                        <th>Pengusul</th>
                        <th>Periode</th>
                        <th>Rekomendasi Reviewer</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($proposals as $proposal)
                        <tr>
                            <td>
                                <div class="font-weight-medium">{{ $proposal->title }}</div>
                                <div class="text-muted small">{{ $proposal->detailable_type === \App\Models\Research::class ? 'Penelitian' : 'Pengabdian' }}</div>
                            </td>
                            <td>{{ $proposal->submitter?->name }}</td>
                            <td>{{ $proposal->academic_year }} — {{ ucfirst($proposal->semester ?: 'ganjil') }}</td>
                            <td>
                                @foreach($proposal->reviewers as $reviewer)
                                    <div class="small">{{ $reviewer->user?->name }}: <span class="badge bg-red-lt text-red">{{ ucfirst($reviewer->recommendation ?? '-') }}</span></div>
                                @endforeach
                            </td>
                            <td class="text-end">
                                @can('reopenRejectedToRevision', $proposal)
                                    <button type="button" class="btn btn-sm btn-primary" wire:click="open('{{ $proposal->id }}')">
                                        Kembalikan ke Perbaikan
                                    </button>
                                @else
                                    <span class="text-muted small">Butuh telaah manual</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Tidak ada usulan yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $proposals->links() }}
        </div>
    </div>

    @if($showModal)
        <div class="modal modal-blur show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Kembalikan ke Perbaikan</h5>
                        <button type="button" class="btn-close" wire:click="$set('showModal', false)" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">
                            Usulan akan berpindah dari status “Ditolak” ke “Perlu Revisi”. Pengusul wajib memperbaiki
                            sesuai masukan reviewer selama jendela revisi terbuka.
                        </p>
                        <label class="form-label" for="reopen-reason">Alasan pembukaan kembali</label>
                        <textarea id="reopen-reason" class="form-control" rows="3" wire:model="reason"></textarea>
                        @error('reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-ghost-secondary" wire:click="$set('showModal', false)">Batal</button>
                        <button type="button" class="btn btn-primary" wire:click="reopen" wire:loading.attr="disabled">Buka Kembali</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
