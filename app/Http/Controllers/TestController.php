<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\User;

class TestController extends Controller
{
    //
    public function test()
    {
        $oMenus = Menu::emtGet(0, -1,
            [
                'menus.order' => 'asc',
                'menus.deep' => 'asc',
                'menus.description' => 'asc',
            ],
            [
                'iUsers_id' => 1,
                'bFavorites' => 1,
                'level' => 1,
            ],
            ['permission']
        );
        dd($oMenus);
        // $user = User::emtGet(1, with: ['permissions', 'permissions_menus']);
        // dd($user->permissions_menus->first());

        // $menu = Menu::find(1);
        // dd($menu->users);

        // $oMenus = Menu::emtGet(0, 10,
        //     [
        //         'menus.order' => 'asc',
        //         'menus.deep' => 'asc',
        //         'menus.description' => 'asc',
        //     ],
        //     [
        //         'iUsers_id' => 1,
        //         'bFavorites' => 0,
        //         'iTownHalls_id' => 1,
        //         'level' => 100,
        //     ], ['submenus']
        // );
        // dd($oMenus);

        // dd(User::find(1)->permissions_menus);

        $permissions = User::find(1)->permissions_menus; // ()->attach(
        //     1000 + config('constants.menus.employee_portal'),
        //     ['favorite' => 1]
        // )
        dd($permissions);
    }
}
