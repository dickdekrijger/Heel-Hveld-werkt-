<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('domain')->unique();
            $table->string('municipality');
            $table->string('province')->nullable();
            $table->string('place_kind')->default('dorp');
            $table->string('gtm_id')->nullable();
            $table->string('email')->nullable();
            $table->string('mail_from')->nullable();
            $table->string('phone')->nullable();
            $table->string('street')->nullable();
            $table->string('postcode', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('walk_in_hours')->nullable();
            $table->string('municipality_contact')->nullable();
            $table->string('brand_color', 7)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('coat_of_arms_path')->nullable();
            $table->json('photos')->nullable();
            $table->json('texts')->nullable();
            $table->json('partners')->nullable();
            $table->string('jortt_tradename')->nullable();
            $table->string('jortt_tradename_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('crm_status')->default('nieuw')->index();
            $table->string('origin')->default('zelf')->index();
            $table->boolean('is_verified')->default(false)->index();
            $table->boolean('is_free')->default(false);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('mail_refused_at')->nullable();
            $table->timestamp('last_mailed_at')->nullable();
            $table->string('billing_street')->nullable();
            $table->string('billing_postcode', 10)->nullable();
            $table->string('billing_city')->nullable();
            $table->string('invoice_email')->nullable();
            $table->unsignedInteger('board_position')->default(0);
            $table->string('jortt_customer_id')->nullable();
            $table->softDeletes();
        });

        Schema::table('vacancies', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->boolean('remote_possible')->default(false);
            $table->string('salary_period')->default('maand');
            $table->string('video_url')->nullable();
            $table->softDeletes();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->boolean('is_spam')->default(false)->index();
        });

        Schema::table('vacancy_alerts', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->dropUnique(['email', 'sector_id']);
            $table->unique(['site_id', 'email', 'sector_id']);
        });

        Schema::table('participation_requests', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->after('site_id')->constrained()->nullOnDelete();
        });

        Schema::create('participation_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('organisation')->nullable();
            $table->string('email');
            $table->text('message');
            $table->string('type')->nullable();
            $table->string('status')->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('contact_messages');

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credits_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('status')->default('concept')->index();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('vat', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('mailed_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('jortt_id')->nullable()->index();
            $table->timestamp('jortt_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('vat_rate', 5, 2)->default(21);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('causer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event')->index();
            $table->nullableMorphs('subject');
            $table->string('description')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('participation_offers');
        Schema::table('participation_requests', function (Blueprint $t) {
            $t->dropConstrainedForeignId('site_id');
            $t->dropConstrainedForeignId('user_id');
        });
        Schema::table('vacancy_alerts', function (Blueprint $t) {
            $t->dropUnique(['site_id', 'email', 'sector_id']);
            $t->dropConstrainedForeignId('site_id');
            $t->dropColumn('confirmed_at');
            $t->unique(['email', 'sector_id']);
        });
        Schema::table('applications', function (Blueprint $t) {
            $t->dropConstrainedForeignId('site_id');
            $t->dropColumn('is_spam');
        });
        Schema::table('vacancies', function (Blueprint $t) {
            $t->dropConstrainedForeignId('site_id');
            $t->dropColumn(['remote_possible', 'salary_period', 'video_url', 'deleted_at']);
        });
        Schema::table('companies', function (Blueprint $t) {
            $t->dropConstrainedForeignId('site_id');
            $t->dropColumn(['crm_status', 'origin', 'is_verified', 'is_free', 'invited_at', 'mail_refused_at', 'last_mailed_at',
                'billing_street', 'billing_postcode', 'billing_city', 'invoice_email', 'board_position', 'jortt_customer_id', 'deleted_at']);
        });
        Schema::dropIfExists('sites');
    }
};
