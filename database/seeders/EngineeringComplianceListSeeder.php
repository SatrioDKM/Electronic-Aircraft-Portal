<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftAd;
use App\Models\AircraftComponentStatus;
use App\Models\AircraftSb;
use App\Models\JobCard;
use App\Models\User;
use Illuminate\Database\Seeder;

class EngineeringComplianceListSeeder extends Seeder
{
    public function run(): void
    {
        $pkNyu = Aircraft::where('registration_number', 'PK-NYU')->first();
        if (!$pkNyu) {
            return;
        }

        $engUserId = User::where('email', 'engineering@eap.test')->value('id')
            ?? User::where('email', 'admin@eap.test')->value('id')
            ?? User::first()?->id;

        $jobCards = JobCard::orderBy('id')->take(3)->get();
        $jc1 = $jobCards->get(0)?->id;
        $jc2 = $jobCards->get(1)?->id;

        // 1. AD List (Acuan: AD_STATUS.pdf)
        $ads = [
            [
                'ad_no' => 'EASA AD 2024-0118',
                'daao' => 'DGCA AD 24-06-004',
                'effective_date' => '2024-06-28',
                'asb_sb_ref' => 'ATR72-27-1102',
                'description' => 'Flight Controls – Rudder Control Rod Attachment Bracket – Inspection / Modification.',
                'last_compliance_hrs' => '17,240.5',
                'last_compliance_cyc' => '13,110',
                'last_compliance_date' => '2025-04-12',
                'repeat_interval' => '2,500 FH / 24 MO',
                'next_due' => '19,740.5 FH / 12 Apr 2027',
                'remaining' => '1,290.25 FH',
                'status' => 'CLOSED',
                'remarks' => 'Inspected per EO-ATR-27-011; no crack found. Next repetitive check scheduled.',
                'jobcard_id' => $jc1,
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'EASA_AD_2024_0118_Evidence.pdf',
            ],
            [
                'ad_no' => 'EASA AD 2025-0042',
                'daao' => 'DGCA AD 25-02-009',
                'effective_date' => '2025-03-10',
                'asb_sb_ref' => 'ATR72-53-1091',
                'description' => 'Fuselage – Frame 25 & 27 Lower Skin Panel – Eddy Current NDT Inspection.',
                'last_compliance_hrs' => '18,120.0',
                'last_compliance_cyc' => '13,950',
                'last_compliance_date' => '2026-01-18',
                'repeat_interval' => '4,000 FC',
                'next_due' => '17,950 FC',
                'remaining' => '3,740 FC',
                'status' => 'CLOSED',
                'remarks' => 'NDT inspection carried out during C-Check; satisfactory.',
                'jobcard_id' => $jc2,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ad_no' => 'FAA AD 2026-03-11',
                'daao' => 'DGCA AD 26-01-002',
                'effective_date' => '2026-02-15',
                'asb_sb_ref' => 'PWC SB 21985R2',
                'description' => 'PW127M Engine – Fuel Nozzle Manifold Seal – Replacement / Inspection.',
                'last_compliance_hrs' => null,
                'last_compliance_cyc' => null,
                'last_compliance_date' => null,
                'repeat_interval' => 'One-Time / 1,500 FH',
                'next_due' => '19,000.0 FH',
                'remaining' => '549.75 FH',
                'status' => 'OPEN',
                'remarks' => 'Scheduled for upcoming A-Check package.',
                'jobcard_id' => $jc1,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ad_no' => 'EASA AD 2023-0194',
                'daao' => null,
                'effective_date' => '2023-11-20',
                'asb_sb_ref' => 'ATR72-32-1120',
                'description' => 'Landing Gear – Main Landing Gear Side Brace – Lubrication & Bushings Check.',
                'last_compliance_hrs' => '18,000.0',
                'last_compliance_cyc' => '13,800',
                'last_compliance_date' => '2025-11-05',
                'repeat_interval' => '1,000 FH',
                'next_due' => '19,000.0 FH',
                'remaining' => '549.75 FH',
                'status' => 'CLOSED',
                'remarks' => 'Terminating action embodied via SB ATR72-32-1120.',
                'jobcard_id' => null,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ad_no' => 'EASA AD 2022-0089',
                'daao' => null,
                'effective_date' => '2022-05-19',
                'asb_sb_ref' => 'ATR72-24-1066',
                'description' => 'Electrical Power – DC Starter-Generator Terminal Block – Torque Verification.',
                'last_compliance_hrs' => null,
                'last_compliance_cyc' => null,
                'last_compliance_date' => null,
                'repeat_interval' => '-',
                'next_due' => 'N/A',
                'remaining' => 'N/A',
                'status' => 'N/A',
                'remarks' => 'Not applicable by MSN effectivity (MSN 1153 excluded).',
                'jobcard_id' => null,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
        ];

        foreach ($ads as $row) {
            AircraftAd::updateOrCreate(
                ['aircraft_id' => $pkNyu->id, 'ad_no' => $row['ad_no']],
                array_merge($row, [
                    'ac_reg' => $pkNyu->registration_number,
                    'created_by' => $engUserId,
                    'updated_by' => $engUserId,
                ])
            );
        }

        // 2. SB List (Acuan: SB PK-NYU.pdf)
        $sbs = [
            [
                'ata' => '24',
                'sb_no' => 'ATR72-24-1088',
                'related_ad_no' => 'EASA AD 2022-0089',
                'description' => 'Electrical Power – Installation of Improved Bus Tie Contactor Harness.',
                'embodied_doc' => 'EO-NYU-24-019 / AML-1024',
                'remarks' => 'Embodied during C2-Check at GMF.',
                'jobcard_id' => $jc1,
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'SB_ATR72_24_1088_Signed.pdf',
            ],
            [
                'ata' => '27',
                'sb_no' => 'ATR72-27-1102',
                'related_ad_no' => 'EASA AD 2024-0118',
                'description' => 'Flight Controls – Rudder Control Rod Bracket Reinforcement.',
                'embodied_doc' => 'EO-NYU-27-011',
                'remarks' => 'Complied per Manufacturer SB Rev. 2.',
                'jobcard_id' => $jc2,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '29',
                'sb_no' => 'ATR72-29-1054',
                'related_ad_no' => null,
                'description' => 'Hydraulic Power – Blue System Auxiliary Pump Pressure Switch Upgrade.',
                'embodied_doc' => 'EO-ATR-2026-001',
                'remarks' => 'Optional SB embodied for fleet reliability.',
                'jobcard_id' => null,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '32',
                'sb_no' => 'ATR72-32-1120',
                'related_ad_no' => 'EASA AD 2023-0194',
                'description' => 'Landing Gear – MLG Side Brace Pin & Bushings Improved Sealing.',
                'embodied_doc' => 'WO-NYU-32-088',
                'remarks' => 'Embodied during MLG overhaul.',
                'jobcard_id' => null,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '72',
                'sb_no' => 'PWC SB 21985R2',
                'related_ad_no' => 'FAA AD 2026-03-11',
                'description' => 'Engine PW127M – Fuel Manifold & Seal Inspection Improvement.',
                'embodied_doc' => 'Pending Execution',
                'remarks' => 'Planned in next scheduled maintenance.',
                'jobcard_id' => $jc1,
                'evidence_path' => null,
                'evidence_name' => null,
            ],
        ];

        foreach ($sbs as $row) {
            AircraftSb::updateOrCreate(
                ['aircraft_id' => $pkNyu->id, 'sb_no' => $row['sb_no']],
                array_merge($row, [
                    'ac_reg' => $pkNyu->registration_number,
                    'created_by' => $engUserId,
                    'updated_by' => $engUserId,
                ])
            );
        }

        // 3. Component Status List (Acuan: OC-CM COmponent Status PK-NYU.pdf)
        $components = [
            [
                'ata' => '21-51',
                'part_no' => '171480-4',
                'description' => 'Air Cycle Machine (ACM) Left Pack',
                'serial_no' => 'ACM-NYU-1153-L',
                'position' => 'LH Pack Bay',
                'date_installed' => '2024-08-14',
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'ARC_Form1_171480_4.pdf',
            ],
            [
                'ata' => '24-10',
                'part_no' => '1152285-3',
                'description' => 'AC/DC Starter-Generator Assembly',
                'serial_no' => 'SG-ATR-0982',
                'position' => 'ENG #1',
                'date_installed' => '2025-02-19',
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '29-10',
                'part_no' => 'HYD-4420-B2',
                'description' => 'Hydraulic Main Engine Driven Pump',
                'serial_no' => 'HMP-77412',
                'position' => 'ENG #2',
                'date_installed' => '2025-06-03',
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '32-40',
                'part_no' => '2606782-1',
                'description' => 'Main Wheel & Carbon Brake Assembly',
                'serial_no' => 'WB-NYU-4410',
                'position' => 'LH MLG Outbd',
                'date_installed' => '2026-01-22',
                'evidence_path' => null,
                'evidence_name' => null,
            ],
            [
                'ata' => '61-10',
                'part_no' => 'R408/6-123-F/17',
                'description' => 'Hamilton Sundstrand 568F Propeller Hub & Blade Assembly',
                'serial_no' => 'PROP-HS-2019-11',
                'position' => 'POS #1 (LH)',
                'date_installed' => '2024-11-11',
                'evidence_path' => null,
                'evidence_name' => null,
            ],
        ];

        foreach ($components as $row) {
            AircraftComponentStatus::updateOrCreate(
                [
                    'aircraft_id' => $pkNyu->id,
                    'part_no' => $row['part_no'],
                    'serial_no' => $row['serial_no'],
                ],
                array_merge($row, [
                    'ac_reg' => $pkNyu->registration_number,
                    'created_by' => $engUserId,
                    'updated_by' => $engUserId,
                ])
            );
        }
    }
}
