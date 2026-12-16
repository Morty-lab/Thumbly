---
name: Transcript App
description: A private listings page that turns one transcript into a brief and two ranked blocks of related videos.
colors:
  newsprint: "#ecebe6"
  newsprint-shade: "#e2e1da"
  sheet: "#f7f6f2"
  ink: "#17171a"
  ink-mid: "#48473f"
  ink-faint: "#636158"
  hairline: "#b9b7ae"
  spot-yellow: "#ffd21f"
  library-blue: "#2346c8"
  youtube-green: "#0c6e51"
  press-red: "#a8201a"
  caution-umber: "#7a5100"
typography:
  nameplate:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2rem"
    fontWeight: 900
    lineHeight: 1
    letterSpacing: "-0.02em"
    fontVariation: "'wdth' 62"
  display:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 800
    lineHeight: 1.05
    letterSpacing: "-0.015em"
    fontVariation: "'wdth' 72"
  headline:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.01em"
    fontVariation: "'wdth' 72"
  section:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.01em"
    fontVariation: "'wdth' 72"
  title:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 700
    lineHeight: 1.375
    fontVariation: "'wdth' 72"
  rank-numeral:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 800
    lineHeight: 1
    fontFeature: "'tnum' 1, 'lnum' 1"
    fontVariation: "'wdth' 62"
  body:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.375
  prose:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.625
  meta:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "Archivo Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.6875rem"
    fontWeight: 600
    lineHeight: 1rem
    letterSpacing: "0.06em"
    fontVariation: "'wdth' 85"
rounded:
  none: "0px"
spacing:
  row-y: "12px"
  cell: "12px"
  slip: "20px"
  block-gap: "32px"
  gutter-phone: "16px"
  gutter: "24px"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.newsprint}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "0 16px"
    height: "40px"
  button-secondary:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0 16px"
    height: "40px"
  button-secondary-hover:
    backgroundColor: "{colors.newsprint-shade}"
  button-quiet:
    backgroundColor: "transparent"
    textColor: "{colors.ink-mid}"
    rounded: "{rounded.none}"
    padding: "0 10px"
    height: "40px"
  button-danger:
    backgroundColor: "transparent"
    textColor: "{colors.press-red}"
    rounded: "{rounded.none}"
    padding: "0 16px"
    height: "40px"
  button-danger-hover:
    backgroundColor: "{colors.press-red}"
    textColor: "{colors.newsprint}"
  input:
    backgroundColor: "{colors.sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0 12px"
    height: "40px"
  submission-slip:
    backgroundColor: "{colors.newsprint-shade}"
    rounded: "{rounded.none}"
    padding: "{spacing.slip}"
  channel-bar-library:
    backgroundColor: "{colors.library-blue}"
    textColor: "{colors.newsprint}"
    padding: "6px 12px"
  channel-bar-youtube:
    backgroundColor: "{colors.youtube-green}"
    textColor: "{colors.newsprint}"
    padding: "6px 12px"
  pick-box:
    backgroundColor: "{colors.spot-yellow}"
    textColor: "{colors.ink}"
    typography: "{typography.rank-numeral}"
  score-box:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    size: "56px"
  keyword-tag:
    backgroundColor: "{colors.sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "2px 6px"
---

# Design System: Transcript App

## Overview

**Creative North Star: "The Listings Page"**

The app is set like the TV listings page of a newspaper. Results are listings, not cards: every match is a numbered line carrying a title, a channel, its numbers and a one-line blurb, printed at newsprint density on a grey sheet and divided by hairline rules. Structure comes from rules and ink, never from floating panels. The page is a working tool scanned often, so density wins over decoration and every number is set to be compared down a column.

The world has four materials: newsprint ground, near-black ink, 1px hairline rules, and heavy 3px ink rules that open each section. Color is spent sparingly and always means something. Spot yellow marks the pick (rank 1, the active state, selection, the drop target). Each result source owns one ink: the library prints in blue, YouTube in green, from the block's header bar down to the channel name in each row. One variable face, Archivo, does everything by changing width: condensed for listings and headlines, normal width for prose you actually read.

There is a night edition: the same sheet inverted (dark newsprint, light ink), following the OS unless forced with `data-theme`. It is a full peer of the day edition, not an afterthought. The system rejects the white SaaS dashboard of floating rounded cards with shadows.

**Key Characteristics:**
- Numbered listing rows separated by hairlines; no cards, no shadows, no radius anywhere.
- Heavy 3px ink rule over every section head; a 6px ink rule caps the masthead.
- Spot yellow for the pick only; blue and green key the two result sources.
- One variable sans, Archivo, set condensed for scanning and at normal width for reading.
- Tabular lining numerals for every score, count, date and view figure.
- One authored motion: the ink-roller band that sweeps newly printed rows.

## Colors

A grey newsprint sheet with near-black ink, one spot yellow, and two source inks; everything else is a step of ink or rule.

### Primary
- **Press Ink** (`ink`): text, the primary button fill, the 3px section rules, the 6px masthead rule, the active tab underline, score-box borders. Inverted to warm off-white in the night edition.

### Secondary
- **Spot Yellow** (`spot-yellow`): the pick. Fills the rank-1 box, the key-selling-point bullets, text selection, running/queued status stamps, warning notices (at 25%), and the drop slot while a file hovers (at 40%). Text on it is always fixed Press Ink (#17171a), in both editions.

### Tertiary
- **Library Blue** (`library-blue`): the library source ink. Header bar of the library block, sequence titles, library counts in recent analyses, and the global focus ring and caret. Night: #94a9ff.
- **YouTube Green** (`youtube-green`): the YouTube source ink. Header bar of the YouTube block, channel names, YouTube counts, and the "Done" step state. Night: #55c99f.

### Neutral
- **Newsprint** (`newsprint`): page ground, `html` and `body`. Night: #141413.
- **Newsprint Shade** (`newsprint-shade`): the second layer: submission slip, fact sidebar, thumbnail wells, skeletons, row and button hover. Night: #1d1d1b.
- **Sheet** (`sheet`): writable surfaces: inputs, textareas, the attached-file slot, keyword tags, the transcript well. Night: #222220.
- **Mid Ink** (`ink-mid`): secondary text: meta lines, subtitles, field labels, inactive tabs. Night: #bcb9af.
- **Faint Ink** (`ink-faint`): hints, placeholders, URLs, "Optional", pending step icons. Night: #959288.
- **Hairline** (`hairline`): every 1px rule between rows, field borders, step-strip dividers. Night: #3d3c37.
- **Press Red** (`press-red`): failure only: failed status stamps, field errors, missing-key readiness line, danger button. Night: #ff8f85.
- **Caution Umber** (`caution-umber`): degraded/estimated state icon and warning notice border. Night: #f2c14e.

### Named Rules
**The Spot Color Rule.** Spot yellow marks the pick and live state, never decoration. If it is not rank 1, a key selling point, selected, running, a warning or a drop target, it is not yellow.

**The Source Ink Rule.** Library is blue, YouTube is green, everywhere a source is named: block bar, channel or sequence name, counts. Never swap them, never use either for generic emphasis.

**The Semantic Token Rule.** Components use the semantic tokens only (`paper`, `paper-2`, `sheet`, `ink`, `ink-2`, `ink-3`, `rule`, `pick`, `lib`, `yt`, `danger`, `warn` in code), so the night edition flips by redefining tokens, never by per-component overrides. The one exception is the fixed #17171a on spot yellow.

## Typography

**Display Font:** Archivo Variable (width axis), with ui-sans-serif, system-ui fallback
**Body Font:** Archivo Variable at normal width
**Label Font:** Archivo Variable, wide-tracked caps at 85% width

**Character:** One grotesque doing every job by width. Condensed (72%) and extra-condensed (62%) cuts give listings their newspaper compression; normal width keeps the brief readable; tracked caps act as column labels. Root size is 15px, so the ramp is tight and rem values stay small.

### Hierarchy
- **Nameplate** (900, 2rem, 1, extra-condensed 62%, uppercase): the masthead name only.
- **Display** (800, 2.25rem, 1.05, condensed 72%): the page h1 on the analysis, settings and not-found pages.
- **Headline** (700, 1.75rem, condensed): the submission slip heading and the summary's main topic, which is the section h2 set on the heavy rule.
- **Section** (700, 1.375rem, condensed): standard section heads on the 3px ink rule.
- **Title** (700, 1.0625rem, snug, condensed): listing titles in result rows and recent analyses.
- **Rank numeral** (800, 1.75rem, 1, extra-condensed, tabular): the rank column. Score numerals use the same cut at 1.5rem in the score box and 1.125rem inline on phones.
- **Prose** (400, 1rem, 1.625, normal width): the summary overview, capped at 70ch.
- **Body** (400, 0.875rem, snug): row blurbs (max 70ch), notices, facts. 0.9375rem for transcript text and selling points.
- **Meta** (400, 0.8125rem): channel/date/views lines, subtitles, hints, readiness line.
- **Label** (600-700, 0.6875rem, 0.06em, uppercase, 85% width): field labels, fact terms, score-part labels (Topic, Match, Views), status stamps. Buttons, tabs and block bars use the same caps treatment at 0.8125-0.9375rem.

### Named Rules
**The Width Means Mode Rule.** Condensed is for scanning (headings, listing titles, numerals, dates); normal width is for reading (overview, blurbs, notices). Never set running prose condensed.

**The Tabular Figures Rule.** Every score, rank, count, date, time and view figure is tabular and lining, so columns of numbers align down a block.

## Layout

A centered sheet, max 90rem, with 16px gutters on phones and 24px from `sm` (640px). Each page is a ruled column grid, not a set of panels.

- **Front page:** at `lg` (1024px) two columns: the submission slip (22-28rem) on the left, recent analyses as dated listings on the right, 40px gap. Stacked below `lg`.
- **Analysis page:** title block, the three-cell step strip (stacked on phones, three ruled cells from `sm`), the summary (overview, selling points, fact sidebar: two columns at `lg`, three at `xl` 1280px with a 20rem sidebar), then the two listing blocks side by side at equal width from `xl`, stacked below.
- **Listing row grid:** phones `[rank 1.5rem | thumb 3.5rem | text]`, 10px column gap, with the combined score boxed inline at the right end of the title line. From `sm`, `[rank 2.25rem | thumb 7.5rem | text | score box]`, 12px gap. Rows have 12px vertical padding and a hairline under each.
- **Recent-analysis row grid:** `[stamp 6.5rem | text]` on phones, `[stamp 8rem | text | counts+status]` from `sm`; the stamp is date over time on two lines.
- **Rhythm:** 32px between major blocks, 12-16px inside them; text measure capped at 70ch (80ch for the raw transcript).

## Elevation & Depth

Flat. There are no shadows anywhere in the system. Depth is printed, not lifted: a section begins at a heavy 3px ink rule, rows are separated by 1px hairlines, and the only layering is tonal, Newsprint to Newsprint Shade to Sheet, used for the slip, the fact sidebar and writable fields.

### Named Rules
**The Printed Depth Rule.** Hierarchy comes from rule weight (6px masthead, 3px section, 1px ink under labels, 1px hairline between rows) and tone, never from shadow or blur.

## Shapes

Square everywhere: zero radius on buttons, fields, boxes, tags, thumbnails and bars. Borders are 1px; the dashed 1px border is reserved for the empty file-drop slot. Thumbnails are fixed 16:9 wells with a hairline border and a film glyph when empty. The pick box and score box are solid rectangles; the selling-point bullet is an 8px yellow square with an ink outline.

## Components

### Buttons
Square, caps, decisive; a pressroom control, not a pill.
- **Shape:** square (0px), 40px tall (44px for the full-width submit), 16px horizontal padding, 0.8125rem caps semibold, 16px icon with 8px gap.
- **Primary:** Press Ink fill with Newsprint text; hover drops to 85% ink.
- **Secondary:** 1px ink border, ink text; hover fills Newsprint Shade.
- **Quiet:** no border, Mid Ink text, 10px padding; hover goes to ink on Newsprint Shade. Used for Copy summary, Delete, Keep.
- **Danger:** 1px Press Red border and text; hover fills red with Newsprint text. Shown only after a quiet Delete is confirmed.
- **Busy / disabled:** spinner replaces the icon; disabled at 45% opacity. Transitions are color only, 150ms.

### Status stamps (chips)
- **Style:** 0.6875rem bold caps, 2px by 6px padding, square.
- **State:** Done is a hairline-bordered stamp in Mid Ink; Running/Queued is a spot-yellow fill; Failed is a Press Red fill with Newsprint text.
- **Keyword tags:** Sheet fill, hairline border, 0.8125rem, wrapped with 4px gaps.

### Submission slip / containers
- **Corner Style:** square.
- **Background:** Newsprint Shade, headed by the 3px ink rule; 16px padding, 20px from `sm`.
- **Shadow Strategy:** none (see Elevation).
- **Fact sidebar:** hairline border on Newsprint Shade, facts separated by hairlines with caps labels.
- **Notices:** 1px border, 12px by 16px; info on Newsprint Shade, warning on 25% spot yellow, error on 8% red with a red border.

### Inputs / Fields
- **Style:** Sheet fill, 1px hairline border, square, 40px tall, 12px padding; textareas relaxed line height, vertically resizable.
- **Focus:** border turns to ink; keyboard focus adds the 2px Library Blue outline at 2px offset (global for every focusable).
- **Error / Disabled:** red border plus a red message under the field; labels are caps 0.6875rem Mid Ink with "Optional" in Faint Ink.
- **File drop:** a 48px dashed slot; hover goes to ink border on Newsprint Shade, drag-over to ink border on 40% yellow; once a file is attached it becomes a solid ink-bordered Sheet slot with name, size in KB and a remove control.

### Navigation
- **Masthead:** 6px ink rule across the top, nameplate left and issue date right over a 1px ink rule; below it, the tab row over a hairline.
- **Tabs:** 0.8125rem caps semibold, a 3px bottom bar: ink when active, transparent at rest, hairline on hover; Mid Ink text when inactive.
- **Readiness line:** right end of the tab row, Mid Ink when keys are present, bold Press Red when an AI or YouTube key is missing; links to Settings.
- **Mobile:** masthead, date, tabs and readiness line wrap onto stacked lines; no hamburger.

### Listing block (signature)
The heart of the system. A block is a source-colored header bar (caps title left, tabular "N ranked" right), a Mid Ink subtitle line explaining the ranking, then an ordered list of rows. Each row: the rank numeral (rank 1 in a spot-yellow pick box), a 16:9 thumbnail, then the condensed title, a meta line with the source-ink channel or sequence name, a body-width blurb, and the score parts as caps labels with bold tabular values. The combined score sits in a 56px ink-bordered box from `sm`, and inline at the end of the title line on phones. Waiting blocks show three skeleton rows on the same grid; failed, skipped, empty and degraded states print inside the block as text, with degraded flagged on a 25% yellow strip.

### Step strip
Three ruled cells (Summary, Library matches, YouTube matches) between hairlines, each with a 16px state icon, the step name, a toned state word (Waiting, Running, Done, Estimated, Skipped, Failed) and a provider or error detail line.

### Motion
One authored motion, the **ink roller**: when a listing block first fills while the user is watching, a spot-yellow band (55% opacity, multiply; 18% normal blend at night) sweeps each row left to right and off again over 640ms with `cubic-bezier(0.16, 1, 0.3, 1)`, staggered 45ms per row. Content is visible throughout; only the band moves. Skeletons use a 1.4s linear sheen. Both are removed under `prefers-reduced-motion`. All other transitions are 150ms color changes.

## Do's and Don'ts

### Do:
- **Do** present every result as a numbered listing row on a hairline, using the row grid in Layout.
- **Do** open every section with the 3px ink rule and a condensed heading.
- **Do** key library content in Library Blue and YouTube content in YouTube Green, from header bar to channel name.
- **Do** set every number tabular and lining, and condensed where it is a rank or score.
- **Do** reserve spot yellow for rank 1, selection, live status, warnings and the drop target, with fixed #17171a text on it.
- **Do** keep prose at normal width and under 70ch.
- **Do** define new colors as semantic tokens with a night-edition value, never as per-component literals.
- **Do** honor `prefers-reduced-motion` for any new motion, and keep the ink roller the only authored one.

### Don't:
- **Don't** build cards: no rounded corners, no drop shadows, no floating white panels on a grey page.
- **Don't** use a white page ground; the ground is Newsprint (#ecebe6) in the day edition.
- **Don't** set running prose in the condensed cuts.
- **Don't** use spot yellow, Library Blue or YouTube Green as general decoration or emphasis.
- **Don't** add a second display face; Archivo's width axis carries the whole hierarchy.
- **Don't** add motion that hides or moves content; the roller band moves, the text does not.
