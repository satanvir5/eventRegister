<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $t) {
            $t->string('token_no', 20)->nullable()->unique();   // G101, G102 ... for walk-in guests
        });
        Schema::create('counters', function (Blueprint $t) {
            $t->string('name', 50)->primary();
            $t->unsignedBigInteger('value')->default(0);
        });
        // give already-existing walk-in guests a token, in order
        $n = 100;
        foreach (DB::table('guests')->where('walk_in', 1)->orderBy('id')->pluck('id') as $id) {
            $n++;
            DB::table('guests')->where('id', $id)->update(['token_no' => 'G' . $n]);
        }
        DB::table('counters')->insert(['name' => 'guest_token', 'value' => $n]);
    }

    public function down(): void
    {
        Schema::dropIfExists('counters');
        Schema::table('guests', function (Blueprint $t) {
            $t->dropColumn('token_no');
        });
    }
};
