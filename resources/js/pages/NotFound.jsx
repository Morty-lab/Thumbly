import { Link } from 'react-router-dom';

export default function NotFound() {
    return (
        <section className="border-t-[3px] border-ink pt-3">
            <h1 className="cond text-[2.25rem] font-extrabold leading-tight">Not in this issue.</h1>
            <p className="mt-1 text-ink-2">
                There is no page at this address.{' '}
                <Link to="/" className="underline">
                    Start a new analysis
                </Link>
                .
            </p>
        </section>
    );
}
