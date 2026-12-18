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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'safeguarding_lead')) {
                $table->boolean('safeguarding_lead')->default(false);
            }
        });

        if (! Schema::hasTable('learner_welfare_profiles')) {
            Schema::create('learner_welfare_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
                $table->text('allergies')->nullable();              // encrypted
                $table->text('conditions')->nullable();             // encrypted
                $table->text('medication')->nullable();             // encrypted
                $table->text('doctor')->nullable();                 // encrypted
                $table->string('emergency_name', 120)->nullable();
                $table->string('emergency_phone', 40)->nullable();
                $table->text('accommodations')->nullable();         // encrypted, shown to the learner's teachers
                $table->text('collection_restrictions')->nullable(); // encrypted, shown to the learner's teachers
                $table->string('special_needs', 150)->nullable();
                $table->string('lives_with', 30)->nullable();
                $table->string('orphan_status', 10)->default('none'); // none | single | double
                $table->boolean('vulnerable')->default(false);
                $table->text('restricted_notes')->nullable();       // encrypted, welfare team only
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('welfare_cases')) {
            Schema::create('welfare_concerns', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('self_referral')->default(false);
                $table->string('category', 20);
                $table->string('urgency', 10)->default('routine');   // routine | soon | urgent
                $table->boolean('immediate_danger')->default(false);
                $table->date('observed_on');
                $table->text('description');                          // encrypted
                $table->string('status', 12)->default('new');         // new | reviewing | case_opened | closed
                $table->unsignedBigInteger('case_id')->nullable();
                $table->foreignId('triaged_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('triaged_at')->nullable();
                $table->string('closed_reason', 30)->nullable();
                $table->string('feedback', 300)->nullable();           // shown to the person who raised it
                $table->timestamps();

                $table->index('status');
            });

            Schema::create('welfare_cases', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->string('category', 20);
                $table->string('level', 12)->default('standard');      // standard | restricted | safeguarding
                $table->string('priority', 10)->default('medium');
                $table->string('status', 12)->default('open');         // open | monitoring | closed
                $table->text('summary');                                // encrypted
                $table->text('teacher_guidance')->nullable();           // encrypted, shown to the learner's teachers
                $table->date('guidance_until')->nullable();
                $table->date('opened_on');
                $table->date('review_on')->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('concern_id')->nullable()->constrained('welfare_concerns')->nullOnDelete();
                $table->string('outcome', 24)->nullable();
                $table->text('outcome_note')->nullable();               // encrypted
                $table->date('closed_on')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
                $table->index('level');
                $table->index('review_on');
            });

            Schema::table('welfare_concerns', function (Blueprint $table) {
                $table->foreign('case_id')->references('id')->on('welfare_cases')->nullOnDelete();
            });

            Schema::create('welfare_case_team', function (Blueprint $table) {
                $table->id();
                $table->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['case_id', 'user_id']);
            });

            Schema::create('welfare_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete();
                $table->string('type', 16);
                $table->date('occurred_on');
                $table->unsignedSmallInteger('minutes')->nullable();
                $table->text('body');                                   // encrypted
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['case_id', 'occurred_on']);
            });

            Schema::create('welfare_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete();
                $table->foreignId('entry_id')->nullable()->constrained('welfare_entries')->nullOnDelete();
                $table->string('path', 255);
                $table->string('thumb_path', 255)->nullable();
                $table->string('original_name', 200);
                $table->string('mime', 80);
                $table->unsignedInteger('size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::create('welfare_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete();
                $table->string('title', 200);
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->date('due_on')->nullable();
                $table->string('status', 10)->default('open');         // open | done | cancelled
                $table->timestamp('done_at')->nullable();
                $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'due_on']);
            });

            Schema::create('welfare_referrals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('case_id')->constrained('welfare_cases')->cascadeOnDelete();
                $table->string('agency_type', 20);
                $table->string('agency', 150);
                $table->date('referred_on');
                $table->string('contact_person', 100)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('reference', 60)->nullable();
                $table->string('status', 12)->default('made');         // made | accepted | feedback | closed
                $table->text('notes')->nullable();                      // encrypted
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'counsellor', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        Schema::table('welfare_concerns', fn (Blueprint $t) => $t->dropForeign(['case_id']));

        foreach (['welfare_referrals', 'welfare_actions', 'welfare_files', 'welfare_entries', 'welfare_case_team', 'welfare_cases', 'welfare_concerns', 'learner_welfare_profiles'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'safeguarding_lead')) {
                $table->dropColumn('safeguarding_lead');
            }
        });
    }
};