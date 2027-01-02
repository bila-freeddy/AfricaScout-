<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        foreach (DB::table('player_videos')->pluck('s3_key') as $path) {
            if (! $path || preg_match('#^https?://#i', $path) || ! $public->exists($path)) {
                continue;
            }
            if ($private->writeStream($path, $public->readStream($path))) {
                $public->delete($path);
            }
        }
    }

    public function down(): void
    {
        // Déplacement de fichiers : pas de retour arrière.
    }
};
