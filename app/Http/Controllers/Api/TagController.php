<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListTagsRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TagController extends Controller
{
    public function index(ListTagsRequest $request): AnonymousResourceCollection
    {
        $tags = Tag::orderByDesc('questions_count')
            ->orderBy('id')
            ->when($request->validated('q'), fn (Builder $query, string $term) => $query->whereLike('name', "%{$term}%"))
            ->paginate($request->validated('per_page') ?? 36);

        return TagResource::collection($tags);
    }

    public function show(Tag $tag): TagResource
    {
        return new TagResource($tag);
    }

    public function popular(): AnonymousResourceCollection
    {
        return TagResource::collection(Tag::orderByDesc('questions_count')->orderBy('id')->limit(20)->get());
    }
}
