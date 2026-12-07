<?php
// database/migrations/2025_10_31_000001_create_chat_threads.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('chat_threads', function (Blueprint $t) {
      $t->id();
      $t->timestamps();
    });

    Schema::create('chat_thread_users', function (Blueprint $t) {
      $t->id();
      $t->foreignId('chat_thread_id')->constrained()->cascadeOnDelete();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->timestamp('last_read_at')->nullable();
      $t->unique(['chat_thread_id','user_id']);
      $t->timestamps();
    });

    Schema::table('chat_messages', function (Blueprint $t) {
      $t->foreignId('chat_thread_id')->nullable()->after('id')
        ->constrained()->nullOnDelete();
    });
  }
  public function down(): void {
    Schema::table('chat_messages', fn(Blueprint $t)=>$t->dropConstrainedForeignId('chat_thread_id'));
    Schema::dropIfExists('chat_thread_users');
    Schema::dropIfExists('chat_threads');
  }
};
