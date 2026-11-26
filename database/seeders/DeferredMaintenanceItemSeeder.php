<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\DeferredMaintenanceItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DeferredMaintenanceItemSeeder extends Seeder
{
    public function run(): void
    {
        $pkNyu = Aircraft::where('registration_number', 'PK-NYU')->first();
        if (!$pkNyu) {
            return;
        }

        $mtcUserId = User::where('email', 'mtc@eap.test')->value('id')
            ?? User::where('email', 'admin@eap.test')->value('id')
            ?? User::first()?->id;

        $samples = [
            [
                'aml_open_dmi_no' => 'AML-NYU-2026-0412',
                'dmi_no' => 'DMI-NYU-26-001',
                'discrepancies' => 'RH Wing Inspection Light unserviceable (bulb/ballast failed during pre-flight check).',
                'open_date_dmi' => '2026-10-14',
                'otr_no_open' => 'OTR-CGK-1041',
                'sta_open_dmi' => 'CGK',
                'mel_reff' => '33-42-01',
                'category' => 'C',
                'closed_date_dmi' => '2026-10-18',
                'otr_no_closed' => 'OTR-CGK-1098',
                'sta_closed_dmi' => 'CGK',
                'status' => 'CLOSED',
                'rectification_troubleshooting' => 'Replaced RH wing inspection light assembly P/N 2LA008941-00; operational check satisfactory.',
            ],
            [
                'aml_open_dmi_no' => 'AML-NYU-2026-0488',
                'dmi_no' => 'DMI-NYU-26-002',
                'discrepancies' => 'Galley Water Heater #1 inoperative; circuit breaker tripped and tagged.',
                'open_date_dmi' => '2026-10-28',
                'otr_no_open' => 'OTR-SUB-0215',
                'sta_open_dmi' => 'SUB',
                'mel_reff' => '25-30-02',
                'category' => 'D',
                'closed_date_dmi' => null,
                'otr_no_closed' => null,
                'sta_closed_dmi' => null,
                'status' => 'OPEN',
                'rectification_troubleshooting' => 'CB pulled and collared per MEL 25-30-02; awaiting replacement heater unit from central store.',
            ],
            [
                'aml_open_dmi_no' => 'AML-NYU-2026-0510',
                'dmi_no' => 'DMI-NYU-26-003',
                'discrepancies' => 'Recirculation Fan #2 abnormal noise observed during ground operation.',
                'open_date_dmi' => '2026-11-04',
                'otr_no_open' => 'OTR-DPS-0319',
                'sta_open_dmi' => 'DPS',
                'mel_reff' => '21-21-01',
                'category' => 'C',
                'closed_date_dmi' => '2026-11-09',
                'otr_no_closed' => 'OTR-CGK-1154',
                'sta_closed_dmi' => 'CGK',
                'status' => 'CLOSED',
                'rectification_troubleshooting' => 'Removed and replaced Recirculation Fan #2; ground run & airflow check normal.',
            ],
            [
                'aml_open_dmi_no' => 'AML-NYU-2026-0547',
                'dmi_no' => 'DMI-NYU-26-004',
                'discrepancies' => 'WX Radar Tilt indication intermittent on FO ND display.',
                'open_date_dmi' => '2026-11-12',
                'otr_no_open' => 'OTR-CGK-1189',
                'sta_open_dmi' => 'CGK',
                'mel_reff' => '34-43-01',
                'category' => 'B',
                'closed_date_dmi' => null,
                'otr_no_closed' => null,
                'sta_closed_dmi' => null,
                'status' => 'OPEN',
                'rectification_troubleshooting' => 'Capt ND WX Radar verified normal; day VMC / non-thunderstorm dispatch per MEL 34-43-01 Cat B.',
            ],
            [
                'aml_open_dmi_no' => 'AML-NYU-2026-0563',
                'dmi_no' => 'DMI-NYU-26-005',
                'discrepancies' => 'Passenger Seat 12A recline mechanism locked in upright position.',
                'open_date_dmi' => '2026-11-19',
                'otr_no_open' => 'OTR-BPN-0084',
                'sta_open_dmi' => 'BPN',
                'mel_reff' => '25-20-01',
                'category' => 'D',
                'closed_date_dmi' => null,
                'otr_no_closed' => null,
                'sta_closed_dmi' => null,
                'status' => 'OPEN',
                'rectification_troubleshooting' => 'Seat 12A locked upright and placarded serviceable for upright occupancy per MEL 25-20-01.',
            ],
        ];

        foreach ($samples as $sample) {
            DeferredMaintenanceItem::updateOrCreate(
                [
                    'aircraft_id' => $pkNyu->id,
                    'dmi_no' => $sample['dmi_no'],
                ],
                array_merge($sample, [
                    'ac_reg' => $pkNyu->registration_number,
                    'created_by' => $mtcUserId,
                    'updated_by' => $mtcUserId,
                ])
            );
        }
    }
}
