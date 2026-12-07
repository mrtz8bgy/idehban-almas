<?php

namespace App\Http\Controllers\Admin\AI;

use App\Http\Controllers\Controller;
use App\Models\Ai\AiChatbotSession;
use App\Models\Ai\AiConversation;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** مکالمات — دو بخش کاملاً جدا: دستیار مدیریتی و چت‌بات مشتریان */
class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'chatbot') === 'assistant' ? 'assistant' : 'chatbot';

        return view('admin.ai.conversations.index', [
            'tab'      => $tab,
            'sessions' => $tab === 'chatbot'
                ? AiChatbotSession::with(['user:id,fullname', 'lead:id,code'])->withCount(['messages as flagged_count' => fn ($q) => $q->where('flagged', true)])
                    ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                    ->latest('id')->paginate(25)->withQueryString()
                : null,
            'conversations' => $tab === 'assistant'
                ? AiConversation::with('user:id,fullname')->withCount('messages')->latest('id')->paginate(25)->withQueryString()
                : null,
        ]);
    }

    public function show(AiConversation $conversation): View
    {
        return view('admin.ai.conversations.show', ['conversation' => $conversation->load(['user:id,fullname', 'messages'])]);
    }

    public function chatbot(AiChatbotSession $session): View
    {
        return view('admin.ai.conversations.chatbot', ['session' => $session->load(['messages', 'user:id,fullname', 'lead', 'ticket'])]);
    }

    public function destroy(AiConversation $conversation, AuditService $audit): RedirectResponse
    {
        $conversation->delete();
        $audit->record('ai.conversation.deleted', 'ai', $conversation, ['title' => $conversation->title], []);

        return redirect()->route('admin.ai.conversations.index', ['tab' => 'assistant'])->with('success', 'مکالمه حذف شد.');
    }

    public function destroyChatbot(AiChatbotSession $session, AuditService $audit): RedirectResponse
    {
        $session->messages()->delete();
        $session->delete();
        $audit->record('ai.chatbot_session.deleted', 'ai', $session, ['public_id' => $session->public_id], []);

        return redirect()->route('admin.ai.conversations.index')->with('success', 'گفتگو حذف شد.');
    }
}
