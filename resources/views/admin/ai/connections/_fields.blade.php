@php
    $selectedTools = old('allowed_tools', $connection->allowed_tools ?? []);
    $scope = old('tool_scope', $connection->exists && $connection->allowed_tools !== null ? 'selected' : 'all');
@endphp
<x-input name="name" label="نام اتصال" :value="$connection->name" required placeholder="مثلاً ChatGPT مدیرعامل"/>
<x-textarea name="description" label="توضیحات" :value="$connection->description" rows="2"/>
@unless($connection->exists)
    <x-select name="client_type" label="نوع کلاینت" :options="['confidential' => 'محرمانه (Client ID + Secret) — پیشنهادی برای ChatGPT', 'public' => 'عمومی (فقط PKCE، بدون Secret)']" :selected="old('client_type', 'confidential')" no-placeholder required/>
@endunless
<div class="fg">
    <label for="redirect_uris_text">آدرس‌های بازگشت (Redirect URI) — هر خط یک آدرس <span class="req">*</span></label>
    <textarea id="redirect_uris_text" name="redirect_uris_text" rows="3" dir="ltr">{{ old('redirect_uris_text', implode("\n", $connection->redirect_uris ?? [])) }}</textarea>
    <div class="hint">آدرس پیش‌فرض ChatGPT: <code dir="ltr">{{ \App\Http\Controllers\Admin\AI\ConnectionController::CHATGPT_REDIRECT }}</code> — اگر ChatGPT آدرس دیگری نمایش داد همان را وارد کنید.</div>
    @error('redirect_uris')<div class="err">{{ $message }}</div>@enderror
    @error('redirect_uris.*')<div class="err">{{ $message }}</div>@enderror
</div>
<x-select name="access_level" label="سطح دسترسی" :options="['read' => 'فقط خواندن', 'read_write' => 'خواندن و نوشتن (عملیات حساس همچنان تأیید می‌خواهند)']" :selected="$connection->access_level" no-placeholder required/>
<div class="grid-form">
    <x-input name="rate_limit_per_minute" type="number" label="سقف درخواست در دقیقه" :value="$connection->rate_limit_per_minute" min="5" max="600" hint="خالی = پیش‌فرض سرور"/>
    <x-input name="expires_at" type="date" label="تاریخ انقضای اتصال" :value="$connection->expires_at?->format('Y-m-d')" hint="خالی = بدون انقضا"/>
    <x-select name="allowed_user_id" label="محدود به کاربر" :options="$users" :selected="$connection->allowed_user_id" placeholder="هر کاربر دارای مجوز ai.mcp.access"/>
</div>
<div class="fg">
    <label>ابزارهای مجاز</label>
    <label class="chk"><input type="radio" name="tool_scope" value="all" @checked($scope === 'all')> همه ابزارهایی که کاربر مجوزشان را دارد</label>
    <label class="chk"><input type="radio" name="tool_scope" value="selected" @checked($scope === 'selected')> فقط ابزارهای انتخاب‌شده:</label>
    @foreach($groups as $gk => $gl)
        @php $gt = $tools->filter(fn ($t) => $t->group === $gk); @endphp
        @if($gt->isNotEmpty())
            <details class="perm-group" style="margin-top:8px" @if(collect($selectedTools)->intersect($gt->keys())->isNotEmpty()) open @endif>
                <summary>{{ $gl }} ({{ to_fa($gt->count()) }})</summary>
                <div class="chk-grid" style="padding:12px 16px">
                    @foreach($gt as $t)
                        <label class="chk" title="{{ $t->description }}"><input type="checkbox" name="allowed_tools[]" value="{{ $t->name }}" @checked(in_array($t->name, $selectedTools, true))> {{ $t->title }} @if(! $t->readOnly)<span class="bdg2 {{ $t->sensitive ? 'dgr' : 'warn' }}">{{ $t->sensitive ? 'حساس' : 'نوشتن' }}</span>@endif</label>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
    @error('allowed_tools.*')<div class="err">{{ $message }}</div>@enderror
</div>
