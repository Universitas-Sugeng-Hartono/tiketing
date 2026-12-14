<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_role') || ! Schema::hasTable('roles')) {
            return;
        }

        $menuId = DB::table('menus')->where('slug', 'project-plans')->value('id');
        if (! $menuId) {
            $menuId = DB::table('menus')->insertGetId([
                'parent_id' => null,
                'name' => 'Timeline Rencana',
                'slug' => 'project-plans',
                'route_name' => 'project-plans.index',
                'icon' => 'calendar-days',
                'color' => 'slate',
                'group' => 'ticketing',
                'badge_text' => 'Planning',
                'description' => 'Timeline rencana proyek Planning Digital Transformation USH.',
                'show_in_sidebar' => true,
                'show_in_launcher' => true,
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleIds = DB::table('roles')
            ->whereIn('slug', ['superuser', 'supervisor-it', 'admin-it', 'admin', 'supervisor', 'yayasan', 'dekan'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('menu_role')->insertOrIgnore([
                'menu_id' => $menuId,
                'role_id' => $roleId,
            ]);
        }

        if (Schema::hasTable('project_plans') && Schema::hasColumn('project_plans', 'category')) {
            Schema::table('project_plans', function (Blueprint $table) {
                $table->string('category', 180)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_role')) {
            return;
        }

        $menuId = DB::table('menus')->where('slug', 'project-plans')->value('id');
        if (! $menuId) {
            return;
        }

        $roleIds = DB::table('roles')
            ->whereIn('slug', ['admin-it', 'admin'])
            ->pluck('id');

        DB::table('menu_role')
            ->where('menu_id', $menuId)
            ->whereIn('role_id', $roleIds)
            ->delete();
    }
};
