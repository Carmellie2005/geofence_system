<?php

namespace App\Http\Controllers;

use App\Services\HomeChatAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeChatController extends Controller
{
    private const SESSION_KEY = 'home_chat_history';
    private const MAX_HISTORY_ITEMS = 12;

    public function __invoke(Request $request, HomeChatAiService $homeChatAiService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ]);

        $history = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($history)) {
            $history = [];
        }

        $result = $homeChatAiService->answer($validated['message'], $history);

        $nextHistory = array_slice(array_merge($history, [
            [
                'role' => 'user',
                'content' => $validated['message'],
            ],
            [
                'role' => 'assistant',
                'content' => $result['answer'],
            ],
        ]), -self::MAX_HISTORY_ITEMS);

        $request->session()->put(self::SESSION_KEY, $nextHistory);

        return response()->json([
            'reply' => $result['answer'],
            'source' => $result['source'],
            'model' => $result['model'],
            'allowed' => $result['allowed'],
        ]);
    }
}
