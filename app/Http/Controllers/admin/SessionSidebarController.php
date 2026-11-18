<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use JeroenNoten\LaravelAdminLte\AdminLte;
use JeroenNoten\LaravelAdminLte\Helpers\SidebarItemHelper;

class SessionSidebarController extends Controller
{
    public function __invoke(AdminLte $adminlte, SidebarItemHelper $sidebarItemHelper)
    {
        $sidebarMenu = $adminlte->menu('sidebar');

        $sidebarMenuItems = array_values(array_filter(
            $sidebarMenu,
            fn ($item) => ! $sidebarItemHelper->isSearch($item)
        ));

        $sidebarMenuItems = rsu_prune_empty_menu_headers($sidebarMenuItems);

        return view('admin.partials.sidebar-nav-items', [
            'sidebarMenuItems' => $sidebarMenuItems,
        ]);
    }
}
