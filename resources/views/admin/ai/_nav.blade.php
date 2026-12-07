{{-- ناوبری بخش «مدیریت هوش مصنوعی» — فقط تب‌هایی که کاربر مجوزش را دارد --}}
@php
    $aiTabs = [
        ['admin.ai.dashboard', 'داشبورد', 'ai.dashboard.view', 'admin.ai.dashboard'],
        ['admin.ai.assistant.index', 'دستیار مدیریتی', 'ai.assistant.access', 'admin.ai.assistant.*'],
        ['admin.ai.connections.index', 'اتصال‌ها و توکن‌ها', 'ai.connection.view', 'admin.ai.connections.*'],
        ['admin.ai.tools.index', 'ابزارهای MCP', 'ai.tool.view', 'admin.ai.tools.*'],
        ['admin.ai.approvals.index', 'درخواست‌های تأیید', 'ai.approval.view', 'admin.ai.approvals.*'],
        ['admin.ai.providers.index', 'Provider و مدل‌ها', 'ai.provider.view', 'admin.ai.providers.*'],
        ['admin.ai.knowledge.index', 'پایگاه دانش', 'ai.knowledge.view', 'admin.ai.knowledge.*'],
        ['admin.ai.chatbot.edit', 'تنظیمات چت‌بات', 'ai.chatbot.manage', 'admin.ai.chatbot.*'],
        ['admin.ai.conversations.index', 'مکالمات', 'ai.conversation.view', 'admin.ai.conversations.*'],
        ['admin.ai.usage.index', 'مصرف و هزینه', 'ai.usage.view', 'admin.ai.usage.*'],
    ];
@endphp
<nav class="tabs ai-tabs">
    @foreach($aiTabs as [$r, $label, $perm, $pattern])
        @can($perm)
            <a href="{{ route($r) }}" class="{{ request()->routeIs($pattern) ? 'on' : '' }}">{{ $label }}</a>
        @endcan
    @endforeach
</nav>
@once
<style>
    .ai-tabs a{padding:8px 14px;font-size:12.5px;font-weight:600;color:var(--t600);border-bottom:2px solid transparent;margin-bottom:-2px;white-space:nowrap;text-decoration:none}
    .ai-tabs a.on{color:var(--gold-2);border-bottom-color:var(--gold);font-weight:800}
    .ai-tabs a:hover{color:var(--t900)}
    .ai-pre{background:var(--panel-2);border:1px solid var(--bd);border-radius:9px;padding:10px 12px;font-size:11.5px;direction:ltr;text-align:left;white-space:pre-wrap;word-break:break-word;max-height:360px;overflow:auto;font-family:monospace}
    .ai-url{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:8px}
    .ai-url code{direction:ltr;user-select:all}
    .ai-kv{display:grid;grid-template-columns:170px 1fr;gap:8px 14px;font-size:13px}
    .ai-kv dt{color:var(--t600)}
    .ai-kv dd{margin:0;word-break:break-word}
    .ai-msg{border:1px solid var(--bd);border-radius:12px;padding:10px 14px;margin-bottom:10px;font-size:13px;line-height:1.9;white-space:pre-wrap}
    .ai-msg.user{background:var(--panel-2)}
    .ai-msg.assistant{background:rgba(212,175,55,.06);border-color:var(--bd-gold-soft)}
    .ai-msg.tool{background:rgba(91,155,232,.06);font-size:12px}
    .ai-msg .meta{display:block;font-size:11px;color:var(--t600);margin-bottom:4px;white-space:normal}
    .ai-two{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}
    @media(max-width:900px){.ai-two{grid-template-columns:1fr}}
</style>
@endonce
