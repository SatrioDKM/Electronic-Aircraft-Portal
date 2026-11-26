<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AD STATUS LIST - {{ $selectedAircraft?->registration_number ?? 'ALL FLEET' }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.5px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .title { font-size: 13px; font-weight: bold; }
        .sub { font-size: 8.5px; color: #334155; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report th, table.report td { border: 1px solid #475569; padding: 3px 4px; vertical-align: top; text-align: left; }
        table.report thead th { background-color: #e2e8f0; font-weight: bold; font-size: 7px; text-transform: uppercase; }
        .tc { text-align: center !important; }
    </style>
</head>
<body>
    @php $regTitle = $selectedAircraft ? $selectedAircraft->registration_number : 'ALL FLEET'; @endphp
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">AD STATUS LIST &mdash; {{ $regTitle }}</div>
                    <div class="sub">
                        Electronic Aircraft Portal (EAP)
                        @if ($selectedAircraft)
                            &bull; {{ $selectedAircraft->aircraftType->manufacturer->name ?? '' }} {{ $selectedAircraft->aircraftType->name ?? '' }} (MSN: {{ $selectedAircraft->msn }})
                        @endif
                    </div>
                </td>
                <td style="text-align: right;" class="sub">
                    <div>Export Date: {{ now()->format('d M Y H:i') }} UTC</div>
                    <div>Total AD: <strong>{{ $items->count() }}</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <table class="report">
        <thead>
            <tr>
                <th rowspan="2" class="tc">No</th>
                <th rowspan="2">AC Reg</th>
                <th rowspan="2">AD NO</th>
                <th rowspan="2">DAAO</th>
                <th rowspan="2">Effective Date</th>
                <th rowspan="2">ASB/SB</th>
                <th rowspan="2">Description</th>
                <th colspan="3" class="tc">Last Compliance</th>
                <th rowspan="2">Repeat</th>
                <th rowspan="2">Next Due</th>
                <th rowspan="2">Remaining</th>
                <th rowspan="2" class="tc">Status</th>
                <th rowspan="2">Jobcard</th>
                <th rowspan="2">Remarks</th>
            </tr>
            <tr>
                <th class="tc">HRS</th>
                <th class="tc">CYC</th>
                <th class="tc">Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $idx => $item)
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->ac_reg }}</strong></td>
                    <td><strong>{{ $item->ad_no }}</strong></td>
                    <td>{{ $item->daao ?: '-' }}</td>
                    <td>{{ $item->effective_date?->format('d-m-Y') ?? '-' }}</td>
                    <td>{{ $item->asb_sb_ref ?: '-' }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="tc">{{ $item->last_compliance_hrs ?: '-' }}</td>
                    <td class="tc">{{ $item->last_compliance_cyc ?: '-' }}</td>
                    <td class="tc">{{ $item->last_compliance_date?->format('d-m-Y') ?? '-' }}</td>
                    <td>{{ $item->repeat_interval ?: '-' }}</td>
                    <td>{{ $item->next_due ?: '-' }}</td>
                    <td>{{ $item->remaining ?: '-' }}</td>
                    <td class="tc"><strong>{{ $item->status }}</strong></td>
                    <td>{{ $item->jobCard?->jc_number ?: '-' }}</td>
                    <td>{{ $item->remarks ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="16" class="tc" style="padding: 12px;">Belum ada data AD List.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($autoPrint))
        <script>window.onload = function() { window.print(); };</script>
    @endif
</body>
</html>
