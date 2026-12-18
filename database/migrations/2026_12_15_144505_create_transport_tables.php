<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transport_vehicles')) {
            Schema::create('transport_vehicles', function (Blueprint $t) {
                $t->id();
                $t->string('reg_no', 20)->unique();
                $t->string('name', 60);
                $t->string('make', 60)->nullable();
                $t->string('model', 60)->nullable();
                $t->unsignedSmallInteger('year')->nullable();
                $t->unsignedSmallInteger('seats')->default(30);
                $t->string('fuel', 10)->default('diesel');
                $t->unsignedInteger('odometer')->default(0);
                $t->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
                $t->string('status', 10)->default('active');           // active | repair | retired
                $t->string('blocked_reason', 200)->nullable();
                $t->string('blocked_source', 8)->nullable();           // check | manual
                $t->string('notes', 300)->nullable();
                $t->timestamps();
            });

            Schema::create('transport_staff', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $t->string('name', 120);
                $t->string('phone', 30)->nullable();
                $t->string('kind', 10)->default('driver');             // driver | conductor
                $t->string('licence_no', 40)->nullable();
                $t->string('licence_class', 20)->nullable();
                $t->string('emergency_name', 120)->nullable();
                $t->string('emergency_phone', 30)->nullable();
                $t->boolean('active')->default(true);
                $t->string('notes', 300)->nullable();
                $t->timestamps();
            });

            Schema::create('transport_documents', function (Blueprint $t) {
                $t->id();
                $t->foreignId('vehicle_id')->nullable()->constrained('transport_vehicles')->cascadeOnDelete();
                $t->foreignId('staff_id')->nullable()->constrained('transport_staff')->cascadeOnDelete();
                $t->string('type', 20);
                $t->string('number', 60)->nullable();
                $t->date('issued_on')->nullable();
                $t->date('expires_on')->nullable();
                $t->string('path', 255)->nullable();
                $t->string('thumb_path', 255)->nullable();
                $t->string('original_name', 200)->nullable();
                $t->string('mime', 80)->nullable();
                $t->unsignedInteger('size')->default(0);
                $t->string('notes', 200)->nullable();
                $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index('expires_on');
            });

            Schema::create('transport_stops', function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
                $t->string('area', 100)->nullable();
                $t->string('landmark', 150)->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });

            Schema::create('transport_routes', function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
                $t->foreignId('vehicle_id')->nullable()->constrained('transport_vehicles')->nullOnDelete();
                $t->foreignId('driver_id')->nullable()->constrained('transport_staff')->nullOnDelete();
                $t->foreignId('conductor_id')->nullable()->constrained('transport_staff')->nullOnDelete();
                $t->decimal('fee_per_term', 10, 2)->default(0);
                $t->boolean('active')->default(true);
                $t->string('notes', 300)->nullable();
                $t->timestamps();
            });

            Schema::create('transport_route_stops', function (Blueprint $t) {
                $t->id();
                $t->foreignId('route_id')->constrained('transport_routes')->cascadeOnDelete();
                $t->foreignId('stop_id')->constrained('transport_stops')->restrictOnDelete();
                $t->unsignedSmallInteger('seq');
                $t->string('am_time', 5)->nullable();
                $t->string('pm_time', 5)->nullable();

                $t->unique(['route_id', 'stop_id']);
                $t->index(['route_id', 'seq']);
            });

            Schema::create('transport_enrolments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $t->foreignId('route_id')->nullable()->constrained('transport_routes')->nullOnDelete();
                $t->foreignId('pickup_stop_id')->nullable()->constrained('transport_stops')->nullOnDelete();
                $t->foreignId('drop_stop_id')->nullable()->constrained('transport_stops')->nullOnDelete();
                $t->string('mode', 4)->default('both');                // both | am | pm
                $t->string('days', 7)->default('12345');
                $t->string('status', 10)->default('active');           // pending | active | paused | ended | declined
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->decimal('fee', 10, 2)->default(0);
                $t->string('fee_note', 150)->nullable();
                $t->string('source', 8)->default('staff');             // staff | parent
                $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('request_note', 300)->nullable();
                $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('decided_at')->nullable();
                $t->string('decision_note', 200)->nullable();
                $t->timestamps();

                $t->index('status');
            });

            Schema::create('transport_pickers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $t->string('name', 120);
                $t->string('phone', 30)->nullable();
                $t->string('relationship', 60)->nullable();
                $t->string('note', 150)->nullable();
                $t->boolean('active')->default(true);
                $t->timestamps();
            });

            Schema::create('transport_skips', function (Blueprint $t) {
                $t->id();
                $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $t->date('skip_date');
                $t->string('direction', 4)->default('both');           // am | pm | both
                $t->string('reason', 150)->nullable();
                $t->foreignId('by_user')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->unique(['student_id', 'skip_date', 'direction']);
            });

            Schema::create('transport_trips', function (Blueprint $t) {
                $t->id();
                $t->foreignId('route_id')->constrained('transport_routes')->cascadeOnDelete();
                $t->date('trip_date');
                $t->string('direction', 2);                             // am | pm
                $t->foreignId('vehicle_id')->nullable()->constrained('transport_vehicles')->nullOnDelete();
                $t->foreignId('driver_id')->nullable()->constrained('transport_staff')->nullOnDelete();
                $t->foreignId('conductor_id')->nullable()->constrained('transport_staff')->nullOnDelete();
                $t->string('status', 12)->default('scheduled');        // scheduled | in_progress | completed | cancelled
                $t->timestamp('started_at')->nullable();
                $t->timestamp('ended_at')->nullable();
                $t->unsignedInteger('start_odometer')->nullable();
                $t->unsignedInteger('end_odometer')->nullable();
                $t->unsignedSmallInteger('delay_minutes')->default(0);
                $t->string('delay_reason', 150)->nullable();
                $t->string('cancel_reason', 200)->nullable();
                $t->string('notes', 300)->nullable();
                $t->timestamps();

                $t->unique(['route_id', 'trip_date', 'direction']);
                $t->index('trip_date');
            });

            Schema::create('transport_boardings', function (Blueprint $t) {
                $t->id();
                $t->foreignId('trip_id')->constrained('transport_trips')->cascadeOnDelete();
                $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $t->foreignId('stop_id')->nullable()->constrained('transport_stops')->nullOnDelete();
                $t->string('status', 10)->default('expected');         // expected | boarded | alighted | absent | skipped
                $t->timestamp('boarded_at')->nullable();
                $t->timestamp('alighted_at')->nullable();
                $t->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('note', 150)->nullable();
                $t->timestamps();

                $t->unique(['trip_id', 'student_id']);
            });

            Schema::create('transport_checks', function (Blueprint $t) {
                $t->id();
                $t->foreignId('vehicle_id')->constrained('transport_vehicles')->cascadeOnDelete();
                $t->date('check_date');
                $t->foreignId('staff_id')->nullable()->constrained('transport_staff')->nullOnDelete();
                $t->text('items');
                $t->string('notes', 300)->nullable();
                $t->unsignedSmallInteger('failed')->default(0);
                $t->boolean('critical_failed')->default(false);
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index(['vehicle_id', 'check_date']);
            });

            Schema::create('transport_incidents', function (Blueprint $t) {
                $t->id();
                $t->string('number', 20)->nullable()->unique();
                $t->foreignId('trip_id')->nullable()->constrained('transport_trips')->nullOnDelete();
                $t->foreignId('vehicle_id')->nullable()->constrained('transport_vehicles')->nullOnDelete();
                $t->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $t->string('type', 12);
                $t->string('severity', 6)->default('low');
                $t->dateTime('occurred_at');
                $t->text('description');
                $t->text('action_taken')->nullable();
                $t->string('status', 8)->default('open');              // open | resolved
                $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('resolved_at')->nullable();
                $t->text('resolution')->nullable();
                $t->foreignId('job_id')->nullable()->constrained('maintenance_jobs')->nullOnDelete();
                $t->timestamps();

                $t->index('status');
            });

            Schema::create('transport_fuel_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('vehicle_id')->constrained('transport_vehicles')->cascadeOnDelete();
                $t->date('fuel_date');
                $t->decimal('litres', 8, 2);
                $t->decimal('cost', 10, 2);
                $t->unsignedInteger('odometer')->nullable();
                $t->string('station', 80)->nullable();
                $t->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $t->string('notes', 200)->nullable();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });

            Schema::create('transport_billings', function (Blueprint $t) {
                $t->id();
                $t->foreignId('enrolment_id')->constrained('transport_enrolments')->cascadeOnDelete();
                $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $t->unsignedTinyInteger('term');
                $t->unsignedSmallInteger('year');
                $t->decimal('amount', 10, 2);
                $t->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
                $t->foreignId('billed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->unique(['enrolment_id', 'term', 'year']);
            });

            Schema::create('transport_settings', function (Blueprint $t) {
                $t->string('key', 40)->primary();
                $t->text('value')->nullable();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'transport', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'driver', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        foreach (['transport_settings', 'transport_billings', 'transport_fuel_logs', 'transport_incidents', 'transport_checks', 'transport_boardings', 'transport_trips', 'transport_skips',
            'transport_pickers', 'transport_enrolments', 'transport_route_stops', 'transport_routes', 'transport_stops', 'transport_documents', 'transport_staff', 'transport_vehicles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};