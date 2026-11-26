<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AtaChapter;
use App\Models\Part;
use App\Models\PartHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AtaChapterSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@eap.test')->first() ?? User::first();
        $engineering = User::where('email', 'engineering@eap.test')->first() ?? $admin;
        $mtc = User::where('email', 'mtc@eap.test')->first() ?? $admin;

        $aircraft1 = Aircraft::where('registration_number', 'PK-EAP01')->first();
        $aircraft2 = Aircraft::where('registration_number', 'PK-EAP02')->first();

        // 1. Master Data 12 ATA Chapters & Sub-Chapters
        $chaptersData = [
            [
                'code' => '21',
                'title' => 'Air Conditioning',
                'desc' => 'Air distribution, heating, cooling, temperature control, and cabin pressurization systems.',
                'subs' => [
                    ['code' => '21-10', 'title' => 'Cooling Unit & ACM', 'desc' => 'Air cycle machines, pack valves, heat exchangers.'],
                    ['code' => '21-30', 'title' => 'Cabin Pressurization Control', 'desc' => 'Outflow valves, controller, positive pressure relief.'],
                ],
            ],
            [
                'code' => '24',
                'title' => 'Electrical Power',
                'desc' => 'Electrical generation, control, and distribution (AC/DC bus systems).',
                'subs' => [
                    ['code' => '24-10', 'title' => 'Generator Drive', 'desc' => 'Integrated drive generators (IDG), constant speed drives.'],
                    ['code' => '24-30', 'title' => 'DC Power & Battery', 'desc' => 'Main aircraft Ni-Cd / Li-Ion batteries, transformer rectifier units (TRU).'],
                ],
            ],
            [
                'code' => '25',
                'title' => 'Equipment & Furnishings',
                'desc' => 'Flight compartment, passenger compartment amenities, and emergency equipment.',
                'subs' => [
                    ['code' => '25-10', 'title' => 'Flight Compartment', 'desc' => 'Captain and First Officer pilot seats, rudder pedals, consoles.'],
                    ['code' => '25-60', 'title' => 'Emergency Equipment', 'desc' => 'Evacuation slides, life rafts, ELT, portable fire extinguishers.'],
                ],
            ],
            [
                'code' => '27',
                'title' => 'Flight Controls',
                'desc' => 'Primary and secondary flight control surfaces and drive mechanisms.',
                'subs' => [
                    ['code' => '27-10', 'title' => 'Aileron Control', 'desc' => 'Lateral roll control cables, feel units, power control actuators (PCU).'],
                    ['code' => '27-30', 'title' => 'Elevator Control', 'desc' => 'Pitch control mechanisms, feel computer, elevator actuators.'],
                ],
            ],
            [
                'code' => '28',
                'title' => 'Fuel System',
                'desc' => 'Fuel storage, venting, feeding, crossfeed, and indication.',
                'subs' => [
                    ['code' => '28-10', 'title' => 'Storage & Tanks', 'desc' => 'Left, right, and center wing tanks, sump drains, venting.'],
                    ['code' => '28-20', 'title' => 'Distribution & Pumps', 'desc' => 'AC boost pumps, DC fuel pumps, shutoff valves, defuel.'],
                ],
            ],
            [
                'code' => '29',
                'title' => 'Hydraulic Power',
                'desc' => 'High pressure fluid generation, filtration, and reservoir supply (System A, B, Standby).',
                'subs' => [
                    ['code' => '29-10', 'title' => 'Main Hydraulic Supply', 'desc' => 'Engine Driven Pumps (EDP), reservoirs, return manifolds.'],
                    ['code' => '29-20', 'title' => 'Auxiliary Hydraulic', 'desc' => 'Electric Motor Driven Pumps (EMDP), PTU, pressure filter modules.'],
                ],
            ],
            [
                'code' => '32',
                'title' => 'Landing Gear',
                'desc' => 'Main & nose landing gears, doors, retraction, extension, steering, and braking.',
                'subs' => [
                    ['code' => '32-10', 'title' => 'Main Landing Gear', 'desc' => 'Shock struts, trunnions, drag struts, side braces.'],
                    ['code' => '32-20', 'title' => 'Nose Landing Gear', 'desc' => 'Nose gear strut, steering metering valve, shimmy damper.'],
                    ['code' => '32-40', 'title' => 'Wheels & Brakes', 'desc' => 'Main wheels, carbon brake assemblies, antiskid valves.'],
                ],
            ],
            [
                'code' => '34',
                'title' => 'Navigation & Avionics',
                'desc' => 'Flight instruments, sensors, inertial references, and navigation receivers.',
                'subs' => [
                    ['code' => '34-10', 'title' => 'Flight Environment Data', 'desc' => 'Pitot-static probes, air data computers, AOA transmitters.'],
                    ['code' => '34-20', 'title' => 'Attitude & Direction', 'desc' => 'IRS units, standby horizon, VOR/ILS localizer receivers.'],
                ],
            ],
            [
                'code' => '38',
                'title' => 'Water & Waste',
                'desc' => 'Potable water storage and vacuum toilet waste sanitation system.',
                'subs' => [
                    ['code' => '38-10', 'title' => 'Potable Water', 'desc' => 'Pressurized potable tank, water compressor, quantity indicators.'],
                    ['code' => '38-30', 'title' => 'Waste Disposal', 'desc' => 'Vacuum blower, waste tank, rinse valves, flush controllers.'],
                ],
            ],
            [
                'code' => '49',
                'title' => 'Airborne Auxiliary Power (APU)',
                'desc' => 'Auxiliary turbine providing electric power and bleed air on ground and in flight.',
                'subs' => [
                    ['code' => '49-10', 'title' => 'APU Power Plant', 'desc' => 'Gas turbine compressor assembly, fuel nozzle, exhaust shroud.'],
                    ['code' => '49-40', 'title' => 'Bleed Air & Controls', 'desc' => 'APU load compressor, bleed valve, electronic control unit (ECU).'],
                ],
            ],
            [
                'code' => '52',
                'title' => 'Doors',
                'desc' => 'Passenger entry doors, emergency exit hatches, and cargo compartment doors.',
                'subs' => [
                    ['code' => '52-10', 'title' => 'Passenger Doors', 'desc' => 'Forward & aft entry doors, slide bustles, pressure seals.'],
                    ['code' => '52-30', 'title' => 'Cargo Doors', 'desc' => 'Forward & aft cargo doors, latching mechanism, proximity switches.'],
                ],
            ],
            [
                'code' => '72',
                'title' => 'Engine',
                'desc' => 'Turbofan engine core, compressors, turbines, combustors, and gearbox.',
                'subs' => [
                    ['code' => '72-00', 'title' => 'Turbine Engine Assembly', 'desc' => 'Overall engine installation, mounts, pylon attachments, nacelles.'],
                    ['code' => '72-30', 'title' => 'Compressor Section', 'desc' => 'Fan rotor, low pressure compressor, variable stator vanes (VSV).'],
                ],
            ],
        ];

        $subChapterMap = [];

        foreach ($chaptersData as $chap) {
            $parent = AtaChapter::updateOrCreate(
                ['chapter_code' => $chap['code']],
                [
                    'parent_id' => null,
                    'title' => $chap['title'],
                    'description' => $chap['desc'],
                ]
            );

            foreach ($chap['subs'] as $sub) {
                $child = AtaChapter::updateOrCreate(
                    ['chapter_code' => $sub['code']],
                    [
                        'parent_id' => $parent->id,
                        'title' => $sub['title'],
                        'description' => $sub['desc'],
                    ]
                );
                $subChapterMap[$sub['code']] = $child;
            }
        }

        // 2. Associate Existing Parts to Sub-Chapters or Re-link
        if ($aircraft1) {
            // Re-link existing parts to sub-chapters where appropriate
            Part::where('serial_number', 'CFM-948101')->update([
                'ata_chapter_id' => $subChapterMap['72-00']->id,
            ]);
            Part::where('serial_number', 'CFM-948102')->update([
                'ata_chapter_id' => $subChapterMap['72-00']->id,
            ]);
            Part::where('serial_number', 'MLG-8401L')->update([
                'ata_chapter_id' => $subChapterMap['32-10']->id,
            ]);
            Part::where('serial_number', 'MLG-8401R')->update([
                'ata_chapter_id' => $subChapterMap['32-10']->id,
            ]);
            Part::where('serial_number', 'NLG-3921')->update([
                'ata_chapter_id' => $subChapterMap['32-20']->id,
            ]);
            Part::where('serial_number', 'EDP-2901')->update([
                'ata_chapter_id' => $subChapterMap['29-10']->id,
            ]);
            Part::where('serial_number', 'IDG-9021A')->update([
                'ata_chapter_id' => $subChapterMap['24-10']->id,
            ]);
            Part::where('serial_number', 'PCU-AIL-01')->update([
                'ata_chapter_id' => $subChapterMap['27-10']->id,
            ]);
            Part::where('serial_number', 'BAT-2401')->update([
                'ata_chapter_id' => $subChapterMap['24-30']->id,
            ]);
            Part::where('serial_number', 'EMDP-2902B')->update([
                'ata_chapter_id' => $subChapterMap['29-20']->id,
            ]);

            // Add rich parts for PK-EAP01 in additional sub-chapters
            $newPartsPK01 = [
                [
                    'serial_number' => 'BRK-3240-L1',
                    'ata_code' => '32-40',
                    'part_number' => '2609801-2',
                    'name' => 'Main Wheel Carbon Brake Assembly Pos #1',
                    'status' => 'Installed',
                    'tsn_fh' => 4500.00,
                    'csn_fc' => 3100,
                    'tso_fh' => 1100.00,
                    'cso_fc' => 750,
                    'limit_fh' => 3000.00,
                    'limit_fc' => 2000,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'CMP-7230-01',
                    'ata_code' => '72-30',
                    'part_number' => '335-014-201-0',
                    'name' => 'High Pressure Compressor 4th Stage Rotor Blade Set',
                    'status' => 'Installed',
                    'tsn_fh' => 8900.00,
                    'csn_fc' => 5800,
                    'tso_fh' => 2400.00,
                    'cso_fc' => 1550,
                    'limit_fh' => 12000.00,
                    'limit_fc' => 8000,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'ACM-2110-A',
                    'ata_code' => '21-10',
                    'part_number' => '171480-4',
                    'name' => 'Air Cycle Machine Left Pack',
                    'status' => 'Installed',
                    'tsn_fh' => 9200.00,
                    'csn_fc' => 6100,
                    'tso_fh' => 1800.00,
                    'cso_fc' => 1200,
                    'limit_fh' => 8000.00,
                    'limit_fc' => 5000,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'PCU-ELV-02',
                    'ata_code' => '27-30',
                    'part_number' => '65-44670-11',
                    'name' => 'Elevator Hydraulic Power Control Unit Right',
                    'status' => 'Installed',
                    'tsn_fh' => 11200.00,
                    'csn_fc' => 7400,
                    'tso_fh' => 2100.00,
                    'cso_fc' => 1400,
                    'limit_fh' => 10000.00,
                    'limit_fc' => 6500,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'PMP-2820-L1',
                    'ata_code' => '28-20',
                    'part_number' => '5007074-1',
                    'name' => 'Left Wing Forward Fuel Boost Pump',
                    'status' => 'Installed',
                    'tsn_fh' => 6200.00,
                    'csn_fc' => 4100,
                    'tso_fh' => 1500.00,
                    'cso_fc' => 980,
                    'limit_fh' => 9000.00,
                    'limit_fc' => 6000,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'ADC-3410-01',
                    'ata_code' => '34-10',
                    'part_number' => 'HG2801AC01',
                    'name' => 'Digital Air Data Computer #1',
                    'status' => 'Installed',
                    'tsn_fh' => 7300.00,
                    'csn_fc' => 4900,
                    'tso_fh' => 1900.00,
                    'cso_fc' => 1250,
                    'limit_fh' => 15000.00,
                    'limit_fc' => 10000,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'DR-SEAL-5210',
                    'ata_code' => '52-10',
                    'part_number' => '65-28490-4',
                    'name' => 'Forward Passenger Door Pressure Seal',
                    'status' => 'Installed',
                    'tsn_fh' => 3100.00,
                    'csn_fc' => 2050,
                    'tso_fh' => 800.00,
                    'cso_fc' => 520,
                    'limit_fh' => 5000.00,
                    'limit_fc' => 3500,
                    'expiry_date' => Carbon::now()->addMonths(18),
                ],
            ];

            foreach ($newPartsPK01 as $pData) {
                if (isset($subChapterMap[$pData['ata_code']])) {
                    $createdPart = Part::updateOrCreate(
                        ['serial_number' => $pData['serial_number']],
                        [
                            'aircraft_id' => $aircraft1->id,
                            'ata_chapter_id' => $subChapterMap[$pData['ata_code']]->id,
                            'part_number' => $pData['part_number'],
                            'name' => $pData['name'],
                            'status' => $pData['status'],
                            'tsn_fh' => $pData['tsn_fh'],
                            'csn_fc' => $pData['csn_fc'],
                            'tso_fh' => $pData['tso_fh'],
                            'cso_fc' => $pData['cso_fc'],
                            'limit_fh' => $pData['limit_fh'],
                            'limit_fc' => $pData['limit_fc'],
                            'expiry_date' => $pData['expiry_date'],
                        ]
                    );

                    // Add dummy history for realistic timeline
                    PartHistory::firstOrCreate(
                        [
                            'part_id' => $createdPart->id,
                            'action' => 'Installed',
                        ],
                        [
                            'aircraft_id' => $aircraft1->id,
                            'fh_at_event' => $aircraft1->total_fh - 800.00,
                            'fc_at_event' => $aircraft1->total_fc - 520,
                            'remarks' => 'Initial installation following routine maintenance and overhaul acceptance check.',
                            'event_date' => Carbon::now()->subMonths(6)->toDateString(),
                            'recorded_by' => $mtc->id,
                        ]
                    );
                }
            }
        }

        // Parts for PK-EAP02 (ATR 72-600)
        if ($aircraft2) {
            $newPartsPK02 = [
                [
                    'serial_number' => 'IDG-ATR-241',
                    'ata_code' => '24-10',
                    'part_number' => '1152285-3',
                    'name' => 'AC Generator 28V/115V Starter-Gen',
                    'status' => 'Installed',
                    'tsn_fh' => 4200.00,
                    'csn_fc' => 3200,
                    'tso_fh' => 1100.00,
                    'cso_fc' => 840,
                    'limit_fh' => 6000.00,
                    'limit_fc' => 4500,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'BRK-ATR-324',
                    'ata_code' => '32-40',
                    'part_number' => 'C20531000',
                    'name' => 'Main Wheel Steel Brake Assembly LH',
                    'status' => 'Installed',
                    'tsn_fh' => 2800.00,
                    'csn_fc' => 2100,
                    'tso_fh' => 950.00,
                    'cso_fc' => 700,
                    'limit_fh' => 2500.00,
                    'limit_fc' => 1800,
                    'expiry_date' => null,
                ],
                [
                    'serial_number' => 'PW-TURB-720',
                    'ata_code' => '72-00',
                    'part_number' => 'PW127M-ASSY',
                    'name' => 'Pratt & Whitney PW127M Turboprop Engine #1',
                    'status' => 'Installed',
                    'tsn_fh' => 6420.00,
                    'csn_fc' => 5100,
                    'tso_fh' => 1800.00,
                    'cso_fc' => 1400,
                    'limit_fh' => 8000.00,
                    'limit_fc' => 6000,
                    'expiry_date' => null,
                ],
            ];

            foreach ($newPartsPK02 as $pData) {
                if (isset($subChapterMap[$pData['ata_code']])) {
                    $createdPart = Part::updateOrCreate(
                        ['serial_number' => $pData['serial_number']],
                        [
                            'aircraft_id' => $aircraft2->id,
                            'ata_chapter_id' => $subChapterMap[$pData['ata_code']]->id,
                            'part_number' => $pData['part_number'],
                            'name' => $pData['name'],
                            'status' => $pData['status'],
                            'tsn_fh' => $pData['tsn_fh'],
                            'csn_fc' => $pData['csn_fc'],
                            'tso_fh' => $pData['tso_fh'],
                            'cso_fc' => $pData['cso_fc'],
                            'limit_fh' => $pData['limit_fh'],
                            'limit_fc' => $pData['limit_fc'],
                            'expiry_date' => $pData['expiry_date'],
                        ]
                    );

                    PartHistory::firstOrCreate(
                        [
                            'part_id' => $createdPart->id,
                            'action' => 'Installed',
                        ],
                        [
                            'aircraft_id' => $aircraft2->id,
                            'fh_at_event' => $aircraft2->total_fh - 400.00,
                            'fc_at_event' => $aircraft2->total_fc - 300,
                            'remarks' => 'Engine and brake installation verified by QCM inspection.',
                            'event_date' => Carbon::now()->subMonths(3)->toDateString(),
                            'recorded_by' => $mtc->id,
                        ]
                    );
                }
            }
        }
    }
}
