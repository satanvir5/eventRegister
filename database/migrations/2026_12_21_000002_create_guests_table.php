<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $t) {
            $t->id();
            $t->string('envelope_no')->nullable()->index();
            $t->string('name');
            $t->string('category')->default('Other')->index();
            $t->string('company')->nullable();
            $t->string('zone')->nullable();
            $t->string('area')->nullable();
            $t->string('phone')->nullable();
            $t->string('phone_norm')->nullable()->index();
            $t->string('note')->nullable();
            $t->boolean('registered')->default(false)->index();
            $t->string('registered_at')->nullable();
            $t->string('registered_by')->nullable();
            $t->boolean('gift_given')->default(false);
            $t->string('gift_at')->nullable();
            $t->string('gift_by')->nullable();
            $t->boolean('lunch_given')->default(false);
            $t->string('lunch_at')->nullable();
            $t->string('lunch_by')->nullable();
            $t->boolean('walk_in')->default(false);
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->string('at');
            $t->string('user');
            $t->string('action');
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
