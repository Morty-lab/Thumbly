import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Check, Copy, RotateCcw, Trash2 } from 'lucide-react';
import { api } from '@/lib/api';
import { usePoll } from '@/lib/usePoll';
import { formatNumber, formatStamp } from '@/lib/format';
import { Button, Notice, SectionHead, Skeleton } from '@/components/ui';
import { ChannelBlock, LocalRow, StepStrip, YouTubeRow } from '@/components/listings';

const running = (a) => a && (a.status === 'queued' || a.status === 'processing');

function summaryAsText(a) {
    const s = a.summary;
    return [
        `# ${a.title || s.title}`,
        '',
        `Main topic: ${s.main_topic}`,
        '',
        s.overview,
        '',
        'Key selling points:',
        ...s.key_selling_points.map((p) => `- ${p}`),
        '',
        `Keywords: ${s.keywords.join(', ')}`,
    ].join('\n');
}

function CopyButton({ text }) {
    const [done, setDone] = useState(false);
    return (
        <Button
            variant="quiet"
            icon={done ? Check : Copy}
            onClick={async () => {
                await navigator.clipboard.writeText(text);
                setDone(true);
                setTimeout(() => setDone(false), 1800);
            }}
        >
            {done ? 'Copied' : 'Copy summary'}
        </Button>
    );
}

function Fact({ label, children }) {
    return (
        <div className="border-b border-rule py-2.5 last:border-b-0">
            <dt className="caps text-2xs font-semibold text-ink-3">{label}</dt>
            <dd className="mt-0.5 text-[0.875rem]">{children}</dd>
        </div>
    );
}

function Summary({ analysis }) {
    const s = analysis.summary;
    const step = analysis.steps?.summary;

    if (!s) {
        if (step?.status === 'failed') return null; // the error notice above explains it
        return (
            <section aria-label="Summary loading" aria-busy="true">
                <SectionHead title="Summary" />
                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="space-y-3 pt-2">
                        <Skeleton className="h-7 w-2/3" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-4 w-4/5" />
                        <Skeleton className="mt-5 h-4 w-3/5" />
                        <Skeleton className="h-4 w-1/2" />
                    </div>
                    <Skeleton className="h-48" />
                </div>
            </section>
        );
    }

    return (
        <section aria-labelledby="summary-head">
            {/* The main topic is the section's heading, set on the heavy ink rule. */}
            <div className="flex items-start justify-between gap-4 border-t-[3px] border-ink pt-2 pb-3">
                <h2 id="summary-head" className="cond text-[1.75rem] font-bold leading-tight tracking-[-0.01em]">
                    <span className="sr-only">Summary: </span>
                    {s.main_topic}
                </h2>
                <div className="shrink-0">
                    <CopyButton text={summaryAsText(analysis)} />
                </div>
            </div>
            <div className="grid gap-x-8 gap-y-6 lg:grid-cols-2 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)_20rem]">
                <div className="min-w-0">
                    <p className="max-w-[70ch] text-[1rem] leading-relaxed">{s.overview}</p>
                </div>

                <div className="min-w-0">
                    <h3 className="caps text-[0.8125rem] font-bold">Key selling points</h3>
                    <ul className="mt-2 max-w-[70ch] border-t border-ink">
                        {s.key_selling_points.map((p) => (
                            <li key={p} className="flex gap-3 border-b border-rule py-2 text-[0.9375rem] leading-snug">
                                <span className="mt-[0.45em] size-2 shrink-0 bg-pick outline outline-ink" aria-hidden />
                                {p}
                            </li>
                        ))}
                    </ul>
                </div>

                <dl className="self-start border border-rule bg-paper-2 px-4 py-1 lg:col-span-2 xl:col-span-1">
                    {s.audience && <Fact label="Audience">{s.audience}</Fact>}
                    {s.tone && <Fact label="Tone">{s.tone}</Fact>}
                    {s.subtopics?.length > 0 && <Fact label="Subtopics">{s.subtopics.join(' · ')}</Fact>}
                    {s.keywords?.length > 0 && (
                        <Fact label="Keywords">
                            <span className="mt-1 flex flex-wrap gap-1">
                                {s.keywords.map((k) => (
                                    <span key={k} className="border border-rule bg-sheet px-1.5 py-0.5 text-[0.8125rem]">
                                        {k}
                                    </span>
                                ))}
                            </span>
                        </Fact>
                    )}
                </dl>
            </div>
        </section>
    );
}

/** Animate a block only when its results arrive while you are watching. */
function useArrival(status) {
    const seen = useRef(status);
    const [animate, setAnimate] = useState(false);
    useEffect(() => {
        const was = seen.current;
        if ((was === 'pending' || was === 'running') && (status === 'done' || status === 'degraded')) setAnimate(true);
        seen.current = status;
    }, [status]);
    return animate;
}

export default function AnalysisView() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [confirming, setConfirming] = useState(false);
    const [acting, setActing] = useState(null);
    const [actionError, setActionError] = useState(null);
    const [queuedSince] = useState(() => Date.now());
    const [, tick] = useState(0);

    const { data: a, error, loading, setData, reload } = usePoll(() => api.get(`/analyses/${id}`), {
        interval: 1500,
        shouldPoll: running,
        deps: [id],
    });

    const animateLocal = useArrival(a?.steps?.local?.status);
    const animateYt = useArrival(a?.steps?.youtube?.status);

    // Re-render while queued so the "worker not running" hint can appear.
    useEffect(() => {
        if (a?.status !== 'queued') return;
        const t = setInterval(() => tick((n) => n + 1), 2000);
        return () => clearInterval(t);
    }, [a?.status]);

    if (loading && !a) {
        return (
            <div className="space-y-4" aria-busy="true">
                <Skeleton className="h-9 w-1/2" />
                <Skeleton className="h-16" />
                <Skeleton className="h-64" />
            </div>
        );
    }

    if (error && !a) {
        return (
            <Notice tone="error" title={error.status === 404 ? 'That analysis does not exist.' : 'Could not load this analysis.'} action={<Link to="/" className="underline">Back to new analysis</Link>}>
                {error.status === 404 ? 'It may have been deleted.' : error.message}
            </Notice>
        );
    }

    async function retry() {
        setActing('retry');
        setActionError(null);
        try {
            setData(await api.post(`/analyses/${id}/retry`));
            reload();
        } catch (e) {
            setActionError(e.message);
        } finally {
            setActing(null);
        }
    }

    async function remove() {
        setActing('delete');
        try {
            await api.delete(`/analyses/${id}`);
            navigate('/');
        } catch (e) {
            setActionError(e.message);
            setActing(null);
        }
    }

    const stuck = a.status === 'queued' && Date.now() - queuedSince > 8000;
    const ytStep = a.steps?.youtube;

    return (
        <div className="space-y-8">
            <div>
                <Link to="/" className="inline-flex items-center gap-1 text-[0.8125rem] text-ink-2 hover:text-ink hover:underline">
                    <ArrowLeft className="size-3.5" aria-hidden /> New analysis
                </Link>
                <div className="mt-2 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                    <div className="min-w-0">
                        <h1 className="cond text-[2.25rem] font-extrabold leading-[1.05] tracking-[-0.015em]">
                            {a.title || a.summary?.title || (running(a) ? 'Analysing transcript…' : `Analysis ${a.id}`)}
                        </h1>
                        <p className="nums mt-1.5 text-[0.8125rem] text-ink-2">
                            {formatStamp(a.created_at)}
                            {a.source_name && <> · {a.source_name}</>} · {formatNumber(a.transcript_chars)} characters
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {!running(a) && (
                            <Button variant="secondary" icon={RotateCcw} busy={acting === 'retry'} onClick={retry}>
                                Run again
                            </Button>
                        )}
                        {confirming ? (
                            <>
                                <Button variant="danger" icon={Trash2} busy={acting === 'delete'} onClick={remove}>
                                    Delete analysis
                                </Button>
                                <Button variant="quiet" onClick={() => setConfirming(false)}>
                                    Keep
                                </Button>
                            </>
                        ) : (
                            <Button variant="quiet" icon={Trash2} onClick={() => setConfirming(true)} disabled={running(a)}>
                                Delete
                            </Button>
                        )}
                    </div>
                </div>
            </div>

            <div className="space-y-3">
                <StepStrip steps={a.steps} />
                {stuck && (
                    <Notice tone="warn" title="Still queued.">
                        The background worker does not seem to be running. Start the app with <code className="font-semibold">composer dev</code>, or run{' '}
                        <code className="font-semibold">php artisan queue:listen</code> in another terminal.
                    </Notice>
                )}
                {a.status === 'failed' && a.error && (
                    <Notice tone="error" title="The analysis could not finish." action={<Link to="/settings" className="text-[0.875rem] underline">Check settings</Link>}>
                        {a.error}
                    </Notice>
                )}
                {actionError && <Notice tone="error" title="That did not work.">{actionError}</Notice>}
            </div>

            <Summary analysis={a} />

            {a.steps?.summary?.status !== 'failed' && (
                <div className="grid gap-8 xl:grid-cols-2">
                    <ChannelBlock
                        source="lib"
                        title="Your library"
                        subtitle="Ranked by topic relevance and title similarity."
                        step={a.steps?.local}
                        count={a.local_results.length}
                        emptyText="Nothing in your library is close enough to list."
                    >
                        {a.local_results.map((r, i) => (
                            <LocalRow key={r.library_video_id} r={r} rank={i + 1} animate={animateLocal} />
                        ))}
                    </ChannelBlock>
                    <ChannelBlock
                        source="yt"
                        title="YouTube"
                        subtitle={
                            ytStep?.queries?.length
                                ? `Ranked by topic relevance, similarity to this transcript, and views. Searched: ${ytStep.queries.join(' · ')}`
                                : 'Ranked by topic relevance, similarity to this transcript, and views.'
                        }
                        step={ytStep}
                        count={a.youtube_results.length}
                        emptyText="No YouTube video was close enough to list."
                    >
                        {a.youtube_results.map((r, i) => (
                            <YouTubeRow key={r.video_id} r={r} rank={i + 1} animate={animateYt} />
                        ))}
                    </ChannelBlock>
                </div>
            )}

            <details className="group border-t border-rule pt-3">
                <summary className="caps cursor-pointer list-none text-[0.8125rem] font-semibold text-ink-2 hover:text-ink">
                    <span className="group-open:hidden">Show transcript</span>
                    <span className="hidden group-open:inline">Hide transcript</span>
                </summary>
                <div className="mt-3 max-h-[28rem] overflow-y-auto border border-rule bg-sheet p-4 text-[0.9375rem] leading-relaxed whitespace-pre-wrap max-w-[80ch]">
                    {a.transcript}
                </div>
            </details>
        </div>
    );
}
