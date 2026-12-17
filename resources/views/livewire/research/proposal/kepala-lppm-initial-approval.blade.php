<div>
    @if ($this->canApprove)
        <div class="alert alert-info" role="alert">
            
            <div>
                <h4 class="alert-heading">
                    {{ $this->isFinalApproval ? 'Persetujuan Final Kepala LPPM' : 'Persetujuan Awal Kepala LPPM' }}
                </h4>
                <div class="alert-description">
                    @if ($this->isFinalApproval)
                        Semua reviewer telah menyetujui proposal ini. Persetujuan Anda akan menyelesaikan proposal (Selesai) tanpa review ulang.
                    @else
                        Proposal telah disetujui oleh Dekan. Silakan tinjau dan setujui untuk melanjutkan ke tahap penugasan
                        reviewer.
                    @endif
                </div>
            </div>
        </div>

        <div class="btn-list">
            <button type="button" class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#initialApprovalModal">
                
                {{ $this->isFinalApproval ? 'Setujui Final & Selesaikan' : 'Setujui & Lanjutkan ke Reviewer' }}
            </button>
        </div>
    @endif

    <x-tabler.alert />

    <!-- Approval Confirmation Modal -->
    @teleport('body')
        <x-tabler.modal id="initialApprovalModal" title="{{ $this->isFinalApproval ? 'Konfirmasi Persetujuan Final' : 'Konfirmasi Persetujuan Awal' }}">
            <x-slot:body>
                <div class="py-3 text-center">
                    
                    <h3><i class="ti ti-check me-1" aria-hidden="true"></i>
Setujui Proposal?</h3>
                    <div class="mt-2 text-secondary">
                        @if ($this->isFinalApproval)
                            Semua reviewer telah menyetujui proposal ini. Persetujuan final Anda akan menyelesaikan proposal tanpa review ulang.
                        @else
                            Dengan menyetujui proposal ini, Admin LPPM akan dapat menugaskan reviewer untuk melakukan penilaian.
                        @endif
                    </div>
                    @unless ($this->isFinalApproval)
                    <div class="mt-3 alert alert-info">
                        <div>
                            <h4 class="alert-heading">Catatan:</h4>
                            <div class="alert-description">Setelah reviewer selesai melakukan review, Anda akan diminta
                                untuk
                                memberikan keputusan akhir.</div>
                        </div>
                    </div>
                    @endunless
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
                            <button type="button" wire:click="approve" class="w-100 btn btn-primary d-flex align-items-center gap-2"
                                data-bs-dismiss="modal">
                                
                                Ya, Setujui
                            </button>
                        </div>
                    </div>
                </div>
            </x-slot:footer>
        </x-tabler.modal>
    @endteleport
</div>
