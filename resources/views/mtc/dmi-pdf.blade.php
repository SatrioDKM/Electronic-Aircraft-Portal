<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SUMMARY DMI - {{ $selectedAircraft?->registration_number ?? 'ALL FLEET' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 8px;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .header-sub {
            font-size: 9px;
            color: #334155;
            margin-top: 2px;
        }
        .summary-meta {
            text-align: right;
            font-size: 8.5px;
            color: #334155;
        }
        table.dmi-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.dmi-table th,
        table.dmi-table td {
            border: 1px solid #475569;
            padding: 4px 5px;
            vertical-align: top;
            text-align: left;
            word-wrap: break-word;
        }
        table.dmi-table thead th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 7.5px;
            text-transform: uppercase;
        }
        .text-center {
            text-align: center !important;
        }
        .badge-open {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: bold;
            padding: 1px 4px;
            border: 1px solid #f59e0b;
        }
        .badge-closed {
            background-color: #d1fae5;
            color: #065f46;
            font-weight: bold;
            padding: 1px 4px;
            border: 1px solid #10b981;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
    </style>
</head>
<body>
    @php
        $regTitle = $selectedAircraft ? $selectedAircraft->registration_number : 'ALL FLEET';
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="header-title">SUMMARY DMI &mdash; {{ $regTitle }}</div>
                    <div class="header-sub">
                        Electronic Aircraft Portal (EAP) &bull; Deferred Maintenance Items Report
                        @if ($selectedAircraft)
                            &bull; {{ $selectedAircraft->aircraftType->manufacturer->name ?? '' }} {{ $selectedAircraft->aircraftType->name ?? '' }} (MSN: {{ $selectedAircraft->msn }})
                        @endif
                    </div>
                </td>
                <td class="summary-meta">
                    <div>Export Date: {{ now()->format('d M Y H:i') }} UTC</div>
                    <div>Total: <strong>{{ $totalCount }}</strong> | OPEN: <strong>{{ $openCount }}</strong> | CLOSED: <strong>{{ $closedCount }}</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <table class="dmi-table">
        <thead>
            <tr>
                <th style="width: 20px;" class="text-center">No</th>
                <th style="width: 48px;">AC Reg</th>
                <th style="width: 72px;">AML Open DMI No</th>
                <th style="width: 68px;">DMI No</th>
                <th style="width: 150px;">Discrepancies</th>
                <th style="width: 48px;">Open Date</th>
                <th style="width: 60px;">OTR Open</th>
                <th style="width: 32px;" class="text-center">STA Open</th>
                <th style="width: 48px;">MEL Reff</th>
                <th style="width: 22px;" class="text-center">Cat</th>
                <th style="width: 48px;">Closed Date</th>
                <th style="width: 60px;">OTR Closed</th>
                <th style="width: 32px;" class="text-center">STA Closed</th>
                <th style="width: 42px;" class="text-center">Status</th>
                <th>Rectification / Troubleshooting</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="mono"><strong>{{ $item->ac_reg }}</strong></td>
                    <td class="mono">{{ $item->aml_open_dmi_no ?: '-' }}</td>
                    <td class="mono"><strong>{{ $item->dmi_no }}</strong></td>
                    <td>{{ $item->discrepancies }}</td>
                    <td class="mono">{{ $item->open_date_dmi?->format('d-m-Y') ?? '-' }}</td>
                    <td class="mono">{{ $item->otr_no_open ?: '-' }}</td>
                    <td class="text-center mono">{{ $item->sta_open_dmi ?: '-' }}</td>
                    <td class="mono">{{ $item->mel_reff ?: '-' }}</td>
                    <td class="text-center"><strong>{{ $item->category ?: '-' }}</strong></td>
                    <td class="mono">{{ $item->closed_date_dmi?->format('d-m-Y') ?? '-' }}</td>
                    <td class="mono">{{ $item->otr_no_closed ?: '-' }}</td>
                    <td class="text-center mono">{{ $item->sta_closed_dmi ?: '-' }}</td>
                    <td class="text-center">
                        @if ($item->status === 'OPEN')
                            <span class="badge-open">OPEN</span>
                        @else
                            <span class="badge-closed">CLOSED</span>
                        @endif
                    </td>
                    <td>{{ $item->rectification_troubleshooting ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center" style="padding: 16px;">Belum ada data DMI.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($autoPrint))
        <script>window.onload = function() { window.print(); };</script>
    @endif
</body>
</html>
