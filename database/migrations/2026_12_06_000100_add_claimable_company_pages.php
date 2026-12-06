<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Klaargezette bedrijfspagina's: een pagina die we zelf voor een bedrijf hebben
 * gemaakt, die tijdelijk online staat en die het bedrijf kan overnemen of laten weghalen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('claimable_pages')->default(false)->after('is_active');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('claim_expires_at')->nullable()->index()->after('last_mailed_at');
            $table->timestamp('claim_reminded_at')->nullable()->after('claim_expires_at');
            $table->timestamp('claimed_at')->nullable()->after('claim_reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['claim_expires_at']);
            $table->dropColumn(['claim_expires_at', 'claim_reminded_at', 'claimed_at']);
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('claimable_pages');
        });
    }
};
