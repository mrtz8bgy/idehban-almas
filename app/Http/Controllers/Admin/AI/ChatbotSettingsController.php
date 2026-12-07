<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Services\AiSettings;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiChatbotLead;
use App\Models\Ai\AiModel;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotSettingsController extends Controller
{
    public const KEYS = [
        'chatbot.enabled', 'chatbot.model', 'chatbot.title', 'chatbot.welcome', 'chatbot.extra_instructions',
        'chatbot.fallback_message', 'chatbot.consent_text', 'chatbot.session_message_limit', 'chatbot.daily_ip_limit', 'chatbot.show_prices',
        'assistant.enabled', 'assistant.model', 'knowledge.embedding_model',
    ];

    public function edit(AiSettings $settings): View
    {
        return view('admin.ai.chatbot.edit', [
            'values' => collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $settings->get($k)])->all(),
            'models' => AiModel::where('is_active', true)->orderBy('model_id')->pluck('model_id', 'model_id'),
            'leads'  => AiChatbotLead::with(['lead:id,code,full_name,mobile', 'product:id,name'])->latest('id')->take(15)->get(),
            'serverEnabled' => (bool) config('idehban-ai.chatbot_enabled'),
        ]);
    }

    public function update(Request $request, AiSettings $settings, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'chatbot_enabled'          => ['required', 'boolean'],
            'chatbot_model'            => ['nullable', 'string', 'max:150'],
            'chatbot_title'            => ['required', 'string', 'max:100'],
            'chatbot_welcome'          => ['required', 'string', 'max:500'],
            'chatbot_extra_instructions' => ['nullable', 'string', 'max:2000'],
            'chatbot_fallback_message' => ['required', 'string', 'max:500'],
            'chatbot_consent_text'     => ['required', 'string', 'max:1000'],
            'chatbot_session_message_limit' => ['required', 'integer', 'min:5', 'max:200'],
            'chatbot_daily_ip_limit'   => ['required', 'integer', 'min:10', 'max:5000'],
            'chatbot_show_prices'      => ['required', 'boolean'],
            'assistant_enabled'        => ['required', 'boolean'],
            'assistant_model'          => ['nullable', 'string', 'max:150'],
            'knowledge_embedding_model' => ['nullable', 'string', 'max:150'],
        ]);

        $values = [];
        foreach (self::KEYS as $key) {
            $field = str_replace('.', '_', $key);
            $v = $data[$field] ?? null;
            if (in_array($key, ['chatbot.enabled', 'chatbot.show_prices', 'assistant.enabled'], true)) {
                $v = (bool) $v;
            } elseif (in_array($key, ['chatbot.session_message_limit', 'chatbot.daily_ip_limit'], true)) {
                $v = (int) $v;
            } else {
                $v = $v === '' ? null : $v;
            }
            $values[$key] = $v;
        }

        $old = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $settings->get($k)])->all();
        $settings->set($values, $request->user()->id);
        $audit->record('ai.settings.updated', 'ai', null, array_diff_assoc(array_map('json_encode', $old), array_map('json_encode', $values)), array_diff_assoc(array_map('json_encode', $values), array_map('json_encode', $old)));

        return back()->with('success', 'تنظیمات چت‌بات و دستیار ذخیره شد.');
    }
}
