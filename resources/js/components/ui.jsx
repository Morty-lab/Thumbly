import { forwardRef } from 'react';
import { Film, LoaderCircle } from 'lucide-react';

const cx = (...classes) => classes.filter(Boolean).join(' ');
export { cx };

const buttonBase =
    'inline-flex items-center justify-center gap-2 h-10 px-4 caps text-[0.8125rem] font-semibold transition-colors duration-150 disabled:opacity-45 disabled:cursor-not-allowed select-none';

const buttonVariants = {
    primary: 'bg-ink text-paper hover:enabled:bg-ink/85 active:enabled:bg-ink',
    secondary: 'border border-ink text-ink hover:enabled:bg-paper-2 active:enabled:bg-rule/40',
    quiet: 'text-ink-2 hover:enabled:text-ink hover:enabled:bg-paper-2 px-2.5',
    danger: 'border border-danger text-danger hover:enabled:bg-danger hover:enabled:text-paper',
};

export function Button({ variant = 'primary', busy = false, icon: Icon, className, children, disabled, ...props }) {
    return (
        <button
            type="button"
            className={cx(buttonBase, buttonVariants[variant], className)}
            disabled={disabled || busy}
            aria-busy={busy || undefined}
            {...props}
        >
            {busy ? <LoaderCircle className="size-4 animate-spin" aria-hidden /> : Icon ? <Icon className="size-4" aria-hidden /> : null}
            {children}
        </button>
    );
}

export function Field({ label, hint, error, htmlFor, children, optional }) {
    return (
        <div className="space-y-1.5">
            <div className="flex items-baseline justify-between gap-3">
                <label htmlFor={htmlFor} className="caps text-2xs font-semibold text-ink-2">
                    {label}
                </label>
                {optional && <span className="text-2xs text-ink-3">Optional</span>}
            </div>
            {children}
            {error ? (
                <p className="text-[0.8125rem] text-danger" role="alert">
                    {error}
                </p>
            ) : hint ? (
                <p className="text-[0.8125rem] text-ink-3">{hint}</p>
            ) : null}
        </div>
    );
}

const fieldClass =
    'w-full bg-sheet border border-rule px-3 text-ink transition-colors duration-150 hover:border-ink-3 focus:border-ink focus:outline-none focus-visible:outline-2 focus-visible:outline-lib aria-invalid:border-danger';

export const Input = forwardRef(function Input({ className, ...props }, ref) {
    return <input ref={ref} className={cx(fieldClass, 'h-10', className)} {...props} />;
});

export const Textarea = forwardRef(function Textarea({ className, ...props }, ref) {
    return <textarea ref={ref} className={cx(fieldClass, 'py-2.5 leading-relaxed resize-y', className)} {...props} />;
});

/** Fixed 16:9 thumbnail; every result in the app uses this one size per context. */
export function Thumb({ src, alt = '', className }) {
    return (
        <div className={cx('relative aspect-video shrink-0 overflow-hidden bg-paper-2 border border-rule', className)}>
            {src ? (
                <img src={src} alt={alt} loading="lazy" className="absolute inset-0 size-full object-cover" />
            ) : (
                <Film className="absolute inset-0 m-auto size-5 text-ink-3" aria-hidden />
            )}
        </div>
    );
}

/** Heavy ink rule + condensed heading: the listings section head. */
export function SectionHead({ title, children, as: Tag = 'h2', className }) {
    return (
        <div className={cx('flex items-end justify-between gap-4 border-t-[3px] border-ink pt-2 pb-2', className)}>
            <Tag className="cond text-[1.375rem] leading-tight font-bold tracking-[-0.01em]">{title}</Tag>
            {children && <div className="flex items-center gap-2">{children}</div>}
        </div>
    );
}

export function Notice({ tone = 'info', title, children, action }) {
    const tones = {
        info: 'border-rule bg-paper-2',
        warn: 'border-warn/50 bg-pick/25',
        error: 'border-danger/60 bg-danger/8',
    };
    return (
        <div className={cx('border px-4 py-3 text-[0.875rem]', tones[tone])} role={tone === 'error' ? 'alert' : 'status'}>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="space-y-1 min-w-0">
                    {title && <p className="font-semibold">{title}</p>}
                    {children && <div className="text-ink-2 break-words">{children}</div>}
                </div>
                {action}
            </div>
        </div>
    );
}

export function Skeleton({ className }) {
    return <div className={cx('skeleton', className)} aria-hidden />;
}
