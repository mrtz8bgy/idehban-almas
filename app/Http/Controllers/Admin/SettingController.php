<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSettingsRequest;
use App\Services\Core\AuditService;
use App\Services\Core\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
        protected AuditService $audit,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'groups' => config('settings.groups'),
            'values' => $this->settings,
        ]);
    }

    public function update(StoreSettingsRequest $request): RedirectResponse
    {
        $old = [];
        $new = [];

        foreach (config('settings.flat') as $key => $def) {
            $previous = $this->settings->get($key, $def['default']);
            $value = match ($def['type']) {
                'bool'  => $request->boolean($key),
                'int'   => (int) $request->input($key, $previous),
                default => trim((string) $request->input($key, $previous)),
            };

            if ($previous !== $value) {
                $old[$key] = $previous;
                $new[$key] = $value;
            }

            $this->settings->set($key, $value, $request->user()->id);
        }

        if ($old !== []) {
            $this->audit->record('settings.updated', 'system', null, $old, $new);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'تنظیمات ذخیره شد.');
    }
}
