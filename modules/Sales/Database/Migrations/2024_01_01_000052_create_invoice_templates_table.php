<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_templates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('layout_style', ['modern', 'classic', 'minimal', 'corporate'])->default('modern');
            $table->string('primary_color', 20)->default('#0ea572');
            $table->string('header_text', 255)->nullable();
            $table->string('footer_text', 255)->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_tax_number')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_templates');
    }
};
