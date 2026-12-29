{{--
    រចនាប័ទ្មរួមសម្រាប់ទំព័ររបស់និស្សិត — ពិន្ទុ · Profile · ស្កេនវត្តមាន
    (ដូច Dashboard / របាយការណ៍: maroon + gold, hero, cards, KPI, pills)
--}}
<style>
    .st-shell{
        --ink:#0f172a; --muted:#64748b; --line:rgba(15,23,42,.07);
        --brand:#7a1424; --gold:#d9a521; --radius:22px;
        --st-shadow-sm:0 1px 2px rgba(15,23,42,.05);
        --st-shadow-md:0 16px 32px -24px rgba(15,23,42,.45);
        --st-shadow-lg:0 26px 46px -26px rgba(15,23,42,.45);
        position:relative; padding:20px; border-radius:26px; color:var(--ink);
        background:
            radial-gradient(900px 420px at 6% -10%, rgba(122,20,36,.08), transparent 60%),
            radial-gradient(760px 420px at 100% 0%, rgba(217,165,33,.12), transparent 58%),
            #f6f7fb;
    }
    .st-grid{ display:flex; flex-direction:column; gap:18px; }
    .st-num{ font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    /* ---------- hero ---------- */
    .st-hero{
        position:relative; overflow:hidden; border-radius:26px; color:#fff; padding:24px 26px;
        background:linear-gradient(118deg,#19060e 0%,#43091d 46%,#7a1424 100%);
        box-shadow:0 28px 52px -32px rgba(67,9,29,.95);
    }
    .st-hero::before{
        content:''; position:absolute; inset:0; pointer-events:none;
        background:
            radial-gradient(420px 220px at 88% 8%, rgba(217,165,33,.30), transparent 62%),
            radial-gradient(360px 220px at 10% 112%, rgba(217,165,33,.16), transparent 60%),
            repeating-linear-gradient(135deg, rgba(255,255,255,.03) 0 2px, transparent 2px 16px);
    }
    .st-ring{
        position:absolute; right:-72px; top:-96px; width:320px; height:320px; border-radius:50%;
        border:1px dashed rgba(217,165,33,.34); animation:st-spin 46s linear infinite;
    }
    .st-ring::after{ content:''; position:absolute; inset:42px; border-radius:50%; border:1px solid rgba(217,165,33,.2); }
    @keyframes st-spin{ to{ transform:rotate(360deg); } }
    .st-chip{
        display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:999px;
        font-size:.7rem; font-weight:700; letter-spacing:.03em; color:#f6d98a;
        background:rgba(255,255,255,.09); border:1px solid rgba(217,165,33,.36); backdrop-filter:blur(8px);
    }
    .st-dot{ width:7px; height:7px; border-radius:50%; background:var(--gold); animation:st-pulse 1.9s ease-out infinite; }
    @keyframes st-pulse{ 70%{ box-shadow:0 0 0 9px rgba(217,165,33,0); } 100%{ box-shadow:0 0 0 0 rgba(217,165,33,0); } }
    .st-glass{
        padding:14px 18px; border-radius:20px; background:rgba(255,255,255,.10);
        border:1px solid rgba(255,255,255,.18); backdrop-filter:blur(12px);
    }
    .st-cap{ display:block; font-size:9.5px; font-weight:700; text-transform:uppercase; letter-spacing:.2em; color:rgba(255,255,255,.65); }

    /* ---------- cards ---------- */
    .st-card{
        position:relative; background:#fff; border:1px solid var(--line); border-radius:var(--radius);
        box-shadow:var(--st-shadow-sm), var(--st-shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s, border-color .35s;
    }
    .st-card:hover{ transform:translateY(-3px); box-shadow:var(--st-shadow-sm), var(--st-shadow-lg); border-color:rgba(122,20,36,.16); }
    .st-head{ display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
    .st-title{ font-size:.95rem; font-weight:800; color:var(--ink); }
    .st-sub{ margin-top:3px; font-size:.72rem; color:var(--muted); }
    .st-body{ padding:18px 20px; }
    .st-tile{ display:flex; align-items:center; justify-content:center; width:38px; height:38px; flex:none; border-radius:12px; font-size:.9rem; }

    /* ---------- KPI ---------- */
    .st-kpi{
        position:relative; overflow:hidden; padding:18px; border-radius:20px; background:#fff;
        border:1px solid var(--line); box-shadow:var(--st-shadow-sm), var(--st-shadow-md);
        transition:transform .35s cubic-bezier(.22,.8,.3,1), box-shadow .35s;
    }
    .st-kpi::before{
        content:''; position:absolute; left:0; right:0; top:0; height:3px;
        background:linear-gradient(90deg, var(--accent, #7a1424), transparent);
    }
    .st-kpi:hover{ transform:translateY(-4px); box-shadow:var(--st-shadow-sm), var(--st-shadow-lg); }
    .st-kpi-icon{ width:42px; height:42px; flex:none; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:.95rem; }
    .st-kpi-value{ font-size:1.7rem; font-weight:800; line-height:1.15; overflow-wrap:anywhere; }

    /* ---------- buttons ---------- */
    .st-btn{
        display:inline-flex; align-items:center; justify-content:center; gap:.5rem; min-height:2.8rem;
        border:1px solid transparent; border-radius:.9rem; padding:.6rem 1.25rem; font-size:.86rem; font-weight:700;
        cursor:pointer; transition:transform .2s ease, box-shadow .2s ease, background .2s ease;
    }
    .st-btn-gold{ background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12; box-shadow:0 14px 26px -14px rgba(217,165,33,.95); }
    .st-btn-gold:hover{ transform:translateY(-2px); }
    .st-btn-ghost{ background:rgba(255,255,255,.10); color:#fff; border-color:rgba(255,255,255,.22); }
    .st-btn-ghost:hover{ background:rgba(255,255,255,.2); transform:translateY(-2px); }
    .st-btn-outline{ background:#fff; color:var(--brand); border-color:#e3c4ca; }
    .st-btn-outline:hover{ background:#fbe9ec; }
    .st-btn:disabled{ cursor:default; opacity:.65; transform:none; box-shadow:none; }
    .st-btn:focus-visible{ outline:3px solid rgba(154,27,47,.45); outline-offset:2px; }

    /* ---------- pills ---------- */
    .st-pill{
        display:inline-flex; align-items:center; gap:.35rem; border:1px solid; border-radius:999px;
        padding:.22rem .7rem; font-size:.68rem; font-weight:800; white-space:nowrap;
    }
    .st-pill-ok{ border-color:#a7f3d0; background:#ecfdf5; color:#047857; }
    .st-pill-warn{ border-color:var(--gold); background:#fdf6e0; color:#7c5a0a; }
    .st-pill-bad{ border-color:#fecdd3; background:#fff1f2; color:#be123c; }
    .st-pill-info{ border-color:#c7d2fe; background:#eef2ff; color:#4338ca; }

    /* ---------- rows ---------- */
    .st-row{
        display:flex; align-items:center; gap:14px; padding:12px 14px; border:1px solid var(--line);
        border-radius:16px; background:#fff; transition:all .25s ease;
    }
    .st-row:hover{ border-color:rgba(217,165,33,.55); box-shadow:0 16px 26px -18px rgba(122,20,36,.5); transform:translateY(-2px); }

    /* ---------- reveal ---------- */
    .st-anim .st-reveal{ opacity:0; transform:translateY(14px); transition:opacity .6s ease, transform .65s cubic-bezier(.22,.8,.3,1); }
    .st-anim .st-reveal.in{ opacity:1; transform:none; }

    @media print{
        .st-noprint{ display:none !important; }
        .st-shell{ padding:0; background:#fff; }
        .st-card,.st-kpi{ box-shadow:none; }
        .st-anim .st-reveal{ opacity:1 !important; transform:none !important; }
    }
    @media (prefers-reduced-motion: reduce){
        .st-anim .st-reveal{ opacity:1; transform:none; }
        .st-ring,.st-dot{ animation:none !important; }
    }
</style>

<script>
(function () {
    'use strict';

    var start = function () {
        var items = document.querySelectorAll('.st-reveal');
        if (!items.length) return;

        var show = function (el) { el.classList.add('in'); };
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.documentElement.classList.add('st-anim');

        if (reduce || !('IntersectionObserver' in window)) {
            items.forEach(show);
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { show(entry.target); io.unobserve(entry.target); }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
            items.forEach(function (el) { io.observe(el); });
            /* ការពារ: កុំឱ្យកាតណាមួយនៅលាក់ជារៀងរហូត */
            window.setTimeout(function () {
                items.forEach(function (el) { if (!el.classList.contains('in')) show(el); });
            }, 4000);
        }

        window.addEventListener('beforeprint', function () { items.forEach(show); });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
