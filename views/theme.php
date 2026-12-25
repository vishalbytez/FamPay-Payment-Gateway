<style>
/* designs.here tokens, scoped to .dh so nothing leaks into Paymenter. */
.dh {
    color-scheme: light;
    --ground: #fff; --surface: #f7f7f6; --well: #ededeb; --raised: #fff;
    --line: #e3e3e0; --edge: #d6d6d2;
    --ink: #171717; --ink-2: #5c5c5c; --ink-3: #8a8a8a;
    --accent: <?= e($accent) ?>; --accent-deep: color-mix(in srgb, var(--accent) 80%, #000); --accent-tint: color-mix(in srgb, var(--accent) 12%, #fff); --accent-ink: var(--accent-deep);
    --green-tint: #e2f4e6; --green-ink: #1c7a3a; --red: #d92d20;
    --ease: cubic-bezier(.23, 1, .32, 1); --ease-slide: cubic-bezier(.32, .72, 0, 1);
    color: var(--ink);
    font: 500 12px/20px system-ui, sans-serif;
    -webkit-font-smoothing: antialiased;
    font-variant-numeric: tabular-nums;
}
.dark .dh, .dh.dark, [data-theme='dark'] .dh {
    color-scheme: dark;
    --ground: #131313; --surface: #1c1c1c; --well: #0c0c0c; --raised: #272727;
    --line: #2a2a2a; --edge: #3a3a3a;
    --ink: #f4f4f4; --ink-2: #a3a3a3; --ink-3: #737373;
    --accent-tint: color-mix(in srgb, var(--accent) 24%, #131313); --accent-ink: color-mix(in srgb, var(--accent) 45%, #fff); --green-tint: #17301f; --green-ink: #74dc90;
}
.dh *, .dh *::before, .dh *::after { box-sizing: border-box; margin: 0; padding: 0; }
.dh [hidden] { display: none !important; }
.dh a { color: inherit; text-decoration: none; }
.dh :focus-visible { outline: 2px solid var(--ink-3); outline-offset: 2px; }

.dh .btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    height: 28px; padding: 0 11px; border: 0; border-radius: 7px;
    background: var(--raised); color: var(--ink); font: inherit; white-space: nowrap; cursor: pointer;
    box-shadow: 0 0 0 1px rgb(23 23 23 / .08), 0 1px 2px rgb(23 23 23 / .12);
    transition: transform 150ms var(--ease);
}
.dh .btn:active { transform: scale(.97); }
.dh .btn--accent {
    background: linear-gradient(180deg, color-mix(in srgb, var(--accent) 84%, #fff), var(--accent)); color: #fff;
    box-shadow: inset 0 1px 0 rgb(255 255 255 / .3), 0 0 0 1px var(--accent-deep), 0 1px 2px color-mix(in srgb, var(--accent-deep) 45%, transparent);
}
.dark .dh .btn:not(.btn--accent), .dh.dark .btn:not(.btn--accent) {
    box-shadow: inset 0 1px 0 rgb(255 255 255 / .05), 0 0 0 .5px var(--edge), 0 1px 2px rgb(0 0 0 / .5);
}
.dh .badge { display: inline-flex; align-items: center; height: 18px; padding: 0 7px; border-radius: 999px; font-size: 11px; line-height: 14px; background: var(--well); color: var(--ink-2); }
.dh .badge--green { background: var(--green-tint); color: var(--green-ink); }
.dh .badge--accent { background: var(--accent-tint); color: var(--accent-ink); }

.dh .wave { position: absolute; top: 0; left: 0; width: 100%; pointer-events: none; }
.dh .wave-tide { animation: dh-tide 14s ease-in-out infinite alternate; }
@keyframes dh-tide { from { transform: translate(-10px, 0); } to { transform: translate(10px, 6px); } }
.dh .arrive { animation: dh-arrive 240ms var(--ease); }
@keyframes dh-arrive { from { opacity: 0; filter: blur(4px); transform: translateY(4px); } }
@media (prefers-reduced-motion: reduce) { .dh .wave-tide, .dh .arrive { animation: none; } }
</style>
