<style>
    /* =========================================================
       SIDEBAR · clean academic theme (maroon + gold)
       ========================================================= */
    .sidebar{
        --sb-ink: rgba(255,255,255,.86);
        --sb-gold: #d9a521;
        --sb-gold-l: #f3d27a;
        --sb-line: rgba(217,165,33,.18);
        background:
            radial-gradient(120% 65% at 0% 0%, rgba(217,165,33,.18), transparent 58%),
            linear-gradient(180deg, #4b0d16 0%, #3b0a12 46%, #24060b 100%);
        border-right: 1px solid rgba(217,165,33,.22);
        box-shadow: inset -12px 0 30px -22px rgba(0,0,0,.7);
        scrollbar-width: thin;
        scrollbar-color: rgba(217,165,33,.4) transparent;
    }
    .sidebar::-webkit-scrollbar{ width: 6px; }
    .sidebar::-webkit-scrollbar-track{ background: transparent; }
    .sidebar::-webkit-scrollbar-thumb{ background: linear-gradient(180deg, rgba(217,165,33,.6), rgba(217,165,33,.25)); border-radius: 999px; }

    /* Brand */
    .sidebar .sidebar-brand{ position: relative; gap: 12px; padding: 18px 16px 16px; border-bottom: 1px solid var(--sb-line); }
    .sidebar .brand-logo{
        width: 44px; height: 44px; flex: none;
        display: flex; align-items: center; justify-content: center;
        padding: 6px; border-radius: 14px;
        background: linear-gradient(150deg, rgba(255,255,255,.16), rgba(255,255,255,.02));
        border: 1px solid rgba(243,210,122,.35);
        box-shadow: 0 10px 22px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.18);
    }
    .sidebar .brand-logo img{ width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 3px 6px rgba(0,0,0,.35)); }
    .sidebar .brand-en{ font-size: 1.02rem; letter-spacing: .2px; color: #fff; }
    .sidebar .brand-km{ margin-top: 3px; font-size: .7rem; color: rgba(243,210,122,.82); }

    /* Scroll area + groups */
    .sidebar .nav-scroll{ padding: 12px 10px 16px; }
    .sidebar .nav-group{ margin: 0 0 10px; padding-bottom: 10px; border-bottom: 1px dashed rgba(217,165,33,.16); }
    .sidebar .nav-group:last-of-type{ margin-bottom: 2px; padding-bottom: 0; border-bottom: 0; }
    .sidebar .nav-group-label{
        display: flex; align-items: center; gap: 8px;
        padding: 6px 10px 8px;
        font-size: .66rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
        color: rgba(243,210,122,.66);
    }
    .sidebar .nav-group-label::before{ content: ''; width: 14px; height: 2px; border-radius: 2px; background: linear-gradient(90deg, var(--sb-gold), rgba(217,165,33,0)); flex: none; }
    .sidebar .nav-group-label em{ margin-left: auto; font-style: normal; font-size: .58rem; letter-spacing: .16em; color: rgba(255,255,255,.26); }

    /* Nav links */
    .sidebar .nav-link{
        display: flex; align-items: center; gap: 10px;
        min-height: 42px; margin-bottom: 2px; padding: 8px 12px 8px 9px;
        border-radius: 12px; border: 1px solid transparent; border-left: 3px solid transparent;
        font-size: .87rem; font-weight: 500; line-height: 1.35;
        color: var(--sb-ink); background: transparent;
        transition: background .2s ease, color .2s ease, border-color .2s ease, box-shadow .2s ease;
    }
    .sidebar .nav-link > i:first-child{
        width: 28px; height: 28px; flex: none;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 9px; font-size: .78rem;
        color: var(--sb-gold-l);
        background: rgba(255,255,255,.06);
        border: 1px solid rgba(255,255,255,.07);
        transition: background .2s ease, color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    .sidebar .nav-link > span:first-of-type{ flex: 1 1 auto; min-width: 0; }
    .sidebar .nav-link:hover{
        transform: none;
        background: linear-gradient(90deg, rgba(217,165,33,.16), rgba(217,165,33,.04));
        border-color: rgba(217,165,33,.22); border-left-color: var(--sb-gold);
        color: #fff;
    }
    .sidebar .nav-link:hover > i:first-child{
        transform: none;
        background: linear-gradient(145deg, #f0c24a, var(--sb-gold)); color: #3b0a12;
        box-shadow: 0 4px 12px rgba(217,165,33,.35);
    }
    .sidebar .nav-link:hover > span:first-of-type{ transform: translateX(2px); }
    .sidebar .nav-link:focus-visible{ outline: 2px solid var(--sb-gold); outline-offset: 2px; }
    .sidebar .nav-link.is-current, .sidebar .nav-link.active{
        background: linear-gradient(90deg, rgba(217,165,33,.28), rgba(217,165,33,.05));
        border-color: rgba(217,165,33,.32); border-left-color: var(--sb-gold);
        color: #f6dc9a; font-weight: 700;
        box-shadow: 0 8px 18px -10px rgba(0,0,0,.65);
    }
    .sidebar .nav-link.is-current > i:first-child, .sidebar .nav-link.active > i:first-child{
        background: linear-gradient(145deg, #f0c24a, var(--sb-gold)); color: #3b0a12; border-color: transparent;
        box-shadow: 0 4px 12px rgba(217,165,33,.4);
    }

    /* Badges + arrows */
    .sidebar .nav-badge{ margin-left: 4px; }
    .sidebar .dropdown-arrow, .sidebar .nav-package > summary .pkg-arrow{
        margin-left: auto; font-size: .64rem; color: rgba(243,210,122,.7); opacity: .85;
        transition: transform .25s ease;
    }
    .sidebar .nav-toggle:hover .dropdown-arrow{ transform: translateX(0); }
    .sidebar .nav-toggle.active .dropdown-arrow, .sidebar .nav-toggle.active:hover .dropdown-arrow{ transform: rotate(180deg); }
    .sidebar .nav-package[open] > summary .pkg-arrow{ transform: rotate(180deg); }

    /* Packages (ថ្នាក់រៀន · ពិន្ទុ និងវត្តមាន) */
    .sidebar .nav-package{ margin-bottom: 4px; }
    .sidebar .nav-package > summary{ list-style: none; cursor: pointer; }
    .sidebar .nav-package > summary::-webkit-details-marker{ display: none; }
    .sidebar .nav-package-body{
        margin: 4px 0 6px 15px; padding: 2px 0 2px 11px;
        border-left: 1px solid rgba(217,165,33,.25); border-radius: 0;
        display: grid; gap: 2px;
    }
    .sidebar .nav-sub{
        display: flex; align-items: center; gap: 10px;
        min-height: 40px; padding: 7px 9px; border-radius: 10px; border-left: 3px solid transparent;
        color: var(--sb-ink); font-size: .85rem; font-weight: 500; line-height: 1.4;
        transition: background .2s ease, color .2s ease, border-color .2s ease;
    }
    .sidebar .nav-sub > i{ flex: none; width: 18px; text-align: center; color: rgba(243,210,122,.78); opacity: .95; }
    .sidebar .nav-sub > span{ flex: 1 1 auto; min-width: 0; display: block; white-space: normal; overflow-wrap: anywhere; line-height: 1.4; }
    .sidebar .nav-sub:hover{ background: rgba(217,165,33,.14); color: #fff; border-left-color: var(--sb-gold); }
    .sidebar .nav-sub.is-current{
        background: linear-gradient(90deg, rgba(217,165,33,.28), rgba(217,165,33,.04));
        color: var(--sb-gold-l); border-left-color: var(--sb-gold); font-weight: 700;
    }
    .sidebar .nav-sub.is-current > i{ color: var(--sb-gold-l); }
    .sidebar .nav-sub:focus-visible{ outline: 2px solid var(--sb-gold); outline-offset: 2px; }
    .sidebar .nav-package-body > .nav-link{ min-height: 40px; padding: 7px 9px; border-radius: 10px; font-size: .85rem; margin-bottom: 0; }

    /* Manage dropdowns */
    .sidebar .nav-dropdown{ margin-bottom: 2px; }
    .sidebar .dropdown-content{
        margin: 4px 0 6px 22px; padding-left: 10px;
        border-left: 1px solid rgba(217,165,33,.25);
        background: transparent; border-radius: 0;
        max-height: 0; opacity: 0; overflow: hidden;
        transition: max-height .3s ease, opacity .2s ease;
    }
    .sidebar .dropdown-content.open{ max-height: 460px; opacity: 1; margin-bottom: 6px; }
    .sidebar .dropdown-item{
        display: flex; align-items: center; gap: 10px;
        padding: 8px 10px; border-radius: 9px;
        font-size: .82rem; color: var(--sb-ink);
        transition: background .15s ease, color .15s ease, transform .15s ease;
    }
    .sidebar .dropdown-item:hover{ background: rgba(217,165,33,.14); color: #fff; transform: translateX(2px); }
    .sidebar .dropdown-item.is-current{ background: rgba(217,165,33,.24); color: var(--sb-gold-l); font-weight: 700; }
    .sidebar .dropdown-item .dropdown-icon{ width: 16px; text-align: center; font-size: .78rem; color: rgba(243,210,122,.72); opacity: 1; }
    .sidebar .dropdown-item:focus-visible{ outline: 2px solid var(--sb-gold); outline-offset: -2px; }

    /* Pending-request bubble */
    .sidebar .nav-link span.req-badge, .sidebar .dropdown-item span.req-badge{
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 20px; height: 20px; margin-left: auto; padding: 0 6px;
        border-radius: 9999px; background: #e11d48; color: #fff !important;
        font-size: 11px; font-weight: 700; line-height: 1; animation: req-bounce 1.2s ease-in-out infinite;
    }
    @keyframes req-bounce{
        0%, 100% { transform: translateY(0); box-shadow: 0 0 0 0 rgba(225,29,72,.6); }
        50% { transform: translateY(-3px); box-shadow: 0 0 0 5px rgba(225,29,72,0); }
    }
    @media (prefers-reduced-motion: reduce){ .sidebar span.req-badge{ animation: none !important; } }

    /* Logout + footer */
    .sidebar .nav-logout{ margin-top: 4px; color: #ffd9e0; background: rgba(244,63,94,.08); border-color: rgba(244,63,94,.20); }
    .sidebar .nav-logout > i:first-child{ color: #ffb3c1; background: rgba(244,63,94,.16); border-color: rgba(244,63,94,.22); }
    .sidebar .nav-logout:hover{ background: rgba(244,63,94,.18); border-color: rgba(244,63,94,.35); border-left-color: #fb7185; color: #fff; }
    .sidebar .nav-logout:hover > i:first-child{ background: linear-gradient(145deg, #fb7185, #e11d48); color: #fff; box-shadow: 0 4px 12px rgba(225,29,72,.35); }

    .sidebar .sidebar-foot{
        display: grid; gap: 10px;
        padding: 12px 14px 14px; border-top: 1px solid var(--sb-line);
        font-size: .68rem; letter-spacing: .03em; color: rgba(255,255,255,.4);
        opacity: 1; animation: none;
    }
    .sidebar .theme-toggle{
        display: flex; align-items: center; gap: 8px; width: 100%;
        padding: 9px 10px; border-radius: 10px; cursor: pointer;
        font-size: .78rem; font-weight: 600; color: var(--sb-ink);
        background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08);
        transition: background .2s ease, border-color .2s ease, color .2s ease;
    }
    .sidebar .theme-toggle > i{ width: 18px; text-align: center; color: var(--sb-gold-l); font-size: .82rem; }
    .sidebar .theme-toggle:hover{ background: rgba(217,165,33,.14); border-color: rgba(217,165,33,.30); color: #fff; }
    .sidebar .theme-toggle:focus-visible{ outline: 2px solid var(--sb-gold); outline-offset: 2px; }
    .sidebar .tt-track{
        margin-left: auto; position: relative; width: 34px; height: 18px; flex: none;
        border-radius: 999px; background: rgba(0,0,0,.35); border: 1px solid rgba(255,255,255,.12);
        transition: background .2s ease, border-color .2s ease;
    }
    .sidebar .tt-thumb{
        position: absolute; top: 1px; left: 1px; width: 14px; height: 14px; border-radius: 999px;
        background: rgba(255,255,255,.75); transition: transform .2s ease, background .2s ease;
    }
    .sidebar .theme-toggle.is-on .tt-track{ background: linear-gradient(135deg, #f0c24a, var(--sb-gold)); border-color: transparent; }
    .sidebar .theme-toggle.is-on .tt-thumb{ transform: translateX(16px); background: #3b0a12; }
    .sidebar .sidebar-foot .foot-copy{ display: flex; align-items: center; gap: 8px; padding: 0 2px; }
    .sidebar .sidebar-foot .foot-dot{ width: 6px; height: 6px; border-radius: 999px; background: var(--sb-gold); box-shadow: 0 0 0 3px rgba(217,165,33,.14); flex: none; }

    @media (max-width: 900px){
        .sidebar .nav-sub{ min-height: 44px; font-size: .9rem; }
    }
</style>

@php
    $user = auth()->user();

    // Permission panel (roles x features matrix): the menu is driven by the
    // same permissions the `permission` middleware enforces on the server.
    $can = fn ($m) => $user?->canFeature(match ($m) {
        'bills' => 'payments',
        'reports' => 'tuition_reports',
        'scores' => 'student_scores',
        'tuition' => 'student_tuition',
        default => $m,
    }, 'view') ?? false;

    // number of requests waiting for a decision
    $pendingRequests = 0;
    if ($can('users')) {
        try {
            $approveRoute = \Illuminate\Support\Facades\Route::getRoutes()->getByName('admin.account-requests.approve');
            foreach ($approveRoute?->signatureParameters() ?? [] as $parameter) {
                $type = $parameter->getType();
                $class = $type instanceof \ReflectionNamedType ? $type->getName() : null;
                if ($class && is_subclass_of($class, \Illuminate\Database\Eloquent\Model::class)) {
                    $pendingRequests = $class::where('status', 'pending')->count();
                    break;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
    $badge = $pendingRequests > 99 ? '99+' : $pendingRequests;

    // item = [ឈ្មោះ, icon, route (null = #), route ដែលសម្គាល់ថា active, បង្ហាញឬអត់]
    $item = fn ($label, $icon, $route = null, $active = null, $show = true) => compact('label', 'icon', 'route', 'active', 'show');
    $menu = fn ($id, $label, $icon, $pattern, $items, $new = true) => compact('id', 'label', 'icon', 'pattern', 'items', 'new');

    // ===== ថ្នាក់រៀន (ជួរតែមួយៗ ធម្មតា៖ ចុច → បញ្ជី) =====
    $classRows = [];
    if ($can('classes')) {
        $classRows[] = [
            'label' => 'ថ្នាក់', 'icon' => 'fa-chalkboard', 'route' => 'classes.index',
            'active' => ['classes.index', 'classes.show', 'classes.edit'],
        ];
    }
    if ($can('students') && $can('users')) {
        $classRows[] = [
            'label' => 'ដេប៉ាតឺម៉ង់', 'icon' => 'fa-sitemap', 'route' => 'departments.index',
            'active' => ['departments.index', 'departments.edit'],
        ];
    }
    if ($can('students')) {
        $classRows[] = [
            'label' => 'ជំនាញឯកទេស', 'icon' => 'fa-graduation-cap', 'route' => 'majors.index',
            'active' => ['majors.index', 'majors.edit'],
        ];
    }
    if ($can('classes') || $can('students')) {
        $classRows[] = [
            'label' => 'មុខវិជ្ជា', 'icon' => 'fa-book', 'route' => 'courses.index',
            'active' => ['courses.index', 'courses.index.legacy', 'courses.edit'],
        ];
    }
    if ($can('students')) {
        $classRows[] = [
            'label' => 'និស្សិតតាមមុខវិជ្ជា', 'icon' => 'fa-user-check', 'route' => 'student-courses.index',
            'active' => ['student-courses.index'],
        ];
    }

    // ===== General links =====
    $generalItems = [];
    if ($can('dashboard')) {
        $generalItems[] = $item('Dashboard', 'fa-th-large', 'dashboard', ['dashboard']);
    }
    if ($can('tuition') && ! $can('invoices')) {
        $generalItems[] = $item('បង់ប្រាក់សិក្សា', 'fa-credit-card', 'student.tuition.index', ['student.tuition.*']);
    }
    if ($can('reports')) {
        $generalItems[] = $item('របាយការណ៍', 'fa-file-alt', 'tuition.reports', ['tuition.reports*']);
    }
    if ($user?->canFeature('report_excel_export')) {
        $generalItems[] = $item('Excel របាយការណ៍បង់ប្រាក់', 'fa-file-excel', 'tuition.report-excel.index', ['tuition.report-excel.*']);
    }

    // ===== Manage dropdown menus =====
    $manageMenus = [];
    if ($can('students')) {
        $manageMenus[] = $menu('Student-dropdown', 'សិស្ស', 'fa-user-graduate', 'students.*', [
            $item('បញ្ចូលឈ្មោះសិស្សថ្មី', 'fa-user-plus', 'students.create', ['students.create']),
            $item('បញ្ជីសិស្សរួម', 'fa-users', 'students.index', ['students.index', 'students.edit']),
            $item('បញ្ជីសិស្សឈប់', 'fa-user-times'),
        ]);
    }
    if ($can('staff')) {
        $manageMenus[] = $menu('Staff-dropdown', 'បុគ្គលិក', 'fa-chalkboard-teacher', 'staff.*', [
            $item('បញ្ចូលបុគ្គលិកថ្មី', 'fa-user-plus', 'staff.create', ['staff.create']),
            $item('បញ្ជីបុគ្គលិក', 'fa-users', 'staff.index', ['staff.index', 'staff.edit', 'staff.show']),
            $item('បញ្ជីបុគ្គលិកឈប់', 'fa-user-slash'),
        ]);
    }
    if ($can('invoices')) {
        $manageMenus[] = $menu('invoice-dropdown', 'វិក្កយបត្រ', 'fa-receipt', 'tuition.invoices.*', [
            $item('បង្កើតវិក្កយបត្រ (Cashier)', 'fa-plus-circle', 'tuition.pos', ['tuition.pos']),
            $item('វិក្កយបត្រទាំងអស់', 'fa-list', 'tuition.invoices.index', ['tuition.invoices.index']),
            $item('វិក្កយបត្រជំពាក់', 'fa-exclamation-triangle', 'tuition.reports', ['tuition.reports'], $can('reports')),
        ]);
    }
    if ($can('bills')) {
        $manageMenus[] = $menu('bill-dropdown', 'ប័ណ្ណទូទាត់', 'fa-file-invoice', 'payments.*', [
            $item('គិតប្រាក់សិក្សា (KHQR)', 'fa-qrcode', 'tuition.pos', ['tuition.pos']),
            $item('បញ្ចូលការបង់ប្រាក់', 'fa-plus-circle', 'payments.create', ['payments.create', 'payments.edit']),
            $item('បញ្ជីការបង់ប្រាក់', 'fa-list-ul', 'payments.index', ['payments.index']),
            $item('បញ្ជីវិក្កយបត្រទាំងអស់', 'fa-file-invoice', 'tuition.invoices.index', ['tuition.invoices.index']),
            $item('Telegram (QR & Receipt)', 'fa-paper-plane', 'tuition.telegram.index', ['tuition.telegram.index'], $can('users')),
            $item('ការកំណត់បង់ប្រាក់ (Bakong/PayWay/Telegram)', 'fa-cog', 'tuition.settings.index', ['tuition.settings.*'], $can('users')),
        ]);
    }

    // ===== System settings =====
    $settingItems = [];
    if ($user?->canFeature('permission_panel')) {
        $settingItems[] = $item('ការកំណត់សិទ្ធិ', 'fa-user-shield', 'admin.permissions.index', ['admin.permissions.*']);
    }
    if ($user?->canFeature('term_settings')) {
        $settingItems[] = $item('ឆ្នាំសិក្សា និងថ្លៃសិក្សា', 'fa-calendar-days', 'admin.terms.index', ['admin.terms.*']);
    }
    if ($user?->canFeature('access_control')) {
        $settingItems[] = $item('សិទ្ធិចូលប្រើនិស្សិត', 'fa-toggle-on', 'admin.access.index', ['admin.access.*']);
    }
    if ($user?->canFeature('invoice_designer')) {
        $settingItems[] = $item('Invoice Designer', 'fa-pen-ruler', 'admin.invoice-designer.index', ['admin.invoice-designer.*']);
    }
    if ($user?->canFeature('report_designer')) {
        $settingItems[] = $item('Report Designer', 'fa-file-excel', 'admin.report-designer.index', ['admin.report-designer.*']);
    }

    $classOpen = request()->routeIs('classes.*', 'departments.*', 'majors.*', 'courses.*', 'student-courses.*');
    $scoreOpen = request()->routeIs('student-scores.*', 'attendance.*');
    $settingsOpen = request()->routeIs('admin.permissions.*', 'admin.terms.*', 'admin.access.*', 'admin.invoice-designer.*', 'admin.report-designer.*');
@endphp

<!-- ================= SIDEBAR ================= -->
<aside class="sidebar" id="sidebar" aria-label="ម៉ឺនុយមេ">
  <div class="sidebar-brand">
    <div class="brand-logo">
      <img src="/assets/logo.png" alt="និមិត្តសញ្ញាសាកលវិទ្យាល័យ" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
      <div class="brand-logo-fallback"><i class="fas fa-university"></i></div>
    </div>
    <div class="brand-text">
      <div class="brand-en">Bour Kry University</div>
      <div class="brand-km">សម្ដេចព្រះមហាសង្ឃរាជ ប៊ួរគ្រី</div>
    </div>
  </div>

  <nav class="nav-scroll" aria-label="ការរុករក">

    {{-- ===== ទូទៅ ===== --}}
    @if (count($generalItems))
      <div class="nav-group">
        <div class="nav-group-label"><span>ទូទៅ</span><em>General</em></div>
        @foreach ($generalItems as $i => $it)
          <a class="nav-link menu-item {{ request()->routeIs($it['active']) ? 'active is-current' : '' }}"
             data-delay="{{ min($i + 1, 6) }}" href="{{ route($it['route']) }}">
            <i class="fas {{ $it['icon'] }}"></i><span>{{ $it['label'] }}</span>
          </a>
        @endforeach
      </div>
    @endif

    {{-- ===== ការសិក្សា ===== --}}
    @if (count($classRows) || $can('scores'))
      <div class="nav-group">
        <div class="nav-group-label"><span>ការសិក្សា</span><em>Academic</em></div>

        @if (count($classRows))
          <details class="nav-package" {{ $classOpen ? 'open' : '' }}>
            <summary class="nav-link menu-item" data-delay="3"><i class="fas fa-school"></i><span>ថ្នាក់រៀន</span><i class="fas fa-chevron-down pkg-arrow"></i></summary>
            <div class="nav-package-body">
              @foreach ($classRows as $row)
                <a class="nav-sub menu-item {{ request()->routeIs($row['active']) ? 'is-current' : '' }}" data-delay="4" href="{{ route($row['route']) }}" title="{{ $row['label'] }}">
                  <i class="fas {{ $row['icon'] }}"></i><span>{{ $row['label'] }}</span>
                </a>
              @endforeach
            </div>
          </details>
        @endif

        @if ($can('scores'))
          <details class="nav-package" {{ $scoreOpen ? 'open' : '' }}>
            <summary class="nav-link menu-item" data-delay="4"><i class="fas fa-star"></i><span>ពិន្ទុ និងវត្តមាន</span><i class="fas fa-chevron-down pkg-arrow"></i></summary>
            <div class="nav-package-body">
              <a class="nav-link menu-item {{ request()->routeIs('student-scores.*') ? 'active is-current' : '' }}" data-delay="4" href="{{ route('student-scores.index') }}"><i class="fas fa-chart-bar"></i><span>ពិន្ទុនិស្សិត</span></a>
              @if ($can('classes'))
                <a class="nav-link menu-item {{ request()->routeIs('attendance.*') ? 'active is-current' : '' }}" data-delay="4" href="{{ route('attendance.index') }}"><i class="fas fa-clipboard-check"></i><span>វត្តមាននិស្សិត</span></a>
              @else
                <a class="nav-link menu-item {{ request()->routeIs('attendance.scan.*') ? 'active is-current' : '' }}" data-delay="4" href="{{ route('attendance.scan.page') }}"><i class="fas fa-qrcode"></i><span>ស្កេនវត្តមាន</span></a>
              @endif
            </div>
          </details>
        @endif
      </div>
    @endif

    {{-- ===== គ្រប់គ្រង ===== --}}
    @if (count($manageMenus))
      <div class="nav-group">
        <div class="nav-group-label"><span>គ្រប់គ្រង</span><em>Manage</em></div>
        @foreach ($manageMenus as $m)
          @php $menuOpen = $m['pattern'] && request()->routeIs($m['pattern']); @endphp
          <div class="nav-dropdown menu-item" data-delay="5">
            <a class="nav-link nav-toggle {{ $menuOpen ? 'active is-current' : '' }}" href="#" role="button"
               aria-expanded="{{ $menuOpen ? 'true' : 'false' }}" data-target="{{ $m['id'] }}">
              <i class="fas {{ $m['icon'] }}"></i>
              <span>{{ $m['label'] }}</span>
              @if ($m['new'])<span class="nav-badge">new</span>@endif
              <span class="dropdown-arrow"><i class="fas fa-chevron-down"></i></span>
            </a>
            <div class="dropdown-content {{ $menuOpen ? 'open' : '' }}" id="{{ $m['id'] }}">
              @foreach ($m['items'] as $it)
                @if ($it['show'])
                  <a href="{{ $it['route'] ? route($it['route']) : '#' }}" class="dropdown-item {{ $it['active'] && request()->routeIs($it['active']) ? 'is-current' : '' }}">
                    <i class="fas {{ $it['icon'] }} dropdown-icon"></i><span>{{ $it['label'] }}</span>
                  </a>
                @endif
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    @endif

    {{-- ===== ការកំណត់ប្រព័ន្ធ (Setting dropdown តែមួយ) ===== --}}
    @if (count($settingItems))
      <div class="nav-group">
        <div class="nav-group-label"><span>ប្រព័ន្ធ</span><em>System</em></div>
        <div class="nav-dropdown menu-item" data-delay="6">
          <a class="nav-link nav-toggle {{ $settingsOpen ? 'active is-current' : '' }}" href="#" role="button"
             aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}" data-target="settings-dropdown">
            <i class="fas fa-gear"></i><span>Setting</span>
            <span class="dropdown-arrow"><i class="fas fa-chevron-down"></i></span>
          </a>
          <div class="dropdown-content {{ $settingsOpen ? 'open' : '' }}" id="settings-dropdown">
            @foreach ($settingItems as $it)
              <a href="{{ route($it['route']) }}" class="dropdown-item {{ $it['active'] && request()->routeIs($it['active']) ? 'is-current' : '' }}">
                <i class="fas {{ $it['icon'] }} dropdown-icon"></i><span>{{ $it['label'] }}</span>
              </a>
            @endforeach
          </div>
        </div>
      </div>
    @endif

    {{-- ===== គណនី ===== --}}
    <div class="nav-group">
      <div class="nav-group-label"><span>គណនី</span><em>Account</em></div>

      @if ($can('users'))
        @php $usersOpen = request()->routeIs('admin.users.*', 'admin.account-requests.*'); @endphp
        <div class="nav-dropdown menu-item" data-delay="10">
          <a class="nav-link nav-toggle {{ $usersOpen ? 'active is-current' : '' }}" href="#" role="button"
             aria-expanded="{{ $usersOpen ? 'true' : 'false' }}" data-target="users-dropdown">
            <i class="fas fa-users-cog"></i><span>អ្នកប្រើប្រាស់</span>
            @if ($pendingRequests > 0)<span class="req-badge" aria-label="សំណើកំពុងរង់ចាំ {{ $pendingRequests }}">{{ $badge }}</span>@endif
            <span class="dropdown-arrow"><i class="fas fa-chevron-down"></i></span>
          </a>
          <div class="dropdown-content {{ $usersOpen ? 'open' : '' }}" id="users-dropdown">
            <a href="{{ route('admin.account-requests.index') }}" class="dropdown-item {{ request()->routeIs('admin.account-requests.*') ? 'is-current' : '' }}"><i class="fas fa-user-check dropdown-icon"></i><span>សំណើចុះឈ្មោះ</span>
              @if ($pendingRequests > 0)<span class="req-badge">{{ $badge }}</span>@endif
            </a>
            <a href="{{ route('admin.users.create') }}" class="dropdown-item {{ request()->routeIs('admin.users.create') ? 'is-current' : '' }}"><i class="fas fa-user-plus dropdown-icon"></i><span>បញ្ចូលឈ្មោះអ្នកប្រើ</span></a>
            <a href="{{ route('admin.users.index') }}" class="dropdown-item {{ request()->routeIs('admin.users.index', 'admin.users.edit') ? 'is-current' : '' }}"><i class="fas fa-users dropdown-icon"></i><span>បញ្ជីអ្នកប្រើប្រាស់</span></a>
            <a href="#" class="dropdown-item"><i class="fas fa-user-slash dropdown-icon"></i><span>បញ្ជីអ្នកប្រើប្រាស់ឈប់</span></a>
          </div>
        </div>
      @endif

      @if ($user?->isStudent())
        <a class="nav-link menu-item {{ request()->routeIs('student.profile') ? 'active is-current' : '' }}" data-delay="10" href="{{ route('student.profile') }}"><i class="fas fa-id-card"></i><span>ព័ត៌មានខ្ញុំ (My Profile)</span></a>
      @endif

      <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">@csrf</form>
      <a class="nav-link nav-logout menu-item" data-delay="11" href="{{ route('logout') }}"
         onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
        <i class="fas fa-sign-out-alt"></i><span>ចាកចេញ</span>
      </a>
    </div>
  </nav>

  <div class="sidebar-foot">
    <button type="button" class="theme-toggle" id="themeToggle" aria-pressed="false" title="បិទ/បើក Dark mode">
      <i class="fas fa-moon"></i>
      <span>Dark mode</span>
      <span class="tt-track" aria-hidden="true"><span class="tt-thumb"></span></span>
    </button>
    <div class="foot-copy">
      <span class="foot-dot" aria-hidden="true"></span>
      <span>Bour Kry University · {{ date('Y') }}</span>
    </div>
  </div>
</aside>
