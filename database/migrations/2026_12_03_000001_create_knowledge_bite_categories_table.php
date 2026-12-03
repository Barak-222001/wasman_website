<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('knowledge_bite_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('knowledge_bite_categories')->insert([
            ['name' => 'Aquatic Conservation', 'slug' => 'aquatic-conservation', 'display_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Ocean Governance', 'slug' => 'ocean-governance', 'display_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Blue Economy', 'slug' => 'blue-economy', 'display_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Climate Change', 'slug' => 'climate-change', 'display_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Fisheries & Aquaculture', 'slug' => 'fisheries-aquaculture', 'display_order' => 5, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_bite_categories');
    }
};
