<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftDocumentFolder;
use App\Models\AircraftType;
use App\Models\Manufacturer;
use App\Models\TechnicalDocument;
use App\Models\User;
use Illuminate\Database\Seeder;

class AircraftDocumentFolderSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure ATR 72-600 & PK-NYU (MSN: 1153) exist
        $atr = Manufacturer::firstOrCreate(['name' => 'ATR']);
        $atr72 = AircraftType::firstOrCreate([
            'name' => 'ATR 72-600',
            'manufacturer_id' => $atr->id,
        ]);

        $pkNyu = Aircraft::updateOrCreate(
            ['registration_number' => 'PK-NYU'],
            [
                'aircraft_type_id' => $atr72->id,
                'msn' => '1153',
                'total_fh' => 18450.25,
                'total_fc' => 14210,
                'status' => 'Serviceable',
            ]
        );

        // Migrate legacy codes from initial draft if present (B03 -> B003, MDD -> MFR-DELIVERY)
        foreach (['B03' => 'B003', 'MDD' => 'MFR-DELIVERY'] as $oldCode => $newCode) {
            $oldFolders = AircraftDocumentFolder::where('code', $oldCode)->get();
            foreach ($oldFolders as $oldFolder) {
                $existsNew = AircraftDocumentFolder::where('aircraft_id', $oldFolder->aircraft_id)
                    ->where('code', $newCode)
                    ->first();
                if ($existsNew) {
                    TechnicalDocument::where('aircraft_document_folder_id', $oldFolder->id)
                        ->update(['aircraft_document_folder_id' => $existsNew->id]);
                    $oldFolder->delete();
                } else {
                    $oldFolder->update(['code' => $newCode]);
                }
            }
        }

        // 2. Define canonical folder blueprint based on PK-NYU_MSN_1153 & Notes Role Akses Division.txt
        $foldersBlueprint = [
            // QUALITY
            ['code' => 'A001', 'name' => 'A001. C Of A (Certificate of Airworthiness)', 'owner_division' => 'Quality'],
            ['code' => 'A002', 'name' => 'A002. Certificate of Registration', 'owner_division' => 'Quality'],
            ['code' => 'A003', 'name' => 'A003. Airworthiness Review Certificate', 'owner_division' => 'Quality'],
            ['code' => 'A004', 'name' => 'A004. Noise Certificate', 'owner_division' => 'Quality'],
            ['code' => 'A005', 'name' => 'A005. Radio Station License including installed list of all Radio transmitting equipment', 'owner_division' => 'Quality'],
            ['code' => 'A006', 'name' => 'A006. Missing / Reserved Document', 'owner_division' => 'Quality', 'is_missing' => true],
            ['code' => 'B012', 'name' => 'B012. Quality Assurance Airworthiness Audit Summary', 'owner_division' => 'Quality'],
            ['code' => 'C011', 'name' => 'C011. CMR_S', 'owner_division' => 'Quality'],
            ['code' => 'C012', 'name' => 'C012. Quality Release & Independent Inspection Records', 'owner_division' => 'Quality'],
            ['code' => 'E006', 'name' => 'E006. Service Difficulty Reports (SDR)', 'owner_division' => 'Quality'],
            ['code' => 'K009', 'name' => 'K009. Propeller Quality Release & Audit Certificate', 'owner_division' => 'Quality'],

            // ENGINEERING
            ['code' => 'A007', 'name' => 'A007. Weight & Balance Report', 'owner_division' => 'Engineering'],
            ['code' => 'A008', 'name' => 'A008. Certificate of Sanitary Construction (if applicable)', 'owner_division' => 'Engineering'],
            ['code' => 'A009', 'name' => 'A009. Certificate of Conformance (Embraer and ATR)', 'owner_division' => 'Engineering'],
            ['code' => 'A010', 'name' => 'A010. Aircraft Interior Burn Certification', 'owner_division' => 'Engineering'],
            ['code' => 'A011', 'name' => 'A011. Modification / STC Approval Certificate', 'owner_division' => 'Engineering'],
            ['code' => 'B003', 'name' => 'B003. Certified status of Manufacturer Service Bulletins incorporated', 'owner_division' => 'Engineering'],
            ['code' => 'B004', 'name' => 'B004. Certified status of all Airframe Non-Manufacturer Modifications incorporated (including STC’s)', 'owner_division' => 'Engineering'],
            ['code' => 'B013', 'name' => 'B013. Certified map of structural repairs and allowable damage', 'owner_division' => 'Engineering'],
            ['code' => 'B015', 'name' => 'B015. Statement of the Aircraft eligible Type Certification', 'owner_division' => 'Engineering'],
            ['code' => 'B016', 'name' => 'B016. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'B017', 'name' => 'B017. Certified statement of Oil and Fluid types used in Aircraft, Engines and APU', 'owner_division' => 'Engineering'],
            ['code' => 'B018', 'name' => 'B018. Avionics & Software Configuration List', 'owner_division' => 'Engineering'],
            ['code' => 'B019', 'name' => 'B019. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'B020', 'name' => 'B020. Certified Flight Data Recorder (FDR) report', 'owner_division' => 'Engineering'],
            ['code' => 'B021', 'name' => 'B021. Cockpit Voice Recorder (CVR) Test Report', 'owner_division' => 'Engineering'],
            ['code' => 'C004', 'name' => 'C004. Heavy Structural Check & Major Repair Records', 'owner_division' => 'Engineering'],
            ['code' => 'C005', 'name' => 'C005. CPCP/ISIP certified maintenance task cards', 'owner_division' => 'Engineering'],
            ['code' => 'C006', 'name' => 'C006. AD_STATUS', 'owner_division' => 'Engineering'],
            ['code' => 'C007', 'name' => 'C007. SB STATUS', 'owner_division' => 'Engineering'],
            ['code' => 'C008', 'name' => 'C008. MOD Status list', 'owner_division' => 'Engineering'],
            ['code' => 'C009', 'name' => 'C009. Dent & Buckle Chart Records', 'owner_division' => 'Engineering'],
            ['code' => 'C010', 'name' => 'C010. File for each operational capability compliance inspection (e.g. ETOPS)', 'owner_division' => 'Engineering'],
            ['code' => 'C013', 'name' => 'C013. Weighing Report & Flight Control Balancing', 'owner_division' => 'Engineering'],
            ['code' => 'C014', 'name' => 'C014. Last Demonstration Flight Report and relevant Technical Log', 'owner_division' => 'Engineering'],
            ['code' => 'C015', 'name' => 'C015. STR_SSI (Structural Significant Items)', 'owner_division' => 'Engineering'],
            ['code' => 'C016', 'name' => 'C016. Compass Deviation Report including certified task card', 'owner_division' => 'Engineering'],
            ['code' => 'C018', 'name' => 'C018. PRESERVATION PROGRAM', 'owner_division' => 'Engineering'],
            ['code' => 'D001', 'name' => 'D001. Layout of Passenger Accommodation Drawing (LOPA), including Seat Part Numbers', 'owner_division' => 'Engineering'],
            ['code' => 'D002', 'name' => 'D002. Galley Drawings & Overhaul Manuals', 'owner_division' => 'Engineering'],
            ['code' => 'D003', 'name' => 'D003. Emergency Equipment Drawing with item description and Part Number', 'owner_division' => 'Engineering'],
            ['code' => 'D004', 'name' => 'D004. Inventory of Loose and Galley Equipment', 'owner_division' => 'Engineering'],
            ['code' => 'D005', 'name' => 'D005. Cabin Placards & Markings Configuration', 'owner_division' => 'Engineering'],
            ['code' => 'E001', 'name' => 'E001. Certificate of Airworthiness for Export at Manufacture', 'owner_division' => 'Engineering'],
            ['code' => 'E002', 'name' => 'E002. Manufacturer Report of ADs Incorporated at Manufacture', 'owner_division' => 'Engineering'],
            ['code' => 'E003', 'name' => 'E003. Manufacturer Original Component Fitted Listing', 'owner_division' => 'Engineering'],
            ['code' => 'E004', 'name' => 'E004. Manufacturer\'s Repair-Alteration Report', 'owner_division' => 'Engineering'],
            ['code' => 'E005', 'name' => 'E005. Manufacturer Report of SBs & Optional Modifications at Manufacture', 'owner_division' => 'Engineering'],
            ['code' => 'E007', 'name' => 'E007. Aircraft Historical Miscellaneous Log', 'owner_division' => 'Engineering'],
            ['code' => 'F006', 'name' => 'F006. Manufacturer Delivery Documents (Engine)', 'owner_division' => 'Engineering'],
            ['code' => 'F007', 'name' => 'F007. All Historical FULL Engine-Module Shop Visit Reports', 'owner_division' => 'Engineering'],
            ['code' => 'F008', 'name' => 'F008. Individual Total Cycle Substantiation Data for Engine LLPs', 'owner_division' => 'Engineering'],
            ['code' => 'F009', 'name' => 'F009. Condition Monitoring Report', 'owner_division' => 'Engineering'],
            ['code' => 'F011', 'name' => 'F011. Last Borescope Report (Including Video/Photos)', 'owner_division' => 'Engineering'],
            ['code' => 'F012', 'name' => 'F012. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'F013', 'name' => 'F013. Engine Test Cell Run Report', 'owner_division' => 'Engineering'],
            ['code' => 'F014', 'name' => 'F014. Engine Incident Clearance Statement (ICS)', 'owner_division' => 'Engineering'],
            ['code' => 'F015', 'name' => 'F015. Engine ETOPS Compliance Report & Task Cards', 'owner_division' => 'Engineering'],
            ['code' => 'F016', 'name' => 'F016. Type of Engine Oil Used Certification', 'owner_division' => 'Engineering'],
            ['code' => 'F017', 'name' => 'F017. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'F018', 'name' => 'F018. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'F019', 'name' => 'F019. Engine Boroscope / Special Inspection Supplementary Records', 'owner_division' => 'Engineering'],
            ['code' => 'F020', 'name' => 'F020. Certified Maintenance Task Cards - Long Term Preservation', 'owner_division' => 'Engineering'],
            ['code' => 'F021', 'name' => 'F021. Certified Maintenance Task Cards - Fan Blade Distribution Sheet', 'owner_division' => 'Engineering'],
            ['code' => 'F022', 'name' => 'F022. Certified Maintenance Task Cards - Last Fan Blade Lubrication', 'owner_division' => 'Engineering'],
            ['code' => 'F023', 'name' => 'F023. Certified Maintenance Task Cards - Engine Mount NDT Inspection', 'owner_division' => 'Engineering'],
            ['code' => 'F024', 'name' => 'F024. Certified Engine Component Configuration list', 'owner_division' => 'Engineering'],
            ['code' => 'F025', 'name' => 'F025. Engine Module Configuration & Build Standard', 'owner_division' => 'Engineering'],
            ['code' => 'F026', 'name' => 'F026. Engine Trend Monitoring & Power Assurance Records', 'owner_division' => 'Engineering'],
            ['code' => 'F027', 'name' => 'F027. Engine Accessories & QEC Component List', 'owner_division' => 'Engineering'],
            ['code' => 'F028', 'name' => 'F028. Engine Taskcard C-Check', 'owner_division' => 'Engineering'],
            ['code' => 'I001', 'name' => 'I001. Airworthiness Release Certificate from Last Overhaul', 'owner_division' => 'Engineering'],
            ['code' => 'I002', 'name' => 'I002. Certified Status of Life Limited Parts (LLPs) for Each Landing Gear', 'owner_division' => 'Engineering'],
            ['code' => 'I003', 'name' => 'I003. Missing / Reserved Document', 'owner_division' => 'Engineering', 'is_missing' => true],
            ['code' => 'I004', 'name' => 'I004. Certified Log Card', 'owner_division' => 'Engineering'],
            ['code' => 'K003', 'name' => 'K003. Status SB Propeller', 'owner_division' => 'Engineering'],

            // PLANNING
            ['code' => 'B001', 'name' => 'B001. Certified current Time in Service (Hours & Cycles) & Maintenance Status', 'owner_division' => 'Planning'],
            ['code' => 'B002', 'name' => 'B002. Maintenance Program & Check Interval Summary', 'owner_division' => 'Planning'],
            ['code' => 'B005', 'name' => 'B005. Missing / Reserved Document', 'owner_division' => 'Planning', 'is_missing' => true],
            ['code' => 'B006', 'name' => 'B006. Certified status of CPCP/ISIP Tasks (if applicable)', 'owner_division' => 'Planning'],
            ['code' => 'B007', 'name' => 'B007. Airworthiness Directives (AD) Compliance Summary', 'owner_division' => 'Planning'],
            ['code' => 'B008', 'name' => 'B008. Certified status of OC/CM Components', 'owner_division' => 'Planning'],
            ['code' => 'B009', 'name' => 'B009. Life Limited Parts (LLP) Airframe Status', 'owner_division' => 'Planning'],
            ['code' => 'B011', 'name' => 'B011. Out of Phase / Special Inspection Status', 'owner_division' => 'Planning'],
            ['code' => 'B014', 'name' => 'B014. CMR Status (Certification Maintenance Requirements)', 'owner_division' => 'Planning'],
            ['code' => 'B022', 'name' => 'B022. Aircraft Flight Time Report / Aircraft Log Book', 'owner_division' => 'Planning'],
            ['code' => 'C001', 'name' => 'C001. Aircraft Technical Logs (minimum of last 3 years)', 'owner_division' => 'Planning'],
            ['code' => 'C002', 'name' => 'C002. A Checks - Last complete cycle of A Checks (or equivalent)', 'owner_division' => 'Planning'],
            ['code' => 'C003', 'name' => 'C003. C Checks - Last complete cycle of C Checks (or equivalent)', 'owner_division' => 'Planning'],
            ['code' => 'C017', 'name' => 'C017. Certified Current Records Inventory (including full inventory of boxes delivered)', 'owner_division' => 'Planning'],
            ['code' => 'F001', 'name' => 'F001. Certified Statement of Engine Total Time in Service (Hours & Cycles)', 'owner_division' => 'Planning'],
            ['code' => 'F002', 'name' => 'F002. Certified Status of Engine Airworthiness Directives (AD)', 'owner_division' => 'Planning'],
            ['code' => 'F003', 'name' => 'F003. Certified Status of Engine Service Bulletins (SB)', 'owner_division' => 'Planning'],
            ['code' => 'F004', 'name' => 'F004. Engine Maintenance Program & Shop Visit Forecast', 'owner_division' => 'Planning'],
            ['code' => 'F005', 'name' => 'F005. Certified Engine Life Limited Parts (LLP) Listing & Remaining Cycles', 'owner_division' => 'Planning'],
            ['code' => 'F010', 'name' => 'F010. Engine Log Book Master Records of Installation & Removals', 'owner_division' => 'Planning'],
            ['code' => 'H001', 'name' => 'H001. HARDTIME STATUS', 'owner_division' => 'Planning'],
            ['code' => 'H002', 'name' => 'H002. OC-CM LIST', 'owner_division' => 'Planning'],
            ['code' => 'K001', 'name' => 'K001. Certified Statement of Propeller Total Time & Cycles', 'owner_division' => 'Planning'],
            ['code' => 'K002', 'name' => 'K002. Status AD Propeller', 'owner_division' => 'Planning'],
            ['code' => 'K004', 'name' => 'K004. Missing / Reserved Document', 'owner_division' => 'Planning', 'is_missing' => true],
            ['code' => 'K005', 'name' => 'K005. Propeller Overhaul & Hub/Blade Log Cards', 'owner_division' => 'Planning'],
            ['code' => 'K006', 'name' => 'K006. Propeller Installation & Removal History', 'owner_division' => 'Planning'],
            ['code' => 'K007', 'name' => 'K007. Propeller Balance & Track Records', 'owner_division' => 'Planning'],
            ['code' => 'K008', 'name' => 'K008. For each LLP Provide total cyc hrs substantiation since new', 'owner_division' => 'Planning'],

            // MTC
            ['code' => 'B010', 'name' => 'B010. List of Deferred Maintenance Items', 'owner_division' => 'MTC'],
        ];

        // J001 - J020 (All Role View-Only, owned by Engineering)
        for ($i = 1; $i <= 20; $i++) {
            $code = 'J' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $name = match ($code) {
                'J013' => 'J013. Engine Illustrated Parts Manual',
                'J015' => 'J015. Maintenance Planning Data Document',
                default => "{$code}. Aircraft & Engine Manuals",
            };

            $foldersBlueprint[] = [
                'code' => $code,
                'name' => $name,
                'owner_division' => 'Engineering',
                'is_view_only_for_others' => true,
            ];
        }

        // 3. Seed folders for all aircraft units
        $aircrafts = Aircraft::all();
        foreach ($aircrafts as $aircraft) {
            foreach ($foldersBlueprint as $item) {
                AircraftDocumentFolder::updateOrCreate(
                    [
                        'aircraft_id' => $aircraft->id,
                        'code' => $item['code'],
                    ],
                    [
                        'name' => $item['name'],
                        'owner_division' => $item['owner_division'],
                        'is_view_only_for_others' => $item['is_view_only_for_others'] ?? false,
                        'is_missing' => $item['is_missing'] ?? false,
                    ]
                );
            }

            // Special Manufacturer Delivery Documents folder (MFR-DELIVERY)
            AircraftDocumentFolder::updateOrCreate(
                [
                    'aircraft_id' => $aircraft->id,
                    'code' => 'MFR-DELIVERY',
                ],
                [
                    'name' => $aircraft->registration_number === 'PK-NYU'
                        ? 'Manufacturer Delivery Documents PK-NYU (Paket Dokumen Delivery Pabrikan PK-NYU)'
                        : "Manufacturer Delivery Documents {$aircraft->registration_number} (Paket Dokumen Delivery Pabrikan)",
                    'owner_division' => 'Engineering',
                    'is_view_only_for_others' => false,
                    'is_missing' => false,
                ]
            );
        }

        // 4. Seed sample PDF documents for PK-NYU so each division & view-only folder has ready-to-preview data
        $adminId = User::where('email', 'admin@eap.test')->value('id') ?? User::first()?->id;
        if ($adminId) {
            $samples = [
                ['code' => 'A001', 'title' => 'Certificate of Airworthiness PK-NYU', 'doc_number' => 'PK-NYU-COA-001', 'division' => 'Quality'],
                ['code' => 'C006', 'title' => 'Airworthiness Directives Status Summary PK-NYU', 'doc_number' => 'PK-NYU-AD-2026', 'division' => 'Engineering'],
                ['code' => 'B001', 'title' => 'Certified Time in Service & Maintenance Status', 'doc_number' => 'PK-NYU-TIS-2026', 'division' => 'Planning'],
                ['code' => 'B010', 'title' => 'Deferred Maintenance Items (MEL/DMI) Log', 'doc_number' => 'PK-NYU-DMI-014', 'division' => 'MTC'],
                ['code' => 'J013', 'title' => 'PW127M Engine Illustrated Parts Manual', 'doc_number' => 'EIPM-PW127M-R4', 'division' => 'Engineering'],
                ['code' => 'J015', 'title' => 'ATR 72-600 Maintenance Planning Data (MPD)', 'doc_number' => 'MPD-ATR72-600', 'division' => 'Engineering'],
            ];

            foreach ($samples as $sample) {
                $folder = AircraftDocumentFolder::where('aircraft_id', $pkNyu->id)
                    ->where('code', $sample['code'])
                    ->first();

                if ($folder && $folder->documents()->count() === 0) {
                    $uploaderId = User::where('division', $sample['division'])->value('id') ?? $adminId;

                    TechnicalDocument::create([
                        'title' => $sample['title'],
                        'doc_number' => $sample['doc_number'],
                        'category' => 'Aircraft Archive',
                        'aircraft_id' => $pkNyu->id,
                        'aircraft_document_folder_id' => $folder->id,
                        'compliance_status' => 'Approved',
                        'file_path' => 'documents/sample.pdf',
                        'file_name' => $sample['doc_number'] . '.pdf',
                        'version' => 1,
                        'uploaded_by' => $uploaderId,
                        'approved_by' => $adminId,
                    ]);
                }
            }
        }
    }
}
