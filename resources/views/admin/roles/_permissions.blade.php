<div class="perm-groups">
    @foreach($groupedPermissions as $moduleKey => $group)
        <details class="perm-group" @if($loop->first || $moduleKey === 'org') open @endif>
            <summary>
                {{ $group['title'] }}
                <small class="muted">({{ to_fa(count($group['permissions'])) }} مجوز)</small>
            </summary>
            <div class="perm-list">
                @foreach($group['permissions'] as $perm)
                    <label class="chk">
                        <input type="checkbox" name="permissions[]" value="{{ $perm['name'] }}"
                               @checked(in_array($perm['name'], $selected ?? []))>
                        {{ $perm['entity_title'] }} — {{ $perm['action_title'] }}
                        <code class="act">{{ $perm['name'] }}</code>
                    </label>
                @endforeach
            </div>
        </details>
    @endforeach
</div>
