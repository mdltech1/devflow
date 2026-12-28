<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const REASONS = [
        'spam',
        'inappropriate',
        'offensive',
        'duplicate',
        'misleading',
        'other',
    ];

    public function storeForQuestion(Request $request, Question $question)
    {
        return $this->store($request, $question);
    }

    public function storeForAnswer(Request $request, Answer $answer)
    {
        return $this->store($request, $answer);
    }

    private function store(Request $request, $reportable)
    {
        $data = $request->validate([
            'reason'  => 'required|in:' . implode(',', self::REASONS),
            'details' => 'nullable|string|max:500',
        ]);

        $existing = Report::where([
            'user_id'          => $request->user()->id,
            'reportable_type'  => get_class($reportable),
            'reportable_id'    => $reportable->id,
        ])->first();

        if ($existing) {
            return response()->json(['message' => 'Vous avez déjà signalé ce contenu.'], 409);
        }

        Report::create([
            'user_id'         => $request->user()->id,
            'reportable_type' => get_class($reportable),
            'reportable_id'   => $reportable->id,
            'reason'          => $data['reason'],
            'details'         => $data['details'] ?? null,
        ]);

        return response()->json(['message' => 'Signalement enregistré. Merci.'], 201);
    }

    // Admin endpoints

    public function index(Request $request)
    {
        $query = Report::with(['user', 'reportable'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->paginate(20);
        $reports->loadMorph('reportable', [Answer::class => ['question:id,slug,title']]);

        return response()->json([
            'data' => $reports->items(),
            'meta' => [
                'total'        => $reports->total(),
                'current_page' => $reports->currentPage(),
                'last_page'    => $reports->lastPage(),
            ],
        ]);
    }

    public function update(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,reviewed,dismissed',
        ]);

        $report->update(['status' => $data['status']]);

        return response()->json($report);
    }
}
