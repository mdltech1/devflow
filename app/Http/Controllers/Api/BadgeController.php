<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\User;

class BadgeController extends Controller
{
    public function index()
    {
        $badges = Badge::orderBy('tier')->orderBy('name')->get();

        return response()->json($badges);
    }

    public function userBadges(User $user)
    {
        $badges = $user->badges()->orderBy('tier')->orderBy('name')->get();

        return response()->json($badges);
    }
}
