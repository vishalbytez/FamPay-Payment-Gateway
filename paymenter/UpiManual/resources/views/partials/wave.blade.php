{{-- The one decoration: a dithered wave. $h = height, $solid = y where the dots begin. --}}
@php $h = $h ?? 130; $solid = $solid ?? 70; @endphp
<svg class="wave" viewBox="0 0 1280 {{ $h }}" height="{{ $h }}" preserveAspectRatio="xMidYMin slice" fill="none" aria-hidden="true">
    <defs>
        <pattern id="dh-dots" width="5" height="5" patternUnits="userSpaceOnUse"><rect width="3.6" height="3.6" fill="#fff"/></pattern>
        <filter id="dh-dither" x="-10%" y="-40%" width="120%" height="200%" color-interpolation-filters="sRGB">
            <feGaussianBlur in="SourceAlpha" stdDeviation="9" result="soft"/>
            <feTurbulence type="fractalNoise" baseFrequency="0.21" numOctaves="1" seed="11" result="noise"/>
            <feColorMatrix in="noise" type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  1.7 0 0 0 -0.35" result="grain"/>
            <feComposite in="soft" in2="grain" operator="arithmetic" k1="0" k2="1" k3="1" k4="-1" result="sum"/>
            <feComponentTransfer in="sum"><feFuncA type="linear" slope="60" intercept="0"/></feComponentTransfer>
        </filter>
        <mask id="dh-grid" maskUnits="userSpaceOnUse" x="-40" y="0" width="1360" height="{{ $h }}"><rect x="-40" width="1360" height="{{ $h }}" fill="url(#dh-dots)"/></mask>
        <mask id="dh-mask" maskUnits="userSpaceOnUse" x="-40" y="0" width="1360" height="{{ $h }}" style="mask-type: alpha">
            <g mask="url(#dh-grid)"><path filter="url(#dh-dither)" fill="#fff" d="M-200 -60H1480V{{ $solid + 16 }}C1300 {{ $solid - 6 }} 1100 {{ $solid }} 940 {{ $solid + 22 }}C760 {{ $solid + 46 }} 600 {{ $solid + 40 }} 460 {{ $solid + 18 }}C300 {{ $solid - 4 }} 120 {{ $solid + 2 }} -200 {{ $solid + 26 }}Z"/></g>
        </mask>
    </defs>
    <rect class="wave-tide" x="-40" width="1360" height="{{ $h }}" fill="var(--accent)" mask="url(#dh-mask)"/>
    <path fill="var(--accent)" d="M-200 -60H1480V{{ $solid }}C1300 {{ $solid - 18 }} 1100 {{ $solid - 12 }} 940 {{ $solid + 6 }}C760 {{ $solid + 28 }} 600 {{ $solid + 22 }} 460 {{ $solid + 2 }}C300 {{ $solid - 16 }} 120 {{ $solid - 10 }} -200 {{ $solid + 10 }}Z"/>
</svg>
