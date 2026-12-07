<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Exceptions\AiException;
use App\AI\Providers\ProviderManager;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiModel;
use App\Models\Ai\AiModelRate;
use App\Models\Ai\AiProvider;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * مدیریت Provider — کلید API فقط نوشتنی است: هرگز به فرم، HTML یا لاگ برنمی‌گردد (فقط ۴ کاراکتر آخر).
 */
class ProviderController extends Controller
{
    public function __construct(protected AuditService $audit, protected ProviderManager $manager) {}

    public function index(): View
    {
        return view('admin.ai.providers.index', [
            'providers' => AiProvider::withCount('models')->orderByDesc('is_default')->get(),
            'models'    => AiModel::with(['provider:id,name', 'rates' => fn ($q) => $q->orderByDesc('effective_from')])->orderBy('model_id')->get(),
            'drivers'   => ProviderManager::DRIVERS,
        ]);
    }

    public function create(): View
    {
        return view('admin.ai.providers.form', ['provider' => new AiProvider(['driver' => 'openai', 'is_active' => true]), 'drivers' => ProviderManager::DRIVERS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $provider = DB::transaction(function () use ($data, $request) {
            if ($data['is_default']) {
                AiProvider::query()->update(['is_default' => false]);
            }
            $p = AiProvider::create($data + ['created_by' => $request->user()->id]);
            $this->audit->record('ai.provider.created', 'ai', $p, [], ['name' => $p->name, 'driver' => $p->driver, 'key' => $p->hasKey() ? 'set' : 'empty']);

            return $p;
        });

        return redirect()->route('admin.ai.providers.index')->with('success', "Provider «{$provider->name}» ثبت شد. اکنون «آزمایش اتصال» و «همگام‌سازی مدل‌ها» را اجرا کنید.");
    }

    public function edit(AiProvider $provider): View
    {
        return view('admin.ai.providers.form', ['provider' => $provider, 'drivers' => ProviderManager::DRIVERS]);
    }

    public function update(Request $request, AiProvider $provider): RedirectResponse
    {
        $data = $this->validated($request, false);
        $keyChanged = array_key_exists('api_key', $data);
        if ($request->boolean('remove_key')) {
            $data['api_key'] = null;
            $keyChanged = true;
        }

        DB::transaction(function () use ($provider, $data) {
            if ($data['is_default']) {
                AiProvider::whereKeyNot($provider->id)->update(['is_default' => false]);
            }
            $provider->update($data);
        });

        $this->audit->record('ai.provider.updated', 'ai', $provider, [], [
            'name' => $provider->name, 'active' => $provider->is_active, 'default' => $provider->is_default,
            'key' => $keyChanged ? 'changed' : 'unchanged', // مقدار کلید هرگز ثبت نمی‌شود
        ]);

        return redirect()->route('admin.ai.providers.index')->with('success', 'Provider به‌روزرسانی شد.');
    }

    public function destroy(AiProvider $provider): RedirectResponse
    {
        $provider->update(['is_active' => false, 'is_default' => false, 'api_key' => null]);
        $provider->delete();
        $this->audit->record('ai.provider.deleted', 'ai', $provider, ['name' => $provider->name], []);

        return redirect()->route('admin.ai.providers.index')->with('success', 'Provider حذف و کلید آن پاک شد.');
    }

    /** آزمایش واقعی اتصال: فهرست مدل‌ها از API Provider */
    public function test(AiProvider $provider): RedirectResponse
    {
        try {
            $models = $this->manager->driver($provider)->listModels();
            $provider->update(['last_tested_at' => now(), 'last_test_status' => 'ok', 'last_test_message' => 'اتصال موفق — '.count($models).' مدل در دسترس.']);

            return back()->with('success', 'اتصال موفق بود. '.count($models).' مدل در دسترس است.');
        } catch (AiException $e) {
            $provider->update(['last_tested_at' => now(), 'last_test_status' => 'error', 'last_test_message' => $e->userMessage.' ('.$e->traceId.')']);

            return back()->with('error', 'آزمایش ناموفق: '.$e->publicMessage());
        }
    }

    public function sync(AiProvider $provider): RedirectResponse
    {
        try {
            $models = $this->manager->driver($provider)->listModels();
        } catch (AiException $e) {
            return back()->with('error', 'دریافت فهرست مدل‌ها ناموفق بود: '.$e->publicMessage());
        }

        $n = 0;
        foreach ($models as $m) {
            AiModel::updateOrCreate(['provider_id' => $provider->id, 'model_id' => $m['id']], ['owned_by' => $m['owned_by'], 'synced_at' => now()]);
            $n++;
        }
        $this->audit->record('ai.provider.models_synced', 'ai', $provider, [], ['count' => $n]);

        return back()->with('success', "{$n} مدل از API Provider همگام‌سازی شد. نرخ هزینه هر مدل را از صفحه رسمی قیمت‌گذاری وارد کنید.");
    }

    public function storeRate(Request $request, AiModel $model): RedirectResponse
    {
        $data = $request->validate([
            'input_per_million'  => ['required', 'numeric', 'min:0', 'max:100000'],
            'output_per_million' => ['required', 'numeric', 'min:0', 'max:100000'],
            'currency'           => ['required', 'string', 'size:3'],
            'effective_from'     => ['required', 'date'],
            'source_note'        => ['nullable', 'string', 'max:255'],
        ]);
        $rate = AiModelRate::create($data + ['model_id' => $model->id, 'currency' => strtoupper($data['currency']), 'created_by' => $request->user()->id]);
        $this->audit->record('ai.model_rate.created', 'ai', $rate, [], $data + ['model' => $model->model_id]);

        return back()->with('success', "نرخ مدل {$model->model_id} ثبت شد (از ".j_date($rate->effective_from).').');
    }

    public function toggleModel(AiModel $model): RedirectResponse
    {
        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('success', 'وضعیت مدل تغییر کرد.');
    }

    protected function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'driver'        => ['required', Rule::in(array_keys(ProviderManager::DRIVERS))],
            'base_url'      => ['nullable', 'url:https', 'max:255'],
            'api_key'       => [$creating ? 'required' : 'nullable', 'string', 'min:20', 'max:500'],
            'organization'  => ['nullable', 'string', 'max:100'],
            'default_model' => ['nullable', 'string', 'max:150'],
            'is_active'     => ['required', 'boolean'],
            'is_default'    => ['required', 'boolean'],
        ], ['base_url.url' => 'آدرس پایه باید با https شروع شود.']);

        $data['settings'] = ['default_model' => $data['default_model'] ?? null];
        unset($data['default_model']);
        if (! $creating && blank($data['api_key'] ?? null)) {
            unset($data['api_key']); // خالی = بدون تغییر کلید
        }
        $data['is_active'] = (bool) $data['is_active'];
        $data['is_default'] = (bool) $data['is_default'];

        return $data;
    }
}
