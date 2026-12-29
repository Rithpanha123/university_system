{{--
    Countdown សិទ្ធិចូលប្រើ — ពេលសល់រហូតដល់ផុតកំណត់ (ថ្ងៃ · ម៉ោង · នាទី · វិនាទី)
    ការប្រើ៖ @include('layouts.student._countdown', ['expiresAt' => $expiresOn, 'tone' => 'light'])
    tone: 'light' (កាតស) | 'glass' (hero)
--}}
@php
    $expiresAt = $expiresAt ?? null;
    $tone = ($tone ?? 'light') === 'glass' ? 'glass' : 'light';
    $label = $label ?? 'សិទ្ធិចូលប្រើនឹងផុតកំណត់ក្នុង';
    $expiredLabel = $expiredLabel ?? 'សិទ្ធិចូលប្រើបានផុតកំណត់';
    $expiresDate = $expiresAt ? \Illuminate\Support\Carbon::parse($expiresAt) : null;
    $isExpired = $expiresDate ? $expiresDate->isPast() : false;
@endphp

@once
<style>
    .st-cd-label{ font-size:10px; font-weight:800; letter-spacing:.16em; text-transform:uppercase; }
    .st-cd-grid{ display:flex; align-items:center; gap:6px; margin-top:8px; }
    .st-cd-grid[hidden]{ display:none !important; }
    .st-cd-box{ min-width:56px; padding:7px 6px 6px; border-radius:14px; text-align:center; }
    .st-cd-box b{ display:block; font-size:1.2rem; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; }
    .st-cd-box span{ display:block; margin-top:3px; font-size:9.5px; font-weight:700; }
    .st-cd-sep{ font-weight:800; font-size:1rem; opacity:.45; }
    .st-cd-expired{ margin-top:8px; font-size:12px; font-weight:800; }
    .st-cd-expired[hidden]{ display:none !important; }

    .st-cd-light .st-cd-label{ color:#64748b; }
    .st-cd-light .st-cd-box{ background:#f8fafc; border:1px solid rgba(15,23,42,.07); color:#0f172a; }
    .st-cd-light .st-cd-box b{ color:#7a1424; }
    .st-cd-light .st-cd-box span{ color:#94a3b8; }
    .st-cd-light .st-cd-expired{ color:#be123c; }
    .st-cd-light.is-expired .st-cd-box b{ color:#be123c; }

    .st-cd-glass .st-cd-label{ color:rgba(255,255,255,.65); }
    .st-cd-glass .st-cd-box{ background:rgba(255,255,255,.10); border:1px solid rgba(255,255,255,.18); color:#fff; }
    .st-cd-glass .st-cd-box b{ color:#f6d98a; }
    .st-cd-glass .st-cd-box span{ color:rgba(255,255,255,.65); }
    .st-cd-glass .st-cd-expired{ color:#ffb3c1; }
</style>
@endonce


@once
<script>
(function () {
    'use strict';

    var start = function () {
        var nodes = document.querySelectorAll('[data-countdown]');
        if (!nodes.length) return;

        var pad = function (n) { return String(n).padStart(2, '0'); };

        var paint = function () {
            var now = Date.now();

            nodes.forEach(function (el) {
                var target = Date.parse(el.getAttribute('data-countdown'));
                if (isNaN(target)) return;

                var grid = el.querySelector('.st-cd-grid');
                var expiredMsg = el.querySelector('.st-cd-expired');
                var diff = Math.floor((target - now) / 1000);

                if (diff <= 0) {
                    el.classList.add('is-expired');
                    if (grid) grid.hidden = true;
                    if (expiredMsg) expiredMsg.hidden = false;
                    return;
                }

                el.classList.remove('is-expired');
                if (grid) grid.hidden = false;
                if (expiredMsg) expiredMsg.hidden = true;

                var set = function (key, value) {
                    var box = el.querySelector('[data-cd="' + key + '"]');
                    if (box) box.textContent = value;
                };

                set('d', Math.floor(diff / 86400));
                set('h', pad(Math.floor((diff % 86400) / 3600)));
                set('m', pad(Math.floor((diff % 3600) / 60)));
                set('s', pad(diff % 60));
            });
        };

        paint();
        window.setInterval(paint, 1000);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
@endonce


@if ($expiresDate)
    <div class="st-cd st-cd-{{ $tone }} {{ $isExpired ? 'is-expired' : '' }}"
         data-countdown="{{ $expiresDate->toIso8601String() }}">
        <p class="st-cd-label">{{ $label }}</p>

        <div class="st-cd-grid" @if ($isExpired) hidden @endif>
            <div class="st-cd-box"><b data-cd="d">0</b><span>ថ្ងៃ</span></div>
            <div class="st-cd-sep">:</div>
            <div class="st-cd-box"><b data-cd="h">00</b><span>ម៉ោង</span></div>
            <div class="st-cd-sep">:</div>
            <div class="st-cd-box"><b data-cd="m">00</b><span>នាទី</span></div>
            <div class="st-cd-sep">:</div>
            <div class="st-cd-box"><b data-cd="s">00</b><span>វិនាទី</span></div>
        </div>

        <p class="st-cd-expired" @if (! $isExpired) hidden @endif>
            ⛔ {{ $expiredLabel }} — {{ $expiresDate->format('d/m/Y') }}
        </p>
    </div>
@endif

