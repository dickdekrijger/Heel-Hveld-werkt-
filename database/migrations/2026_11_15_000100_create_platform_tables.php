<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sectors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kvk_number', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('postcode', 10)->nullable();
            $table->string('city')->default('Hardinxveld-Giessendam');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('about')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('package')->nullable();
            $table->timestamp('package_started_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('candidate')->after('password')->index();
            $table->foreignId('company_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->string('phone')->nullable()->after('email');
            $table->string('postcode', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('headline')->nullable();
            $table->text('about')->nullable();
            $table->string('cv_path')->nullable();
            $table->boolean('cv_searchable')->default(false);
        });

        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sector_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('employment_type')->index();
            $table->unsignedTinyInteger('hours_min')->nullable();
            $table->unsignedTinyInteger('hours_max')->nullable();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->string('location')->default('Hardinxveld-Giessendam');
            $table->string('postcode', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description');
            $table->string('apply_email')->nullable();
            $table->string('apply_phone')->nullable();
            $table->string('apply_url')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->date('closes_at')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('motivation')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('status')->default('new')->index();
            $table->timestamps();
        });

        Schema::create('saved_vacancies', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'vacancy_id']);
        });

        Schema::create('company_followers', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'company_id']);
        });

        Schema::create('vacancy_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->foreignId('sector_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('frequency')->default('weekly');
            $table->string('token', 64)->unique();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['email', 'sector_id']);
        });

        Schema::create('participation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('hours_per_week')->nullable();
            $table->text('interests')->nullable();
            $table->string('status')->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('source')->default('contact');
            $table->string('name');
            $table->string('organisation')->nullable();
            $table->string('email');
            $table->text('message');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('postcode_locations', function (Blueprint $table) {
            $table->string('postcode', 10)->primary();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('city')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postcode_locations');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('participation_requests');
        Schema::dropIfExists('vacancy_alerts');
        Schema::dropIfExists('company_followers');
        Schema::dropIfExists('saved_vacancies');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('vacancies');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['role', 'phone', 'postcode', 'city', 'headline', 'about', 'cv_path', 'cv_searchable']);
        });
        Schema::dropIfExists('companies');
        Schema::dropIfExists('sectors');
    }
};
