<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Exceptions\AiException;
use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolExecutor;
use App\AI\Tools\ToolRegistry;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiTool;
use App\Models\Ai\AiToolExecution;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ToolController extends Controller
{
    public function __construct(protected ToolRegistry $registry, protected AuditService $audit) {}

    public function index(Request $request): View
    {
        $stats = AiToolExecution::where('created_at', '>=', now()->subDays(30))
            ->selectRaw("tool_name, count(*) total, sum(case when status = 'success' then 1 else 0 end) ok")
            ->groupBy('tool_name')->get()->keyBy('tool_name');

        $tools = $this->registry->all()
            ->when($request->query('group'), fn ($c, $g) => $c->filter(fn ($t) => $t->group === $g))
            ->map(fn ($t) => [
                'def'      => $t,
                'enabled'  => $this->registry->isEnabled($t),
                'approval' => $this->registry->requiresApproval($t),
                'last'     => $this->registry->setting($t->name)?->last_executed_at,
                'stats'    => $stats[$t->name] ?? null,
            ]);

        return view('admin.ai.tools.index', [
            'tools'          => $tools,
            'groups'         => ToolRegistry::GROUPS,
            'notImplemented' => ToolRegistry::NOT_IMPLEMENTED,
            'executions'     => AiToolExecution::with(['user:id,fullname', 'connection:id,name'])
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(string $tool): View
    {
        $def = $this->registry->find($tool) ?? abort(404);

        return view('admin.ai.tools.show', [
            'def'        => $def,
            'setting'    => $this->registry->setting($def->name),
            'enabled'    => $this->registry->isEnabled($def),
            'approval'   => $this->registry->requiresApproval($def),
            'group'      => ToolRegistry::GROUPS[$def->group] ?? $def->group,
            'executions' => AiToolExecution::where('tool_name', $def->name)->with(['user:id,fullname', 'connection:id,name'])->latest('id')->take(20)->get(),
            'testResult' => session('tool_test'),
        ]);
    }

    public function update(Request $request, string $tool): RedirectResponse
    {
        $def = $this->registry->find($tool) ?? abort(404);
        $data = $request->validate([
            'is_enabled'           => ['required', 'boolean'],
            'requires_approval'    => ['nullable', 'boolean'],
            'description_override' => ['nullable', 'string', 'max:1000'],
        ]);

        $row = AiTool::firstOrNew(['name' => $def->name]);
        $old = $row->exists ? $row->only(['is_enabled', 'requires_approval', 'description_override']) : [];
        $row->fill([
            'is_enabled'           => (bool) $data['is_enabled'],
            // ابزار حساس همیشه تأیید می‌خواهد و قابل خاموش‌کردن نیست
            'requires_approval'    => $def->sensitive ? true : (! $def->readOnly ? (bool) ($data['requires_approval'] ?? false) : null),
            'description_override' => ($data['description_override'] ?? null) ?: null,
            'version'              => $def->version,
            'updated_by'           => $request->user()->id,
        ])->save();
        $this->registry->flush();
        $this->audit->record('ai.tool.updated', 'ai', $row, $old, $row->only(['is_enabled', 'requires_approval', 'description_override']));

        return back()->with('success', 'تنظیمات ابزار ذخیره شد.');
    }

    /** اجرای آزمایشی با مجوزهای خود مدیر (ابزار حساس فقط درخواست تأیید می‌سازد) */
    public function test(Request $request, string $tool): RedirectResponse
    {
        $def = $this->registry->find($tool) ?? abort(404);
        $raw = trim((string) $request->input('arguments', '{}')) ?: '{}';
        $args = json_decode($raw, true);
        if (! is_array($args)) {
            return back()->withInput()->with('error', 'ورودی باید JSON معتبر (شیء) باشد.');
        }

        $ctx = new ToolContext($request->user(), ToolContext::CHANNEL_PANEL_TEST, AiException::newTraceId(), null, null, $request->ip());
        $result = app(ToolExecutor::class)->execute($def->name, $args, $ctx);

        return back()->withInput()->with('tool_test', $result->toArray());
    }
}
