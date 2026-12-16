import { api } from '@/lib/api';
import { usePoll } from '@/lib/usePoll';
import { formatStamp } from '@/lib/format';
import { Notice, SectionHead, Skeleton, cx } from '@/components/ui';

const KEY_LINKS = {
    groq: ['GROQ_API_KEY', 'https://console.groq.com/keys'],
    gemini: ['GEMINI_API_KEY', 'https://aistudio.google.com/apikey'],
    openrouter: ['OPENROUTER_API_KEY', 'https://openrouter.ai/settings/keys'],
    mistral: ['MISTRAL_API_KEY', 'https://console.mistral.ai/api-keys'],
};

const pct = (w) => `${Math.round(w * 100)}%`;
const LABELS = {
    topic_relevance: 'Topic relevance',
    title_similarity: 'Title similarity',
    transcript_similarity: 'Similarity to transcript',
    views: 'View count',
};

function Row({ cells, head }) {
    const Cell = head ? 'th' : 'td';
    return (
        <tr className="border-b border-rule">
            {cells.map((c, i) => (
                <Cell key={i} scope={head ? 'col' : undefined} className={cx('px-2 py-2.5 text-left align-top first:pl-0', head && 'caps text-2xs font-semibold text-ink-3')}>
                    {c}
                </Cell>
            ))}
        </tr>
    );
}

export default function Settings() {
    const { data: s, error, loading } = usePoll(() => api.get('/system/status'), { interval: 10000, shouldPoll: () => true });

    if (loading && !s) return <Skeleton className="h-96" />;
    if (error && !s) return <Notice tone="error" title="Could not load settings.">{error.message}</Notice>;

    const ready = s.ai.providers.filter((p) => p.configured);

    return (
        <div className="max-w-[64rem] space-y-10">
            <div>
                <h1 className="cond text-[2.25rem] font-extrabold leading-tight tracking-[-0.015em]">Settings</h1>
                <p className="mt-1 max-w-[70ch] text-ink-2">
                    Keys live in the <code className="font-semibold text-ink">.env</code> file at the project root, never in the browser. After editing it,
                    restart <code className="font-semibold text-ink">composer dev</code>.
                </p>
            </div>

            <section>
                <SectionHead title="AI providers">
                    <span className="text-[0.8125rem] text-ink-2">
                        {s.ai.strategy === 'round_robin' ? 'Taking turns, to spread free quotas' : 'In order, moving on only on failure'}
                    </span>
                </SectionHead>
                {ready.length === 0 && (
                    <div className="mb-3">
                        <Notice tone="error" title="No AI provider is set up, so analyses cannot run.">
                            Add at least one free key below to .env. Groq or Gemini are the quickest to get.
                        </Notice>
                    </div>
                )}
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[40rem] text-[0.875rem]">
                        <thead>
                            <Row head cells={['Provider', 'Model', 'Key', 'State']} />
                        </thead>
                        <tbody>
                            {s.ai.providers.map((p) => {
                                const [env, url] = KEY_LINKS[p.name] ?? [];
                                return (
                                    <Row
                                        key={p.name}
                                        cells={[
                                            <span className="font-semibold">{p.label}</span>,
                                            <code className="text-[0.8125rem] text-ink-2">{p.model}</code>,
                                            p.configured ? (
                                                <span className="text-yt font-medium">Set</span>
                                            ) : (
                                                <span>
                                                    <code className="text-[0.8125rem]">{env}</code> missing ·{' '}
                                                    <a href={url} target="_blank" rel="noreferrer" className="underline">
                                                        get a key
                                                    </a>
                                                </span>
                                            ),
                                            !p.configured ? (
                                                <span className="text-ink-3">Not used</span>
                                            ) : p.cooling_until ? (
                                                <span className="text-warn">Resting until {formatStamp(p.cooling_until)}</span>
                                            ) : (
                                                <span className="text-yt">Ready</span>
                                            ),
                                        ]}
                                    />
                                );
                            })}
                        </tbody>
                    </table>
                </div>
                <p className="mt-2 max-w-[70ch] text-[0.8125rem] text-ink-3">
                    A provider that hits a rate limit or runs out of quota rests for a while and the next one takes over. Free model names change; override them
                    with <code>GROQ_MODEL</code>, <code>GEMINI_MODEL</code>, <code>OPENROUTER_MODEL</code> or <code>MISTRAL_MODEL</code>. Use one account per
                    provider.
                </p>
            </section>

            <section>
                <SectionHead title="YouTube" />
                {s.youtube.configured ? (
                    <p className="text-[0.875rem]">
                        <span className="font-medium text-yt">Key set.</span> Searching in language <b>{s.youtube.language || 'any'}</b>
                        {s.youtube.region ? <>, region <b>{s.youtube.region}</b></> : null}. Each analysis uses about 301 of the 10,000 free daily quota units.
                    </p>
                ) : (
                    <Notice tone="warn" title="No YouTube key: analyses will skip the YouTube list.">
                        Create a free key for the YouTube Data API v3 in{' '}
                        <a href="https://console.cloud.google.com/apis/library/youtube.googleapis.com" target="_blank" rel="noreferrer" className="underline">
                            Google Cloud Console
                        </a>{' '}
                        and set <code>YOUTUBE_API_KEY</code> in .env.
                    </Notice>
                )}
            </section>

            <section>
                <SectionHead title="Ranking weights" />
                <div className="grid gap-6 sm:grid-cols-2">
                    {[
                        ['Library', 'text-lib', s.weights.local],
                        ['YouTube', 'text-yt', s.weights.youtube],
                    ].map(([name, ink, weights]) => (
                        <dl key={name} className="border-t border-ink">
                            <dt className={cx('caps py-2 text-[0.8125rem] font-bold', ink)}>{name}</dt>
                            {Object.entries(weights).map(([k, w]) => (
                                <dd key={k} className="flex justify-between border-b border-rule py-1.5 text-[0.875rem]">
                                    <span>{LABELS[k] ?? k}</span>
                                    <span className="nums font-semibold">{pct(w)}</span>
                                </dd>
                            ))}
                        </dl>
                    ))}
                </div>
                <p className="mt-2 text-[0.8125rem] text-ink-3">Change these in config/matching.php.</p>
            </section>

            <section>
                <SectionHead title="Library and queue" />
                <p className="nums text-[0.875rem]">
                    {s.library.total} videos in the library, {s.library.indexed} indexed
                    {s.library.failed > 0 && <span className="text-danger">, {s.library.failed} failed to index</span>}.{' '}
                    {s.queue.waiting_jobs != null && (
                        <>
                            {s.queue.waiting_jobs} background {s.queue.waiting_jobs === 1 ? 'job' : 'jobs'} waiting
                            {s.queue.waiting_jobs > 0 && ' (if this stays above zero, the queue worker is not running)'}.
                        </>
                    )}
                </p>
            </section>
        </div>
    );
}
