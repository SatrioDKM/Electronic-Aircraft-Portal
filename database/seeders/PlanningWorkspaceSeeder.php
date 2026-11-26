<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\JobCard;
use App\Models\PlanningAdSb;
use App\Models\PlanningAssetScope;
use App\Models\PlanningComponentList;
use App\Models\PlanningComponentStatus;
use App\Models\PlanningCpcpItem;
use App\Models\PlanningLlpComponent;
use App\Models\PlanningPartTimeComponent;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlanningWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $aircrafts = Aircraft::all();

        foreach ($aircrafts as $aircraft) {
            // 1. Seed default 1 - 2 - 1 - 3 asset scopes for every aircraft
            $scopesBlueprint = [
                ['scope_type' => 'aircraft', 'name' => "Airframe {$aircraft->registration_number}", 'serial_number' => "MSN-{$aircraft->msn}", 'sort_order' => 1],
                ['scope_type' => 'engine', 'name' => 'Engine #1 (LH)', 'serial_number' => "ENG1-{$aircraft->msn}", 'sort_order' => 2],
                ['scope_type' => 'engine', 'name' => 'Engine #2 (RH)', 'serial_number' => "ENG2-{$aircraft->msn}", 'sort_order' => 3],
                ['scope_type' => 'apu', 'name' => 'APU #1', 'serial_number' => "APU-{$aircraft->msn}", 'sort_order' => 4],
                ['scope_type' => 'landing_gear', 'name' => 'Nose Landing Gear (NLG)', 'serial_number' => "NLG-{$aircraft->msn}", 'sort_order' => 5],
                ['scope_type' => 'landing_gear', 'name' => 'Main Landing Gear LH (MLG LH)', 'serial_number' => "MLGL-{$aircraft->msn}", 'sort_order' => 6],
                ['scope_type' => 'landing_gear', 'name' => 'Main Landing Gear RH (MLG RH)', 'serial_number' => "MLGR-{$aircraft->msn}", 'sort_order' => 7],
            ];

            foreach ($scopesBlueprint as $sc) {
                PlanningAssetScope::firstOrCreate(
                    [
                        'aircraft_id' => $aircraft->id,
                        'scope_type' => $sc['scope_type'],
                        'name' => $sc['name'],
                    ],
                    [
                        'serial_number' => $sc['serial_number'],
                        'sort_order' => $sc['sort_order'],
                    ]
                );
            }
        }

        // 2. Seed rich sample data for PK-NYU (MSN: 1153) across all 6 tabs
        $pkNyu = Aircraft::where('registration_number', 'PK-NYU')->first();
        if (!$pkNyu) {
            return;
        }

        $plannerId = User::where('email', 'planning@eap.test')->value('id')
            ?? User::where('email', 'admin@eap.test')->value('id')
            ?? User::first()?->id;

        $airframeScope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('scope_type', 'aircraft')->first();
        $eng1Scope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('name', 'Engine #1 (LH)')->first();
        $eng2Scope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('name', 'Engine #2 (RH)')->first();
        $apuScope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('scope_type', 'apu')->first();
        $nlgScope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('name', 'Nose Landing Gear (NLG)')->first();
        $mlgLhScope = PlanningAssetScope::where('aircraft_id', $pkNyu->id)->where('name', 'Main Landing Gear LH (MLG LH)')->first();

        $jc1 = JobCard::orderBy('id')->first()?->id;

        // Tab 1: AD/SB
        if (PlanningAdSb::where('aircraft_id', $pkNyu->id)->count() === 0) {
            PlanningAdSb::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $airframeScope?->id,
                'record_type' => 'AD',
                'ad_no' => 'EASA AD 2024-0118',
                'daao' => 'DGCA AD 24-06-004',
                'effective_date' => '2024-06-28',
                'asb_sb_ref' => 'ATR72-27-1102',
                'ata' => '27',
                'description' => 'Flight Controls – Rudder Control Rod Attachment Bracket – Inspection / Modification.',
                'last_compliance_hrs' => '17,240.5',
                'last_compliance_cyc' => '13,110',
                'last_compliance_date' => '2025-04-12',
                'repeat_interval' => '2,500 FH / 24 MO',
                'next_due' => '19,740.5 FH',
                'remaining' => '1,290.25 FH',
                'status' => 'CLOSED',
                'remarks' => 'Complied per EO-ATR-27-011.',
                'jobcard_id' => $jc1,
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'EASA_AD_2024_0118.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);

            PlanningAdSb::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $eng1Scope?->id,
                'record_type' => 'SB',
                'sb_no' => 'PWC SB 21985R2',
                'related_ad_no' => 'FAA AD 2026-03-11',
                'ata' => '72',
                'description' => 'PW127M Engine – Fuel Nozzle Manifold Seal Replacement.',
                'embodied_doc' => 'WO-ENG1-72-044',
                'status' => 'OPEN',
                'remarks' => 'Scheduled for next A-Check.',
                'jobcard_id' => $jc1,
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
        }

        // Tab 2: Component List
        if (PlanningComponentList::where('aircraft_id', $pkNyu->id)->count() === 0) {
            PlanningComponentList::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $airframeScope?->id,
                'ata' => '21-51',
                'part_no' => '171480-4',
                'serial_no' => 'ACM-NYU-1153-L',
                'description' => 'Air Cycle Machine (ACM) Left Pack',
                'position' => 'LH Pack Bay',
                'date_installed' => '2024-08-14',
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'ARC_171480_4.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);

            PlanningComponentList::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $apuScope?->id,
                'ata' => '49-10',
                'part_no' => '3800708-1',
                'serial_no' => 'APU-NYU-0412',
                'description' => 'APS3200 Auxiliary Power Unit Assembly',
                'position' => 'Tail Cone',
                'date_installed' => '2023-11-20',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
        }

        // Tab 3: Component Status (OC/CM)
        if (PlanningComponentStatus::where('aircraft_id', $pkNyu->id)->count() === 0) {
            PlanningComponentStatus::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $eng2Scope?->id,
                'ata' => '24-10',
                'part_no' => '1152285-3',
                'serial_no' => 'SG-ATR-0982',
                'description' => 'AC/DC Starter-Generator Assembly',
                'position' => 'ENG #2',
                'date_installed' => '2025-02-19',
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'OCCM_SG_0982.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);

            PlanningComponentStatus::create([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $mlgLhScope?->id,
                'ata' => '32-40',
                'part_no' => '2606782-1',
                'serial_no' => 'WB-NYU-4410',
                'description' => 'Main Wheel & Carbon Brake Assembly',
                'position' => 'MLG LH Outbd',
                'date_installed' => '2026-01-22',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
        }

        // Tab 4: Part Time Component (HT Status & Overhaul)
        if (PlanningPartTimeComponent::where('aircraft_id', $pkNyu->id)->count() === 0) {
            $pt1 = new PlanningPartTimeComponent([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $nlgScope?->id,
                'ata' => '32-20',
                'part_no' => 'D23189000-14',
                'serial_no' => 'NLG-NYU-0087',
                'description' => 'Nose Landing Gear Shock Strut Assembly',
                'position' => 'NLG Bay',
                'spec_limit_fh' => 10000.00,
                'spec_limit_fc' => 12000,
                'spec_limit_days' => 2920,
                'spec_limit_label' => '10,000 FH / 12,000 FC / 8 Years',
                'tracking_basis' => 'TSO/CSO',
                'installed_date' => '2022-05-10',
                'last_work_done_date' => '2024-09-15',
                'asset_tsn' => $pkNyu->total_fh,
                'asset_csn' => $pkNyu->total_fc,
                'running_hours' => 6420.25,
                'running_cycles' => 5120,
                'running_days' => 803,
                'tso_hours' => 2450.25,
                'cso_cycles' => 1980,
                'expired_date' => '2030-05-10',
                'forecast_date' => '2028-03-01',
                'overhaul_count' => 1,
                'last_overhaul_date' => '2024-09-15',
                'overhaul_history' => [
                    [
                        'date' => '2024-09-15',
                        'remarks' => 'First scheduled NLG Overhaul at GMF; TSO/CSO reset to 0.',
                        'asset_tsn' => 16000.00,
                        'asset_csn' => 12230,
                        'recorded_by' => 'Maintenance Planner',
                    ],
                ],
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'NLG_Overhaul_Release.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $pt1->recalculateRemaining();
            $pt1->save();

            $pt2 = new PlanningPartTimeComponent([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $eng1Scope?->id,
                'ata' => '73-20',
                'part_no' => '3051204-02',
                'serial_no' => 'HMU-ENG1-552',
                'description' => 'Hydro-Mechanical Unit (HMU)',
                'position' => 'ENG #1',
                'spec_limit_fh' => 6000.00,
                'spec_limit_fc' => null,
                'spec_limit_label' => '6,000 FH',
                'tracking_basis' => 'TSO',
                'installed_date' => '2023-06-01',
                'last_work_done_date' => '2023-06-01',
                'asset_tsn' => $pkNyu->total_fh,
                'asset_csn' => $pkNyu->total_fc,
                'running_hours' => 5150.00,
                'running_cycles' => 4100,
                'tso_hours' => 5150.00,
                'cso_cycles' => 4100,
                'forecast_date' => '2027-02-15',
                'overhaul_count' => 0,
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $pt2->recalculateRemaining();
            $pt2->save();
        }

        // Tab 5: Last Due & Next Due (CPCP)
        if (PlanningCpcpItem::where('aircraft_id', $pkNyu->id)->count() === 0) {
            $cp1 = new PlanningCpcpItem([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $airframeScope?->id,
                'mfg_reference' => 'MPD 53-10-00-104 (CPCP)',
                'description' => 'Fuselage Lower Bilge & Keel Beam Corrosion Prevention Detailed Inspection.',
                'task_man_hours' => '8.5 MH',
                'interval_repeat' => '4,000 FH / 24 MO',
                'last_done_date' => '2025-11-10',
                'last_done_hours' => 16500.00,
                'last_done_cycles' => 12650,
                'next_due_date' => '2027-11-10',
                'next_due_hours' => 20500.00,
                'next_due_cycles' => null,
                'forecast_date' => '2027-05-01',
                'forecast_note' => 'Align with C-Check Package',
                'is_cpcp' => true,
                'status' => 'OPEN',
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'CPCP_53_10_00_104.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $cp1->recalculateRemaining((float) $pkNyu->total_fh, (int) $pkNyu->total_fc);
            $cp1->save();

            $cp2 = new PlanningCpcpItem([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $mlgLhScope?->id,
                'mfg_reference' => 'MPD 32-11-00-201',
                'description' => 'MLG LH Wheel Well Structure & Hydraulic Lines Inspection.',
                'task_man_hours' => '4.0 MH',
                'interval_repeat' => '1,500 FH / 12 MO',
                'last_done_date' => '2026-04-01',
                'last_done_hours' => 17600.00,
                'last_done_cycles' => 13500,
                'next_due_date' => '2027-04-01',
                'next_due_hours' => 19100.00,
                'next_due_cycles' => 15000,
                'forecast_date' => '2027-01-20',
                'forecast_note' => 'A-Check Interval',
                'is_cpcp' => true,
                'status' => 'OPEN',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $cp2->recalculateRemaining((float) $pkNyu->total_fh, (int) $pkNyu->total_fc);
            $cp2->save();
        }

        // Tab 6: Life Limit Part (LLP)
        if (PlanningLlpComponent::where('aircraft_id', $pkNyu->id)->count() === 0) {
            $llp1 = new PlanningLlpComponent([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $eng1Scope?->id,
                'ata' => '72-30',
                'part_no' => '3040560-01',
                'serial_no' => 'IMP-HP-11904',
                'description' => 'High Pressure Impeller (PW127M Life Limited Part)',
                'position' => 'ENG #1 HP Stage',
                'installed_date' => '2021-03-15',
                'life_limit_hours' => null,
                'life_limit_cycles' => 15000,
                'life_limit_label' => '15,000 FC',
                'current_tsn' => 18450.25,
                'current_csn' => 14965,
                'expired_date' => null,
                'evidence_path' => 'documents/sample.pdf',
                'evidence_name' => 'LLP_BackToBirth_IMP11904.pdf',
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $llp1->recalculateRemaining();
            $llp1->save();

            $llp2 = new PlanningLlpComponent([
                'aircraft_id' => $pkNyu->id,
                'planning_asset_scope_id' => $eng2Scope?->id,
                'ata' => '72-50',
                'part_no' => '3041980-01',
                'serial_no' => 'DISK-PT1-8832',
                'description' => 'Power Turbine Stage 1 Disk',
                'position' => 'ENG #2 PT Stage 1',
                'installed_date' => '2022-01-10',
                'life_limit_hours' => 25000.00,
                'life_limit_cycles' => 20000,
                'life_limit_label' => '25,000 FH / 20,000 FC',
                'current_tsn' => 14200.00,
                'current_csn' => 11100,
                'created_by' => $plannerId,
                'updated_by' => $plannerId,
            ]);
            $llp2->recalculateRemaining();
            $llp2->save();
        }
    }
}
