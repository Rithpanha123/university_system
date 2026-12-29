@extends('layouts.app')
@section('title', 'សិទ្ធិអ្នកប្រើ · Permission Panel')

@section('content')
@php
    $grouped = [];
    foreach ($features as $key => $feature) {
        $grouped[$feature['group'] ?? 'Other'][$key] = $feature;
    }
    $actionLabels = ['view' => 'មើល', 'create' => 'បង្កើត', 'edit' => 'កែ', 'delete' => 'លុប'];
    $startTab = old('role_name') !== null ? 'role' : 'matrix';
@endphp
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .pm { font-family:'Kantumruy Pro',sans-serif; background:#f6f3f4; color:#2b1419; min-height:100vh; padding:1.5rem 1rem; line-height:1.6; }
    .pm-wrap { max-width:95rem; margin:0 auto; display:grid; gap:1.25rem; }
    .pm-wrap > * { min-width:0; }
    .pm [hidden] { display:none !important; }
    .pm-hero { padding:2rem; border-radius:1.5rem; color:#fff; background:linear-gradient(115deg,#35080f,#6d1121 60%,#971d33); box-shadow:0 18px 36px -18px rgba(90,15,27,.6); }
    .pm-bar { display:flex; gap:.5rem; overflow-x:auto; padding:.4rem; background:#fff; border:1px solid #efe7e9; border-radius:1.1rem; }
    .pm-bar button { flex:1 0 auto; padding:.65rem 1.1rem; border-radius:.8rem; font-size:.875rem; font-weight:600; color:#806a70; white-space:nowrap; }
    .pm-bar button[aria-pressed="true"] { background:linear-gradient(115deg,#5a0f1b,#8a182c); color:#fff; }
    .pm-card { background:#fff; border:1px solid #efe7e9; border-radius:1.4rem; padding:1.5rem; box-shadow:0 10px 30px -22px rgba(90,15,27,.45); display:grid; gap:1rem; min-width:0; }
    .pm-scroll { overflow:auto; max-height:36rem; border:1px solid #efe7e9; border-radius:1rem; }
    .pm table { width:100%; text-align:left; font-size:.875rem; }
    .pm th { position:sticky; top:0; z-index:1; background:#faf3f4; padding:.75rem; color:#5a0f1b; }
    .pm td { padding:.65rem .75rem; border-top:1px solid #f1eaec; }
    .pm tbody tr:hover td { background:#fdf8f9; }
    .pm .act { text-align:center; width:6rem; }
    .pm input[type=checkbox] { width:1.25rem; height:1.25rem; accent-color:#7a1424; cursor:pointer; }
    .pm-input { width:100%; margin-top:.35rem; padding:.7rem .9rem; border:1.5px solid #e6dcdf; border-radius:.8rem; background:#fcfbfb; font-weight:400; }
    .pm-btn { justify-self:end; padding:.75rem 1.4rem; border-radius:.8rem; font-size:.875rem; font-weight:700; color:#fff; background:#7a1424; }
    .pm-gold { background:linear-gradient(135deg,#f0c24a,#d9a521); color:#3b0a12; }
    .pm :is(button,a,input):focus-visible { outline:3px solid #d9a521; outline-offset:2px; }
</style>

<div class="pm">
<div class="pm-wrap">
    <header class="pm-hero">
        <p class="text-sm text-amber-200">រដ្ឋបាល · សិទ្ធិចូលប្រើ</p>
        <h1 class="text-2xl font-bold sm:text-3xl">គ្រប់គ្រងសិទ្ធិអ្នកប្រើប្រាស់</h1>
        <p class="mt-1 text-sm text-rose-100">សិទ្ធិត្រូវបានអនុវត្តនៅលើ Server។ និស្សិតប្រើមុខងារបានតែពេលមានសិទ្ធិ និងបានបង់ប្រាក់។</p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <nav class="pm-bar">
        <button type="button" data-tab="matrix">តារាងសិទ្ធិ</button>
        <button type="button" data-tab="user">សិទ្ធិផ្ទាល់ខ្លួន</button>
        <button type="button" data-tab="role">បន្ថែមតួនាទី</button>
    </nav>

    <form class="pm-card" data-panel="matrix" method="POST" action="{{ route('admin.permissions.matrix') }}">
        @csrf
        @method('PUT')
        <div class="pm-bar">
            @foreach ($roles as $role)
                <button type="button" data-role="{{ $role->role_id }}">{{ $role->role_name }}</button>
            @endforeach
        </div>
        <div class="pm-scroll">
            <table>
                <thead>
                    <tr>
                        <th>មុខងារ</th>
                        @foreach ($actions as $action)
                            <th class="act">
                                <label>{{ $actionLabels[$action] ?? $action }}<br>
                                    <input type="checkbox" data-all="{{ $action }}" aria-label="ធីកទាំងអស់ {{ $action }}">
                                </label>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grouped as $groupName => $groupFeatures)
                        <tr><td colspan="{{ 1 + count($actions) }}" class="text-xs font-bold uppercase text-[#7a1424]" style="background:#fdf4f5">{{ $groupName }}</td></tr>
                        @foreach ($groupFeatures as $featureKey => $feature)
                            <tr>
                                <td>
                                    <b>{{ $feature['label'] ?? $featureKey }}</b>
                                    <span class="block font-mono text-[10px] text-slate-400">{{ $featureKey }}</span>
                                </td>
                                @foreach ($actions as $action)
                                    <td class="act">
                                        @foreach ($roles as $role)
                                            <span data-cell="{{ $role->role_id }}">
                                                @if ($action === 'view')
                                                    <input type="hidden" name="matrix[{{ $role->role_id }}][{{ $featureKey }}][_present]" value="1">
                                                @endif
                                                <input type="checkbox" data-action="{{ $action }}"
                                                       name="matrix[{{ $role->role_id }}][{{ $featureKey }}][{{ $action }}]" value="1"
                                                       @checked(!empty($matrix[$role->role_id][$featureKey][$action]))
                                                       aria-label="{{ $role->role_name }} · {{ $featureKey }} · {{ $action }}">
                                            </span>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="submit" class="pm-btn pm-gold">រក្សាទុកតារាងសិទ្ធិ</button>
    </form>

    <section class="pm-card" data-panel="user">
        <p class="text-sm text-slate-500">សិទ្ធិផ្ទាល់ខ្លួនមានអាទិភាពលើសិទ្ធិតាមតួនាទី។</p>
        <input id="userSearch" type="search" class="pm-input" placeholder="ស្វែងរកតាមឈ្មោះ អ៊ីមែល ឬតួនាទី" aria-label="ស្វែងរកអ្នកប្រើ">
        <div class="pm-scroll">
            <table>
                <thead><tr><th>អ្នកប្រើ</th><th>តួនាទី</th><th></th></tr></thead>
                <tbody id="userRows">
                    @foreach ($users as $item)
                        <tr>
                            <td><b>{{ $item->username }}</b><span class="block text-xs text-slate-400">{{ $item->email }}</span></td>
                            <td>{{ $item->role?->role_name ?? '—' }}</td>
                            <td class="text-right"><a href="{{ route('admin.permissions.user', ['user' => $item->user_id]) }}" class="rounded-lg bg-[#fbe9ec] px-3 py-2 text-xs font-bold text-[#7a1424]">កែសិទ្ធិ</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form class="pm-card" data-panel="role" method="POST" action="{{ route('admin.permissions.roles.store') }}">
        @csrf
        <p class="text-sm text-slate-500">តួនាទីថ្មីមិនទាន់មានសិទ្ធិទេ។ បន្ទាប់ពីបន្ថែម សូមធីកសិទ្ធិក្នុងតារាងសិទ្ធិ។</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="text-sm font-semibold">ឈ្មោះតួនាទី
                <input type="text" name="role_name" value="{{ old('role_name') }}" required maxlength="50" class="pm-input">
            </label>
            <label class="text-sm font-semibold">កូដ
                <input type="text" name="role_code" value="{{ old('role_code') }}" maxlength="20" class="pm-input">
            </label>
        </div>
        <label class="text-sm font-semibold">ការពិពណ៌នា
            <input type="text" name="description" value="{{ old('description') }}" maxlength="255" class="pm-input">
        </label>
        <button type="submit" class="pm-btn">បន្ថែមតួនាទី</button>
    </form>
</div>
</div>

<script>
(function () {
    const root = document.querySelector('.pm');
    const all = s => Array.from(root.querySelectorAll(s));
    const read = k => { try { return sessionStorage.getItem(k); } catch (e) { return null; } };
    const save = (k, v) => { try { sessionStorage.setItem(k, v); } catch (e) {} };
    let role = null;

    /* បើកមួយ បិទមួយ */
    function showTab(name) {
        all('[data-tab]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.tab === name)));
        all('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== name);
    }

    const boxes = action => all('[data-cell="' + role + '"] input[data-action="' + action + '"]');

    function syncHeaders() {
        all('[data-all]').forEach(head => {
            const list = boxes(head.dataset.all);
            const count = list.filter(b => b.checked).length;
            head.checked = list.length > 0 && count === list.length;
            head.indeterminate = count > 0 && count < list.length;
        });
    }

    function showRole(id) {
        role = id;
        all('[data-role]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.role === id)));
        all('[data-cell]').forEach(c => c.hidden = c.dataset.cell !== id);
        syncHeaders();
        save('pmRole', id);
    }

    all('[data-tab]').forEach(b => b.addEventListener('click', () => showTab(b.dataset.tab)));
    all('[data-role]').forEach(b => b.addEventListener('click', () => showRole(b.dataset.role)));
    all('[data-all]').forEach(head => head.addEventListener('change', () => {
        boxes(head.dataset.all).forEach(b => b.checked = head.checked);
    }));
    all('input[data-action]').forEach(b => b.addEventListener('change', syncHeaders));

    document.getElementById('userSearch').addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();
        all('#userRows tr').forEach(row => row.hidden = !row.textContent.toLowerCase().includes(q));
    });

    showTab(@json($startTab));
    const ids = all('[data-role]').map(b => b.dataset.role);
    const saved = read('pmRole');
    if (ids.length) showRole(ids.includes(saved) ? saved : ids[0]);
})();
</script>
@endsection