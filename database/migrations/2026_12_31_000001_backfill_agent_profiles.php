<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['agent', 'recruteur'])->update(['role' => 'agent_recruteur']);

        foreach (DB::table('users')->where('role', 'agent_recruteur')->pluck('id') as $id) {
            if (DB::table('agents')->where('user_id', $id)->exists()) {
                continue;
            }
            $old = DB::table('agent_recruiter_profiles')->where('user_id', $id)->first();
            DB::table('agents')->insert([
                'user_id'             => $id,
                'company'             => $old?->organization_name,
                'country'             => $old?->country,
                'license_number'      => $old?->license_number,
                'verification_status' => $old?->verification_status ?? 'en_attente',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Migration de données : pas de retour arrière.
    }
};
