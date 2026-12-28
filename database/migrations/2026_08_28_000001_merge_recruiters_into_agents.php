<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $recruiters = DB::table('recruiters')->get();

        foreach ($recruiters as $recruiter) {
            $alreadyInAgents = DB::table('agents')->where('user_id', $recruiter->user_id)->exists();

            if (!$alreadyInAgents) {
                DB::table('agents')->insert([
                    'user_id'             => $recruiter->user_id,
                    'company'             => $recruiter->company,
                    'country'             => $recruiter->country,
                    'license_number'      => $recruiter->license_number,
                    'verified'            => $recruiter->verified,
                    'plan'                => $recruiter->plan,
                    'verification_status' => $recruiter->verification_status ?? 'en_attente',
                    'created_at'          => $recruiter->created_at,
                    'updated_at'          => now(),
                ]);
            }
        }

        DB::table('users')->where('role', 'recruteur')->update(['role' => 'agent']);

        Schema::dropIfExists('recruiters');
    }

    public function down(): void
    {
        Schema::create('recruiters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('company')->nullable();
            $table->string('country')->nullable();
            $table->string('license_number')->nullable();
            $table->boolean('verified')->default(false);
            $table->enum('plan', ['none', 'starter', 'pro', 'elite'])->default('none');
            $table->string('verification_status')->default('en_attente');
            $table->timestamps();
        });
    }
};
