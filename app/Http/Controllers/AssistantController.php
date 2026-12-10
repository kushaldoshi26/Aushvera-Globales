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
        if (!$assistant->enabled()) {
            return response()->json(['message' => 'The AI assistant is not switched on. Set AI_ENABLED=true and ANTHROPIC_API_KEY.'], 503);
        }
        $text = $assistant->draft($data['task'], $data['input']);
        if ($text === null) {
            return response()->json(['message' => 'The assistant could not write a draft right now. Try again in a moment.'], 502);
        }

        return response()->json(['draft' => $text, 'note' => 'Draft only. Nothing has been saved, published or sent.']);
    }
}
