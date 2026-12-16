import { useId, useRef, useState } from 'react';
import { FileText, X } from 'lucide-react';
import { cx } from './ui';

/** A ruled drop slot for one file, with a real file input underneath for keyboard use. */
export default function FileDrop({ accept, file, onFile, label, hint, invalid }) {
    const id = useId();
    const input = useRef(null);
    const [over, setOver] = useState(false);

    const pick = (files) => {
        const f = files?.[0];
        if (f) onFile(f);
    };

    if (file) {
        return (
            <div className="flex items-center gap-3 border border-ink bg-sheet px-3 h-12">
                <FileText className="size-4 shrink-0 text-ink-2" aria-hidden />
                <span className="min-w-0 flex-1 truncate text-[0.875rem] font-medium">{file.name}</span>
                <span className="nums text-2xs text-ink-3">{Math.max(1, Math.round(file.size / 1024))} KB</span>
                <button
                    type="button"
                    onClick={() => {
                        onFile(null);
                        if (input.current) input.current.value = '';
                    }}
                    className="-mr-1 p-1 text-ink-2 hover:text-ink"
                    aria-label={`Remove ${file.name}`}
                >
                    <X className="size-4" aria-hidden />
                </button>
            </div>
        );
    }

    return (
        <label
            htmlFor={id}
            onDragOver={(e) => {
                e.preventDefault();
                setOver(true);
            }}
            onDragLeave={() => setOver(false)}
            onDrop={(e) => {
                e.preventDefault();
                setOver(false);
                pick(e.dataTransfer.files);
            }}
            className={cx(
                'flex cursor-pointer items-center gap-3 border border-dashed px-3 h-12 text-[0.875rem] transition-colors duration-150',
                over ? 'border-ink bg-pick/40' : invalid ? 'border-danger' : 'border-ink-3 hover:border-ink hover:bg-paper-2',
                'has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-lib has-[:focus-visible]:outline-offset-2',
            )}
        >
            <FileText className="size-4 shrink-0 text-ink-2" aria-hidden />
            <span className="min-w-0 flex-1 truncate">
                <span className="font-medium underline">{label}</span>
                <span className="text-ink-3"> {hint}</span>
            </span>
            <input id={id} ref={input} type="file" accept={accept} className="sr-only" onChange={(e) => pick(e.target.files)} />
        </label>
    );
}
