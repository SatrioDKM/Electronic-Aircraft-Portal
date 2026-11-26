<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>WORKSPACE PLANNING - {{ strtoupper($tabTitle) }} - {{ $aircraft->registration_number }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.5px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .title { font-size: 13px; font-weight: bold; }
        .sub { font-size: 8.5px; color: #334155; margin-top: 2px; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report th, table.report td { border: 1px solid #475569; padding: 3.5px 4px; vertical-align: top; text-align: left; }
        table.report thead th { background-color: #e2e8f0; font-weight: bold; font-size: 7px; text-transform: uppercase; }
        .tc { text-align: center !important; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">WORKSPACE PLANNING &mdash; {{ strtoupper($tabTitle) }} ({{ $aircraft->registration_number }})</div>
                    <div class="sub">
                        {{ $aircraft->aircraftType->manufacturer->name ?? '' }} {{ $aircraft->aircraftType->name ?? '' }}
                        &bull; MSN: {{ $aircraft->msn }}
                        &bull; Scope: <strong>{{ $scopeLabel }}</strong>
                    </div>
                </td>
                <td style="text-align: right;" class="sub">
                    <div><strong>TSN Saat Ini:</strong> {{ number_format($aircraft->total_fh, 2) }} FH &nbsp;|&nbsp; <strong>CSN Saat Ini:</strong> {{ number_format($aircraft->total_fc) }} FC</div>
                    <div><strong>Tanggal &amp; Waktu Cetak:</strong> {{ $printedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if ($tab === 'ad_sb')
        <table class="report">
            <thead>
                <tr>
                    <th class="tc">No</th><th>Scope</th><th>Tipe</th><th>AD / SB No</th><th>ATA</th>
                    <th>DAAO / Ref</th><th>Effective</th><th>Description</th><th>Last Compliance</th>
                    <th>Repeat / Next Due</th><th>Remaining</th><th class="tc">Status</th><th>Jobcard</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td>{{ $item->assetScope?->name ?? '-' }}</td>
                        <td>{{ $item->record_type }}</td>
                        <td><strong>{{ $item->record_type === 'AD' ? ($item->ad_no ?: '-') : ($item->sb_no ?: '-') }}</strong></td>
                        <td>{{ $item->ata ?: '-' }}</td>
                        <td>{{ $item->daao ?: ($item->related_ad_no ?: ($item->asb_sb_ref ?: '-')) }}</td>
                        <td>{{ $item->effective_date?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->last_compliance_hrs ?: '-' }} / {{ $item->last_compliance_cyc ?: '-' }} / {{ $item->last_compliance_date?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $item->repeat_interval ?: '-' }} / {{ $item->next_due ?: '-' }}</td>
                        <td>{{ $item->remaining ?: '-' }}</td>
                        <td class="tc"><strong>{{ $item->status }}</strong></td>
                        <td>{{ $item->jobCard?->jc_number ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="tc" style="padding: 12px;">Belum ada data AD/SB.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'component_list' || $tab === 'component_status')
        <table class="report">
            <thead>
                <tr>
                    <th class="tc">No</th><th>Scope</th><th>ATA</th><th>Part No</th><th>Serial No</th>
                    <th>Description</th><th>Position</th><th>Date Installed</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td>{{ $item->assetScope?->name ?? '-' }}</td>
                        <td>{{ $item->ata }}</td>
                        <td><strong>{{ $item->part_no }}</strong></td>
                        <td>{{ $item->serial_no ?: '-' }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->position ?: '-' }}</td>
                        <td>{{ $item->date_installed?->format('d-m-Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="tc" style="padding: 12px;">Belum ada data komponen.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'part_time')
        <table class="report">
            <thead>
                <tr>
                    <th class="tc">No</th><th>Scope</th><th>ATA</th><th>Part No</th><th>Serial No</th>
                    <th>Description</th><th>Spec Limit</th><th>Basis</th><th>Running (FH/FC)</th>
                    <th>TSO / CSO</th><th>Remaining</th><th>Expired / Forecast</th><th>OH</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td>{{ $item->assetScope?->name ?? '-' }}</td>
                        <td>{{ $item->ata }}</td>
                        <td><strong>{{ $item->part_no }}</strong></td>
                        <td>{{ $item->serial_no ?: '-' }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->spec_limit_label ?: '-' }}</td>
                        <td>{{ $item->tracking_basis }}</td>
                        <td>{{ number_format($item->running_hours, 1) }} / {{ $item->running_cycles }}</td>
                        <td>{{ number_format($item->tso_hours, 1) }} / {{ $item->cso_cycles }}</td>
                        <td>{{ $item->remaining_hours !== null ? number_format($item->remaining_hours, 1).' FH ' : '' }}{{ $item->remaining_cycles !== null ? $item->remaining_cycles.' FC' : '' }}</td>
                        <td>{{ $item->expired_date?->format('d-m-Y') ?? '-' }} / {{ $item->forecast_date?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $item->overhaul_count }}x</td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="tc" style="padding: 12px;">Belum ada data Part Time Component.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'cpcp')
        <table class="report">
            <thead>
                <tr>
                    <th class="tc">No</th><th>Scope</th><th>MFG Reference</th><th>Description</th><th>Task/MH</th>
                    <th>Interval</th><th>Last Done</th><th>Next Due</th><th>Remaining</th><th>Forecast</th><th class="tc">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td>{{ $item->assetScope?->name ?? '-' }}</td>
                        <td><strong>{{ $item->mfg_reference }}</strong></td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->task_man_hours ?: '-' }}</td>
                        <td>{{ $item->interval_repeat ?: '-' }}</td>
                        <td>{{ $item->last_done_date?->format('d-m-Y') ?? '-' }} ({{ $item->last_done_hours }} FH)</td>
                        <td>{{ $item->next_due_date?->format('d-m-Y') ?? '-' }} ({{ $item->next_due_hours }} FH)</td>
                        <td>{{ $item->remaining_summary ?: '-' }}</td>
                        <td>{{ $item->forecast_date?->format('d-m-Y') ?? '-' }}</td>
                        <td class="tc">{{ $item->is_cpcp ? 'CPCP / ' : '' }}{{ $item->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="tc" style="padding: 12px;">Belum ada data CPCP.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($tab === 'llp')
        <table class="report">
            <thead>
                <tr>
                    <th class="tc">No</th><th>Scope</th><th>ATA</th><th>Part No</th><th>Serial No</th>
                    <th>Description</th><th>Position</th><th>Installed</th><th>Life Limit</th>
                    <th>Current TSN / CSN</th><th>Remaining</th><th>Expired</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $idx => $item)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td>{{ $item->assetScope?->name ?? '-' }}</td>
                        <td>{{ $item->ata }}</td>
                        <td><strong>{{ $item->part_no }}</strong></td>
                        <td>{{ $item->serial_no ?: '-' }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->position ?: '-' }}</td>
                        <td>{{ $item->installed_date?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $item->life_limit_label ?: '-' }}</td>
                        <td>{{ number_format($item->current_tsn, 2) }} FH / {{ number_format($item->current_csn) }} FC</td>
                        <td>{{ $item->remaining_hours !== null ? number_format($item->remaining_hours, 2).' FH ' : '' }}{{ $item->remaining_cycles !== null ? number_format($item->remaining_cycles).' FC' : '' }}</td>
                        <td>{{ $item->expired_date?->format('d-m-Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="tc" style="padding: 12px;">Belum ada data LLP.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if (!empty($autoPrint))
        <script>window.onload = function() { window.print(); };</script>
    @endif
</body>
</html>
