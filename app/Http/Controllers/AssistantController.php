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
            'task' => 'required|in:product,banner,email,instagram,blog,event',
            'input' => 'required|string|max:1500',
        ]);
        $provider = $assistant->provider();
        $isLiveAi = $provider !== 'template';
        $text = $isLiveAi
            ? ($assistant->draft($data['task'], $data['input']) ?? $assistant->fallbackDraft($data['task'], $data['input']))
            : $assistant->fallbackDraft($data['task'], $data['input']);

        $engineNote = match ($provider) {
            'gemini' => 'Generated with Google Gemini (free tier). Draft only — nothing has been saved.',
            'claude' => 'Generated with Claude AI. Draft only — nothing has been saved.',
            default => 'Built-in smart draft (add free GEMINI_API_KEY in Render/local .env for full AI). Nothing has been saved.',
        };

        return response()->json([
            'draft' => $text,
            'mode' => $isLiveAi ? 'ai' : 'template',
            'provider' => $provider,
            'note' => $engineNote,
        ]);
    }
}
