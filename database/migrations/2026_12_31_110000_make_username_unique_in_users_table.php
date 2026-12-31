<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameDuplicates();

        // The form check alone can't stop requests sent at the same moment, the database can
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->change();
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('username')->change();
        });
    }

    // The oldest active account keeps the username, the others get their id added: john, john_25
    private function renameDuplicates(): void
    {
        $usernames = DB::table('users')->select(DB::raw('MIN(username) as username'))
            ->groupBy('username')->havingRaw('COUNT(*) > 1')->pluck('username');

        foreach ($usernames as $username) {
            $users = DB::table('users')->where('username', $username)
                ->orderByRaw('deleted_at IS NOT NULL')->orderBy('id')->get(['id', 'username', 'deleted_at']);

            foreach ($users->skip(1) as $user) {
                $newName = $user->username . ($user->deleted_at ? '_del_' : '_') . $user->id;

                while (DB::table('users')->where('username', $newName)->exists()) {
                    $newName .= '_' . $user->id;
                }

                DB::table('users')->where('id', $user->id)->update(['username' => $newName]);
            }
        }
    }
};
