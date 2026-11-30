<?php

namespace App\Http\Controllers;

use App\Services\FeedbackAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    /** Student: check a draft comment. Only the student's own draft text is analysed – nothing is stored. */
    public function coach(Request $request, FeedbackAssistant $assistant): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:1000'],
            'kind' => ['nullable', 'in:strengths,improvements'],
        ]);

        return response()->json($assistant->coach($data['text'], $data['kind'] ?? 'strengths'));
    }
}
