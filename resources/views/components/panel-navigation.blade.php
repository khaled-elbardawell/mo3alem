@props(['items', 'label'])

<nav class="grid gap-1" aria-label="{{ $label }}">
    @foreach($items as $item)
        @if(isset($item['heading']))
            <p class="px-3 pt-5 pb-2 text-xs font-bold text-slate-400">{{ $item['heading'] }}</p>
        @else
            @php($isActive = request()->routeIs(...(array) $item['active']))
            <a @class([
                'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-bold transition-colors',
                'bg-violet-50 text-violet-800' => $isActive,
                'text-slate-600 hover:bg-slate-50 hover:text-violet-700' => ! $isActive,
            ]) href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif>
                <i class="fa-solid {{ $item['icon'] }} w-5 text-center" aria-hidden="true"></i>
                {{ $item['label'] }}
            </a>
        @endif
    @endforeach
</nav>
