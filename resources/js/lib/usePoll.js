import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Loads `fetcher()` once, then keeps re-running it every `interval` ms while
 * `shouldPoll(data)` is true. Returns { data, error, loading, reload, setData }.
 */
export function usePoll(fetcher, { interval = 1500, shouldPoll = () => false, deps = [] } = {}) {
    const [data, setData] = useState(null);
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(true);
    const timer = useRef();
    const alive = useRef(true);
    const fetcherRef = useRef(fetcher);
    const shouldPollRef = useRef(shouldPoll);
    fetcherRef.current = fetcher;
    shouldPollRef.current = shouldPoll;

    const run = useCallback(async () => {
        clearTimeout(timer.current);
        try {
            const next = await fetcherRef.current();
            if (!alive.current) return;
            setData(next);
            setError(null);
            if (shouldPollRef.current(next)) {
                timer.current = setTimeout(run, interval);
            }
        } catch (e) {
            if (!alive.current) return;
            setError(e);
        } finally {
            if (alive.current) setLoading(false);
        }
    }, [interval]);

    useEffect(() => {
        alive.current = true;
        setLoading(true);
        run();
        return () => {
            alive.current = false;
            clearTimeout(timer.current);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);

    return { data, error, loading, reload: run, setData };
}
