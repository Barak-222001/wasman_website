<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('homepage_carousel_card_versions')) {
            Schema::create('homepage_carousel_card_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('homepage_carousel_card_id');
                $table->string('kind', 20);
                $table->json('snapshot');
                $table->timestamps();
                $table->index(['homepage_carousel_card_id', 'kind'], 'carousel_versions_card_kind_idx');
                // Explicit short name avoids MySQL's 64-character identifier limit.
                $table->foreign('homepage_carousel_card_id', 'carousel_versions_card_fk')
                    ->references('id')->on('homepage_carousel_cards')->cascadeOnDelete();
            });
        } elseif (DB::getDriverName() === 'mysql') {
            // A failed earlier migration may have created the table but not its FK.
            // Repair only the missing constraint; never drop the table or its records.
            $hasFk = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', 'homepage_carousel_card_versions')
                ->where('COLUMN_NAME', 'homepage_carousel_card_id')
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();
            if (!$hasFk) {
                Schema::table('homepage_carousel_card_versions', function (Blueprint $table) {
                    $table->foreign('homepage_carousel_card_id', 'carousel_versions_card_fk')
                        ->references('id')->on('homepage_carousel_cards')->cascadeOnDelete();
                });
            }
        }

        // Seed a baseline once per existing card. No carousel card is modified.
        $columns = ['kicker', 'title', 'description', 'image_path', 'mobile_image_path',
            'image_alt', 'link_url', 'link_label', 'link_new_tab', 'overlay_position',
            'is_logo_card', 'is_active'];
        foreach (DB::table('homepage_carousel_cards')->orderBy('id')->get() as $card) {
            $exists = DB::table('homepage_carousel_card_versions')
                ->where('homepage_carousel_card_id', $card->id)
                ->where('kind', 'default')->exists();
            if ($exists) {
                continue;
            }
            $snapshot = [];
            foreach ($columns as $column) {
                $snapshot[$column] = $card->{$column};
            }
            DB::table('homepage_carousel_card_versions')->insert([
                'homepage_carousel_card_id' => $card->id,
                'kind' => 'default',
                'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_carousel_card_versions');
    }
};
