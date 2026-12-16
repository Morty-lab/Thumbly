import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Play } from 'lucide-react';
import { api } from '@/lib/api';
import { usePoll } from '@/lib/usePoll';
import { formatStampParts } from '@/lib/format';
import { Button, Field, Input, Notice, SectionHead, Skeleton, Textarea, cx } from '@/components/ui';
import { STATUS_LABEL } from '@/components/listings';
import FileDrop from '@/components/FileDrop';

const ACCEPT = '.txt,.md,.srt,.vtt,text/plain,text/markdown,text/vtt';

function SubmissionSlip() {
    const navigate = useNavigate();
    const [title, setTitle] = useState('');
    const [text, setText] = useState('');
    const [file, setFile] = useState(null);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState({});
    const [failure, setFailure] = useState(null);

    const ready = Boolean(file || text.trim());

    async function submit(e) {
        e.preventDefault();
        setBusy(true);
        setErrors({});
        setFailure(null);

        const body = new FormData();
        if (title.trim()) body.append('title', title.trim());
        if (file) body.append('transcript_file', file);
        else body.append('transcript', text);

        try {
            const analysis = await api.post('/analyses', body);
            navigate(`/analyses/${analysis.id}`);
        } catch (err) {
            if (err.status === 422) setErrors(err.data?.errors ?? {});
            else setFailure(err.message);
            setBusy(false);
        }
    }

    const fieldError = (k) => errors[k]?.[0];

    return (
        <form onSubmit={submit} className="space-y-4 bg-paper-2 p-4 sm:p-5 border-t-[3px] border-ink" noValidate>
            <h1 className="cond text-[1.75rem] font-bold leading-tight tracking-[-0.01em]">New transcript</h1>

            <Field label="Working title" htmlFor="title" optional hint="Leave blank and the AI will title it.">
                <Input id="title" value={title} onChange={(e) => setTitle(e.target.value)} maxLength={160} autoComplete="off" />
            </Field>

            <Field label="Transcript" htmlFor="transcript" error={fieldError('transcript')}>
                <Textarea
                    id="transcript"
                    rows={12}
                    value={text}
                    onChange={(e) => setText(e.target.value)}
                    disabled={Boolean(file)}
                    placeholder={file ? 'Using the uploaded file instead.' : 'Paste the transcript here…'}
                    aria-invalid={Boolean(fieldError('transcript')) || undefined}
                    className="min-h-56 text-[0.9375rem]"
                />
            </Field>

            <Field label="Or upload" error={fieldError('transcript_file')}>
                <FileDrop
                    accept={ACCEPT}
                    file={file}
                    onFile={setFile}
                    label="Choose a file"
                    hint="or drop .txt, .md, .srt, .vtt"
                    invalid={Boolean(fieldError('transcript_file'))}
                />
            </Field>

            {failure && <Notice tone="error" title="Could not start the analysis.">{failure}</Notice>}

            <Button type="submit" icon={Play} busy={busy} disabled={!ready} className="w-full h-11">
                {busy ? 'Starting…' : 'Run analysis'}
            </Button>
            <p className="text-[0.8125rem] text-ink-3">
                Writes a summary, then ranks your library and YouTube against it. Usually under a minute.
            </p>
        </form>
    );
}

function RecentListings() {
    const { data, error, loading } = usePoll(() => api.get('/analyses'), {
        interval: 3000,
        shouldPoll: (list) => list?.some((a) => a.status === 'queued' || a.status === 'processing'),
    });

    return (
        <section aria-labelledby="recent">
            <SectionHead title={<span id="recent">Recent analyses</span>}>
                {data?.length > 0 && <span className="nums text-[0.8125rem] text-ink-2">{data.length}</span>}
            </SectionHead>

            {loading && !data ? (
                <div className="space-y-px">
                    {[0, 1, 2, 3].map((i) => (
                        <Skeleton key={i} className="h-14" />
                    ))}
                </div>
            ) : error ? (
                <Notice tone="error" title="Could not load recent analyses.">{error.message}</Notice>
            ) : data.length === 0 ? (
                <div className="border-b border-rule py-10">
                    <p className="cond text-[1.25rem] font-bold">Nothing analysed yet.</p>
                    <p className="mt-1 max-w-[60ch] text-ink-2">
                        Paste a transcript on the left and run it. Each analysis is listed here with its topic and how many matches it found.
                        For library matches, first add your own videos on the <Link to="/library" className="underline">Library</Link> page.
                    </p>
                </div>
            ) : (
                <ol>
                    {data.map((a) => (
                        <li key={a.id}>
                            <Link
                                to={`/analyses/${a.id}`}
                                className="group grid grid-cols-[6.5rem_1fr] sm:grid-cols-[8rem_1fr_auto] items-baseline gap-x-4 gap-y-1 border-b border-rule px-1 py-3 transition-colors duration-150 hover:bg-paper-2"
                            >
                                <span className="cond nums self-start text-[0.875rem] leading-tight text-ink-2">
                                    <span className="block whitespace-nowrap font-semibold text-ink">{formatStampParts(a.created_at)[0]}</span>
                                    <span className="block whitespace-nowrap">{formatStampParts(a.created_at)[1]}</span>
                                </span>
                                <span className="min-w-0">
                                    <span className="cond block truncate text-[1.0625rem] font-bold group-hover:underline">
                                        {a.title || a.source_name || `Analysis ${a.id}`}
                                    </span>
                                    {a.main_topic && <span className="block truncate text-[0.875rem] text-ink-2">{a.main_topic}</span>}
                                </span>
                                <span className="col-start-2 sm:col-start-auto flex items-baseline gap-3 text-[0.8125rem]">
                                    {a.status === 'completed' && (
                                        <span className="nums text-ink-2">
                                            <span className="text-lib font-semibold">{a.local_count}</span> library ·{' '}
                                            <span className="text-yt font-semibold">{a.youtube_count}</span> YouTube
                                        </span>
                                    )}
                                    <span
                                        className={cx(
                                            'caps text-2xs font-bold px-1.5 py-0.5',
                                            a.status === 'failed' && 'bg-danger text-paper',
                                            (a.status === 'queued' || a.status === 'processing') && 'bg-pick text-[#17171a]',
                                            a.status === 'completed' && 'border border-rule text-ink-2',
                                        )}
                                    >
                                        {STATUS_LABEL[a.status] ?? a.status}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}

export default function NewAnalysis() {
    return (
        <div className="grid gap-8 lg:grid-cols-[minmax(22rem,28rem)_1fr] lg:gap-10">
            <SubmissionSlip />
            <RecentListings />
        </div>
    );
}
