{{--
    Styling is inline for the same reason as the data browser: the asset pipeline is not built in
    this project, so a page that depended on Vite would only work while `npm run dev` happened to
    be running.

    The palette is the German flag, and it is used under one rule that comes from measuring it:

        gold only ever on black, red only ever on white

    Gold on white is a contrast ratio of 1.35 and unreadable; red on black is 2.85 and fails as
    well. Giving gold a structural place - the bar under the logo, the footer headings, the marker
    on the current page - keeps it off white surfaces by construction. It also keeps the page from
    drifting into black-white-red, because gold is load-bearing rather than decorative.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('site.brand_claim') }} · DDHF</title>
@isset($description)
    <meta name="description" content="{{ $description }}">
@endisset
    <link rel="alternate" hreflang="de" href="{{ \App\Support\SiteUrl::alternate('de') }}">
    <link rel="alternate" hreflang="en" href="{{ \App\Support\SiteUrl::alternate('en') }}">
@if (isset($json) && config('site.indexable')){{--
    The same page as JSON, where there is one. Only while the site wants to be found: until then
    the address answers 404, and a link to it would be a link to nothing.

    At the start of the line and with the comment attached, so that neither leaves a blank line or
    its indentation in the head. --}}
    <link rel="alternate" type="application/json" href="{{ $json }}">
@endif
@if (!config('site.indexable') || View::hasSection('noindex')){{--
    On every page while the site is not meant to be found, next to the X-Robots-Tag header. Once it
    is, only on a page that asks for it with @section('noindex') - the person search, which answers
    to a name and has no business in an index whatever the switch says. --}}
    <meta name="robots" content="noindex,follow">
@endif
    <link rel="icon" href="{{ \App\Support\VersionedAsset::url('img/ddhf-signet.svg') }}" type="image/svg+xml">
    <style>
        :root {
            --bg: #f7f6f4;
            --panel: #ffffff;
            --ink: #1a1a1a;
            --muted: #5f5f5c;
            --line: #dedcd6;
            --accent: #cc1d1b;       /* 5.59 on white */
            --accent-soft: #fdf0ef;
            --tint: #edebe7;         /* a grey for asides; --muted is 5.38 on it, --accent 4.69 */
            --up: #1a7f37;           /* 5.08 on white, 4.57 on --accent-soft */
            --down: #b42318;         /* 6.57 on white, 5.91 on --accent-soft */
            --gold: #ffdd00;         /* only ever on --dark */
            --dark: #1a1a1a;
            --on-dark: #ffffff;
            --on-dark-muted: #c9c9c4; /* 10.47 on --dark */
            --shadow: 0 1px 2px rgba(0, 0, 0, .06);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #141414;
                --panel: #1e1e1e;
                --ink: #ededed;
                --muted: #a3a29d;
                --line: #333330;
                --accent: #e8524f;   /* 5.05 on #141414; the theme red is 3.30 and fails */
                --accent-soft: #2a1a1a;
                --tint: #1c1c1b;     /* --muted 6.67 on it, --accent 4.67 */
                --up: #4cc06f;       /* 7.21 on --panel */
                --down: #f07070;     /* 5.76 on --panel */
                --shadow: none;
            }
        }

        /* Here rather than in the rule that uses it, so the words come from the language file. */
        :root { --new-tab: " {{ __('site.news.new_tab') }}"; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            /* At least as tall as the window, so a short page still has its footer at the bottom;
               main takes up the space that is left over. */
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        .wrap { max-width: 66rem; margin: 0 auto; padding: 0 1.25rem; }

        /* --- header -------------------------------------------------------- */

        /* The logo carries black, gold and red itself, so it needs a light plate in both colour
           schemes rather than being inverted. */
        .masthead { background: #ffffff; border-bottom: 3px solid var(--gold); }

        .masthead .wrap { display: flex; align-items: center; gap: 1rem; padding-block: .9rem; }

        .masthead img { height: 3.1rem; width: auto; max-width: 100%; }

        .masthead .claim {
            color: #5f5f5c;
            font-size: .82rem;
            border-left: 1px solid #dedcd6;
            padding-left: 1rem;
        }

        @media (max-width: 34rem) {
            .masthead .claim { display: none; }
        }

        nav.main { background: var(--dark); }

        nav.main .wrap { display: flex; flex-wrap: wrap; align-items: center; gap: .1rem; padding-inline: 1.05rem; }

        nav.main .pages { display: flex; flex-wrap: wrap; gap: .1rem; }

        nav.main a {
            color: var(--on-dark-muted);
            text-decoration: none;
            padding: .7rem .8rem;
            font-size: .92rem;
            border-bottom: 3px solid transparent;
        }

        nav.main a:hover { color: var(--on-dark); }

        nav.main a[aria-current="page"] {
            color: var(--gold);
            border-bottom-color: var(--gold);
            font-weight: 600;
        }

        nav.main a:focus-visible { outline: 2px solid var(--gold); outline-offset: -2px; }

        /* Pushed to the far end, so it reads as a setting rather than a fourth page. */
        nav.main a.lang { margin-left: auto; font-size: .84rem; letter-spacing: .02em; }
        nav.main a.lang::before { content: "◍ "; opacity: .6; }

        /* The burger. Only ever shown by the script below and only on a narrow screen - without a
           script the menu stays the row of links it always was, wrapping where it has to. */
        nav.main .burger { display: none; }

        @media (max-width: 47.99rem) {
            /* Language on the left, the burger on the right, the pages folded away underneath. */
            nav.main.has-burger a.lang { order: 1; margin-left: 0; }

            nav.main.has-burger .burger {
                order: 2;
                margin-left: auto;
                display: inline-flex;
                flex-direction: column;
                justify-content: center;
                gap: 5px;
                width: 2.75rem;
                height: 2.75rem;
                padding: 0 .6rem;
                background: none;
                border: 0;
                cursor: pointer;
            }

            nav.main.has-burger .burger span {
                display: block;
                height: 2px;
                background: var(--on-dark);
                border-radius: 1px;
                transition: transform .15s ease, opacity .15s ease;
            }

            nav.main.has-burger .burger:hover span { background: var(--gold); }
            nav.main.has-burger .burger:focus-visible { outline: 2px solid var(--gold); outline-offset: -2px; }

            /* Open, the three bars turn into a cross. */
            nav.main.is-open .burger span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
            nav.main.is-open .burger span:nth-child(2) { opacity: 0; }
            nav.main.is-open .burger span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

            nav.main.has-burger .pages {
                order: 3;
                flex-basis: 100%;
                flex-direction: column;
                gap: 0;
                display: none;
                border-top: 1px solid #333330;
                padding-bottom: .4rem;
            }

            nav.main.is-open .pages { display: flex; }

            /* Stacked, the marker for the current page moves from underneath to the left edge. */
            nav.main.has-burger .pages a { border-bottom: 0; border-left: 3px solid transparent; padding: .65rem .8rem; }
            nav.main.has-burger .pages a[aria-current="page"] { border-left-color: var(--gold); }
        }

        @media (prefers-reduced-motion: reduce) {
            nav.main .burger span { transition: none; }
        }

        /* --- content ------------------------------------------------------- */

        main { padding: 2rem 0 4rem; flex: 1 0 auto; }

        h1 { font-size: 1.6rem; margin: 0 0 .3rem; font-weight: 650; letter-spacing: -.01em; }
        h2 { font-size: 1.1rem; margin: 0; font-weight: 650; }
        .lede { color: var(--muted); font-size: .9rem; margin: 0 0 1.6rem; }

        a { color: var(--accent); }
        a:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        .panel {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 10px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .panel + .panel,
        .panel + form.controls,
        .panel + .note { margin-top: 1.4rem; }

        .panel-head {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: .5rem;
            padding: .9rem 1.1rem;
            border-bottom: 1px solid var(--line);
        }

        .panel-head .more { font-size: .85rem; text-decoration: none; }
        .panel-head .more:hover { text-decoration: underline; }

        /* --- tables -------------------------------------------------------- */

        .table-wrap { overflow-x: auto; }

        table { border-collapse: collapse; width: 100%; font-size: .92rem; }

        thead th {
            text-align: left;
            padding: .5rem .9rem;
            border-bottom: 1px solid var(--line);
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--muted);
            white-space: nowrap;
        }

        /* The sortable state is set by script, so a page without one shows no affordance it
           cannot honour. */
        thead th.sortable { cursor: pointer; user-select: none; }
        thead th.sortable:hover { color: var(--accent); }
        thead th.sortable:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; }
        thead th.sortable::after { content: " ⇅"; opacity: .35; font-size: .9em; }
        thead th[aria-sort="ascending"]::after { content: " ↑"; opacity: 1; }
        thead th[aria-sort="descending"]::after { content: " ↓"; opacity: 1; }
        thead th[aria-sort]:not([aria-sort="none"]) { color: var(--accent); }

        tbody td { padding: .5rem .9rem; border-bottom: 1px solid var(--line); }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr:hover { background: var(--accent-soft); }

        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        td.rank { width: 3rem; font-variant-numeric: tabular-nums; color: var(--muted); }
        td.points { font-weight: 650; font-variant-numeric: tabular-nums; }

        /* Places moved since the step before. Arrow and number always, so the colour is never the
           only thing saying which way. */
        td.change { width: 3.5rem; white-space: nowrap; font-size: .88rem; font-variant-numeric: tabular-nums; }
        .change .up { color: var(--up); font-weight: 650; }
        .change .down { color: var(--down); font-weight: 650; }
        .change .same { color: var(--muted); }
        .change .new {
            display: inline-block; padding: 0 .4rem; border: 1px solid var(--line); border-radius: 999px;
            font-size: .75rem; color: var(--muted); text-transform: uppercase; letter-spacing: .03em;
        }
        .visually-hidden {
            position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden;
            clip: rect(0 0 0 0); white-space: nowrap; border: 0;
        }

        .empty { color: var(--muted); }
        .anon { color: var(--muted); font-style: italic; }

        /* --- a fencer's results, unfolded inside the standing --------------- */

        details.results > summary { cursor: pointer; font-size: .88rem; color: var(--accent); }
        details.results > summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        details.results .of-which { color: var(--muted); }

        table.result-list { margin: .5rem 0 .2rem; font-size: .88rem; }
        table.result-list td { padding: .3rem .9rem .3rem 0; border-bottom: 0; }

        /* Which results the total is made of, without having to add the numbers up: the ones that
           count are on top, the rest are greyed and set below a rule. The last column says the
           same in words, because colour alone is not a signal everybody receives. */
        table.result-list tr.not-counted { color: var(--muted); }
        table.result-list tr.not-counted a { color: inherit; }
        table.result-list tr.cut td { border-top: 1px solid var(--line); padding-top: .75rem; }

        tbody tr a { text-decoration: none; }
        tbody tr a:hover { text-decoration: underline; }

        /* --- announcements ------------------------------------------------- */

        /* A list of headings that open in place - there is no page per announcement. */
        .news { list-style: none; margin: 0; padding: 0; }
        .news > li + li { border-top: 1px solid var(--line); }

        .news summary {
            cursor: pointer;
            padding: .8rem 1.1rem;
        }
        .news summary:hover { background: var(--accent-soft); }
        .news summary:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; }
        .news summary::marker { color: var(--accent); }

        .news .when { font-size: .82rem; color: var(--muted); font-variant-numeric: tabular-nums; margin-right: .6rem; }
        .news .headline { font-weight: 650; }

        .news .body { padding: 0 1.1rem 1rem 2.2rem; font-size: .95rem; }
        .news .body > :first-child { margin-top: 0; }
        .news .body > :last-child { margin-bottom: 0; }

        /* A link that opens a new tab says so: an arrow to see, and words for a screen reader in
           place of the arrow. Browsers without alternative text for generated content keep the
           first declaration and show the arrow alone. */
        .news .body a[target="_blank"]::after {
            content: "\00a0↗";
            content: "\00a0↗" / var(--new-tab);
            font-size: .85em;
        }

        /* The front page's newest few, set as a grey aside rather than a panel so it does not read
           as one more table - and without red, which here would look like an alarm. Only the links
           in a text keep the accent, as links do everywhere. */
        .news-teaser {
            background: var(--tint);
            border-radius: 8px;
            margin: 0 0 2rem;
            padding: .7rem 0 .4rem;
        }

        .news-teaser-head {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: .3rem 1rem;
            padding: 0 1rem .3rem;
        }

        .news-teaser-head h2 {
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--muted);
        }

        .news-teaser-head a { font-size: .84rem; color: var(--ink); }
        .news-teaser-head a:hover { color: var(--muted); }
        .news-teaser-head a:focus-visible { outline-color: var(--ink); }

        .news-teaser .news > li + li { border-top-color: var(--line); }
        .news-teaser .news summary { padding: .45rem 1rem; }
        .news-teaser .news summary::marker { color: var(--muted); }
        .news-teaser .news summary:hover { background: transparent; }
        .news-teaser .news summary:hover .headline { text-decoration: underline; }
        .news-teaser .news summary:focus-visible { outline-color: var(--ink); }
        .news-teaser .news .headline { font-weight: 600; }
        .news-teaser .news .body { padding: .1rem 1rem .7rem 2.1rem; font-size: .92rem; }

        /* --- filters ------------------------------------------------------- */

        form.controls {
            display: flex;
            flex-wrap: wrap;
            gap: .7rem;
            align-items: flex-end;
            margin-bottom: 1.3rem;
        }

        .control { display: flex; flex-direction: column; gap: .25rem; }

        .control label {
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--muted);
        }

        select, input[type="search"] {
            font: inherit;
            font-size: .9rem;
            padding: .45rem .6rem;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: var(--panel);
            color: var(--ink);
            min-width: 10rem;
        }

        select:focus-visible, input:focus-visible { outline: 2px solid var(--accent); outline-offset: -1px; }

        .controls button {
            font: inherit;
            font-size: .9rem;
            padding: .45rem .9rem;
            border: 1px solid var(--accent);
            border-radius: 7px;
            background: var(--accent);
            color: #ffffff;
            cursor: pointer;
        }

        .controls .reset { font-size: .85rem; padding: .5rem 0; }

        .count { font-size: .82rem; color: var(--muted); margin: .8rem 0 0; }

        /* --- facts --------------------------------------------------------- */

        dl.facts {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(12rem, 1fr));
            gap: .2rem 1.4rem;
            margin: 0;
            padding: 1.1rem;
        }

        dl.facts div { padding: .3rem 0; }
        dl.facts dt { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
        dl.facts dd { margin: 0; font-size: .95rem; }

        /* --- scoring matrix ------------------------------------------------- */

        /* Placements down the side, field sizes across. The row headings stay put while the
           columns scroll sideways on a narrow screen. */
        table.matrix { font-size: .88rem; }
        table.matrix thead th.span { text-align: center; border-bottom: 0; padding-bottom: 0; }
        table.matrix thead th.corner { vertical-align: bottom; }
        table.matrix td, table.matrix thead th.num { padding: .4rem .7rem; }

        table.matrix tbody th {
            position: sticky;
            left: 0;
            z-index: 1;
            background: var(--panel);
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
            padding: .4rem .9rem;
            border-bottom: 1px solid var(--line);
            border-right: 1px solid var(--line);
        }
        table.matrix thead th.corner { position: sticky; left: 0; z-index: 2; background: var(--panel); border-right: 1px solid var(--line); }

        /* The place and the round side by side, the round in a fixed column so they line up. */
        table.matrix .place { display: inline-block; min-width: 3.6rem; font-variant-numeric: tabular-nums; }
        table.matrix .round { font-weight: 400; color: var(--muted); font-size: .84rem; }
        table.matrix tr.pools th .place { min-width: 0; }

        /* Red under dark text - the tint stays light enough that the ink keeps its contrast, and
           the rule about red only ever on white is not touched: nothing is written in red. */
        table.matrix td { background: color-mix(in srgb, var(--accent) calc(var(--heat, 0) * 28%), transparent); }
        table.matrix td.zero { color: var(--muted); }
        table.matrix tr.pools td, table.matrix tr.pools th { border-top: 2px solid var(--line); }
        table.matrix tbody tr:hover th { background: var(--accent-soft); }

        h2.used-in { margin-top: 2rem; font-size: .74rem; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); }
        ul.used-in { margin: .5rem 0 0; padding-left: 1.1rem; font-size: .92rem; columns: 2 16rem; }
        ul.used-in .threshold { color: var(--muted); }

        /* A tournament that counts on a decision of the federation, and a result given up. Quiet
           on purpose - a note to whoever looks closer, not a warning. */
        .decision { color: var(--muted); font-size: .84em; margin-left: .3em; cursor: help; }
        .withdrew { color: var(--muted); font-size: .84em; }

        .note {
            background: var(--accent-soft);
            border: 1px solid var(--line);
            border-left: 3px solid var(--accent);
            border-radius: 8px;
            padding: .8rem 1rem;
            font-size: .88rem;
            margin: 0 0 1.4rem;
        }

        /* --- footer -------------------------------------------------------- */

        footer.site {
            background: var(--dark);
            color: var(--on-dark-muted);
            border-top: 3px solid var(--gold);
            margin-top: 3rem;
            font-size: .9rem;
        }

        footer.site .wrap { padding-block: 2rem 1.4rem; }

        .foot-cols {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
            gap: 1.6rem;
        }

        footer.site h3 {
            color: var(--gold);
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .07em;
            margin: 0 0 .55rem;
        }

        footer.site p { margin: 0 0 .3rem; }
        footer.site a { color: var(--on-dark); }
        footer.site a:hover { color: var(--gold); }
        footer.site a:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }

        .social { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .2rem; padding: 0; list-style: none; }

        .social a {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border: 1px solid #4a4a46;
            border-radius: 999px;
            padding: .3rem .75rem;
            text-decoration: none;
            font-size: .84rem;
        }

        .social a:hover { border-color: var(--gold); }

        .foot-bottom {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem 1.2rem;
            justify-content: space-between;
            border-top: 1px solid #333330;
            margin-top: 1.6rem;
            padding-top: 1rem;
            font-size: .84rem;
        }

        .foot-bottom ul { display: flex; gap: 1.1rem; list-style: none; margin: 0; padding: 0; }
        .foot-bottom .version { font-variant-numeric: tabular-nums; }

        /* --- changelog ----------------------------------------------------- */

        .changelog { padding: .4rem 1.4rem 1.2rem; }
        .changelog h2 {
            font-size: 1.15rem;
            margin: 1.6rem 0 .2rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--line);
            font-variant-numeric: tabular-nums;
            scroll-margin-top: 1rem;
        }
        .changelog h2:first-child { border-top: 0; padding-top: .6rem; margin-top: 0; }
        .changelog h3 {
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted);
            margin: 1rem 0 .3rem;
        }
        .changelog ul { margin: 0; padding-left: 1.2rem; }
        .changelog li { margin: .15rem 0; }
        .changelog p { margin: .4rem 0; }
        .changelog code {
            font-size: .88em;
            background: var(--tint);
            padding: .05rem .3rem;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<header class="masthead">
    <div class="wrap">
        <a href="{{ $url('index') }}">
            {{-- The file's own size, which only fixes the ratio - CSS sets the height. With it the browser
                 keeps the space free before the file arrives. --}}
            <img src="{{ \App\Support\VersionedAsset::url('img/ddhf-logo.svg') }}"
                 width="1418" height="437"
                 alt="Deutscher Dachverband für historisches Fechten">
        </a>
        <span class="claim">{{ __('site.brand_claim') }}</span>
    </div>
</header>

<nav class="main" aria-label="{{ __('site.main_menu') }}">
    <div class="wrap">
        @php
            // Short names, so one loop serves both languages: the current page is site.standings
            // in German and site.en.standings in English, and both answer to "standings".
            $current = \App\Support\SiteUrl::currentShortName();
        @endphp
        {{-- Hidden until the script takes over the menu; see the burger in the style block. --}}
        <button class="burger" type="button" aria-controls="main-pages" aria-expanded="false"
                aria-label="{{ __('site.menu') }}" hidden>
            <span></span><span></span><span></span>
        </button>

        <div class="pages" id="main-pages">
            @foreach (['index', 'standings', 'tournaments', 'news', 'search'] as $name)
                <a href="{{ $url($name) }}"
                   @if ($current === $name) aria-current="page" @endif>{{ __('site.nav.' . $name) }}</a>
            @endforeach
        </div>

        {{-- The same page in the other language, not that language's front page. --}}
        <a class="lang"
           href="{{ \App\Support\SiteUrl::alternate() }}"
           hreflang="{{ \App\Support\SiteUrl::other() }}"
           lang="{{ \App\Support\SiteUrl::other() }}">{{ __('site.language.switch_to') }}</a>
    </div>
</nav>

<main>
    <div class="wrap">
        @yield('content')
    </div>
</main>

<footer class="site">
    <div class="wrap">
        <div class="foot-cols">
            <div>
                <h3>Deutscher Dachverband für historisches Fechten</h3>
                <p>DDHF e.&nbsp;V.</p>
                <p>Fuhlsbüttler Straße 472</p>
                <p>22309 Hamburg</p>
            </div>

            <div>
                <h3>{{ __('site.footer.membership') }}</h3>
                {{-- Unescaped because the sentence carries a link, and the only thing put into
                     it is the fixed markup below - nothing here comes from a request. --}}
                <p>{!! __('site.footer.membership_text', [
                        'link' => '<a href="https://ifhema.org/" rel="noopener">IFHEMA</a>',
                    ]) !!}</p>
            </div>

            <div>
                <h3>{{ __('site.footer.follow') }}</h3>
                <ul class="social">
                    <li><a href="https://www.facebook.com/DDHFeV/" rel="noopener me">Facebook</a></li>
                    <li><a href="https://twitter.com/ddhf_ev" rel="noopener me">X</a></li>
                    <li><a href="https://www.youtube.com/channel/UC9N3yXRjxtSa6mJ6ifoqDgQ" rel="noopener me">YouTube</a></li>
                    <li><a href="https://de.wikipedia.org/wiki/Deutscher_Dachverband_Historischer_Fechter" rel="noopener">Wikipedia</a></li>
                </ul>
            </div>
        </div>

        <div class="foot-bottom">
            <span>© {{ date('Y') }} Deutscher Dachverband für historisches Fechten e.&nbsp;V.</span>
            {{-- Read from CHANGELOG.md - see App\Support\Changelog. Left out rather than guessed
                 where the file names no release. --}}
            @php($version = \App\Support\Changelog::version())
            @if ($version)
                <span class="version">
                    {{ __('site.footer.version', ['version' => $version]) }}
                    · <a href="{{ $url('changelog') }}" lang="en">Changelog</a>
                </span>
            @endif
            <ul>
                <li><a href="https://ddhf.de/impressum">{{ __('site.footer.imprint') }}</a></li>
                <li><a href="https://ddhf.de/datenschutz">{{ __('site.footer.privacy') }}</a></li>
                <li><a href="https://ddhf.de/">ddhf.de</a></li>
            </ul>
        </div>
    </div>
</footer>

{{--
    All of this runs at the end of the body, after the tables exist. An earlier attempt put the
    search script next to the filter form, which sits above its table - getElementById returned
    null there and the listener was never attached, so the box did nothing at all.

    Everything here is an enhancement of a page that already works: the dropdowns submit a plain
    GET form on their own, and the tables are readable unsorted.
--}}
<script>
    // --- menu: a burger on narrow screens ----------------------------------------------------
    // The class is what folds the pages away, so without this script nothing is ever hidden.
    (function () {
        var nav = document.querySelector('nav.main');
        var button = nav && nav.querySelector('.burger');
        if (!button) return;

        button.hidden = false;
        nav.classList.add('has-burger');

        function setOpen(open) {
            nav.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        button.addEventListener('click', function () {
            setOpen(!nav.classList.contains('is-open'));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                button.focus();
            }
        });
    })();

    // --- announcements: open the one a link points at ---------------------------------------
    // A tournament scored on a decision links to its announcement by anchor. Arriving at a closed
    // heading would leave the reader to find the text themselves.
    (function () {
        function openTarget() {
            var id = decodeURIComponent(location.hash.slice(1));
            var target = id && document.getElementById(id);
            if (target && target.tagName === 'DETAILS') target.open = true;
        }

        openTarget();
        window.addEventListener('hashchange', openTarget);
    })();

    // --- filters: submit on change, so the button is only needed without a script -----------
    document.querySelectorAll('form.controls').forEach(function (form) {
        form.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () { form.submit(); });
        });

        var button = form.querySelector('button[type="submit"]');
        if (button) button.hidden = true;
    });

    // --- free text: narrows the rows already on screen ---------------------------------------
    document.querySelectorAll('[data-search]').forEach(function (input) {
        var table = document.getElementById(input.dataset.search);
        if (!table) return;

        input.addEventListener('input', function () {
            var needle = input.value.toLowerCase().trim();
            var shown = 0;

            table.tBodies[0].querySelectorAll('tr').forEach(function (row) {
                var hit = needle === '' || row.textContent.toLowerCase().indexOf(needle) !== -1;
                row.hidden = !hit;
                if (hit) shown++;
            });

            var counter = document.querySelector('[data-count="' + input.dataset.search + '"]');
            if (counter) counter.textContent = shown;
        });
    });

    // --- sorting -----------------------------------------------------------------------------
    // A cell may carry data-sort with the value to sort by, which is how "4tel Finale" sorts
    // after "4." and a date sorts by day rather than by the digits it starts with.
    function sortValue(cell) {
        if (!cell) return '';
        return cell.dataset.sort !== undefined ? cell.dataset.sort : cell.textContent;
    }

    document.querySelectorAll('table[data-sortable]').forEach(function (table) {
        var headers = table.querySelectorAll('thead th');

        headers.forEach(function (header, index) {
            if (header.classList.contains('nosort')) return;

            header.classList.add('sortable');
            header.setAttribute('role', 'button');
            header.setAttribute('tabindex', '0');
            header.setAttribute('aria-sort', 'none');

            function sort() {
                var body = table.tBodies[0];
                var rows = Array.prototype.slice.call(body.rows);
                var descending = header.getAttribute('aria-sort') === 'ascending';

                headers.forEach(function (other) {
                    if (!other.classList.contains('nosort')) other.setAttribute('aria-sort', 'none');
                });
                header.setAttribute('aria-sort', descending ? 'descending' : 'ascending');

                rows.sort(function (a, b) {
                    var x = sortValue(a.cells[index]);
                    var y = sortValue(b.cells[index]);
                    var nx = parseFloat(String(x).replace(',', '.'));
                    var ny = parseFloat(String(y).replace(',', '.'));
                    var result = (!isNaN(nx) && !isNaN(ny) && String(x).trim() !== '' && String(y).trim() !== '')
                        ? nx - ny
                        : String(x).trim().localeCompare(String(y).trim(), 'de');

                    return descending ? -result : result;
                });

                rows.forEach(function (row) { body.appendChild(row); });
            }

            header.addEventListener('click', sort);
            header.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    sort();
                }
            });
        });
    });
</script>

</body>
</html>
