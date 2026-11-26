<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SB STATUS LIST - {{ $selectedAircraft?->registration_number ?? 'ALL FLEET' }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .title { font-size: 13px; font-weight: bold; }
        .sub { font-size: 8.5px; color: #334155; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report th, table.report td { border: 1px solid #475569; padding: 4px 5px; vertical-align: top; text-align: left; }
        table.report thead th { background-color: #e2e8f0; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        .tc { text-align: center !important; }
    </style>
</head>
<body>
    @php $regTitle = $selectedAircraft ? $selectedAircraft->registration_number : 'ALL FLEET'; @endphp
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">SB STATUS LIST &mdash; {{ $regTitle }}</div>
                    <div class="sub">
                        Electronic Aircraft Portal (EAP)
                        @if ($selectedAircraft)
                            &bull; {{ $selectedAircraft->aircraftType->manufacturer->name ?? '' }} {{ $selectedAircraft->aircraftType->name ?? '' }} (MSN: {{ $selectedAircraft->msn }})
                        @endif
                    </div>
                </td>
                <td style="text-align: right;" class="sub">
                    <div>Export Date: {{ now()->format('d M Y H:i') }} UTC</div>
                    <div>Total SB: <strong>{{ $items->count() }}</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <table class="report">
        <thead>
            <tr>
                <th class="tc">No</th>
                <th>AC Reg</th>
                <th>ATA</th>
                <th>SB No.</th>
                <th>Related AD No.</th>
                <th>Description</th>
                <th>Embodied Doc.</th>
                <th>Jobcard</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->ac_reg }}</strong></td>
                    <td>{{ $item->ata }}</td>
                    <td><strong>{{ $item->sb_no }}</strong></td>
                    <td>{{ $item->related_ad_no ?: '-' }}</td>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->embodied_doc ?: '-' }}</td>
                    <td>{{ $item->jobCard?->jc_number ?: '-' }}</td>
                    <td>{{ $item->remarks ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="tc" style="padding: 12px;">Belum ada data SB List.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($autoPrint))
        <script>window.onload = function() { window.print(); };</script>
    @endif
</body>
</html>
