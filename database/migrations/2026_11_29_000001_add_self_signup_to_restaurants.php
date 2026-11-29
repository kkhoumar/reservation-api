<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inscription libre (« Essayer gratuitement ») :
 * - d'où vient le maquis : créé par le Super Admin, ou par le patron lui-même ;
 * - le suivi de l'appel du Super Admin : intéressé, à rappeler, pas intéressé, avec une note.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            if (! Schema::hasColumn('restaurants', 'signup_source')) {
                $table->string('signup_source', 10)->default('admin')->after('setup_done_at');
            }
            if (! Schema::hasColumn('restaurants', 'prospect_status')) {
                $table->string('prospect_status', 20)->nullable()->after('signup_source');
            }
            if (! Schema::hasColumn('restaurants', 'prospect_note')) {
                $table->string('prospect_note', 300)->nullable()->after('prospect_status');
            }
            if (! Schema::hasColumn('restaurants', 'prospect_updated_at')) {
                $table->timestamp('prospect_updated_at')->nullable()->after('prospect_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['signup_source', 'prospect_status', 'prospect_note', 'prospect_updated_at']);
        });
    }
};
