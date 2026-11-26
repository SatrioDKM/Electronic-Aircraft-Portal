<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asset Scopes: Pesawat (1) - Engine (2) - APU (1) - Landing Gear (3)
        Schema::create('planning_asset_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->string('scope_type', 30); // aircraft, engine, apu, landing_gear
            $table->string('name', 120);
            $table->string('serial_number', 100)->nullable();
            $table->integer('sort_order')->default(1);
            $table->timestamps();

            $table->index(['aircraft_id', 'scope_type']);
        });

        // 2. Tab 1: AD/SB
        Schema::create('planning_ad_sbs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('record_type', 10)->default('AD'); // AD or SB
            $table->string('ad_no', 100)->nullable();
            $table->string('sb_no', 100)->nullable();
            $table->string('related_ad_no', 100)->nullable();
            $table->string('asb_sb_ref', 150)->nullable();
            $table->string('ata', 50)->nullable();
            $table->string('daao', 100)->nullable();
            $table->date('effective_date')->nullable();
            $table->text('description');
            $table->string('embodied_doc', 150)->nullable();
            $table->string('last_compliance_hrs', 50)->nullable();
            $table->string('last_compliance_cyc', 50)->nullable();
            $table->date('last_compliance_date')->nullable();
            $table->string('repeat_interval', 150)->nullable();
            $table->string('next_due', 150)->nullable();
            $table->string('remaining', 150)->nullable();
            $table->string('status', 30)->default('OPEN');
            $table->text('remarks')->nullable();
            $table->foreignId('jobcard_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });

        // 3. Tab 2: Component List
        Schema::create('planning_component_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('ata', 50);
            $table->string('part_no', 100);
            $table->string('serial_no', 100)->nullable();
            $table->text('description');
            $table->string('position', 100)->nullable();
            $table->date('date_installed')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });

        // 4. Tab 3: Component Status (OC/CM)
        Schema::create('planning_component_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('ata', 50);
            $table->string('part_no', 100);
            $table->text('description');
            $table->string('serial_no', 100)->nullable();
            $table->string('position', 100)->nullable();
            $table->date('date_installed')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });

        // 5. Tab 4: Part Time Component (HT Status & TSN/CSN/Overhaul)
        Schema::create('planning_part_time_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('ata', 50);
            $table->string('part_no', 100);
            $table->string('serial_no', 100)->nullable();
            $table->text('description');
            $table->string('position', 100)->nullable();
            $table->decimal('spec_limit_fh', 12, 2)->nullable();
            $table->integer('spec_limit_fc')->nullable();
            $table->integer('spec_limit_days')->nullable();
            $table->string('spec_limit_label', 120)->nullable();
            $table->string('tracking_basis', 50)->default('TSN/CSN');
            $table->date('installed_date')->nullable();
            $table->date('last_work_done_date')->nullable();
            $table->decimal('asset_tsn', 12, 2)->default(0);
            $table->integer('asset_csn')->default(0);
            $table->decimal('running_hours', 12, 2)->default(0);
            $table->integer('running_cycles')->default(0);
            $table->integer('running_days')->default(0);
            $table->decimal('tso_hours', 12, 2)->default(0);
            $table->integer('cso_cycles')->default(0);
            $table->decimal('remaining_hours', 12, 2)->nullable();
            $table->integer('remaining_cycles')->nullable();
            $table->integer('remaining_days')->nullable();
            $table->date('expired_date')->nullable();
            $table->date('forecast_date')->nullable();
            $table->integer('overhaul_count')->default(0);
            $table->date('last_overhaul_date')->nullable();
            $table->json('overhaul_history')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });

        // 6. Tab 5: Last Due & Next Due (CPCP)
        Schema::create('planning_cpcp_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('mfg_reference', 120);
            $table->text('description');
            $table->string('task_man_hours', 80)->nullable();
            $table->string('interval_repeat', 120)->nullable();
            $table->date('last_done_date')->nullable();
            $table->decimal('last_done_hours', 12, 2)->nullable();
            $table->integer('last_done_cycles')->nullable();
            $table->date('next_due_date')->nullable();
            $table->decimal('next_due_hours', 12, 2)->nullable();
            $table->integer('next_due_cycles')->nullable();
            $table->decimal('remaining_hours', 12, 2)->nullable();
            $table->integer('remaining_cycles')->nullable();
            $table->integer('remaining_days')->nullable();
            $table->string('remaining_summary', 150)->nullable();
            $table->date('forecast_date')->nullable();
            $table->string('forecast_note', 150)->nullable();
            $table->boolean('is_cpcp')->default(true);
            $table->string('status', 30)->default('OPEN');
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });

        // 7. Tab 6: Life Limit Part (LLP)
        Schema::create('planning_llp_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircrafts')->cascadeOnDelete();
            $table->foreignId('planning_asset_scope_id')->nullable()->constrained('planning_asset_scopes')->nullOnDelete();
            $table->string('ata', 50);
            $table->string('part_no', 100);
            $table->string('serial_no', 100)->nullable();
            $table->text('description');
            $table->string('position', 100)->nullable();
            $table->date('installed_date')->nullable();
            $table->decimal('life_limit_hours', 12, 2)->nullable();
            $table->integer('life_limit_cycles')->nullable();
            $table->integer('life_limit_days')->nullable();
            $table->string('life_limit_label', 120)->nullable();
            $table->decimal('current_tsn', 12, 2)->default(0);
            $table->integer('current_csn')->default(0);
            $table->decimal('remaining_hours', 12, 2)->nullable();
            $table->integer('remaining_cycles')->nullable();
            $table->integer('remaining_days')->nullable();
            $table->date('expired_date')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_id', 'planning_asset_scope_id'], 'idx_padsb_ac_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_llp_components');
        Schema::dropIfExists('planning_cpcp_items');
        Schema::dropIfExists('planning_part_time_components');
        Schema::dropIfExists('planning_component_statuses');
        Schema::dropIfExists('planning_component_lists');
        Schema::dropIfExists('planning_ad_sbs');
        Schema::dropIfExists('planning_asset_scopes');
    }
};
