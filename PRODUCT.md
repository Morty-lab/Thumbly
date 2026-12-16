# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Laravel 13 (API, queue jobs, SQLite) with a React 19 single-page front end served by the same Laravel app through Vite and Tailwind CSS 4. Chosen by the user: "pure Laravel" back end, React front end, hosted locally.

## Users

One person: the owner, working alone on their own machine. They take a transcript of a video (pasted or uploaded), and want to quickly understand what it says and find related videos, both in their own stored library and on YouTube.

## Product Purpose

Turn a raw video transcript into three things in one run:

1. A written video summary: overview, main subject/topic, and key selling points.
2. A ranked list of related videos from the local library (the user's own stored videos and transcripts), ranked by topic relevance and title similarity. Each result shows the saved thumbnail, sequence title, and an explanation.
3. A ranked list of related YouTube videos, ranked by view count, topic relevance, and similarity to the transcript. Each result shows the thumbnail, sequence/title, explanation, link, channel, and views.

Success: the user can paste a transcript and, in about a minute, read a trustworthy summary and act on two ranked lists whose order they understand.

## Positioning

A private, local tool that compares a new transcript against the user's own video library and YouTube side by side, with the scoring visible, running on free AI tiers rotated automatically.

## Operating Context

- Runs locally (`composer dev`): web server, queue worker, Vite.
- Analysis runs as a background job; the UI shows progress per step (summary, local, YouTube) and each step can succeed, degrade, be skipped, or fail independently.
- The local library is maintained by hand in the app: title, sequence title, thumbnail image, transcript (pasted or uploaded). Each entry is AI-indexed (topic, keywords, summary) after saving.
- Transcript formats accepted: pasted text, .txt, .md, .srt, .vtt.
- AI work rotates across free OpenAI-compatible providers (Groq, Gemini, OpenRouter, optional Mistral). YouTube Data API free quota: about 30 analyses per day.

## Capabilities and Constraints

- Summary is written text, not a generated video file.
- Scores shown are 0-100 per component, plus a weighted combined score.
- When AI scoring is unavailable, matches fall back to word-overlap estimates and are labelled as such.
- No accounts or authentication: single local user.
- Undecided: the domain of the transcripts (the "key selling points" wording suggests marketing or sales videos; not confirmed).

## Evidence on Hand

No real library content, thumbnails, or transcripts were provided yet. Do not fabricate example library entries as if they were real; demo or empty states must be clearly labelled.

## Product Principles

1. Get out of the way: paste, run, read. The task is the interface.
2. Show the reasoning: every ranking exposes its component scores and an explanation, so the order can be trusted or questioned.
3. Partial results beat no results: each step stands on its own, and failures say what to do next (which key to add, what ran out).
4. Dense and quiet: this is a personal working tool, scanned often; information density over decoration.
