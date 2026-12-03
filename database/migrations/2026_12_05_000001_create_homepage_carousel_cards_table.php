<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('homepage_carousel_cards')) {
            Schema::create('homepage_carousel_cards', function (Blueprint $table) {
            $table->id();
            $table->string('kicker', 200)->nullable();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path', 600);
            $table->string('mobile_image_path', 600)->nullable();
            $table->string('image_alt', 255)->nullable();
            $table->string('link_url', 1500)->nullable();
            $table->string('link_label', 120)->nullable();
            $table->boolean('link_new_tab')->default(false);
            $table->string('overlay_position', 10)->default('left');
            $table->boolean('is_logo_card')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            });
        }

        // Existing installations may have an empty table from an earlier setup.
        // Never overwrite existing cards or add duplicate starter cards.
        if (DB::table('homepage_carousel_cards')->exists()) {
            return;
        }

        $now = now();
        // Seed from existing homepage slides so the upgrade retains all three banners.
        $starterCards = [
            [
                'title' => null, 'kicker' => null, 'description' => null,
                'image_path' => 'pics_vids/home_page_banner.webp',
                'mobile_image_path' => 'pics_vids/home_page_banner_mobile.webp',
                'image_alt' => 'WASMaN — Women in Aquatic Science and Management Network',
                'overlay_position' => 'left', 'is_logo_card' => true, 'display_order' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'kicker' => 'RESEARCH & CAPACITY DEVELOPMENT',
                'title' => 'Advancing Women in Aquatic Science',
                'description' => 'Strengthening research, professional development and mentoring so women can grow, lead and contribute to sustainable aquatic resource management.',
                'image_path' => 'pics_vids/what_we_do/sea.png',
                'image_alt' => 'Women advancing aquatic science through research, learning and professional development',
                'overlay_position' => 'left', 'display_order' => 2,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'kicker' => 'ADVOCACY & NETWORKING & PARTNERSHIPS',
                'title' => 'Building Visibility, Leadership & Collaboration',
                'description' => 'Connecting women, institutions and partners to expand opportunities, strengthen professional networks and advance women’s representation and leadership.',
                'image_path' => 'pics_vids/four.jpg',
                'image_alt' => 'Women building networks, partnerships and leadership in aquatic science and management',
                'overlay_position' => 'right', 'display_order' => 3,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ];

        // Each starter card has optional fields, so insert separately.
        // A bulk insert requires identical column sets and fails in MySQL.
        foreach ($starterCards as $card) {
            DB::table('homepage_carousel_cards')->insert($card);
        }
    }
    public function down(): void { Schema::dropIfExists('homepage_carousel_cards'); }
};
