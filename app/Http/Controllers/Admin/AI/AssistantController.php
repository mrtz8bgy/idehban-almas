<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Services\AssistantService;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function __construct(protected AssistantService $assistant) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $conversation = $request->query('c')
            ? AiConversation::where('user_id', $user->id)->findOrFail($request->query('c'))
            : null;

        return view('admin.ai.assistant.index', [
            'available'     => $this->assistant->isAvailable(),
            'conversation'  => $conversation?->load('messages'),
            'conversations' => AiConversation::where('user_id', $user->id)->latest('last_message_at')->latest('id')->take(20)->get(),
        ]);
    }

    public function message(Request $request): JsonResponse
    {
        if (! $this->assistant->isAvailable()) {
            return response()->json(['message' => 'دستیار مدیریتی غیرفعال است.'], 503);
        }
        $data = $request->validate([
            'message'         => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();

        // هر کاربر فقط به مکالمات خودش دسترسی دارد
        $conversation = ! empty($data['conversation_id'])
            ? AiConversation::where('user_id', $user->id)->findOrFail($data['conversation_id'])
            : AiConversation::create(['user_id' => $user->id, 'status' => 'active']);

        $result = $this->assistant->send($conversation, $user, $data['message']);

        return response()->json($result + ['conversation_id' => $conversation->id]);
    }
}
