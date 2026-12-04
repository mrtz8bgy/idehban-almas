@php $count = count($nodes); @endphp
@if($count)
<ul class="mtree {{ $depth === 0 ? 'mtree-root' : '' }}">
    @foreach($nodes as $node)
        @php
            $m = $node->marketer;
            $childCount = count($node->children);
        @endphp
        <li class="{{ $childCount ? 'has-children' : '' }} {{ $depth >= 3 ? 'collapsed' : '' }}">
            <div class="mtree-node" @if($childCount) data-node-toggle @endif>
                <span class="mtree-tw {{ $childCount ? '' : 'invisible' }}">▾</span>
                <span class="mtree-dot"></span>
                <b>{{ $m->user->fullname }}</b>
                <code class="act" dir="ltr">{{ $m->code }}</code>
                <span class="bdg2 {{ $m->status->color() }}">{{ $m->status->label() }}</span>
                @if($childCount)<small class="muted">{{ to_fa($childCount) }} شاخه مستقیم</small>@endif
            </div>
            @if($childCount)
                @include('admin.network._tree_nodes', ['nodes' => $node->children, 'depth' => $depth + 1])
            @endif
        </li>
    @endforeach
</ul>
@endif
