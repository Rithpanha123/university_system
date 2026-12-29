{{-- Temporary access grants for one student (Admin → Student access). --}}
@once
<style>
    .ag-open { display:inline-flex; align-items:center; gap:.5rem; padding:.55rem 1rem; border-radius:99px; font-size:.8rem; font-weight:700; white-space:nowrap; color:#7a1424; background:#fbe9ec; transition:.2s; }
    .ag-open:hover { background:#7a1424; color:#fff; }
    .ag-open.on { color:#7c4a03; background:#fdf0cc; }
    .ag-open.on:hover { background:#a97c0f; color:#fff; }
    .ag-pop { width:min(28rem, calc(100vw - 2rem)); max-height:85vh; overflow:auto; margin:auto; padding:0; border:0; border-radius:1.5rem; background:#fff; color:#2b1419; text-align:left; box-shadow:0 30px 70px -20px rgba(53,8,15,.5); }
    .ag-pop::backdrop { background:rgba(35,8,14,.55); backdrop-filter:blur(4px); }
    .ag-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.25rem 1.5rem; color:#fff; background:linear-gradient(115deg,#35080f,#7a1424); }
    .ag-head button { width:2rem; height:2rem; border-radius:50%; background:rgba(255,255,255,.15); font-size:1.2rem; line-height:1; }
    .ag-body { display:grid; gap:1rem; padding:1.5rem; }
    .ag-item { display:flex; align-items:center; gap:.75rem; padding:.75rem 1rem; border-radius:1rem; background:#f7f4f5; border-left:4px solid #cbbfc3; }
    .ag-item.on { background:#fdf8ea; border-left-color:#d9a521; }
    .ag-input { display:block; width:100%; margin-top:.35rem; padding:.7rem .9rem; font-size:.875rem; font-weight:400; border:1.5px solid #e6dcdf; border-radius:.8rem; background:#fcfbfb; }
    .ag-input:focus { outline:3px solid rgba(217,165,33,.35); border-color:#7a1424; background:#fff; }
    .ag-save { width:100%; padding:.8rem; border-radius:.8rem; font-size:.9rem; font-weight:700; color:#fff; background:linear-gradient(115deg,#5a0f1b,#971d33); }
    .ag-save:hover { filter:brightness(1.15); }
</style>
@endonce

@php
    $popId = 'grant-'.$student->student_id;
    $isActive = fn ($g) => ! $g->revoked_at && ! $g->ends_on?->lt(today());
    $activeCount = collect($grantsForStudent)->filter($isActive)->count();
@endphp

<button type="button" popovertarget="{{ $popId }}" class="ag-open {{ $activeCount ? 'on' : '' }}">
    <i class="fas {{ $activeCount ? 'fa-unlock' : 'fa-key' }}"></i>
    {{ $activeCount ? 'មានសិទ្ធិ ('.$activeCount.')' : 'ផ្តល់សិទ្ធិ' }}
</button>

<div id="{{ $popId }}" popover class="ag-pop">
    <div class="ag-head">
        <div>
            <p class="text-base font-bold">សិទ្ធិចូលប្រើបណ្តោះអាសន្ន</p>
            <p class="text-xs opacity-80">{{ $student->s_name_kh ?: $student->s_name_en }} · {{ $student->student_code }}</p>
        </div>
        <button type="button" popovertarget="{{ $popId }}" popovertargetaction="hide" aria-label="បិទ">&times;</button>
    </div>

    <div class="ag-body">
        @foreach ($grantsForStudent as $grant)
            <div class="ag-item {{ $isActive($grant) ? 'on' : '' }}">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold">
                        {{ $grant->revoked_at ? 'បានដកសិទ្ធិ' : ($isActive($grant) ? 'រហូតដល់ ' : 'ផុតកំណត់ ').$grant->ends_on?->format('d/m/Y') }}
                    </p>
                    <p class="break-words text-xs text-slate-500">{{ $grant->reason }}</p>
                </div>
                @unless ($grant->revoked_at)
                    <form method="POST" action="{{ route('admin.access.grants.revoke', ['grant' => $grant->grant_id]) }}" onsubmit="return confirm('ដកសិទ្ធិនេះមែនទេ?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-rose-700 shadow-sm">ដក</button>
                    </form>
                @endunless
            </div>
        @endforeach

        <form method="POST" action="{{ route('admin.access.grants.store') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->student_id }}">
            <label class="block text-sm font-semibold">រហូតដល់ថ្ងៃ
                <input type="date" name="ends_on" required min="{{ now()->toDateString() }}" class="ag-input">
            </label>
            <label class="block text-sm font-semibold">មូលហេតុ
                <input type="text" name="reason" required minlength="3" maxlength="255" placeholder="ឧ. ប្រឡង" class="ag-input">
            </label>
            <button type="submit" class="ag-save">ផ្តល់សិទ្ធិ</button>
        </form>
    </div>
</div>