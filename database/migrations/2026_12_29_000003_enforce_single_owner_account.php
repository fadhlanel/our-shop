<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $owner = DB::table('users')->where('username', 'owner')->first()
            ?? DB::table('users')->orderBy('id')->first();

        if (!$owner) {
            return;
        }

        $ownerRoleId = DB::table('roles')->where('name', 'owner')->value('id');
        if (!$ownerRoleId) {
            $ownerRoleId = DB::table('roles')->insertGetId([
                'name' => 'owner',
                'description' => 'Pemilik toko',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $ownerId = $owner->id;

        DB::table('users')->where('id', $ownerId)->update([
            'role_id' => $ownerRoleId,
            'is_active' => true,
            'updated_at' => now(),
        ]);

        foreach (['sales', 'purchases', 'expenses', 'stock_movements', 'activity_logs'] as $table) {
            DB::table($table)
                ->where(fn ($q) => $q->where('user_id', '!=', $ownerId)->orWhereNull('user_id'))
                ->update(['user_id' => $ownerId]);
        }

        DB::table('sessions')
            ->where(fn ($q) => $q->where('user_id', '!=', $ownerId)->orWhereNull('user_id'))
            ->delete();

        DB::table('users')->where('id', '!=', $ownerId)->delete();
        DB::table('roles')->where('id', '!=', $ownerRoleId)->delete();
    }

    public function down(): void
    {
        // Removed employee accounts and roles cannot be restored.
    }
};
