<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The redirects brewless/filament keeps at the edge (BrewlessEdgePlugin::redirectsResource()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edge_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('from', 2048);
            $table->string('to', 2048);
            $table->unsignedSmallInteger('status')->default(301);
            $table->timestamps();

            $table->unique('from');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edge_redirects');
    }
};
