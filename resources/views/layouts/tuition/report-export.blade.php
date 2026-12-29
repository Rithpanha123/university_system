@extends('layouts.app')

@section('title', 'Excel របាយការណ៍បង់ប្រាក់ · Payment report Excel')

@section('content')
<style>
    .rpx { --brand:#7a1424; --gold:#d9a521; font-family:'Kantumruy Pro',system-ui,sans-serif; color:#1f2937; padding:1.25rem; display:grid; gap:1rem; background:#f6f7fb; border-radius:22px; }
    .rpx-hero { padding:1.5rem; border-radius:20px; color:#fff; background:linear-gradient(118deg,#19060e,#43091d 46%,#7a1424); box-shadow:0 24px 44px -30px rgba(67,9,29,.95); }
    .rpx-card { background:#fff; border:1px solid rgba(15,23,42,.07); border-radius:20px; padding:1.1rem 1.25rem; box-shadow:0 16px 32px -26px rgba(15,23,42,.45); }
    .rpx-label { display:block; font-size:.78rem; font-weight:700; color:#3b0a12; }
    .rpx-input { display:block; width:100%; min-height:2.5rem; margin-top:.3rem; border:1px solid #e2e8f0; border-radius:.8rem; background:#f8fafc; padding:.4rem .8rem; font-size:.85rem; }
    .rpx-btn { display:inline-flex; align-items:center; justify-content:center; gap:.45rem; min-height:2.6rem; border:1px solid transparent; border-radius:.85rem; padding:.5rem 1.15rem; font-size:.85rem; font-weight:700; cursor:pointer; }
    .rpx-btn-gold { background:linear-gradient(135deg,#f7d582,#d9a521); color:#3b0a12; }
    .rpx-btn-dark { background:var(--brand); color:#fff; }
    .rpx-table { width:100%; border-collapse:collapse; font-size:.85rem; }
    .rpx-table th { text-align:left; padding:.6rem .8rem; background:#fbf7f8; color:#5a0f1b; border-bottom:2px solid var(--gold); font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; }
    .rpx-table td { padding:.55rem .8rem; border-bottom:1px solid #f1f5f9; }
    .rpx-table td.num, .rpx-table th.num { text-align:right; font-variant-numeric:tabular-nums; }
    .rpx-pill { display:inline-block; border-radius:999px; padding:.1rem .6rem; font-size:.7rem; font-weight:700; background:#e3f6f3; color:#0f766e; }
    @media print { .rpx-noprint { display:none !important; } }
</style>

<div class="rpx">
    <section class="rpx-hero">
        <p class="text-xs uppercase tracking-[.16em] text-amber-200">របាយការណ៍បង់ប្រាក់ · Payment report Excel</p>
        <h1 class="mt-2 text-2xl font-extrabold leading-tight">ទាញយក Excel តាម Design</h1>
        <p class="mt-2 max-w-2xl text-sm text-rose-100/85">
            ជ្រើសរយៈពេល — ថ្ងៃ / ខែ / ឆ្នាំ / ចន្លោះថ្ងៃ។ File .xlsx ចេញតាម design ដែល Admin បានកំណត់ (font ខ្មែរ, ពណ៌ក្បាលតារាង,
            លំដាប់ជួរឈរ, ស៊ុម, formula សរុប)។ ការបង់ដែលលុបចោលមិនរាប់បញ្ចូល ហើយ USD / KHR បំបែកដាច់ដោយឡែក។
        </p>
    </section>

    <section class="rpx-card rpx-noprint">
        <h2 class="mb-3 text-base font-bold text-slate-900">១. របាយការណ៍បង់ប្រាក់ — ថ្ងៃ / ខែ / ឆ្នាំ / ចន្លោះថ្ងៃ</h2>
        <form method="GET" action="{{ route('tuition.report-excel.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <label class="rpx-label">រយៈពេល
                <select name="period" class="rpx-input" id="rpxPeriod">
                    <option value="day" @selected($period === 'day')>ប្រចាំថ្ងៃ (ប្រតិបត្តិការ)</option>
                    <option value="month" @selected($period === 'month')>ប្រចាំខែ (សរុប)</option>
                    <option value="year" @selected($period === 'year')>ប្រចាំឆ្នាំ (សរុប)</option>
                    <option value="range" @selected($period === 'range')>ចន្លោះថ្ងៃ</option>
                </select>
            </label>
            <label class="rpx-label">ថ្ងៃ / ខែ (YYYY-MM-DD)
                <input type="date" name="date" value="{{ $date }}" class="rpx-input">
            </label>
            <label class="rpx-label">ពីថ្ងៃ (ចន្លោះថ្ងៃ)
                <input type="date" name="from" value="{{ $from }}" class="rpx-input">
            </label>
            <label class="rpx-label">ដល់ថ្ងៃ (ចន្លោះថ្ងៃ)
                <input type="date" name="to" value="{{ $to }}" class="rpx-input">
            </label>
            <button type="submit" class="rpx-btn rpx-btn-dark"><i class="fas fa-magnifying-glass"></i> បង្ហាញ</button>
        </form>
    </section>

    <section class="rpx-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $report['label'] }}</h2>
                <p class="text-xs text-slate-500">{{ $report['range_label'] }} · {{ number_format($report['counts']['payments']) }} ប្រតិបត្តិការ · {{ number_format($report['counts']['students']) }} និស្សិត</p>
            </div>
            <a class="rpx-btn rpx-btn-gold rpx-noprint"
               href="{{ route('tuition.report-excel.download', ['period' => $period, 'date' => $date, 'from' => $from, 'to' => $to]) }}">
                <i class="fas fa-file-excel"></i> ទាញយក Excel (.xlsx)
            </a>
        </div>

        <div class="mt-4 grid gap-2 sm:grid-cols-3">
            @forelse ($report['totals'] as $currency => $total)
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-[.14em] text-slate-400">សរុប {{ $currency }}</p>
                    <p class="mt-1 text-xl font-extrabold tabular-nums text-slate-900">
                        {{ number_format((float) $total, $currency === 'KHR' ? 0 : 2) }} <span class="text-xs font-bold text-slate-400">{{ $currency }}</span>
                    </p>
                </div>
            @empty
                <p class="text-sm text-slate-400">គ្មានទិន្នន័យក្នុងរយៈពេលនេះទេ។</p>
            @endforelse
        </div>

        @if (! empty($report['by_method']))
            <div class="mt-5 overflow-x-auto">
                <table class="rpx-table">
                    <thead>
                        <tr>
                            <th>វិធីបង់ប្រាក់</th>
                            <th>រូបិយប័ណ្ណ</th>
                            <th class="num">ប្រតិបត្តិការ</th>
                            <th class="num">សរុប</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['by_method'] as $method => $currencies)
                            @foreach ($currencies as $currency => $data)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $method }}</td>
                                    <td><span class="rpx-pill">{{ $currency }}</span></td>
                                    <td class="num">{{ number_format((int) $data['count']) }}</td>
                                    <td class="num font-bold">{{ number_format((float) $data['total'], $currency === 'KHR' ? 0 : 2) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <p class="mt-4 text-[11px] leading-relaxed text-slate-400">
            @if ($template)
                Design៖ «{{ $template->name }}» ({{ $template->paper_size }} · {{ $template->orientation === 'landscape' ? 'Landscape' : 'Portrait' }}) — កែបានតែ Admin ក្នុង Report Designer។
            @else
                កំណត់ design បានក្នុង Admin → Report Designer (បើមិនទាន់កំណត់ ប្រព័ន្ធប្រើ layout លំនាំដើម)។
            @endif
        </p>
    </section>

    {{-- ================= ២. សិស្សបានបង់ថ្លៃកាត (Student ID card fee) ================= --}}
    <section class="rpx-card rpx-noprint">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-base font-bold text-slate-900">២. សិស្សបានបង់ថ្លៃកាត — ទាញទិន្នន័យសម្រាប់ធ្វើកាត</h2>
            @if (! empty($card['card_fee_types']))
                <span class="rpx-pill">{{ implode(', ', $card['card_fee_types']) }}</span>
            @endif
        </div>

        @if (empty($card['has_fee_type']))
            <p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-800">
                មិនទាន់មាន fee type «ថ្លៃកាត» ក្នុងប្រព័ន្ធទេ។ ត្រូវមាន fee type មួយកូដ <b>IDCARD</b>
                (ឬឈ្មោះមានពាក្យ «កាត» / «card») សិន ទើបទិន្នន័យបង្ហាញ។
                បើមានហើយ សូមកែបញ្ជីក្នុង <code>config/report_designer.php → card_fee.codes</code>។
            </p>
        @else
            <form method="GET" action="{{ route('tuition.report-excel.index') }}"
                  class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="from" value="{{ $from }}">
                <input type="hidden" name="to" value="{{ $to }}">
                <label class="rpx-label">ពីថ្ងៃ (ទុកទំនេរ = ទាំងអស់)
                    <input type="date" name="card_from" value="{{ $cardFrom }}" class="rpx-input">
                </label>
                <label class="rpx-label">ដល់ថ្ងៃ
                    <input type="date" name="card_to" value="{{ $cardTo }}" class="rpx-input">
                </label>
                <button type="submit" class="rpx-btn rpx-btn-dark"><i class="fas fa-magnifying-glass"></i> បង្ហាញ</button>
            </form>
        @endif
    </section>

    @if (! empty($card['has_fee_type']))
        <section class="rpx-card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $card['label'] }}</h2>
                    <p class="text-xs text-slate-500">
                        {{ number_format($card['counts']['students']) }} និស្សិត ·
                        {{ number_format($card['counts']['payments']) }} ប្រតិបត្តិការ
                    </p>
                </div>
                <a class="rpx-btn rpx-btn-gold rpx-noprint"
                   href="{{ route('tuition.report-excel.card-fee', ['card_from' => $cardFrom, 'card_to' => $cardTo]) }}">
                    <i class="fas fa-file-excel"></i> ទាញយក Excel (.xlsx)
                </a>
            </div>

            <div class="mt-4 grid gap-2 sm:grid-cols-3">
                @forelse ($card['totals'] as $currency => $total)
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                        <p class="text-[11px] font-bold uppercase tracking-[.14em] text-slate-400">សរុបថ្លៃកាត {{ $currency }}</p>
                        <p class="mt-1 text-xl font-extrabold tabular-nums text-slate-900">
                            {{ number_format((float) $total, $currency === 'KHR' ? 0 : 2) }}
                            <span class="text-xs font-bold text-slate-400">{{ $currency }}</span>
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">មិនទាន់មាននិស្សិតបានបង់ថ្លៃកាតក្នុងរយៈពេលនេះទេ។</p>
                @endforelse
            </div>

            @if (! empty($card['rows']))
                <div class="mt-5 max-h-[26rem] overflow-auto">
                    <table class="rpx-table">
                        <thead>
                            <tr>
                                <th>អត្តលេខ</th>
                                <th>ឈ្មោះនិស្សិត</th>
                                <th>ភេទ</th>
                                <th>ថ្នាក់</th>
                                <th>ទូរស័ព្ទ</th>
                                <th class="num">ថ្លៃកាត</th>
                                <th>រូបិយប័ណ្ណ</th>
                                <th>កាលបរិច្ឆេទបង់</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($card['rows'], 0, 100) as $row)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $row['student_code'] ?: '—' }}</td>
                                    <td>{{ $row['student_name_kh'] ?: $row['student_name'] ?: '—' }}</td>
                                    <td>{{ $row['gender'] ?: '—' }}</td>
                                    <td class="text-xs">{{ $row['class_name'] ?: '—' }}</td>
                                    <td class="text-xs">{{ $row['phone'] ?: '—' }}</td>
                                    <td class="num font-bold">{{ number_format((float) $row['amount'], $row['currency'] === 'KHR' ? 0 : 2) }}</td>
                                    <td><span class="rpx-pill">{{ $row['currency'] }}</span></td>
                                    <td class="text-xs tabular-nums">{{ $row['paid_at']?->format('d/m/Y H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if (count($card['rows']) > 100)
                        <p class="mt-2 text-[11px] text-slate-400">
                            បង្ហាញ 100 ជួរដំបូងក្នុង Preview — Excel មានទាំង {{ number_format(count($card['rows'])) }} ជួរទាំងអស់។
                        </p>
                    @endif
                </div>
            @endif

            <p class="mt-4 text-[11px] leading-relaxed text-slate-400">
                Excel ប្រើ design ដូចគ្នា (font ខ្មែរ, ពណ៌ក្បាលតារាង, លំដាប់ជួរឈរ, ស៊ុម, formula សរុប) — ជួរឈរកែបានក្នុង
                Report Designer → Body → «ជួរឈរ — ថ្លៃកាត»។ ការបង់ដែលលុបចោល (Cancelled) មិនត្រូវបានរាប់បញ្ចូលទេ។
            </p>
        </section>
    @endif
</div>
@endsection
