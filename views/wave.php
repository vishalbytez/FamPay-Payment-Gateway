<svg class="wave" viewBox="0 0 1280 <?= e($h) ?>" height="<?= e($h) ?>" preserveAspectRatio="xMidYMin slice" fill="none" aria-hidden="true">
    <defs>
        <pattern id="dh-dots" width="5" height="5" patternUnits="userSpaceOnUse"><rect width="3.6" height="3.6" fill="#fff"/></pattern>
        <filter id="dh-dither" x="-10%" y="-40%" width="120%" height="200%" color-interpolation-filters="sRGB">
            <feGaussianBlur in="SourceAlpha" stdDeviation="9" result="soft"/>
            <feTurbulence type="fractalNoise" baseFrequency="0.21" numOctaves="1" seed="11" result="noise"/>
            <feColorMatrix in="noise" type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  1.7 0 0 0 -0.35" result="grain"/>
            <feComposite in="soft" in2="grain" operator="arithmetic" k1="0" k2="1" k3="1" k4="-1" result="sum"/>
            <feComponentTransfer in="sum"><feFuncA type="linear" slope="60" intercept="0"/></feComponentTransfer>
        </filter>
        <mask id="dh-grid" maskUnits="userSpaceOnUse" x="-40" y="0" width="1360" height="<?= e($h) ?>"><rect x="-40" width="1360" height="<?= e($h) ?>" fill="url(#dh-dots)"/></mask>
        <mask id="dh-mask" maskUnits="userSpaceOnUse" x="-40" y="0" width="1360" height="<?= e($h) ?>" style="mask-type: alpha">
            <g mask="url(#dh-grid)"><path filter="url(#dh-dither)" fill="#fff" d="M-200 -60H1480V<?= e($solid + 16) ?>C1300 <?= e($solid - 6) ?> 1100 <?= e($solid) ?> 940 <?= e($solid + 22) ?>C760 <?= e($solid + 46) ?> 600 <?= e($solid + 40) ?> 460 <?= e($solid + 18) ?>C300 <?= e($solid - 4) ?> 120 <?= e($solid + 2) ?> -200 <?= e($solid + 26) ?>Z"/></g>
        </mask>
    </defs>
    <rect class="wave-tide" x="-40" width="1360" height="<?= e($h) ?>" fill="var(--accent)" mask="url(#dh-mask)"/>
    <path fill="var(--accent)" d="M-200 -60H1480V<?= e($solid) ?>C1300 <?= e($solid - 18) ?> 1100 <?= e($solid - 12) ?> 940 <?= e($solid + 6) ?>C760 <?= e($solid + 28) ?> 600 <?= e($solid + 22) ?> 460 <?= e($solid + 2) ?>C300 <?= e($solid - 16) ?> 120 <?= e($solid - 10) ?> -200 <?= e($solid + 10) ?>Z"/>
</svg>
