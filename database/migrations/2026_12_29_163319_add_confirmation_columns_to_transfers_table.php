<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfers', function (Blueprint $table) {
            $table->foreignId('initiated_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->after('to_club_id');

            $table->boolean('player_confirmed')->default(false)->after('status');
            $table->timestamp('player_confirmed_at')->nullable()->after('player_confirmed');

            $table->boolean('from_club_confirmed')->default(false)->after('player_confirmed_at');
            $table->timestamp('from_club_confirmed_at')->nullable()->after('from_club_confirmed');

            $table->boolean('agent_confirmed')->default(false)->after('from_club_confirmed_at');
            $table->timestamp('agent_confirmed_at')->nullable()->after('agent_confirmed');
        });
    }

    public function down(): void
    {
        Schema::table('transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('initiated_by_user_id');
            $table->dropColumn([
                'player_confirmed',
                'player_confirmed_at',
                'from_club_confirmed',
                'from_club_confirmed_at',
                'agent_confirmed',
                'agent_confirmed_at',
            ]);
        });
    }
};
