<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListReportsRequest;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function reportQuestion(StoreReportRequest $request, Question $question): Response
    {
        return $this->report($request, $question);
    }

    public function reportAnswer(StoreReportRequest $request, Answer $answer): Response
    {
        return $this->report($request, $answer);
    }

    public function index(ListReportsRequest $request): AnonymousResourceCollection
    {
        $reports = Report::with([
            'user',
            'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([Answer::class => ['question']]),
        ])
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20);

        return ReportResource::collection($reports);
    }

    public function update(UpdateReportRequest $request, Report $report): ReportResource
    {
        $report->update($request->validated());

        return new ReportResource($report);
    }

    private function report(StoreReportRequest $request, Question|Answer $post): Response
    {
        $report = Report::firstOrCreate([
            'user_id' => $request->user()->id,
            'reportable_type' => $post->getMorphClass(),
            'reportable_id' => $post->id,
        ], $request->validated());

        abort_unless($report->wasRecentlyCreated, 409, 'Vous avez déjà signalé ce contenu.');

        return response()->noContent(201);
    }
}
