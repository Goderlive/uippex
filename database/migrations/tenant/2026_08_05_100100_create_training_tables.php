<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de acciones de capacitación y su padrón de asistentes.
     *
     * Los asistentes se guardan por nombre y no por usuario del sistema porque a
     * las capacitaciones asiste personal que no necesariamente tiene cuenta; el
     * vínculo con users es opcional cuando sí la tiene.
     */
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('session_date');
            $table->string('modality', 20)->default('presencial'); // presencial | virtual | mixta
            $table->string('instructor')->nullable();
            $table->decimal('duration_hours', 5, 2)->nullable();
            $table->string('location')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('training_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('full_name');
            $table->string('sex', 20)->nullable();
            $table->string('position_title')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_attendees');
        Schema::dropIfExists('training_sessions');
    }
};
