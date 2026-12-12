<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->after('name');
            }
            $table->string('email')->nullable()->change();
        });

        $used = [];
        DB::table('users')->orderBy('id')->get()->each(function ($user) use (&$used) {
            $base = trim((string) ($user->username ?? ''));
            if ($base === '') {
                $local = Str::before((string) ($user->email ?? ''), '@');
                $source = $local !== '' ? $local : (string) ($user->name ?? '');
                $base = Str::of($source)
                    ->lower()
                    ->replaceMatches('/[^a-z0-9_-]+/', '_')
                    ->trim('_')
                    ->value();
            }

            $base = $base !== '' ? $base : 'user' . $user->id;
            $candidate = $base;
            $suffix = 2;
            while (in_array(strtolower($candidate), $used, true)) {
                $candidate = $base . $suffix++;
            }

            $used[] = strtolower($candidate);
            DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'username')) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            }
        });
    }
};
