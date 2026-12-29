@extends('layouts.app')

@section('title', 'Report Designer · រចនាប័ទ្ម Excel របាយការណ៍បង់ប្រាក់')

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .idz-i { font-family:'Kantumruy Pro',sans-serif; background:#f6f3f4; color:#2b1419; min-height:100vh; padding:1.5rem 1rem; line-height:1.6; }
    .idz-i-wrap { max-width:95rem; margin:0 auto; display:grid; gap:1.25rem; }
    .idz-i-hero { padding:2rem; border-radius:1.5rem; color:#fff; background:linear-gradient(115deg,#35080f,#6d1121 60%,#971d33); box-shadow:0 18px 36px -18px rgba(90,15,27,.6); }
    .idz-i-card { background:#fff; border:1px solid #efe7e9; border-radius:1.4rem; padding:1.25rem; box-shadow:0 10px 30px -22px rgba(90,15,27,.45); display:grid; gap:.75rem; align-content:start; }
    .idz-i-card.is-default { border:2px solid #7a1424; }
    .idz-i-grid { display:grid; gap:1rem; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); }
    .idz-i-pill { display:inline-block; border-radius:99px; padding:.1rem .65rem; font-size:.7rem; font-weight:700; }
    .idz-i-pill.def { background:#fdf1d3; color:#8a5200; }
    .idz-i-pill.paper { background:#f3e8ea; color:#7a1424; }
    .idz-i-btn { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; border-radius:.75rem; padding:.55rem 1rem; font-size:.8rem; font-weight:700; border:1px solid transparent; cursor:pointer; text-align:center; }
    .idz-i-btn-primary { background:linear-gradient(135deg,#f0c24a,#d9a521); color:#3b0a12; }
    .idz-i-btn-dark { background:#7a1424; color:#fff; }
    .idz-i-btn-outline { background:#fff; border-color:#e6dcdf; color:#5a0f1b; }
    .idz-i-btn-danger { background:#fff; border-color:#fecdd3; color:#be123c; }
    .idz-i-btn:focus-visible, .idz-i input:focus-visible { outline:3px solid #d9a521; outline-offset:2px; }
    .idz-i-actions { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
    .idz-i-actions form { margin:0; }
    .idz-i-input { width:100%; margin-top:.3rem; padding:.6rem .8rem; font-size:.875rem; font-weight:400; border:1.5px solid #e6dcdf; border-radius:.75rem; background:#fff; }
    .idz-i-note { background:#f9f6f7; border-radius:.9rem; padding:.8rem 1rem; font-size:.78rem; color:#6f5a60; }
</style>

<div class="idz-i">
<div class="idz-i-wrap">
    <header class="idz-i-hero">
        <p class="text-sm text-amber-200">រដ្ឋបាល · របាយការណ៍បង់ប្រាក់</p>
        <h1 class="text-2xl font-bold sm:text-3xl">Report Designer</h1>
        <p class="mt-1 text-sm text-rose-100">
            កែទម្រង់ Excel របាយការណ៍បង់ប្រាក់ (Header / Body / Footer) ដោយប្រអប់ និងប៊ូតុងប៉ុណ្ណោះ — គ្មានការសរសេរកូដទេ។
            Live Preview ប្ដូរភ្លាមៗ។ មានតែ Admin ទេដែលកែបាន — Admin និង Cashier ទាញយក Excel បាន។
            ការកែ template មិនប្ដូរទឹកប្រាក់ ឬបង្កាន់ដៃដែលបានបង់រួចឡើយ។
        </p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="idz-i-grid">
        @foreach ($templates as $template)
            @php
                [$w, $h] = $template->paperDimensions();
                $paperLabel = config('report_designer.papers.'.$template->paper_size.'.label', $template->paper_size);
                $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
            @endphp
            <article class="idz-i-card {{ $template->is_default ? 'is-default' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-base font-bold leading-snug">{{ $template->name }}</h2>
                    @if ($template->is_default)
                        <span class="idz-i-pill def">លំនាំដើម</span>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="idz-i-pill paper">{{ $paperLabel }} · {{ $n($w) }} × {{ $n($h) }} mm</span>
                    <span class="idz-i-pill paper">{{ $template->orientation === 'landscape' ? 'Landscape' : 'Portrait' }}</span>
                </div>
                <p class="text-xs text-slate-500">
                    គែម៖ លើ {{ $n($template->margin_top) }} · ស្តាំ {{ $n($template->margin_right) }} ·
                    ក្រោម {{ $n($template->margin_bottom) }} · ឆ្វេង {{ $n($template->margin_left) }} mm
                    @if ($template->updated_at) · កែចុងក្រោយ {{ $template->updated_at->format('d/m/Y H:i') }} @endif
                </p>

                <div class="idz-i-actions">
                    <a class="idz-i-btn idz-i-btn-dark" href="{{ route('admin.report-designer.edit', ['template' => $template->report_template_id]) }}">
                        <i class="fas fa-pen-ruler"></i> Edit
                    </a>
                    <form method="POST" action="{{ route('admin.report-designer.duplicate', ['template' => $template->report_template_id]) }}">
                        @csrf
                        <button type="submit" class="idz-i-btn idz-i-btn-outline"><i class="fas fa-copy"></i> Duplicate</button>
                    </form>
                    @unless ($template->is_default)
                        <form method="POST" action="{{ route('admin.report-designer.default', ['template' => $template->report_template_id]) }}">
                            @csrf @method('PUT')
                            <button type="submit" class="idz-i-btn idz-i-btn-outline"><i class="fas fa-star"></i> Default</button>
                        </form>
                        <form method="POST" action="{{ route('admin.report-designer.destroy', ['template' => $template->report_template_id]) }}"
                              onsubmit="return confirm('លុប template នេះមែនទេ?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="idz-i-btn idz-i-btn-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    @endunless
                </div>
            </article>
        @endforeach

        <form class="idz-i-card" style="border:2px dashed #d9a521" method="POST" action="{{ route('admin.report-designer.store') }}">
            @csrf
            <h2 class="text-base font-bold">បង្កើត template ថ្មី</h2>
            <label class="text-sm">ឈ្មោះ template
                <input class="idz-i-input" type="text" name="name" value="{{ old('name') }}" maxlength="100" required placeholder="ឧ. A4 · របាយការណ៍ប្រចាំខែ">
            </label>
            <button type="submit" class="idz-i-btn idz-i-btn-primary"><i class="fas fa-plus"></i> បង្កើត</button>
        </form>
    </div>

    <p class="idz-i-note">
        សុវត្ថិភាព៖ មានតែ Admin ទេដែលអាចកែបាន (ពិនិត្យនៅ server)។ Admin កែបានតែតាមប្រអប់/ប៊ូតុង — គ្មានប្រអប់ HTML ឬ Source Code ទេ។
        Upload ទទួលតែរូបភាព PNG/JPG/WEBP ពិតប្រាកដ និងមានកំណត់ទំហំ។
        Excel ត្រូវបានបង្កើតដោយស្វ័យប្រវត្តិ — អត្តលេខរក្សាលេខ 0 ខាងមុខ, សរុបប្រើ formula, ការពារ formula injection,
        ហើយការបង់ដែលលុបចោល (Cancelled) មិនត្រូវបានរាប់បញ្ចូលទេ។
    </p>
</div>
</div>
@endsection
