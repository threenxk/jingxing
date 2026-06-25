<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function (object $user): void {
                $name = trim((string) $user->name);

                if ($name === '') {
                    throw new RuntimeException("用户 {$user->id} 的姓名不能为空，请先补充姓名。 ");
                }

                DB::table('users')->where('id', $user->id)->update(['name' => $name]);
            });

        $duplicateName = DB::table('users')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->value('name');

        if ($duplicateName !== null) {
            throw new RuntimeException("存在重复姓名：{$duplicateName}，请先修改后再执行迁移。 ");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 191)->nullable(false)->change();
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_name_unique');
            $table->string('name')->nullable()->change();
        });
    }
};
