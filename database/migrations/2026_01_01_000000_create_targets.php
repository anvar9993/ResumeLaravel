<?php
// Har bir manzil yoki vakansiya uchun bitta ariza va uning yuborilish holatini saqlaymiz.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Takroriy importni noyob kalit bilan cheklaymiz.
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->string('channel');
            $table->string('destination');
            $table->unique(['channel', 'destination']);
            $table->string('company');
            $table->string('role')->nullable();
            $table->text('source');
            $table->string('status')->default('draft');
            $table->text('note')->nullable();
            $table->text('letter')->nullable();
            $table->string('resume_ref')->nullable();
            $table->timestamp('sent_at')->nullable();
        });
    }

    // Migratsiyani orqaga qaytarganda arizalar jadvalini o‘chiramiz.
    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
