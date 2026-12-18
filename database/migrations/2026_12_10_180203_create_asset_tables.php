<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('asset_categories')) {
            Schema::create('asset_categories', function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
                $t->string('prefix', 6)->unique();
                $t->decimal('useful_life_years', 4, 1)->default(5);
                $t->decimal('residual_percent', 5, 2)->default(0);
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->boolean('active')->default(true);
                $t->timestamps();
            });

            // Starting points for management figures. Change them under Assets, Setup.
            foreach ([['Furniture', 'FUR', 10, 0], ['Computers and IT', 'ICT', 4, 0], ['Audio-visual and projectors', 'AVE', 5, 0], ['Science and laboratory equipment', 'LAB', 8, 0],
                ['Sports equipment', 'SPT', 5, 0], ['Kitchen and catering equipment', 'KIT', 8, 0], ['Office equipment', 'OFF', 6, 0], ['Vehicles', 'VEH', 8, 20],
                ['Electrical, solar and water systems', 'UTL', 10, 0], ['Other equipment', 'OTH', 5, 0]] as $i => [$name, $prefix, $life, $res]) {
                DB::table('asset_categories')->insert(['name' => $name, 'prefix' => $prefix, 'useful_life_years' => $life, 'residual_percent' => $res, 'sort_order' => $i + 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }

            Schema::create('asset_locations', function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
                $t->string('kind', 10)->default('other');
                $t->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $t->string('notes', 200)->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });

            foreach ([['Administration office', 'office'], ['Staff room', 'office'], ['Library', 'library'], ['Science laboratory', 'lab'], ['Computer lab', 'lab'], ['Kitchen', 'kitchen'], ['Main store', 'store'], ['School hall', 'hall'], ['Sports field', 'outdoor']] as [$name, $kind]) {
                DB::table('asset_locations')->insert(['name' => $name, 'kind' => $kind, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }

            Schema::create('assets', function (Blueprint $t) {
                $t->id();
                $t->string('tag', 20)->unique();
                $t->string('name', 150);
                $t->foreignId('asset_category_id')->constrained('asset_categories')->restrictOnDelete();
                $t->foreignId('location_id')->nullable()->constrained('asset_locations')->nullOnDelete();
                $t->foreignId('custodian_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('custodian_note', 120)->nullable();
                $t->string('make', 80)->nullable();
                $t->string('model', 80)->nullable();
                $t->string('serial', 80)->nullable();
                $t->text('description')->nullable();
                $t->unsignedInteger('quantity')->default(1);
                $t->decimal('unit_cost', 12, 2)->default(0);
                $t->date('purchase_date')->nullable();
                $t->string('funding', 12)->default('purchased');
                $t->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $t->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $t->foreignId('income_id')->nullable()->constrained('incomes')->nullOnDelete();
                $t->date('warranty_until')->nullable();
                $t->decimal('useful_life_years', 4, 1)->nullable();
                $t->decimal('residual_percent', 5, 2)->nullable();
                $t->string('condition_rating', 8)->default('good');
                $t->date('condition_checked_on')->nullable();
                $t->date('verified_on')->nullable();
                $t->string('status', 18)->default('in_use');          // in_use | in_store | under_repair | disposal_requested | disposed
                $t->string('status_before', 18)->nullable();
                $t->unsignedBigInteger('parent_id')->nullable();
                $t->string('disposal_reason', 12)->nullable();
                $t->date('disposal_on')->nullable();
                $t->decimal('disposal_proceeds', 12, 2)->nullable();
                $t->string('disposal_note', 300)->nullable();
                $t->foreignId('disposal_requested_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('disposal_requested_at')->nullable();
                $t->foreignId('disposal_approved_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('disposal_approved_at')->nullable();
                $t->foreignId('disposal_income_id')->nullable()->constrained('incomes')->nullOnDelete();
                $t->text('notes')->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index('status');
                $t->index('location_id');
            });

            Schema::create('asset_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
                $t->string('type', 12);                                // created | moved | condition | note | maintenance | verified | split | disposal
                $t->string('summary', 255);
                $t->text('detail')->nullable();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->date('event_on');
                $t->timestamp('created_at')->useCurrent();
            });

            Schema::create('maintenance_plans', function (Blueprint $t) {
                $t->id();
                $t->string('title', 200);
                $t->foreignId('asset_id')->nullable()->constrained('assets')->cascadeOnDelete();
                $t->foreignId('location_id')->nullable()->constrained('asset_locations')->nullOnDelete();
                $t->unsignedSmallInteger('interval_months');
                $t->date('last_done_on')->nullable();
                $t->date('next_due_on');
                $t->unsignedSmallInteger('lead_days')->default(7);
                $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $t->decimal('est_cost', 12, 2)->nullable();
                $t->string('notes', 255)->nullable();
                $t->boolean('active')->default(true);
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index('next_due_on');
            });

            Schema::create('maintenance_jobs', function (Blueprint $t) {
                $t->id();
                $t->string('number', 20)->nullable()->unique();
                $t->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
                $t->foreignId('location_id')->nullable()->constrained('asset_locations')->nullOnDelete();
                $t->foreignId('plan_id')->nullable()->constrained('maintenance_plans')->nullOnDelete();
                $t->string('title', 200);
                $t->text('description')->nullable();
                $t->string('priority', 8)->default('normal');
                $t->string('status', 12)->default('reported');          // reported | assigned | in_progress | waiting | done | cancelled
                $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
                $t->date('reported_on');
                $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $t->date('due_on')->nullable();
                $t->date('started_on')->nullable();
                $t->date('completed_on')->nullable();
                $t->decimal('est_cost', 12, 2)->nullable();
                $t->decimal('actual_cost', 12, 2)->nullable();
                $t->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $t->text('resolution')->nullable();
                $t->string('condition_after', 8)->nullable();
                $t->timestamps();

                $t->index('status');
            });

            Schema::create('asset_files', function (Blueprint $t) {
                $t->id();
                $t->foreignId('asset_id')->nullable()->constrained('assets')->cascadeOnDelete();
                $t->foreignId('job_id')->nullable()->constrained('maintenance_jobs')->cascadeOnDelete();
                $t->string('path', 255);
                $t->string('thumb_path', 255)->nullable();
                $t->string('original_name', 200);
                $t->string('mime', 80);
                $t->unsignedInteger('size')->default(0);
                $t->string('kind', 10)->default('photo');                // photo | invoice | warranty | other
                $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });

            Schema::create('asset_verifications', function (Blueprint $t) {
                $t->id();
                $t->date('taken_on');
                $t->foreignId('location_id')->nullable()->constrained('asset_locations')->nullOnDelete();
                $t->string('note', 255)->nullable();
                $t->unsignedInteger('expected')->default(0);
                $t->unsignedInteger('found')->default(0);
                $t->unsignedInteger('missing')->default(0);
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });

            Schema::create('asset_verification_lines', function (Blueprint $t) {
                $t->id();
                $t->foreignId('asset_verification_id')->constrained('asset_verifications')->cascadeOnDelete();
                $t->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
                $t->unsignedInteger('expected_qty');
                $t->unsignedInteger('found_qty');
                $t->string('condition_seen', 8)->nullable();
                $t->string('note', 200)->nullable();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'maintenance', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        foreach (['asset_verification_lines', 'asset_verifications', 'asset_files', 'maintenance_jobs', 'maintenance_plans', 'asset_events', 'assets', 'asset_locations', 'asset_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};