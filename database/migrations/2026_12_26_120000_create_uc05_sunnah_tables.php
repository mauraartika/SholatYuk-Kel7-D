<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('preferensi_sunnah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jenis_ibadah_id')->constrained('jenis_ibadah')->cascadeOnDelete();
            $table->boolean('is_aktif')->default(true);
            $table->boolean('reminder_aktif')->default(false);
            $table->time('jam_reminder')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'jenis_ibadah_id']);
        });
        Schema::create('sunnah_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preferensi_id')->constrained('preferensi_sunnah')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('channel', 15);
            $table->timestamp('created_at');
            $table->unique(['preferensi_id', 'tanggal', 'channel']);
        });
        Schema::create('sunnah_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->text('public_key');
            $table->text('auth_token');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunnah_push_subscriptions');
        Schema::dropIfExists('sunnah_reminder_logs');
        Schema::dropIfExists('preferensi_sunnah');
    }
};
