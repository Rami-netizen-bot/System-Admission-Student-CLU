<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create dedicated admins table
        if (!Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('email', 120)->unique();
                $table->string('password_hash');
                $table->string('phone', 20)->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        // 2. Copy existing admin accounts from users -> admins
        $adminUsers = DB::table('users')->where('user_role', 'admin')->get();
        $idMap = []; // old users.user_id => new admins.id

        foreach ($adminUsers as $au) {
            $existing = DB::table('admins')->where('email', $au->email)->first();
            if ($existing) {
                $idMap[$au->user_id] = $existing->id;
            } else {
                $newId = DB::table('admins')->insertGetId([
                    'name'          => $au->user_name,
                    'email'         => $au->email,
                    'password_hash' => $au->password_hash,
                    'created_at'    => $au->created_at ?? now(),
                    'updated_at'    => $au->updated_at ?? now(),
                ]);
                $idMap[$au->user_id] = $newId;
            }
        }

        // 3. Re-point admissions.decided_by FK from users -> admins
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropForeign(['decided_by']);
        });
        foreach ($idMap as $oldUserId => $newAdminId) {
            DB::table('admissions')->where('decided_by', $oldUserId)->update(['decided_by' => $newAdminId]);
        }
        $validAdminIds = DB::table('admins')->pluck('id')->all();
        if (empty($validAdminIds)) {
            DB::table('admissions')->whereNotNull('decided_by')->update(['decided_by' => null]);
        } else {
            DB::table('admissions')
                ->whereNotNull('decided_by')
                ->whereNotIn('decided_by', $validAdminIds)
                ->update(['decided_by' => null]);
        }
        Schema::table('admissions', function (Blueprint $table) {
            $table->foreign('decided_by')->references('id')->on('admins')->nullOnDelete();
        });

        // 4. Re-point application_documents.verified_by FK from users -> admins
        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
        });
        foreach ($idMap as $oldUserId => $newAdminId) {
            DB::table('application_documents')->where('verified_by', $oldUserId)->update(['verified_by' => $newAdminId]);
        }
        if (empty($validAdminIds)) {
            DB::table('application_documents')->whereNotNull('verified_by')->update(['verified_by' => null]);
        } else {
            DB::table('application_documents')
                ->whereNotNull('verified_by')
                ->whereNotIn('verified_by', $validAdminIds)
                ->update(['verified_by' => null]);
        }
        Schema::table('application_documents', function (Blueprint $table) {
            $table->foreign('verified_by')->references('id')->on('admins')->nullOnDelete();
        });

        // 5. Drop strict users FK on application_histories.actor_id (actors can be Admin or User)
        Schema::table('application_histories', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
        });

        // 6. Clean up old admin tokens & remove admin rows from users table
        if (!empty($idMap)) {
            $oldIds = array_keys($idMap);
            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->whereIn('tokenable_id', $oldIds)
                ->delete();
            DB::table('users')->whereIn('user_id', $oldIds)->delete();
        }
    }

    public function down(): void
    {
        // Restore admins back into users if rolled back
        if (Schema::hasTable('admins')) {
            $admins = DB::table('admins')->get();
            foreach ($admins as $a) {
                if (!DB::table('users')->where('email', $a->email)->exists()) {
                    DB::table('users')->insert([
                        'user_name'     => $a->name,
                        'email'         => $a->email,
                        'password_hash' => $a->password_hash,
                        'user_role'     => 'admin',
                        'created_at'    => $a->created_at ?? now(),
                        'updated_at'    => $a->updated_at ?? now(),
                    ]);
                }
            }
        }
    }
};
