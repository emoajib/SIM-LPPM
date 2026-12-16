{{-- Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager --}}
<!DOCTYPE html>
<html>

<head>
    <title>Rekap Usulan &amp; Pendanaan</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.35;
            color: #000;
        }
        .kop-surat {
            border-bottom: 2pt solid #000;
            padding-bottom: 2px;
            margin-bottom: 5px;
        }
        .logo { width: {{ $pdfConfig['logo_size'] ?? 55 }}px; }
        .report-title-container { text-align: center; margin: 10px 0; }
        .report-title { font-size: 11pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        .report-subtitle { font-size: 8.5pt; margin-top: 3px; }
        table.data-table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        table.data-table th {
            background-color: #f2f2f2;
            border: 0.5pt solid #000;
            padding: 4px;
            font-weight: bold;
            text-align: center;
            font-size: 7.5pt;
        }
        table.data-table td {
            border: 0.5pt solid #000;
            padding: 4px;
            vertical-align: top;
            font-size: 7.5pt;
        }
        table.summary-table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        table.summary-table td { border: 0.5pt solid #888; padding: 4px; font-size: 7.5pt; }
        table.summary-table td.label { background: #f7f7f7; font-weight: bold; width: 25%; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .text-muted { color: #666; }
        @include('reports.partials.report-base-styles')
    </style>
</head>
<body>
    @include('reports.partials.kop-surat')

    <div class="report-title-container">
        <div class="report-title">Rekap Usulan &amp; Pendanaan Penelitian dan Pengabdian</div>
        <div class="report-subtitle">
            Tahun Akademik: <strong>{{ $filters['academicYear'] ?: 'Semua' }}</strong> |
            Semester: <strong>{{ $filters['semester'] === 'all' ? 'Semua' : ucfirst($filters['semester']) }}</strong> |
            Jenis: <strong>{{ $filters['type'] === 'all' ? 'Semua' : ($filters['type'] === 'research' ? 'Penelitian' : 'Pengabdian') }}</strong>
            @if(($filters['pipeline'] ?? 'all') !== 'all')
                | Tahap: <strong>{{ \App\Exports\RektorRecapExport::pipelineLabels()[$filters['pipeline']] ?? $filters['pipeline'] }}</strong>
            @endif
            @if(($filters['reviewerOutcome'] ?? 'all') !== 'all')
                | Rekomendasi reviewer: <strong>{{ ucfirst(str_replace('_', ' ', $filters['reviewerOutcome'])) }}</strong>
            @endif
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="label">Jumlah usulan terfilter</td>
            <td>{{ number_format($totalProposals, 0, ',', '.') }}</td>
            <td class="label">Total anggaran terfilter</td>
            <td>Rp {{ number_format($budget['grand_total'], 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label">Direkomendasikan ditolak reviewer — menunggu perbaikan</td>
            <td>{{ number_format($recovery['waiting_revision'], 0, ',', '.') }}</td>
            <td class="label">Pernah ditolak reviewer — kini disetujui/didanai</td>
            <td>{{ number_format($recovery['rejected_to_funded'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            @foreach(\App\Exports\RektorRecapExport::pipelineLabels() as $key => $label)
                <td class="text-center">
                    <div class="text-muted" style="font-size: 7pt;">{{ $label }}</div>
                    <div class="font-bold" style="font-size: 10pt;">{{ number_format($pipelineCounts[$key] ?? 0, 0, ',', '.') }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin: 8px 0;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                <div class="font-bold" style="margin-bottom: 3px;">Total Anggaran per Skema</div>
                <table class="data-table">
                    <thead><tr><th>Skema</th><th style="width: 35%;">Anggaran (Rp)</th></tr></thead>
                    <tbody>
                        @forelse($budget['by_scheme'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-right">{{ number_format($row['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted">Belum ada data anggaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 6px;">
                <div class="font-bold" style="margin-bottom: 3px;">Total Anggaran per Fakultas</div>
                <table class="data-table">
                    <thead><tr><th>Fakultas</th><th style="width: 35%;">Anggaran (Rp)</th></tr></thead>
                    <tbody>
                        @forelse($budget['by_faculty'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-right">{{ number_format($row['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted">Belum ada data anggaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 26%;">Usulan / Pengusul</th>
                <th style="width: 17%;">Fakultas / Prodi</th>
                <th style="width: 15%;">Jenis / Skema</th>
                <th style="width: 9%;">Periode</th>
                <th style="width: 12%;">Status Pendanaan</th>
                <th style="width: 11%;">Rekomendasi Reviewer</th>
                <th style="width: 9%;">Anggaran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposals as $index => $proposal)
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
                    $budgetTotal = (float) ($proposal->sbk_value ?? 0) > 0
                        ? (float) $proposal->sbk_value
                        : (float) ($proposal->active_budget_total ?? 0);
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="font-bold">{{ $proposal->title }}</div>
                        <div class="text-muted">{{ $proposal->submitter?->name }}</div>
                    </td>
                    <td>
                        <div>{{ $proposal->submitter?->identity?->faculty?->name ?? '-' }}</div>
                        <div class="text-muted">{{ $proposal->submitter?->identity?->studyProgram?->name ?? '-' }}</div>
                    </td>
                    <td>
                        {{ $isResearch ? 'Penelitian' : 'Pengabdian' }}
                        <div class="text-muted">
                            {{ $isResearch ? ($proposal->researchScheme?->name ?? '-') : ($proposal->communityServiceScheme?->name ?? '-') }}
                        </div>
                    </td>
                    <td class="text-center">{{ $proposal->academic_year }}<br>{{ ucfirst($proposal->semester ?: 'ganjil') }}</td>
                    <td class="text-center">
                        {{ $proposal->status->label() }}
                        @if($proposal->needs_budget_adjustment)
                            <div class="text-muted">(perlu penyesuaian)</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $recommendationLabel }}</td>
                    <td class="text-right">{{ number_format($budgetTotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 18px;">
                        Tidak ada usulan yang cocok dengan filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="text-muted" style="font-size: 7pt; margin-top: 6px;">
        Definisi anggaran: nilai SBK bila terisi, jika tidak total RAB aktif. Halaman rekap bersifat baca-saja;
        tidak menambah kewenangan persetujuan. Dicetak otomatis pada {{ now()->translatedFormat('d F Y H:i') }}.
    </div>
</body>

</html>
