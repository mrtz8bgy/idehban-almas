<tr>
    <td>
        <span style="{{ $depth > 0 ? 'padding-right:'.($depth * 26).'px;' : '' }}" class="dept-title">
            @if($depth > 0)<span class="muted">└</span>@endif
            <b>{{ $node->title }}</b>
        </span>
    </td>
    <td><code class="act">{{ $node->code }}</code></td>
    <td>{{ $node->manager?->fullname ?? '—' }}</td>
    <td>{{ to_fa($node->users()->count()) }}</td>
    <td>
        @if($node->is_active)<x-badge color="ok">فعال</x-badge>@else<x-badge color="warn">غیرفعال</x-badge>@endif
    </td>
    <td class="td-act">
        <div class="acts">
            @can('org.department.edit')
                <a href="{{ route('admin.departments.edit', $node) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
            @endcan
            @can('org.department.delete')
                <form action="{{ route('admin.departments.destroy', $node) }}" method="POST" data-confirm="حذف واحد «{{ $node->title }}»؟">
                    @csrf @method('DELETE')
                    <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                </form>
            @endcan
        </div>
    </td>
</tr>
@foreach($node->subtree ?? [] as $child)
    @include('admin.departments._row', ['node' => $child, 'depth' => $depth + 1])
@endforeach
