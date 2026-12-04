@php
    /** @var array $r  built by App\Services\ReportDataBuilder */
    $paper = $r['paper'];
    $pageW = $paper === 'a4' ? 210 : 215;
    $pageH = $paper === 'a4' ? 297 : 330;
    $m = $r['layout']['margin_mm'];
    $s = $r['sections'];
    $p = $r['theme']['primary'];
    $a = $r['theme']['accent'];
    // F4 is ~33 mm taller: spend it on spacing. Switched-off blocks give their room back too.
    // The two placement-test maps (grade 6) are the tallest blocks, so switching them off frees the most.
    $off = (! $s['level_map']) * 4 + (! $s['radar']) + (! $s['can_do']) * 3;
    $tight = max(0, $m - 12); // wider margins leave less room: tighten spacing
    $gap = max(1.4, ($paper === 'f4' ? 2.2 : 1.6) + $off * 0.6 - $tight * 0.2);
    $sigSpace = max(7, ($paper === 'f4' ? 8.5 : 7) + $off * 1.1 - $tight * 0.4);
    // A4 is 33 mm shorter: slightly smaller type & padding. Pagella sets narrower than the old DejaVu, so both run larger.
    $k = $paper === 'f4' ? 1.12 : 1.04;
    // Content text (student info → signatures) runs larger; A4 grows less so it stays one page.
    // Wide margins narrow the columns, so the growth eases off as the margin widens.
    $g = max(1, ($paper === 'f4' ? 1.16 : 1.1) - $tight * 0.014);
    $white = ($r['header_style'] ?? 'color') === 'white';
    // Kop text: ~15% larger with wider letter spacing; both ease off at wide margins so the lines never wrap.
    // Signature room: two extra text lines (font × line-height 1.25, pt → mm) between the role and the name.
    $sigSpace += 2 * 6.8 * $k * $g * 1.25 * 0.3528;
    $kk = $k * max(.95, 1.15 - $tight * .025);
    $ls = max(.3, 1 - $tight * .09);
    $pdf = $pdf ?? true;
    // DomPDF reads the font from disk; the browser preview loads it over HTTP.
    $fontBase = $pdf ? str_replace('\\', '/', public_path('fonts/pagella')) : asset('fonts/pagella');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $r['student']['name'] }} — English Proficiency Progress Report</title>
<style>
    @font-face { font-family: 'Pagella'; font-weight: normal; font-style: normal; src: url('{{ $fontBase }}/TeXGyrePagella-regular.ttf') format('truetype'); }
    @font-face { font-family: 'Pagella'; font-weight: bold; font-style: normal; src: url('{{ $fontBase }}/TeXGyrePagella-bold.ttf') format('truetype'); }
    @page { margin: {{ $m }}mm; size: {{ $pageW }}mm {{ $pageH }}mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Pagella', 'Book Antiqua', Palatino, serif; font-size: {{ 7.4 * $k * $g }}pt; color: #111827; line-height: 1.25; }
    @if (! $pdf)
        html { background: #e5e7eb; }
        body { padding: 0; }
        .sheet { width: {{ $pageW }}mm; min-height: {{ $pageH }}mm; padding: {{ $m }}mm; margin: 0 auto; background: #fff; position: relative; overflow: hidden; }
    @else
        .sheet { position: relative; }
    @endif
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; padding: 0; }
    .strip { height: 2mm; background: {{ $a }}; }
    .strip-bottom { height: 1.6mm; background: {{ $p }}; margin-top: {{ $gap * .7 }}mm; }
    .kop { background: {{ $p }}; color: #fff; }
    .kop td { vertical-align: middle; padding: {{ 1.6 * $k }}mm 2.5mm; }
    .logo { width: 19mm; text-align: center; }
    .logo img { max-width: {{ 16 * $k }}mm; max-height: {{ 16 * $k }}mm; }
    .kop .center { text-align: center; }
    /* Kop text runs ~15% larger with wider letter spacing than the body. */
    .kop .extra { font-size: {{ 6.5 * $kk }}pt; letter-spacing: {{ .9 * $ls }}pt; }
    .kop .school { font-weight: bold; font-size: {{ $r['fs']['school'] * .93 * $kk }}pt; letter-spacing: {{ 1.1 * $ls }}pt; line-height: 1.15; }
    .kop .collab { font-size: {{ 7 * $kk }}pt; letter-spacing: {{ .6 * $ls }}pt; margin-top: .4mm; }
    .kop .collab b { color: {{ $a }}; letter-spacing: {{ 1 * $ls }}pt; }
    .ng { width: 34mm; text-align: center; }
    .ng div { background: #fff; border-radius: 1.5mm; padding: 1mm 1.5mm; }
    .ng img { width: 100%; }
    .kop .title { font-size: {{ 10 * $kk }}pt; font-weight: bold; letter-spacing: {{ 1.3 * $ls }}pt; margin-top: .8mm; }
    .kop .subtitle { font-size: {{ 6.5 * $kk }}pt; letter-spacing: {{ .6 * $ls }}pt; }
    @if ($white)
        /* White kop: text in the theme colours, a primary rule underneath, no white box behind the NatGeo logo.
           NATIONAL GEOGRAPHIC LEARNING is a fixed dark blue whatever the theme (gold is unreadable on white). */
        .kop { background: #fff; color: {{ $p }}; border-bottom: .7mm solid {{ $p }}; }
        .kop .collab b { color: #0B2E6B; }
        .kop .extra, .kop .subtitle { color: #374151; }
        .ng div { background: none; padding: 0; }
    @endif
    .block { margin-top: {{ $gap }}mm; }
    /* Section titles: highlighted bar in the primary colour. */
    .h { font-size: {{ (8.4 - $tight * .12) * $k }}pt; font-weight: bold; color: #fff; background: {{ $p }}; letter-spacing: .5pt; border-left: 1.2mm solid {{ $a }}; border-radius: .8mm; padding: {{ .55 * $k }}mm 2mm; margin-bottom: {{ 1.1 * $k }}mm; }
    .info td { padding: {{ .4 * $k }}mm 1.2mm; border-bottom: .2mm solid #e2e8f0; }
    .info .lbl { color: #4b5563; width: 29mm; font-size: {{ 6.8 * $k * $g }}pt; }
    .info .val { font-weight: bold; font-size: {{ 7.8 * $k * $g }}pt; }
    .info .val.name { font-size: {{ $r['fs']['name'] * .9 * $k * $g }}pt; }
    .overall { text-align: center; border-radius: 2mm; padding: {{ 1.3 * $k }}mm 1.5mm; }
    .overall .cap { font-size: {{ 6.5 * $k }}pt; font-weight: bold; letter-spacing: .5pt; }
    .overall .code { font-size: {{ 20 * $k }}pt; font-weight: bold; line-height: 1.05; }
    .overall .lname { font-size: {{ 6.8 * $k }}pt; }
    .overall .score { font-size: {{ 7.8 * $k }}pt; font-weight: bold; margin-top: .5mm; }
    .map { table-layout: fixed; }
    .map td { text-align: center; padding: 0 .5mm; }
    .map .cam { font-size: {{ 5.6 * $k }}pt; color: #4b5563; vertical-align: bottom; padding-bottom: .5mm; }
    .map .box { border-radius: 1.3mm; padding: {{ .8 * $k }}mm .4mm; font-size: {{ 8.2 * $k }}pt; font-weight: bold; }
    .map .box small { display: block; font-size: {{ 5.6 * $k }}pt; font-weight: normal; }
    .map .box.dim { opacity: .45; }
    .map .box.cur { border: .55mm solid #111827; }
    .map .mark { font-size: {{ 5.6 * $k }}pt; font-weight: bold; padding-top: .6mm; white-space: nowrap; }
    .tri { font-family: 'DejaVu Sans', sans-serif; } /* ▲ is not in Pagella */
    .map .subs { padding-top: .6mm; white-space: nowrap; }
    .map .sub { display: inline-block; font-size: {{ 5.6 * $k }}pt; color: #4b5563; padding: .2mm .7mm; border-radius: .8mm; border: .2mm solid transparent; }
    .map .sub.on { font-weight: bold; border-color: #111827; }
    .map.grey .cam, .map.grey .sub { color: #9ca3af; }
    .h.map-title { letter-spacing: .2pt; }
    .skills th, .cando th { font-size: {{ 6.4 * $k * $g }}pt; color: #4b5563; text-align: left; padding: .6mm 1.2mm; border-bottom: .3mm solid #cbd5e1; }
    .skills td { padding: {{ 1 * $k }}mm 1.2mm; border-bottom: .2mm solid #e2e8f0; vertical-align: middle; font-size: {{ 7.6 * $k * $g }}pt; }
    .skills .total td { font-weight: bold; background: #eef0f3; border-top: .4mm solid {{ $p }}; border-bottom: none; }
    .badge { display: inline-block; border-radius: 3mm; padding: .3mm 1.8mm; font-size: {{ 6.8 * $k * $g }}pt; font-weight: bold; min-width: 9mm; text-align: center; }
    /* F4 runs larger type, so equal text columns need a slightly tighter table there to stay on one page. */
    .cando td { padding: {{ ($paper === 'f4' ? .3 : .5) * $k }}mm 1.2mm; border-bottom: .2mm solid #e2e8f0; font-size: {{ ($paper === 'f4' ? 6.4 : 6.6) * $k * $g }}pt; line-height: {{ $paper === 'f4' ? 1.15 : 1.2 }}; }
    .cando .sk { width: 21mm; font-weight: bold; font-size: {{ 7.2 * $k * $g }}pt; }
    .comment { border: .3mm solid #cbd5e1; border-left: 1.1mm solid {{ $a }}; border-radius: 1.3mm; padding: {{ 1.1 * $k }}mm 2.5mm; font-size: {{ $r['fs']['comment'] * .9 * $k * $g }}pt; line-height: 1.3; }
    .sign td { text-align: center; font-size: {{ 6.8 * $k * $g }}pt; padding: 0 1.2mm; }
    .sign .role { color: #4b5563; }
    .sign .space { height: {{ $sigSpace }}mm; }
    .sign .who { font-weight: bold; border-top: .3mm solid #111827; padding-top: .6mm; font-size: {{ 7.2 * $k * $g }}pt; }
    .sign .place { color: #111827; padding-bottom: 1mm; }
    .draft { position: absolute; top: {{ $pageH * .36 }}mm; left: 0; width: 100%; text-align: center; font-size: 95pt; font-weight: bold; color: rgba(180, 35, 24, .10); transform: rotate(-30deg); letter-spacing: 6mm; }
    .warn { background: #FFF4E5; color: #9A5B00; border: .3mm solid #9A5B00; padding: 1.5mm 2mm; border-radius: 1.5mm; margin-bottom: 2mm; font-size: 8pt; }
</style>
</head>
<body>
<div class="sheet">
    @foreach ($r['warnings'] as $w)
        <div class="warn">⚠ {{ $w }}</div>
    @endforeach

    @if ($r['draft'] && ! $r['sample'])
        <div class="draft">DRAFT</div>
    @endif

    <div class="strip"></div>

    {{-- 2. Kop --}}
    <table class="kop">
        <tr>
            <td class="logo">@if ($r['logos']['school'])<img src="{{ $r['logos']['school'] }}" alt="">@endif</td>
            <td class="center">
                @if ($r['school']['extra_line'])<div class="extra">{{ $r['school']['extra_line'] }}</div>@endif
                <div class="school">{{ $r['school']['name'] }}</div>
                <div class="collab">In Collaboration with <b>NATIONAL GEOGRAPHIC LEARNING</b></div>
                <div class="title">{{ $r['title'] }}</div>
                <div class="subtitle">{{ $r['subtitle'] }}</div>
            </td>
            <td class="ng"><div><img src="{{ $r['logos']['natgeo'] }}" alt="National Geographic Learning"></div></td>
        </tr>
    </table>

    {{-- 3. Student information --}}
    <div class="block">
        <div class="h">STUDENT INFORMATION</div>
        <table class="info">
            <tr>
                <td class="lbl">Student Name</td><td class="val name">{{ $r['student']['name'] }}</td>
                <td class="lbl">NIPD</td><td class="val">{{ $r['student']['nipd'] }}</td>
            </tr>
            <tr>
                <td class="lbl">Class</td><td class="val">{{ $r['student']['class'] }}</td>
                <td class="lbl">NISN</td><td class="val">{{ $r['student']['nisn'] ?: '–' }}</td>
            </tr>
            <tr>
                <td class="lbl">Homeroom Teacher</td><td class="val">{{ $r['teachers']['homeroom'] ?: '–' }}</td>
                <td class="lbl">Semester</td><td class="val">{{ $r['term']['label'] }}</td>
            </tr>
        </table>
    </div>

    {{-- 4–5. Grade 6 only: National Geographic level card + CEFR level map, for the first and the second placement test.
         The second test has no score yet: it is drawn all grey with no level marked. The teacher total is in the skills table. --}}
    @if ($s['level_map'])
    @foreach (['FIRST' => false, 'SECOND' => true] as $test => $grey)
    <div class="block" @if ($grey) style="margin-top: {{ $gap * .6 }}mm;" @endif>
        <table>
            <tr>
                <td style="width: 36mm; padding-right: 3mm;">
                    @if (! $grey && ($c = $r['natgeo_card']))
                        <div class="overall" style="background: {{ $c['bg'] }}; color: {{ $c['fg'] }};">
                            <div class="cap">CEFR LEVEL</div>
                            <div class="code" @if (mb_strlen($c['sub']) > 4) style="font-size: {{ 16 * $k }}pt;" @endif>{{ $c['sub'] }}</div>
                            <div class="score">{{ $c['name'] }}</div>
                        </div>
                    @else
                        <div class="overall" style="background: #e5e7eb; color: {{ $grey ? '#9ca3af' : '#4b5563' }};">
                            <div class="cap">CEFR LEVEL</div>
                            <div class="code">–</div>
                            <div class="score">{!! $grey ? '&nbsp;' : 'Belum diisi' !!}</div>
                        </div>
                    @endif
                </td>
                    <td>
                        <div class="h map-title">{{ $test }} ONLINE PLACEMENT TEST ALIGNED WITH THE CEFR LEVEL MAP</div>
                        <table class="map {{ $grey ? 'grey' : '' }}">
                            @if ($s['cambridge'])
                                <tr>@foreach ($r['levels'] as $l)<td class="cam">{{ $l['cambridge'] }}</td>@endforeach</tr>
                            @endif
                            <tr>
                                @foreach ($r['levels'] as $l)
                                    <td>
                                        <div class="box {{ ! $grey && $l['current'] ? 'cur' : '' }}" style="background: {{ $grey ? '#e5e7eb' : $l['bg'] }}; color: {{ $grey ? '#9ca3af' : $l['fg'] }};">
                                            {{ $l['level'] }}<small>{{ $l['short_name'] }}</small>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                            {{-- National Geographic sub-levels under each category; the student's one is marked --}}
                            <tr>
                                @foreach ($r['levels'] as $l)
                                    <td class="subs">
                                        @foreach ($l['subs'] as $sub)
                                            @php $on = ! $grey && $sub['current']; @endphp
                                            <span class="sub {{ $on ? 'on' : '' }}" @if ($on) style="background: {{ $l['bg'] }}; color: {{ $l['fg'] }};" @endif>{{ $sub['label'] }}</span>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                            @unless ($grey)
                                <tr>
                                    @foreach ($r['levels'] as $l)
                                        <td class="mark">@if ($l['current'])<span class="tri">▲</span> CURRENT LEVEL: {{ $r['natgeo'] }} @endif</td>
                                    @endforeach
                                </tr>
                            @endunless
                        </table>
                    </td>
            </tr>
        </table>
    </div>
    @endforeach
    @endif

    {{-- 6–7. Skill assessment + line chart --}}
    <div class="block">
        <table>
            <tr>
                <td style="padding-right: {{ $r['chart'] ? '4mm' : '0' }}; {{ $r['chart'] ? 'width: 50%;' : '' }}">
                    <div class="h">SKILL ASSESSMENT BY TEACHER</div>
                    <table class="skills">
                        <tr>
                            <th>Skill</th><th style="text-align:right">Score</th>
                        </tr>
                        @foreach ($r['skills'] as $sk)
                            <tr>
                                <td style="font-weight:bold">{{ $sk['label'] }}</td>
                                <td style="text-align:right">{{ $sk['score'] }} / {{ $sk['max'] }}</td>
                            </tr>
                        @endforeach
                        <tr class="total">
                            <td>TOTAL</td><td style="text-align:right">{{ $r['overall']['total'] }} / {{ $r['overall']['max'] }}</td>
                        </tr>
                    </table>
                </td>
                @if ($r['chart'])
                    {{-- Same width as the skills table; the chart is drawn 480×240 px (2:1). --}}
                    <td style="width: 50%; text-align: center;">
                        <div class="h">SKILL PROFILE</div>
                        <img src="{{ $r['chart'] }}" alt="Skill profile" style="width: {{ $paper === 'f4' ? 88 : 78 }}mm; height: {{ $paper === 'f4' ? 44 : 39 }}mm;">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    {{-- 8. Can-do & next steps --}}
    @if ($s['can_do'])
        <div class="block">
            <div class="h">WHAT THE STUDENT CAN DO  &amp;  NEXT STEPS</div>
            <table class="cando">
                {{-- Both text columns get half of what the 21mm Skill column and the cell padding (3 × 2.4mm) leave. --}}
                @php
                    $half = ($pageW - 2 * $m - 21 - 3 * 2.4) / 2;
                @endphp
                <tr><th>Skill</th><th style="width: {{ $half }}mm">What the student can do now</th><th style="width: {{ $half }}mm">Next step to grow</th></tr>
                @foreach ($r['skills'] as $sk)
                    <tr>
                        <td class="sk">{{ $sk['label'] }}<br><span class="badge" style="margin-top:.6mm; background: {{ $sk['bg'] }}; color: {{ $sk['fg'] }};">{{ $sk['level'] }}</span></td>
                        <td>{{ $sk['can_do'] }}</td>
                        <td>{{ $sk['next_step'] }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    {{-- 9. Comment --}}
    <div class="block">
        <div class="h">TEACHER'S COMMENT</div>
        <div class="comment">{{ $r['comment'] }}</div>
    </div>

    {{-- 10. Signatures --}}
    {{-- Place & date sit centred over the principal's column (the last column when no principal is printed). --}}
    @php
        $placeAt = collect($r['signatures'])->search(fn ($sig) => ($sig['role'] ?? null) === 'principal');
        $placeAt = $placeAt === false ? count($r['signatures']) - 1 : $placeAt;
    @endphp
    <div class="block">
        <table class="sign">
            <tr>
                @foreach ($r['signatures'] as $i => $sig)
                    <td style="width: {{ 100 / max(1, count($r['signatures'])) }}%">
                        <div class="place">@if ($i === $placeAt){{ $r['place_date'] }}@else&nbsp;@endif</div>
                        <div class="role">{{ $sig['label'] }}</div>
                        <div class="space"></div>
                        <div class="who">{{ $sig['name'] ?: '(.................................)' }}</div>
                        @if ($sig['id_line'])<div class="role">{{ $sig['id_line'] }}</div>@endif
                    </td>
                @endforeach
            </tr>
        </table>
    </div>

    <div class="strip-bottom"></div>
</div>
</body>
</html>
