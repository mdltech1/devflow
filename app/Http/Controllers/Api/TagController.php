<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request)
    {
        $query = Tag::orderByDesc('questions_count');

        if ($request->filled('q')) {
            $query->whereLike('name', '%' . $request->q . '%');
        }

        $tags = $query->paginate(max(1, min(50, $request->integer('per_page', 36))));

        return response()->json([
            'data' => $tags->items(),
            'meta' => [
                'total'        => $tags->total(),
                'current_page' => $tags->currentPage(),
                'last_page'    => $tags->lastPage(),
            ],
        ]);
    }

    public function show(string $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        return response()->json($tag);
    }

    public function popular()
    {
        return response()->json(Tag::orderByDesc('questions_count')->limit(20)->get());
    }
}
