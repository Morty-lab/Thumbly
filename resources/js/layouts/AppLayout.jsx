import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom';
import { api } from '@/lib/api';
import { issueDate } from '@/lib/format';
import { cx } from '@/components/ui';

const TABS = [
    { to: '/', label: 'New analysis', end: true },
    { to: '/library', label: 'Library' },
    { to: '/settings', label: 'Settings' },
];

/** Readiness line in the masthead: tells you at a glance if keys are missing. */
function Readiness() {
    const [status, setStatus] = useState(null);
    const { pathname } = useLocation();

    useEffect(() => {
        api.get('/system/status').then(setStatus).catch(() => setStatus(null));
    }, [pathname]);

    if (!status) return null;

    const ai = status.ai.providers.filter((p) => p.configured).length;
    const missing = ai === 0 || !status.youtube.configured;

    return (
        <Link
            to="/settings"
            className={cx('nums py-2 text-[0.8125rem] hover:underline', missing ? 'font-semibold text-danger' : 'text-ink-2')}
        >
            {ai === 0 ? 'No AI key set' : `${ai} AI provider${ai === 1 ? '' : 's'}`}
            {' · '}
            {status.youtube.configured ? 'YouTube ready' : 'No YouTube key'}
        </Link>
    );
}

export default function AppLayout() {
    return (
        <div className="min-h-dvh">
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-2 focus:bg-pick focus:px-3 focus:py-1 focus:text-[#17171a]">
                Skip to content
            </a>
            <header className="border-t-[6px] border-ink">
                <div className="mx-auto max-w-[90rem] px-4 sm:px-6">
                    <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-1 border-b border-ink py-3">
                        <Link to="/" className="cond-tight text-[2rem] font-black leading-none tracking-[-0.02em] uppercase">
                            {import.meta.env.VITE_APP_NAME}
                        </Link>
                        <p className="text-[0.8125rem] text-ink-2">{issueDate()}</p>
                    </div>
                    <nav className="flex flex-wrap items-center justify-between gap-x-6 border-b border-rule" aria-label="Main">
                        <ul className="flex">
                            {TABS.map((t) => (
                                <li key={t.to}>
                                    <NavLink
                                        to={t.to}
                                        end={t.end}
                                        className={({ isActive }) =>
                                            cx(
                                                'caps -mb-px block border-b-[3px] px-3 py-2.5 text-[0.8125rem] font-semibold transition-colors duration-150 first:pl-0',
                                                isActive ? 'border-ink text-ink' : 'border-transparent text-ink-2 hover:text-ink hover:border-rule',
                                            )
                                        }
                                    >
                                        {t.label}
                                    </NavLink>
                                </li>
                            ))}
                        </ul>
                        <Readiness />
                    </nav>
                </div>
            </header>
            <main id="main" className="mx-auto max-w-[90rem] px-4 pt-6 pb-16 sm:px-6">
                <Outlet />
            </main>
        </div>
    );
}
