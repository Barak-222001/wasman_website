<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safeguard: use only the isolated testing database.
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        // Create the homepage spotlight table for this test only.
        Schema::create('homepage_spotlights', function (Blueprint $table) {
            $table->id();
            $table->string('heading', 200);
            $table->text('intro');
            $table->string('title', 255);
            $table->string('authors', 255);
            $table->text('description');
            $table->string('flyer_path');
            $table->string('article_path');
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
            $table->timestamp('published_at')->nullable()->index();
        });
    }

    public function test_the_application_returns_a_successful_response(): void
{
    // Prepare the webinar table in the temporary test database.
    $migration = require database_path(
        'migrations/2026_12_04_000001_create_webinars_table.php'
    );

    $migration->up();

    $response = $this->get('/');

    $response->assertStatus(200);
}
}
