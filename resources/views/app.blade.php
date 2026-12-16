<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="light dark">
        <title>{{ config('app.name') }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/main.jsx'])
    </head>
    <body>
        <!--
        THESIS: Results are listings, not cards: every match is a numbered line with title, channel, numbers and a one-line blurb at newsprint density. Refuses the white SaaS dashboard of floating cards.
        OWN-WORLD: Newsprint grey ground, near-black ink, 1px hairline rules and heavy 3px ink rules; spot-yellow pick boxes; library keyed in ink blue, YouTube in ink green; Archivo condensed for listings, normal width for prose; tabular score numerals.
        STORY: Paste a transcript, watch three steps print, read the brief, then scan two equal listing blocks and open what matters.
        FIRST VIEWPORT: Masthead rule and tabs; left, the submission slip (title, transcript, file drop, black Run button); right, recent analyses as dated listings.
        FORM: TV listings page, candidate 5 of 7, seed a52b4e05.
        FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
        -->
        <div id="root"></div>
    </body>
</html>
