<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_students', function (Blueprint $table) {
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('student_id');
            $table->timestamps();

            $table->primary(['class_id', 'student_id']);
            $table->foreign('class_id')->references('class_id')->on('classes')->cascadeOnDelete();
            $table->foreign('student_id')->references('student_id')->on('university_students')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_students');
    }
};
