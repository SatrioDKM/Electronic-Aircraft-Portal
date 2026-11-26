<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\AtaChapter;
use App\Models\AuditLog;
use App\Models\FlightLog;
use App\Models\JobCard;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Part;
use App\Models\PartHistory;
use App\Models\TechnicalDocument;
use App\Models\User;
use App\Models\WorkPackage;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Reset Spatie permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Define Permissions
        $permissions = [
            'view_quality',
            'manage_quality',
            'view_engineering',
            'manage_engineering',
            'view_planning',
            'manage_planning',
            'view_mtc',
            'manage_mtc',
            'approve_documents',
            'manage_roles',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        // 3. Define Roles & Assign Permissions
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::all());

        $headOfTechnicalRole = Role::firstOrCreate(['name' => 'Head of Technical', 'guard_name' => 'web']);
        $headOfTechnicalRole->syncPermissions([
            'view_quality',
            'view_engineering',
            'view_planning',
            'view_mtc',
            'approve_documents',
        ]);

        $qualityRole = Role::firstOrCreate(['name' => 'Quality', 'guard_name' => 'web']);
        $qualityRole->syncPermissions([
            'view_quality',
            'manage_quality',
            'approve_documents',
        ]);

        $engineeringRole = Role::firstOrCreate(['name' => 'Engineering', 'guard_name' => 'web']);
        $engineeringRole->syncPermissions([
            'view_engineering',
            'manage_engineering',
            'view_planning',
            'view_mtc',
        ]);

        $planningRole = Role::firstOrCreate(['name' => 'Planning', 'guard_name' => 'web']);
        $planningRole->syncPermissions([
            'view_planning',
            'manage_planning',
            'view_mtc',
            'view_engineering',
        ]);

        $mtcRole = Role::firstOrCreate(['name' => 'MTC', 'guard_name' => 'web']);
        $mtcRole->syncPermissions([
            'view_mtc',
            'manage_mtc',
        ]);

        // 4. Create 5 Demo Accounts (password: password)
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@eap.test'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'division' => 'System',
                'position' => 'Head of IT & System Administrator',
                'is_active' => true,
            ]
        );
        $adminUser->syncRoles([$superAdminRole]);

        $qualityUser = User::updateOrCreate(
            ['email' => 'quality@eap.test'],
            [
                'name' => 'Quality Inspector',
                'password' => Hash::make('password'),
                'division' => 'Quality',
                'position' => 'Senior Quality Assurance Specialist',
                'is_active' => true,
            ]
        );
        $qualityUser->syncRoles([$qualityRole]);

        $engineeringUser = User::updateOrCreate(
            ['email' => 'engineering@eap.test'],
            [
                'name' => 'Systems Engineer',
                'password' => Hash::make('password'),
                'division' => 'Engineering',
                'position' => 'Lead Aircraft Systems Engineer',
                'is_active' => true,
            ]
        );
        $engineeringUser->syncRoles([$engineeringRole]);

        $planningUser = User::updateOrCreate(
            ['email' => 'planning@eap.test'],
            [
                'name' => 'Maintenance Planner',
                'password' => Hash::make('password'),
                'division' => 'Planning',
                'position' => 'Aircraft Maintenance Planner',
                'is_active' => true,
            ]
        );
        $planningUser->syncRoles([$planningRole]);

        $mtcUser = User::updateOrCreate(
            ['email' => 'mtc@eap.test'],
            [
                'name' => 'Aircraft Technician',
                'password' => Hash::make('password'),
                'division' => 'MTC',
                'position' => 'Licensed Aircraft Maintenance Technician (A&P)',
                'is_active' => true,
            ]
        );
        $mtcUser->syncRoles([$mtcRole]);

        // 5. Aircraft Manufacturers & Types
        $boeing = Manufacturer::firstOrCreate(['name' => 'Boeing']);
        $atr = Manufacturer::firstOrCreate(['name' => 'ATR']);

        $b737 = AircraftType::firstOrCreate(
            ['name' => 'B737-800', 'manufacturer_id' => $boeing->id]
        );
        $atr72 = AircraftType::firstOrCreate(
            ['name' => 'ATR 72-600', 'manufacturer_id' => $atr->id]
        );

        // 6. Aircraft Fleet Units
        $aircraft1 = Aircraft::updateOrCreate(
            ['registration_number' => 'PK-EAP01'],
            [
                'aircraft_type_id' => $b737->id,
                'msn' => '39412',
                'total_fh' => 12500.50,
                'total_fc' => 8420,
                'status' => 'Serviceable',
            ]
        );

        $aircraft2 = Aircraft::updateOrCreate(
            ['registration_number' => 'PK-EAP02'],
            [
                'aircraft_type_id' => $atr72->id,
                'msn' => '1452',
                'total_fh' => 6420.00,
                'total_fc' => 5100,
                'status' => 'Under Maintenance',
            ]
        );

        // 7. ATA Chapters (Minimal 5 standard chapters)
        $ata24 = AtaChapter::firstOrCreate(['chapter_code' => '24'], ['title' => 'Electrical Power']);
        $ata27 = AtaChapter::firstOrCreate(['chapter_code' => '27'], ['title' => 'Flight Controls']);
        $ata29 = AtaChapter::firstOrCreate(['chapter_code' => '29'], ['title' => 'Hydraulic Power']);
        $ata32 = AtaChapter::firstOrCreate(['chapter_code' => '32'], ['title' => 'Landing Gear']);
        $ata72 = AtaChapter::firstOrCreate(['chapter_code' => '72'], ['title' => 'Engine']);

        // 8. Parts (10 installed parts across PK-EAP01 & PK-EAP02)
        // 6 Normal condition parts
        $part1 = Part::updateOrCreate(
            ['serial_number' => 'CFM-948101'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata72->id,
                'part_number' => '305-000-101-0',
                'name' => 'CFM56-7B26 Turbofan Engine #1',
                'status' => 'Installed',
                'tsn_fh' => 12500.50,
                'csn_fc' => 8420,
                'tso_fh' => 2500.00,
                'cso_fc' => 1600,
                'limit_fh' => 10000.00,
                'limit_fc' => 6000,
                'expiry_date' => null,
            ]
        );

        $part2 = Part::updateOrCreate(
            ['serial_number' => 'CFM-948102'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata72->id,
                'part_number' => '305-000-101-0',
                'name' => 'CFM56-7B26 Turbofan Engine #2',
                'status' => 'Installed',
                'tsn_fh' => 12500.50,
                'csn_fc' => 8420,
                'tso_fh' => 2500.00,
                'cso_fc' => 1600,
                'limit_fh' => 10000.00,
                'limit_fc' => 6000,
                'expiry_date' => null,
            ]
        );

        $part3 = Part::updateOrCreate(
            ['serial_number' => 'MLG-8401L'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata32->id,
                'part_number' => '162A1100-5',
                'name' => 'Main Landing Gear Left Shock Strut',
                'status' => 'Installed',
                'tsn_fh' => 12500.50,
                'csn_fc' => 8420,
                'tso_fh' => 1200.00,
                'cso_fc' => 800,
                'limit_fh' => 15000.00,
                'limit_fc' => 10000,
                'expiry_date' => null,
            ]
        );

        $part4 = Part::updateOrCreate(
            ['serial_number' => 'PCU-7721'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata27->id,
                'part_number' => '31010-103',
                'name' => 'Elevator Power Control Unit (PCU)',
                'status' => 'Installed',
                'tsn_fh' => 5100.00,
                'csn_fc' => 3400,
                'tso_fh' => 1100.00,
                'cso_fc' => 800,
                'limit_fh' => 6000.00,
                'limit_fc' => 4000,
                'expiry_date' => null,
            ]
        );

        $part5 = Part::updateOrCreate(
            ['serial_number' => 'PW-12701'],
            [
                'aircraft_id' => $aircraft2->id,
                'ata_chapter_id' => $ata72->id,
                'part_number' => '3037100-01',
                'name' => 'Pratt & Whitney PW127M Turboprop Engine #1',
                'status' => 'Installed',
                'tsn_fh' => 6420.00,
                'csn_fc' => 5100,
                'tso_fh' => 1420.00,
                'cso_fc' => 1100,
                'limit_fh' => 8000.00,
                'limit_fc' => 6000,
                'expiry_date' => null,
            ]
        );

        $part6 = Part::updateOrCreate(
            ['serial_number' => 'NLG-3309'],
            [
                'aircraft_id' => $aircraft2->id,
                'ata_chapter_id' => $ata32->id,
                'part_number' => '201071001',
                'name' => 'Nose Landing Gear Actuator Assembly',
                'status' => 'Installed',
                'tsn_fh' => 6420.00,
                'csn_fc' => 5100,
                'tso_fh' => 2100.00,
                'cso_fc' => 1650,
                'limit_fh' => 9000.00,
                'limit_fc' => 7000,
                'expiry_date' => null,
            ]
        );

        // 2 Warning condition parts (near FH or FC limit)
        $part7 = Part::updateOrCreate(
            ['serial_number' => 'HP-2910'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata29->id,
                'part_number' => '54101-02',
                'name' => 'Hydraulic Engine Driven Pump (EDP) System A',
                'status' => 'Installed',
                'tsn_fh' => 6200.00,
                'csn_fc' => 4100,
                'tso_fh' => 1965.50, // Limit 2000 FH -> Remaining 34.5 FH (Warning)
                'cso_fc' => 1420,
                'limit_fh' => 2000.00,
                'limit_fc' => 1500,
                'expiry_date' => null,
            ]
        );

        $part8 = Part::updateOrCreate(
            ['serial_number' => 'IDG-4412'],
            [
                'aircraft_id' => $aircraft1->id,
                'ata_chapter_id' => $ata24->id,
                'part_number' => '761569B',
                'name' => 'Integrated Drive Generator (IDG) 90kVA',
                'status' => 'Installed',
                'tsn_fh' => 3800.00,
                'csn_fc' => 2800,
                'tso_fh' => 1890.00,
                'cso_fc' => 1485, // Limit 1500 FC -> Remaining 15 FC (Warning)
                'limit_fh' => 2000.00,
                'limit_fc' => 1500,
                'expiry_date' => null,
            ]
        );

        // 2 Critical condition parts (expiry date within 7 days)
        $part9 = Part::updateOrCreate(
            ['serial_number' => 'BAT-9901'],
            [
                'aircraft_id' => $aircraft2->id,
                'ata_chapter_id' => $ata24->id,
                'part_number' => '40178-1',
                'name' => 'Emergency Battery Power Unit 24V 40Ah',
                'status' => 'Installed',
                'tsn_fh' => 1200.00,
                'csn_fc' => 950,
                'tso_fh' => 600.00,
                'cso_fc' => 480,
                'limit_fh' => null,
                'limit_fc' => null,
                'expiry_date' => Carbon::now()->addDays(3)->toDateString(), // Critical: expires in 3 days!
            ]
        );

        $part10 = Part::updateOrCreate(
            ['serial_number' => 'HFM-5512'],
            [
                'aircraft_id' => $aircraft2->id,
                'ata_chapter_id' => $ata29->id,
                'part_number' => 'HFM-8820',
                'name' => 'Hydraulic Return Filter Differential Pressure Element',
                'status' => 'Installed',
                'tsn_fh' => 950.00,
                'csn_fc' => 780,
                'tso_fh' => 485.00,
                'cso_fc' => 390,
                'limit_fh' => 500.00,
                'limit_fc' => 400,
                'expiry_date' => Carbon::now()->addDays(6)->toDateString(), // Critical: expiry within 6 days!
            ]
        );

        // 9. Flight Logs (Realistic historical entries)
        FlightLog::create([
            'aircraft_id' => $aircraft1->id,
            'flight_date' => Carbon::now()->subDays(1)->toDateString(),
            'log_number' => 'FL-2026-8801',
            'added_fh' => 3.50,
            'added_fc' => 2,
            'recorded_by' => $mtcUser->id,
        ]);

        FlightLog::create([
            'aircraft_id' => $aircraft2->id,
            'flight_date' => Carbon::now()->subDays(5)->toDateString(),
            'log_number' => 'FL-2026-7740',
            'added_fh' => 2.00,
            'added_fc' => 1,
            'recorded_by' => $mtcUser->id,
        ]);

        // 10. Part Histories
        PartHistory::create([
            'part_id' => $part7->id,
            'aircraft_id' => $aircraft1->id,
            'action' => 'Installed',
            'fh_at_event' => 4234.50,
            'fc_at_event' => 2680,
            'remarks' => 'Hydraulic EDP installed following scheduled shop overhaul.',
            'event_date' => Carbon::now()->subMonths(6)->toDateString(),
            'recorded_by' => $mtcUser->id,
        ]);

        PartHistory::create([
            'part_id' => $part9->id,
            'aircraft_id' => $aircraft2->id,
            'action' => 'Installed',
            'fh_at_event' => 5820.00,
            'fc_at_event' => 4620,
            'remarks' => 'Emergency Battery installed with valid 1-year calibration life.',
            'event_date' => Carbon::now()->subMonths(11)->toDateString(),
            'recorded_by' => $mtcUser->id,
        ]);

        // 11. Work Package & Job Cards
        // Active Work Package WP-2026-001 - A-Check PK-EAP02
        $workPackage = WorkPackage::updateOrCreate(
            ['wp_number' => 'WP-2026-001'],
            [
                'aircraft_id' => $aircraft2->id,
                'title' => 'A-Check PK-EAP02',
                'planned_start' => Carbon::now()->subDays(3)->toDateString(),
                'planned_end' => Carbon::now()->addDays(4)->toDateString(),
                'status' => 'In Progress',
                'created_by' => $planningUser->id,
            ]
        );

        // 5 Job Cards: 3 Completed, 1 In Progress, 1 Pending -> Progress = 60.0%
        $jc1 = JobCard::updateOrCreate(
            ['jc_number' => 'JC-2026-001-01'],
            [
                'work_package_id' => $workPackage->id,
                'ata_chapter_id' => $ata29->id,
                'task_title' => 'Perform Hydraulic System A & B Leak and Operating Pressure Inspection',
                'status' => 'Completed',
                'completed_by' => $mtcUser->id,
                'inspected_by' => $qualityUser->id,
                'completed_at' => Carbon::now()->subDays(2),
            ]
        );

        $jc2 = JobCard::updateOrCreate(
            ['jc_number' => 'JC-2026-001-02'],
            [
                'work_package_id' => $workPackage->id,
                'ata_chapter_id' => $ata32->id,
                'task_title' => 'Main & Nose Landing Gear Brake Wear Pin and Tire Pressure Check',
                'status' => 'Completed',
                'completed_by' => $mtcUser->id,
                'inspected_by' => $qualityUser->id,
                'completed_at' => Carbon::now()->subDays(1),
            ]
        );

        $jc3 = JobCard::updateOrCreate(
            ['jc_number' => 'JC-2026-001-03'],
            [
                'work_package_id' => $workPackage->id,
                'ata_chapter_id' => $ata72->id,
                'task_title' => 'Engine PW127M Magnetic Chip Detector & Oil Scavenge Filter Inspection',
                'status' => 'Completed',
                'completed_by' => $mtcUser->id,
                'inspected_by' => $qualityUser->id,
                'completed_at' => Carbon::now()->subHours(10),
            ]
        );

        $jc4 = JobCard::updateOrCreate(
            ['jc_number' => 'JC-2026-001-04'],
            [
                'work_package_id' => $workPackage->id,
                'ata_chapter_id' => $ata24->id,
                'task_title' => 'Emergency Battery Pack 24V Operational Capacity Test & Replacement',
                'status' => 'In Progress',
                'completed_by' => null,
                'inspected_by' => null,
                'completed_at' => null,
            ]
        );

        $jc5 = JobCard::updateOrCreate(
            ['jc_number' => 'JC-2026-001-05'],
            [
                'work_package_id' => $workPackage->id,
                'ata_chapter_id' => $ata27->id,
                'task_title' => 'Aileron, Rudder and Elevator Primary Control Rigging Tension Check',
                'status' => 'Pending',
                'completed_by' => null,
                'inspected_by' => null,
                'completed_at' => null,
            ]
        );

        // 12. Materials (5 inventory records)
        Material::updateOrCreate(
            ['part_number' => 'AEROSHELL-W100'],
            [
                'name' => 'AeroShell Aviation Turbine & Piston Engine Oil W100',
                'category' => 'Consumable',
                'stock_qty' => 48,
                'unit' => 'Quart',
                'min_stock' => 20,
            ]
        );

        Material::updateOrCreate(
            ['part_number' => 'BMS3-11-HYD'],
            [
                'name' => 'Skydrol LD-4 Type IV Fire Resistant Aviation Hydraulic Fluid',
                'category' => 'Consumable',
                'stock_qty' => 24,
                'unit' => 'Gallon',
                'min_stock' => 10,
            ]
        );

        Material::updateOrCreate(
            ['part_number' => 'MLG-BRK-DISC-01'],
            [
                'name' => 'Carbon Multi-Disc Brake Assembly B737-800',
                'category' => 'Rotable',
                'stock_qty' => 4,
                'unit' => 'EA',
                'min_stock' => 2,
            ]
        );

        Material::updateOrCreate(
            ['part_number' => 'PW-INJECTOR-SET'],
            [
                'name' => 'PW127M High Pressure Fuel Nozzle Injector Set',
                'category' => 'Rotable',
                'stock_qty' => 6,
                'unit' => 'Set',
                'min_stock' => 3,
            ]
        );

        Material::updateOrCreate(
            ['part_number' => 'TORQUE-WRENCH-DIGI'],
            [
                'name' => 'Calibrated Precision Digital Torque Wrench 10-100 Nm',
                'category' => 'Tools',
                'stock_qty' => 5,
                'unit' => 'EA',
                'min_stock' => 2,
            ]
        );

        // 13. Technical Documents (6 records: Modifikasi, AD-SB, Quality-Control, Quality-Std)
        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'FAA-AD-2026-11-04'],
            [
                'title' => 'AD 2026-11-04 - Engine Fuel Pump Drive Shaft Inspection',
                'category' => 'AD-SB',
                'aircraft_id' => $aircraft1->id,
                'part_id' => $part1->id,
                'job_card_id' => null,
                'compliance_status' => 'Complied',
                'file_path' => 'documents/ad_sb/FAA-AD-2026-11-04.pdf',
                'file_name' => 'FAA-AD-2026-11-04.pdf',
                'version' => 1,
                'expiry_date' => null,
                'uploaded_by' => $engineeringUser->id,
                'approved_by' => $qualityUser->id,
            ]
        );

        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'BOEING-SB-737-29A1054'],
            [
                'title' => 'SB 737-29A1054 - Hydraulic System Return Filter Bypass Warning Circuit',
                'category' => 'AD-SB',
                'aircraft_id' => $aircraft1->id,
                'part_id' => $part7->id,
                'job_card_id' => null,
                'compliance_status' => 'In Progress',
                'file_path' => 'documents/ad_sb/BOEING-SB-737-29A1054.pdf',
                'file_name' => 'BOEING-SB-737-29A1054.pdf',
                'version' => 1,
                'expiry_date' => null,
                'uploaded_by' => $engineeringUser->id,
                'approved_by' => null,
            ]
        );

        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'EO-ATR-2026-001'],
            [
                'title' => 'MOD-2026-ATR-01 - Passenger Cabin LED Ambient & Reading Light Retrofit',
                'category' => 'Modifikasi',
                'aircraft_id' => $aircraft2->id,
                'part_id' => null,
                'job_card_id' => null,
                'compliance_status' => 'Approved',
                'file_path' => 'documents/modifications/EO-ATR-2026-001.pdf',
                'file_name' => 'EO-ATR-2026-001.pdf',
                'version' => 2,
                'expiry_date' => null,
                'uploaded_by' => $engineeringUser->id,
                'approved_by' => $qualityUser->id,
            ]
        );

        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'QC-SURV-2026-Q1'],
            [
                'title' => 'Annual Line Maintenance Quality Surveillance Audit Report Q1-2026',
                'category' => 'Quality-Control',
                'aircraft_id' => null,
                'part_id' => null,
                'job_card_id' => null,
                'compliance_status' => 'Complied',
                'file_path' => 'documents/quality/QC-SURV-2026-Q1.pdf',
                'file_name' => 'QC-SURV-2026-Q1.pdf',
                'version' => 1,
                'expiry_date' => '2027-03-31',
                'uploaded_by' => $qualityUser->id,
                'approved_by' => $qualityUser->id,
            ]
        );

        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'SOP-ENG-QS-042'],
            [
                'title' => 'Standard Operating Procedure - Critical Torquing and Safety Wire Quality Standard',
                'category' => 'Quality-Std',
                'aircraft_id' => null,
                'part_id' => null,
                'job_card_id' => null,
                'compliance_status' => 'Complied',
                'file_path' => 'documents/standards/SOP-ENG-QS-042.pdf',
                'file_name' => 'SOP-ENG-QS-042.pdf',
                'version' => 3,
                'expiry_date' => '2028-01-01',
                'uploaded_by' => $qualityUser->id,
                'approved_by' => $qualityUser->id,
            ]
        );

        TechnicalDocument::updateOrCreate(
            ['doc_number' => 'QA-AUDIT-2026-08'],
            [
                'title' => 'Internal Maintenance Quality Audit - Tool Crib and Calibration Management',
                'category' => 'Quality-Control',
                'aircraft_id' => null,
                'part_id' => null,
                'job_card_id' => null,
                'compliance_status' => 'Open',
                'file_path' => 'documents/quality/QA-AUDIT-2026-08.pdf',
                'file_name' => 'QA-AUDIT-2026-08.pdf',
                'version' => 1,
                'expiry_date' => '2026-12-31',
                'uploaded_by' => $qualityUser->id,
                'approved_by' => null,
            ]
        );

        // 14. Audit Logs
        AuditLog::create([
            'user_id' => $adminUser->id,
            'action' => 'SYSTEM_INIT',
            'target_table' => 'roles',
            'target_id' => $superAdminRole->id,
            'description' => 'System security roles and authorization permissions initialized.',
            'created_at' => Carbon::now(),
        ]);

        AuditLog::create([
            'user_id' => $planningUser->id,
            'action' => 'CREATE_WORK_PACKAGE',
            'target_table' => 'work_packages',
            'target_id' => $workPackage->id,
            'description' => 'Created Work Package WP-2026-001 for PK-EAP02 A-Check.',
            'created_at' => Carbon::now()->subDays(3),
        ]);

        // 15. Standard ATA Chapters & Sub-Chapters Hierarchy
        $this->call(AtaChapterSeeder::class);

        // 16. Aircraft Document Archive Folders (PK-NYU MSN 1153 & Fleet)
        $this->call(AircraftDocumentFolderSeeder::class);

        // 17. Summary DMI Sample Data (PK-NYU)
        $this->call(DeferredMaintenanceItemSeeder::class);

        // 18. Engineering AD List, SB List & Component Status List Sample Data (PK-NYU)
        $this->call(EngineeringComplianceListSeeder::class);

        // 19. Planning Workspace Asset Scopes (1-2-1-3) & Sample Data
        $this->call(PlanningWorkspaceSeeder::class);
    }
}
