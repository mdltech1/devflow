<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookmarkController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $questions = $request->user()->bookmarks()
            ->with(['user', 'tags'])
            ->orderByPivot('created_at', 'desc')
            ->paginate(15);

        return QuestionResource::collection($questions);
    }

    public function toggle(Request $request, Question $question): JsonResponse
    {
        $changes = $request->user()->bookmarks()->toggle($question);

        return response()->json(['bookmarked' => $changes['attached'] !== []]);
    }
}
