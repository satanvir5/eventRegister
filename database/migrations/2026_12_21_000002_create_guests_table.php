<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $t) {
            $t->id();
            $t->string('envelope_no', 50)->nullable()->unique();          // unique envelope (NULL = missing)
            $t->string('name', 255);
            $t->string('category', 30)->default('Other')->index();
            $t->string('company', 255)->nullable();
            $t->string('zone', 100)->nullable()->index();
            $t->string('area', 100)->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('phone_norm', 20)->nullable()->index();
            $t->text('note')->nullable();                                   // "Remarks"
            $t->boolean('registered')->default(false)->index();
            $t->string('registered_at', 30)->nullable();
            $t->string('registered_by', 50)->nullable();
            $t->boolean('gift_given')->default(false);
            $t->string('gift_at', 30)->nullable();
            $t->string('gift_by', 50)->nullable();
            $t->boolean('lunch_given')->default(false);
            $t->string('lunch_at', 30)->nullable();
            $t->string('lunch_by', 50)->nullable();
            $t->boolean('walk_in')->default(false);
            $t->unsignedBigInteger('reference_id')->nullable()->index();   // walk-in -> main guest
            $t->unsignedInteger('guest_seq')->nullable();                  // Guest-1, Guest-2 ...
            $t->unique(['name', 'phone_norm'], 'uniq_name_phone');         // name + mobile can't repeat
            $t->unique(['reference_id', 'guest_seq'], 'uniq_ref_seq');
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->string('at', 30);
            $t->string('user', 50);
            $t->string('action', 30);
            $t->unsignedBigInteger('guest_id')->nullable();
            $t->string('detail')->nullable();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('guests');
    }
};
