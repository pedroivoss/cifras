@php
    $m = $options['margin'];
    $bottom = max($m, 14);
    $first = true;
    $songCount = count(array_filter($entries, fn ($e) => $e['kind'] === 'song'));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: {{ $m }}mm {{ $m }}mm {{ $bottom }}mm {{ $m }}mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 10pt; margin: 0; }
        .page-break { page-break-before: always; }
        .cover { text-align: center; padding-top: 38%; }
        .cover h1 { font-size: 26pt; margin: 0 0 8pt; }
        .cover .meta { font-size: 12pt; color: #4b5563; }
        .cover .desc { font-size: 10pt; color: #6b7280; margin-top: 14pt; }
        .mass-cover { text-align: center; }
        .mass-cover h1 { font-family: 'DejaVu Serif', serif; font-size: 26pt; margin: 0 0 14pt; text-align: left; }
        .mass-cover img { max-width: 100%; max-height: {{ $options['orientation'] === 'landscape' ? 300 : 520 }}pt; }
        .mass-cover .quote { font-family: 'DejaVu Serif', serif; font-size: 15pt; font-weight: bold; font-style: italic; margin-top: 14pt; }
        .text-head { font-size: 17pt; font-weight: bold; color: #374151; margin: 0 0 10pt; page-break-after: avoid; }
        .text-body { font-size: 11pt; color: #4b5563; line-height: 1.6; text-align: justify; }
        .text-body p { margin: 0 0 8pt; }
        .toc h2 { font-size: 15pt; margin: 0 0 10pt; }
        .toc table { width: 100%; border-collapse: collapse; font-size: 10.5pt; }
        .toc td { padding: 3pt 0; border-bottom: 0.5pt solid #e5e7eb; }
        .toc .n { width: 22pt; color: #6b7280; }
        .toc .k { width: 90pt; text-align: right; font-weight: bold; color: #D97757; }
        .song-head { border-bottom: 1pt solid #d1d5db; padding-bottom: 4pt; margin-bottom: 8pt; page-break-after: avoid; }
        .song-head h2 { font-size: 14pt; margin: 0; }
        .song-head h2 .num { color: #6b7280; }
        .song-head .sub { font-size: 9.5pt; color: #4b5563; margin-top: 2pt; }
        .song-head .key { font-weight: bold; color: #111827; }
        .notes { font-size: 9pt; color: #92400e; background: #fffbeb; padding: 4pt 6pt; margin-bottom: 8pt; }
        .flow-gap { height: 18pt; }
        .sheet { font-family: 'DejaVu Sans Mono', monospace; line-height: 1.32; }
        .blk { page-break-inside: avoid; }
        .ln { white-space: pre; }
        .wrap .ln { white-space: pre-wrap; }
        .ln-chords { font-weight: bold; color: #D97757; }
        .ln-section { font-family: 'DejaVu Sans', sans-serif; font-weight: bold; color: #6b7280; font-size: 0.85em; text-transform: uppercase; margin-top: 4pt; page-break-after: avoid; }
        .ln-tab { color: #4b5563; }
    </style>
</head>
<body>
    @if ($options['cover'] && $playlist && $playlist->hasCustomCover())
        @php($coverStyle = $playlist->coverStyle())
        <div class="mass-cover">
            <h1 style="{{ \App\Support\CoverStyle::css($coverStyle, 'title', pdf: true) }}">{{ $playlist->coverHeading() }}</h1>
            @if ($image = $playlist->coverImageDataUri())<img src="{{ $image }}" alt="">@endif
            @if ($playlist->cover_quote)<div class="quote" style="{{ \App\Support\CoverStyle::css($coverStyle, 'quote', pdf: true) }}">{!! nl2br(e($playlist->cover_quote)) !!}</div>@endif
        </div>
        @php($first = false)
    @elseif ($options['cover'] && $playlist)
        <div class="cover">
            <h1>{{ $playlist->name }}</h1>
            <div class="meta">
                {{ $songCount }} {{ $songCount === 1 ? 'música' : 'músicas' }}@if ($playlist->event_date) · {{ $playlist->event_date->format('d/m/Y') }}@endif
            </div>
            @if ($playlist->description)<div class="desc">{{ $playlist->description }}</div>@endif
        </div>
        @php($first = false)
    @endif

    @if ($options['toc'] && $playlist)
        <div class="toc {{ $first ? '' : 'page-break' }}">
            <h2>Sumário</h2>
            <table>
                @foreach ($entries as $entry)
                    @if ($entry['kind'] === 'text')
                        <tr><td class="n"></td><td colspan="2" style="color:#4b5563;font-style:italic">{{ $entry['title'] }}</td></tr>
                        @continue
                    @endif
                    <tr>
                        <td class="n">{{ $entry['number'] }}.</td>
                        <td>{{ $entry['song']->title }}@if ($entry['song']->artist) <span style="color:#6b7280">— {{ $entry['song']->artist }}</span>@endif</td>
                        <td class="k">{{ $entry['sounding_key'] ?? $entry['key'] }}@if ($entry['capo']) <span style="color:#6b7280;font-weight:normal">(capo {{ $entry['capo'] }})</span>@endif</td>
                    </tr>
                @endforeach
            </table>
        </div>
        @php($first = false)
    @endif

    @foreach ($entries as $entry)
        @if (! $first && $options['page_break'])
            <div class="page-break"></div>
        @elseif (! $first)
            <div class="flow-gap"></div>
        @endif
        @php($first = false)

        @if ($entry['kind'] === 'text')
            <div class="text">
                @if ($entry['title'] !== '')<div class="text-head">{{ $entry['title'] }}</div>@endif
                @if ($options['notes'] && $entry['notes'])<div class="notes">{{ implode(' · ', $entry['notes']) }}</div>@endif
                <div class="text-body">{{ $entry['html'] }}</div>
            </div>
            @continue
        @endif

        <div class="song">
            <div class="song-head">
                <h2>@if ($entry['number'])<span class="num">{{ $entry['number'] }}.</span> @endif{{ $entry['song']->title }}@if ($entry['version_label']) <span class="num">({{ $entry['version_label'] }})</span>@endif</h2>
                <div class="sub">
                    {{ collect([
                        $entry['song']->artist,
                        $entry['key'] ? 'Tom: '.$entry['key'] : null,
                        $entry['capo'] ? 'Capo na '.$entry['capo'].'ª casa'.($entry['sounding_key'] ? ' (soa em '.$entry['sounding_key'].')' : '') : null,
                    ])->filter()->join(' · ') }}
                </div>
            </div>
            @if ($options['notes'] && $entry['notes'])
                <div class="notes">{{ implode(' · ', $entry['notes']) }}</div>
            @endif
            <div class="sheet {{ $entry['wrap'] ? 'wrap' : '' }}" style="font-size: {{ $entry['font_size'] }}pt">
                @foreach ($entry['blocks'] as $block)
                    <div class="blk">@foreach ($block as $line)<div class="ln ln-{{ $line['type'] }}">{{ $line['text'] === '' ? "\u{00A0}" : $line['text'] }}</div>@endforeach</div>
                @endforeach
            </div>
        </div>
    @endforeach
</body>
</html>
