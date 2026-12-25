<style>
html, body { margin: 0; }
.dh.app { min-height: 100vh; display: grid; grid-template-columns: 216px minmax(0, 1fr); gap: 6px; padding: 6px; background: var(--surface); }
.dh .side { display: flex; flex-direction: column; gap: 12px; padding: 8px 6px; min-width: 0; }
.dh .brand { display: flex; align-items: center; gap: 8px; font-size: 14px; padding: 0 10px; }
.dh .brand img { width: 20px; height: 20px; object-fit: contain; }
.dh .nav { display: flex; flex-direction: column; gap: 2px; }
.dh .nav a { padding: 4px 10px; border-radius: 7px; color: var(--ink-2); }
.dh .nav a[aria-current] { background: var(--well); color: var(--ink); }
.dh .foot { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.dh main { min-width: 0; border-radius: 10px; background: var(--ground); box-shadow: 0 0 0 .5px var(--line); overflow: hidden; }
.dh .hero { position: relative; height: 150px; }
.dh .hero .copy { position: relative; padding: 22px 24px; color: #fff; }
.dh h1 { font-weight: 500; font-size: 28px; line-height: 34px; letter-spacing: -.03em; overflow-wrap: anywhere; }
.dh .page { display: grid; gap: 16px; padding: 0 24px 32px; grid-template-columns: minmax(0, 1fr); }
.dh .frame { min-width: 0; padding: 4px; border-radius: 14px; background: var(--surface); box-shadow: 0 0 0 .5px var(--line); }
.dh .frame > header { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-height: 32px; padding: 0 10px; flex-wrap: wrap; }
.dh .frame h2 { font: inherit; }
.dh .sheet { border-radius: 10px; background: var(--ground); box-shadow: 0 0 0 .5px var(--line); overflow: auto; }
.dh .pad { padding: 14px; display: grid; gap: 12px; }
.dh .two { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; align-items: start; }
.dh .figures { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
.dh .figures > div { padding: 12px 14px; }
.dh .figures b { display: block; font-weight: 500; font-size: 22px; line-height: 28px; letter-spacing: -.03em; }
.dh .faint, .dh .figures span, .dh .figures small { color: var(--ink-3); }
.dh .figures small { display: block; }
.dh .chart { display: grid; grid-template-columns: repeat(14, 1fr); gap: 6px; height: 190px; padding: 16px 14px 8px; }
.dh .bar { display: flex; flex-direction: column; justify-content: flex-end; gap: 6px; min-width: 0; }
.dh .bar i { display: block; border-radius: 4px 4px 0 0; background: var(--ink); min-height: 2px; }
.dh .bar span { font-size: 10px; color: var(--ink-3); text-align: center; white-space: nowrap; overflow: hidden; }
.dh table { width: 100%; border-collapse: collapse; white-space: nowrap; }
.dh th, .dh td { height: 36px; padding: 0 12px; text-align: left; border-top: .5px solid var(--line); font-weight: 500; }
.dh th { border-top: 0; color: var(--ink-3); font-size: 11px; }
.dh td.wrap { white-space: normal; min-width: 220px; }
.dh .num { text-align: right; }
.dh .empty { padding: 28px; text-align: center; color: var(--ink-3); }
.dh form.row, .dh .row { display: flex; gap: 8px; flex-wrap: wrap; align-items: end; }
.dh label { display: grid; gap: 4px; color: var(--ink-2); min-width: 0; }
.dh input, .dh textarea, .dh select { height: 30px; padding: 0 10px; border: 0; border-radius: 7px; background: var(--well); color: var(--ink); font: inherit; max-width: 100%; }
.dh textarea { height: 110px; padding: 8px 10px; font-family: ui-monospace, monospace; width: 100%; resize: vertical; }
.dh .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; }
.dh .flash { padding: 10px 14px; border-radius: 10px; background: var(--green-tint); color: var(--green-ink); }
.dh .flash--bad { background: color-mix(in srgb, var(--red) 14%, var(--ground)); color: var(--red); }
.dh code, .dh pre { font-family: ui-monospace, monospace; overflow-wrap: anywhere; }
.dh pre { padding: 14px; overflow: auto; white-space: pre; }
.dh dl { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 6px 16px; }
.dh dt { color: var(--ink-3); }
.dh dd { overflow-wrap: anywhere; }
.dh .link { text-decoration: underline; }
@media (max-width: 900px) {
    .dh.app { grid-template-columns: minmax(0, 1fr); font-size: 15px; line-height: 22px; }
    .dh .nav { flex-direction: row; overflow-x: auto; }
    .dh .nav a, .dh .btn { min-height: 44px; display: inline-flex; align-items: center; white-space: nowrap; }
    .dh input, .dh select { height: 44px; font-size: 16px; }
    .dh .page { padding: 0 14px 24px; }
    .dh .hero .copy { padding: 18px 14px; }
    .dh .bar:nth-child(even) span { visibility: hidden; }
    .dh .chart { gap: 3px; }
}
</style>
<script>try { var t = localStorage.getItem('dh-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); document.documentElement.dataset.theme = t; } catch (e) {}</script>
