@props(['size' => 44])
<svg {{ $attributes->merge(['class' => 'dm-logo']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
    <defs>
        <linearGradient id="dmGold" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#F5DB7D"/>
            <stop offset=".5" stop-color="#D4AF37"/>
            <stop offset="1" stop-color="#9C7B1E"/>
        </linearGradient>
        <linearGradient id="dmGold2" x1="0" y1="0" x2="0" y2="64" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#FBEBB4"/>
            <stop offset="1" stop-color="#B8912E"/>
        </linearGradient>
    </defs>
    {{-- بدنه الماس --}}
    <path d="M14 8h36l12 16-30 34L2 24 14 8z" fill="url(#dmGold)" stroke="#7A5F16" stroke-width="1"/>
    <path d="M14 8h36l12 16H2L14 8z" fill="url(#dmGold2)" opacity=".92"/>
    {{-- خطوط تراش --}}
    <path d="M2 24h60M32 58 22 24l10-16 10 16L32 58zM22 24 14 8M42 24l8-16" stroke="#7A5F16" stroke-width="1" opacity=".55" fill="none"/>
    <path d="M22 24h20l-10 34-10-34z" fill="#FBEBB4" opacity=".28"/>
</svg>
