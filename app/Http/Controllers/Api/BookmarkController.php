<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookmarkController extends Controller
{
    public function toggle(Request $request, Question $question)
    {
        $user = $request->user();

        $exists = DB::table('bookmarks')
            ->where('user_id', $user->id)
            ->where('question_id', $question->id)
            ->exists();

        if ($exists) {
            DB::table('bookmarks')
                ->where('user_id', $user->id)
                ->where('question_id', $question->id)
                ->delete();
            return response()->json(['bookmarked' => false]);
        }

        DB::table('bookmarks')->insert([
            'user_id'     => $user->id,
            'question_id' => $question->id,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return response()->json(['bookmarked' => true]);
    }

    public function index(Request $request)
    {
        $questionIds = DB::table('bookmarks')
            ->where('user_id', $request->user()->id)
            ->pluck('question_id');

        $questions = Question::with(['user', 'tags'])
            ->withCount('answers')
            ->whereIn('id', $questionIds)
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'data' => $questions->items(),
            'meta' => [
                'total'        => $questions->total(),
                'current_page' => $questions->currentPage(),
                'last_page'    => $questions->lastPage(),
            ],
        ]);
    }
}
