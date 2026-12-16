import { Check, CircleDashed, CircleSlash, ExternalLink, LoaderCircle, TriangleAlert, X } from 'lucide-react';
import { Skeleton, Thumb, cx } from './ui';
import { formatDate, formatViews } from '@/lib/format';

const SOURCES = {
    lib: { bar: 'bg-lib text-paper', ink: 'text-lib' },
    yt: { bar: 'bg-yt text-paper', ink: 'text-yt' },
};

/** One source's block of ranked listings, headed by its ink bar. */
export function ChannelBlock({ source, title, subtitle, step, count, emptyText, children }) {
    const s = SOURCES[source];
    const status = step?.status ?? 'pending';
    const waiting = status === 'pending' || status === 'running';

    return (
        <section aria-labelledby={`block-${source}`} className="min-w-0">
            <header className={cx('flex items-baseline justify-between gap-3 px-3 py-1.5', s.bar)}>
                <h2 id={`block-${source}`} className="caps text-[0.9375rem] font-bold">
                    {title}
                </h2>
                <span className="nums text-[0.8125rem] font-medium opacity-90">
                    {waiting ? (status === 'running' ? 'Ranking…' : 'Waiting') : count != null ? `${count} ranked` : ''}
                </span>
            </header>
            {subtitle && <p className="border-b border-rule px-3 py-2 text-[0.8125rem] text-ink-2">{subtitle}</p>}

            {waiting ? (
                <ol aria-busy="true" aria-label={`${title}: loading`}>
                    {[0, 1, 2].map((i) => (
                        <li key={i} className="grid grid-cols-[1.5rem_3.5rem_1fr] sm:grid-cols-[2.25rem_7.5rem_1fr] gap-2.5 sm:gap-3 border-b border-rule py-3 px-1">
                            <Skeleton className="h-6 w-5" />
                            <Skeleton className="aspect-video" />
                            <div className="space-y-2">
                                <Skeleton className="h-4 w-3/4" />
                                <Skeleton className="h-3 w-1/2" />
                                <Skeleton className="h-3 w-full" />
                            </div>
                        </li>
                    ))}
                </ol>
            ) : status === 'failed' || status === 'skipped' ? (
                <div className="border-b border-rule px-3 py-6 text-[0.875rem]">
                    <p className={cx('font-semibold', status === 'failed' ? 'text-danger' : 'text-ink')}>
                        {status === 'failed' ? 'This step failed.' : 'This step was skipped.'}
                    </p>
                    {step?.error && <p className="mt-1 text-ink-2 break-words">{step.error}</p>}
                </div>
            ) : count === 0 ? (
                <p className="border-b border-rule px-3 py-6 text-[0.875rem] text-ink-2">{step?.note || emptyText}</p>
            ) : (
                <>
                    {status === 'degraded' && (
                        <p className="flex items-start gap-2 border-b border-rule bg-pick/25 px-3 py-2 text-[0.8125rem]">
                            <TriangleAlert className="mt-0.5 size-3.5 shrink-0 text-warn" aria-hidden />
                            AI scoring was unavailable, so this order is a word-overlap estimate. Retry later for AI-scored rankings.
                        </p>
                    )}
                    <ol>{children}</ol>
                </>
            )}
        </section>
    );
}

function Rank({ n }) {
    return (
        <span
            className={cx(
                'cond-tight nums self-start text-center text-[1.75rem] font-extrabold leading-none',
                n === 1 ? 'bg-pick text-[#17171a] py-1' : 'pt-1',
            )}
            aria-label={`Rank ${n}`}
        >
            {n}
        </span>
    );
}

/** Boxed combined score in its own column from `sm` up. */
function ScoreBox({ value }) {
    return (
        <div className="hidden size-14 shrink-0 flex-col items-center justify-center border border-ink self-start sm:flex" title="Combined score, 0 to 100">
            <span className="cond-tight nums text-[1.5rem] font-bold leading-none">{value}</span>
            <span className="caps text-2xs font-semibold text-ink-2">Score</span>
        </div>
    );
}

/** Title line; on phones the combined score rides at its right end instead of taking a column. */
function TitleLine({ score, children }) {
    return (
        <div className="flex items-start justify-between gap-3">
            <h3 className="cond min-w-0 text-[1.0625rem] font-bold leading-snug">{children}</h3>
            <span className="cond-tight nums shrink-0 border border-ink px-1.5 text-[1.125rem] font-bold leading-snug sm:hidden" aria-label={`Score ${score}`}>
                {score}
            </span>
        </div>
    );
}

function Parts({ parts }) {
    return (
        <p className="caps nums mt-2 flex flex-wrap gap-x-3 gap-y-0.5 text-2xs text-ink-2">
            {parts.map(([label, value]) => (
                <span key={label}>
                    {label} <b className="font-bold text-ink">{value}</b>
                </span>
            ))}
        </p>
    );
}

const rowClass = 'grid grid-cols-[1.5rem_3.5rem_1fr] sm:grid-cols-[2.25rem_7.5rem_1fr_auto] gap-x-2.5 sm:gap-x-3 border-b border-rule py-3 px-1';

export function LocalRow({ r, rank, animate }) {
    return (
        <li className={cx(rowClass, animate && 'print-in')} style={{ '--row': rank }}>
            <Rank n={rank} />
            <Thumb src={r.thumbnail_url} />
            <div className="min-w-0">
                <TitleLine score={r.score}>{r.title}</TitleLine>
                <p className="text-[0.8125rem] text-ink-2">
                    {r.sequence_title ? (
                        <>
                            <span className="text-ink-3">Sequence </span>
                            <span className="font-medium text-lib">{r.sequence_title}</span>
                        </>
                    ) : (
                        <span className="text-ink-3">No sequence title</span>
                    )}
                </p>
                <p className="mt-1.5 text-[0.875rem] leading-snug max-w-[70ch]">{r.explanation}</p>
                <Parts parts={[['Topic', r.topic_relevance], ['Title', r.title_similarity]]} />
            </div>
            <ScoreBox value={r.score} />
        </li>
    );
}

export function YouTubeRow({ r, rank, animate }) {
    return (
        <li className={cx(rowClass, animate && 'print-in')} style={{ '--row': rank }}>
            <Rank n={rank} />
            <a href={r.url} target="_blank" rel="noreferrer" tabIndex={-1} aria-hidden>
                <Thumb src={r.thumbnail_url} />
            </a>
            <div className="min-w-0">
                <TitleLine score={r.score}>
                    <a href={r.url} target="_blank" rel="noreferrer" className="hover:underline">
                        {r.title}
                        <ExternalLink className="ml-1 inline size-3.5 -translate-y-px text-ink-3" aria-label="(opens YouTube)" />
                    </a>
                </TitleLine>
                <p className="text-[0.8125rem] text-ink-2">
                    {r.channel_url ? (
                        <a href={r.channel_url} target="_blank" rel="noreferrer" className="font-medium text-yt hover:underline">
                            {r.channel}
                        </a>
                    ) : (
                        <span className="font-medium text-yt">{r.channel}</span>
                    )}
                    <span className="nums"> · {formatViews(r.views)}</span>
                    {r.published_at && <span> · {formatDate(r.published_at)}</span>}
                </p>
                <p className="mt-1.5 text-[0.875rem] leading-snug max-w-[70ch]">{r.explanation}</p>
                <p className="mt-1 truncate text-2xs text-ink-3">{r.url}</p>
                <Parts parts={[['Topic', r.topic_relevance], ['Match', r.transcript_similarity], ['Views', r.views_score]]} />
            </div>
            <ScoreBox value={r.score} />
        </li>
    );
}

const STEP_META = {
    summary: 'Summary',
    local: 'Library matches',
    youtube: 'YouTube matches',
};

const STATE = {
    pending: { icon: CircleDashed, label: 'Waiting', tone: 'text-ink-3' },
    running: { icon: LoaderCircle, label: 'Running', tone: 'text-ink', spin: true },
    done: { icon: Check, label: 'Done', tone: 'text-yt' },
    degraded: { icon: TriangleAlert, label: 'Estimated', tone: 'text-warn' },
    skipped: { icon: CircleSlash, label: 'Skipped', tone: 'text-ink-3' },
    failed: { icon: X, label: 'Failed', tone: 'text-danger' },
};

/** The three pipeline steps as one ruled row of cells. */
export function StepStrip({ steps }) {
    return (
        <ol className="grid border-y border-rule sm:grid-cols-3" aria-label="Analysis steps">
            {Object.entries(STEP_META).map(([key, name], i) => {
                const step = steps?.[key] ?? { status: 'pending' };
                const s = STATE[step.status] ?? STATE.pending;
                const Icon = s.icon;
                const detail = step.error || (step.provider ? `via ${step.provider}` : step.status === 'running' ? 'Working…' : '');

                return (
                    <li key={key} className={cx('flex items-start gap-2.5 px-3 py-2.5', i > 0 && 'border-t sm:border-t-0 sm:border-l border-rule')}>
                        <Icon className={cx('mt-0.5 size-4 shrink-0', s.tone, s.spin && 'animate-spin')} aria-hidden />
                        <div className="min-w-0">
                            <p className="text-[0.875rem] font-semibold leading-tight">
                                {name} <span className={cx('font-normal', s.tone)}>· {s.label}</span>
                            </p>
                            {detail && (
                                <p className="mt-0.5 line-clamp-2 text-[0.8125rem] text-ink-2 break-words" title={detail}>
                                    {detail}
                                </p>
                            )}
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}

export const STATUS_LABEL = {
    queued: 'Queued',
    processing: 'Running',
    completed: 'Done',
    failed: 'Failed',
};
