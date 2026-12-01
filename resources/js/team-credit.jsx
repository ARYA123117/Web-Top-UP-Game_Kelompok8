import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import BounceCards from './team/BounceCards';
import './team-credit.css';

const avatar = (name, i) => {
    const pairs = [['#7c3aed', '#d946ef'], ['#0891b2', '#7c3aed'], ['#db2777', '#f59e0b'], ['#059669', '#22d3ee']];
    const [a, b] = pairs[i % pairs.length];
    const ini = (name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase();
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient></defs><rect width="400" height="400" fill="url(#g)"/><text x="200" y="240" font-family="Arial,sans-serif" font-size="150" font-weight="800" fill="white" fill-opacity=".92" text-anchor="middle">${ini}</text></svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
};

function useWide() {
    const get = () => (typeof window !== 'undefined' ? window.innerWidth >= 700 : true);
    const [wide, setWide] = useState(get);
    useEffect(() => {
        const on = () => setWide(get());
        window.addEventListener('resize', on);
        return () => window.removeEventListener('resize', on);
    }, []);
    return wide;
}

const COLORS = ['#a855f7', '#e879f9', '#22d3ee', '#34d399', '#f59e0b', '#fb7185'];

function IdCard({ m, i, scale }) {
    return (
        <div className="tc-id" style={{ '--c': COLORS[i % COLORS.length], fontSize: `${scale}px` }}>
            <div className="tc-id-top">
                <span className="tc-id-brand">
                    <svg width="1.5em" height="1.5em" viewBox="0 0 40 40" fill="none" aria-hidden="true"><path d="M20 2.5 35.5 11.25v17.5L20 37.5 4.5 28.75v-17.5L20 2.5Z" fill="#150f2e" stroke="#a78bfa" strokeWidth="2.4" strokeLinejoin="round" /><path d="M22.4 9.5 12.5 21.2h6.4l-1.5 9.3 9.9-11.9h-6.5l1.6-9.1Z" fill="#fff" /></svg>
                    SUKI CELL
                </span>
                <i>{m.badge || 'TIM'}</i>
            </div>
            <div className="tc-id-photo"><img src={m.photo} alt={m.name} draggable="false" /></div>
            <div className="tc-id-info">
                <h3 className="tc-id-name">{m.name}</h3>
                <p className="tc-id-role">{m.role}</p>
                {(m.idLabel || m.idValue) && (
                    <div className="tc-id-bar"><span>{(m.idLabel || '').toUpperCase()}</span><b>{m.idValue}</b></div>
                )}
            </div>
        </div>
    );
}

function Team({ members }) {
    const wide = useWide();
    const size = wide ? 230 : 128;
    const items = members.map((m, i) => ({ alt: m.name, color: COLORS[i % COLORS.length], content: <IdCard m={m} i={i} scale={size / 16} /> }));
    const cfg = wide
        ? { containerWidth: 900, containerHeight: 400, cardSize: size, spread: 200, pushDistance: 75 }
        : { containerWidth: 350, containerHeight: 250, cardSize: size, spread: 78, pushDistance: 34 };

    return (
        <div className="tc-wrap">
            <BounceCards
                images={items}
                {...cfg}
                cardRatio={1.4}
                rotation={wide ? 9 : 7}
                arc={wide ? 16 : 6}
                hoverScale={1.1}
                bounciness={0.7}
                borderWidth={0}
                borderColor="#0d0720"
                radius={wide ? 18 : 12}
            />
        </div>
    );
}

export function mountTeam(el) {
    const raw = JSON.parse(el.dataset.team || '[]');
    const members = raw.map((m, i) => ({ ...m, key: m.id ?? i, photo: m.photo || avatar(m.name, i) }));
    if (!members.length) return;
    createRoot(el).render(<Team members={members} />);
}
