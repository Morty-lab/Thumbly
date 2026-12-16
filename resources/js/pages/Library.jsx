import { useEffect, useMemo, useRef, useState } from 'react';
import { ImagePlus, Pencil, Plus, RotateCcw, Search, Trash2, X } from 'lucide-react';
import { api } from '@/lib/api';
import { usePoll } from '@/lib/usePoll';
import { formatNumber, plural } from '@/lib/format';
import { Button, Field, Input, Notice, SectionHead, Skeleton, Textarea, Thumb, cx } from '@/components/ui';
import FileDrop from '@/components/FileDrop';

const ACCEPT = '.txt,.md,.srt,.vtt,text/plain,text/markdown,text/vtt';
const blank = { title: '', sequence_title: '', transcript: '' };

function ThumbnailPicker({ existing, file, onFile, onRemoveExisting, removed, error }) {
    const input = useRef(null);
    const preview = useMemo(() => (file ? URL.createObjectURL(file) : null), [file]);
    useEffect(() => () => preview && URL.revokeObjectURL(preview), [preview]);

    const shown = preview || (!removed && existing) || null;

    return (
        <div className="flex items-start gap-3">
            <Thumb src={shown} className="w-40" />
            <div className="flex flex-col items-start gap-1">
                <Button variant="secondary" icon={ImagePlus} className="h-9" onClick={() => input.current?.click()}>
                    {shown ? 'Replace' : 'Add image'}
                </Button>
                {shown && (
                    <Button
                        variant="quiet"
                        icon={X}
                        className="h-8"
                        onClick={() => {
                            if (file) onFile(null);
                            else onRemoveExisting();
                            if (input.current) input.current.value = '';
                        }}
                    >
                        Remove
                    </Button>
                )}
                {error && <p className="text-[0.8125rem] text-danger" role="alert">{error}</p>}
            </div>
            <input ref={input} type="file" accept="image/*" className="sr-only" tabIndex={-1} onChange={(e) => onFile(e.target.files?.[0] ?? null)} />
        </div>
    );
}

function VideoSlip({ editing, onSaved, onCancel }) {
    const [form, setForm] = useState(blank);
    const [thumb, setThumb] = useState(null);
    const [removeThumb, setRemoveThumb] = useState(false);
    const [file, setFile] = useState(null);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState({});
    const [failure, setFailure] = useState(null);
    const [loadingEdit, setLoadingEdit] = useState(false);
    const titleRef = useRef(null);

    useEffect(() => {
        setThumb(null);
        setRemoveThumb(false);
        setFile(null);
        setErrors({});
        setFailure(null);
        if (!editing) {
            setForm(blank);
            return;
        }
        setLoadingEdit(true);
        api.get(`/library/${editing.id}`)
            .then((v) => {
                setForm({ title: v.title, sequence_title: v.sequence_title ?? '', transcript: v.transcript });
                titleRef.current?.focus();
            })
            .catch((e) => setFailure(e.message))
            .finally(() => setLoadingEdit(false));
    }, [editing]);

    const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
    const err = (k) => errors[k]?.[0];

    async function submit(e) {
        e.preventDefault();
        setBusy(true);
        setErrors({});
        setFailure(null);

        const body = new FormData();
        body.append('title', form.title);
        body.append('sequence_title', form.sequence_title);
        if (file) body.append('transcript_file', file);
        else if (!editing || form.transcript) body.append('transcript', form.transcript);
        if (thumb) body.append('thumbnail', thumb);
        if (removeThumb && !thumb) body.append('remove_thumbnail', '1');

        try {
            const saved = await api.post(editing ? `/library/${editing.id}` : '/library', body);
            onSaved(saved, Boolean(editing));
            if (!editing) {
                setForm(blank);
                setThumb(null);
                setFile(null);
            }
        } catch (e2) {
            if (e2.status === 422) setErrors(e2.data?.errors ?? {});
            else setFailure(e2.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <form onSubmit={submit} className="space-y-4 bg-paper-2 p-4 sm:p-5 border-t-[3px] border-ink self-start lg:sticky lg:top-4" noValidate>
            <div className="flex items-baseline justify-between gap-3">
                <h1 className="cond text-[1.75rem] font-bold leading-tight tracking-[-0.01em]">{editing ? 'Edit video' : 'Add a video'}</h1>
                {editing && (
                    <Button variant="quiet" icon={X} onClick={onCancel} className="h-8">
                        Cancel
                    </Button>
                )}
            </div>

            {loadingEdit ? (
                <div className="space-y-3">
                    <Skeleton className="h-10" />
                    <Skeleton className="h-10" />
                    <Skeleton className="h-40" />
                </div>
            ) : (
                <>
                    <Field label="Title" htmlFor="v-title" error={err('title')}>
                        <Input id="v-title" ref={titleRef} value={form.title} onChange={set('title')} maxLength={200} required aria-invalid={Boolean(err('title')) || undefined} />
                    </Field>
                    <Field label="Sequence title" htmlFor="v-seq" optional error={err('sequence_title')} hint="The series or sequence this video belongs to.">
                        <Input id="v-seq" value={form.sequence_title} onChange={set('sequence_title')} maxLength={200} />
                    </Field>
                    <Field label="Thumbnail" optional>
                        <ThumbnailPicker
                            existing={editing?.thumbnail_url}
                            file={thumb}
                            onFile={(f) => {
                                setThumb(f);
                                if (f) setRemoveThumb(false);
                            }}
                            removed={removeThumb}
                            onRemoveExisting={() => setRemoveThumb(true)}
                            error={err('thumbnail')}
                        />
                    </Field>
                    <Field label="Transcript" htmlFor="v-transcript" error={err('transcript')}>
                        <Textarea
                            id="v-transcript"
                            rows={8}
                            value={file ? '' : form.transcript}
                            onChange={set('transcript')}
                            disabled={Boolean(file)}
                            placeholder={file ? 'Using the uploaded file instead.' : 'Paste the video transcript…'}
                            aria-invalid={Boolean(err('transcript')) || undefined}
                        />
                    </Field>
                    <FileDrop accept={ACCEPT} file={file} onFile={setFile} label="Upload transcript" hint=".txt .md .srt .vtt" invalid={Boolean(err('transcript_file'))} />
                    {err('transcript_file') && <p className="text-[0.8125rem] text-danger">{err('transcript_file')}</p>}

                    {failure && <Notice tone="error" title="Could not save.">{failure}</Notice>}

                    <Button type="submit" icon={editing ? Pencil : Plus} busy={busy} disabled={!form.title.trim()} className="w-full h-11">
                        {editing ? 'Save changes' : 'Add to library'}
                    </Button>
                    <p className="text-[0.8125rem] text-ink-3">After saving, the AI tags each video with a topic and keywords so new transcripts can be matched to it.</p>
                </>
            )}
        </form>
    );
}

function IndexState({ v, onReindex }) {
    if (v.index_status === 'indexed') return null;
    if (v.index_status === 'pending') {
        return <span className="caps bg-pick px-1.5 py-0.5 text-2xs font-bold text-[#17171a]">Indexing</span>;
    }
    return (
        <span className="flex flex-wrap items-center gap-2">
            <span className="caps bg-danger px-1.5 py-0.5 text-2xs font-bold text-paper" title={v.index_error ?? ''}>
                Not indexed
            </span>
            <button type="button" onClick={onReindex} className="inline-flex items-center gap-1 text-[0.8125rem] underline hover:text-ink text-ink-2">
                <RotateCcw className="size-3" aria-hidden /> Try again
            </button>
        </span>
    );
}

function VideoRow({ v, active, onEdit, onDeleted, onChanged }) {
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);

    return (
        <li className={cx('grid grid-cols-[6rem_1fr] sm:grid-cols-[8.5rem_1fr_auto] gap-x-4 gap-y-2 border-b border-rule px-1 py-3', active && 'bg-pick/30')}>
            <Thumb src={v.thumbnail_url} alt="" />
            <div className="min-w-0">
                <h3 className="cond text-[1.0625rem] font-bold leading-snug">{v.title}</h3>
                <p className="text-[0.8125rem]">
                    {v.sequence_title ? <span className="font-medium text-lib">{v.sequence_title}</span> : <span className="text-ink-3">No sequence title</span>}
                    <span className="nums text-ink-3"> · {formatNumber(v.transcript_chars)} characters</span>
                </p>
                {v.topic && <p className="mt-1 text-[0.875rem]">{v.topic}</p>}
                {v.keywords?.length > 0 && <p className="mt-0.5 truncate text-[0.8125rem] text-ink-2">{v.keywords.slice(0, 8).join(' · ')}</p>}
                <div className="mt-1.5">
                    <IndexState v={v} onReindex={() => api.post(`/library/${v.id}/reindex`).then(onChanged)} />
                </div>
            </div>
            <div className="col-span-2 sm:col-span-1 flex items-start gap-1 sm:flex-col sm:items-end">
                {confirming ? (
                    <>
                        <Button
                            variant="danger"
                            icon={Trash2}
                            busy={busy}
                            className="h-8"
                            onClick={async () => {
                                setBusy(true);
                                await api.delete(`/library/${v.id}`);
                                onDeleted(v);
                            }}
                        >
                            Delete
                        </Button>
                        <Button variant="quiet" className="h-8" onClick={() => setConfirming(false)}>
                            Keep
                        </Button>
                    </>
                ) : (
                    <>
                        <Button variant="quiet" icon={Pencil} className="h-8" onClick={() => onEdit(v)}>
                            Edit
                        </Button>
                        <Button variant="quiet" icon={Trash2} className="h-8" onClick={() => setConfirming(true)} aria-label={`Delete ${v.title}`}>
                            Delete
                        </Button>
                    </>
                )}
            </div>
        </li>
    );
}

export default function Library() {
    const [query, setQuery] = useState('');
    const [editing, setEditing] = useState(null);
    const { data, error, loading, reload, setData } = usePoll(() => api.get('/library'), {
        interval: 3000,
        shouldPoll: (list) => list?.some((v) => v.index_status === 'pending'),
    });

    const shown = useMemo(() => {
        if (!data) return [];
        const q = query.trim().toLowerCase();
        if (!q) return data;
        return data.filter((v) => [v.title, v.sequence_title, v.topic, ...(v.keywords ?? [])].some((s) => s?.toLowerCase().includes(q)));
    }, [data, query]);

    return (
        <div className="grid gap-8 lg:grid-cols-[minmax(22rem,28rem)_1fr] lg:gap-10">
            <VideoSlip
                editing={editing}
                onCancel={() => setEditing(null)}
                onSaved={(saved, wasEdit) => {
                    setData((list) => (wasEdit ? list.map((v) => (v.id === saved.id ? { ...v, ...saved } : v)) : [saved, ...(list ?? [])]));
                    setEditing(null);
                    reload();
                }}
            />

            <section aria-labelledby="lib-head" className="min-w-0">
                <SectionHead title={<span id="lib-head">Library</span>}>
                    {data && <span className="nums text-[0.8125rem] text-ink-2">{plural(data.length, 'video')}</span>}
                </SectionHead>

                {data?.length > 0 && (
                    <div className="relative mb-1 mt-1">
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-3" aria-hidden />
                        <Input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Filter by title, sequence, topic or keyword" className="pl-9" aria-label="Filter library" />
                    </div>
                )}

                {loading && !data ? (
                    <div className="space-y-px">
                        {[0, 1, 2].map((i) => (
                            <Skeleton key={i} className="h-24" />
                        ))}
                    </div>
                ) : error ? (
                    <Notice tone="error" title="Could not load the library.">{error.message}</Notice>
                ) : data.length === 0 ? (
                    <div className="border-b border-rule py-10">
                        <p className="cond text-[1.25rem] font-bold">Your library is empty.</p>
                        <p className="mt-1 max-w-[60ch] text-ink-2">
                            Add the videos you already have: a title, the sequence it belongs to, a thumbnail and its transcript. Every new analysis is ranked
                            against these.
                        </p>
                    </div>
                ) : shown.length === 0 ? (
                    <p className="border-b border-rule py-6 text-ink-2">No videos match “{query}”.</p>
                ) : (
                    <ol>
                        {shown.map((v) => (
                            <VideoRow
                                key={v.id}
                                v={v}
                                active={editing?.id === v.id}
                                onEdit={(video) => {
                                    setEditing(video);
                                    window.scrollTo({ top: 0, behavior: 'smooth' });
                                }}
                                onDeleted={(video) => {
                                    setData((list) => list.filter((x) => x.id !== video.id));
                                    if (editing?.id === video.id) setEditing(null);
                                }}
                                onChanged={reload}
                            />
                        ))}
                    </ol>
                )}
            </section>
        </div>
    );
}
