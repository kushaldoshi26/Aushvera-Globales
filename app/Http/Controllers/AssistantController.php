<?php

namespace App\Http\Controllers;

use App\Services\Assistant;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function ask(Request $request, Assistant $assistant)
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'history' => 'sometimes|array|max:6',
            'history.*.role' => 'in:user,assistant',
            'history.*.text' => 'string|max:600',
        ]);

        return response()->json(['reply' => $assistant->customer($data['message'], $data['history'] ?? [])]);
    }

    public function draft(Request $request, Assistant $assistant)
    {
        $data = $request->validate([
            'task' => 'required|in:product,banner,email',
            'input' => 'required|string|max:1500',
        ]);
        $isLiveAi = $assistant->enabled();
        $text = $isLiveAi
            ? ($assistant->draft($data['task'], $data['input']) ?? $assistant->fallbackDraft($data['task'], $data['input']))
            : $assistant->fallbackDraft($data['task'], $data['input']);

        return response()->json([
            'draft' => $text,
            'mode' => $isLiveAi ? 'ai' : 'template',
            'note' => $isLiveAi
                ? 'Draft only. Nothing has been saved, published or sent.'
                : 'Built-in smart draft (set AI_ENABLED=true and ANTHROPIC_API_KEY in .env for full Claude AI). Nothing has been saved.',
        ]);
    }
}
