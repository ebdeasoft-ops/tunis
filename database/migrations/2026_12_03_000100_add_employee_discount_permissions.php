<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'Manage employee discounts' => 'إدارة خصومات الموظفين',
            'Approve employee discounts' => 'اعتماد خصومات الموظفين',
        ];
        $permissionModels = [];
        foreach ($permissions as $name => $nameAr) {
            $attributes = [
                'name' => $name,
                'guard_name' => 'web',
            ];
            if (Schema::hasColumn('permissions', 'name_ar')) {
                $attributes['name_ar'] = $nameAr;
            }
            if (Schema::hasColumn('permissions', 'name_en')) {
                $attributes['name_en'] = $name;
            }

            $query = DB::table('permissions')->where('name', $name)->where('guard_name', 'web');
            if ($query->exists()) {
                $query->update(array_diff_key($attributes, ['name' => true, 'guard_name' => true]));
            } else {
                $now = now();
                $attributes['created_at'] = $now;
                $attributes['updated_at'] = $now;
                DB::table('permissions')->insert($attributes);
            }

            $permissionModels[] = Permission::where('name', $name)->where('guard_name', 'web')->firstOrFail();
        }
        [$manage, $approve] = $permissionModels;

        foreach (Role::whereIn('name', ['Admin', 'MANAGER'])->get() as $role) {
            $role->givePermissionTo([$manage, $approve]);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', ['Manage employee discounts', 'Approve employee discounts'])
            ->where('guard_name', 'web')->delete();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
