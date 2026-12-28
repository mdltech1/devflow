<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BadgeResource;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BadgeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BadgeResource::collection(Badge::orderBy('tier')->orderBy('name')->get());
    }

    public function userBadges(User $user): AnonymousResourceCollection
    {
        return BadgeResource::collection($user->badges()->orderBy('tier')->orderBy('name')->get());
    }
}
