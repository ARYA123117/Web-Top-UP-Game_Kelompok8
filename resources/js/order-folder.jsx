import { createRoot } from 'react-dom/client';
import Folder from './folder/Folder';
import './order-folder.css';

const ICONS = {gamepad: <><path d="M6 12h4M8 10v4M15 13h.01M18 11h.01"/><rect x="2" y="6" width="20" height="12" rx="5"/></>,sliders: <><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></>,wallet: <><path d="M3 7a2 2 0 0 1 2-2h13v4"/><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M16 14h2"/></>,bolt: <><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></>};
const Step = ({ n, title, text, color, icon }) => (
    <div className="of-card" style={{ '--c': color }}>
        <span className="of-num">{n}</span>
        <span className="of-ico">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">{ICONS[icon]}</svg>
        </span>
        <span className="of-step">LANGKAH {n}</span>
        <span className="of-title">{title}</span>
        <span className="of-text">{text}</span>
        <span className="of-bar" />
    </div>
);

export function mountOrderFolder(el) {
    const steps = JSON.parse(el.dataset.steps || '[]');
    const colors = ['#a855f7', '#e879f9', '#22d3ee', '#34d399'];
    const icons = ['gamepad', 'sliders', 'wallet', 'bolt'];
    const items = steps.map((s, i) => ({
        content: <Step n={i + 1} title={s.title} text={s.text} color={colors[i % 4]} icon={icons[i % 4]} />,
    }));
    const small = window.matchMedia('(max-width: 640px)').matches;
    createRoot(el).render(
        <div className="of-wrap"><Folder
            items={items}
            label="Cara Order"
            color="#7c3aed"
            paperColor="#0d0720"
            variant="solid"
            layout={small ? 'stack' : 'row'}
            theme="dark"
            size={small ? 1.1 : 1.55}
            zoomOnClick={true}
            draggable={false}
            peek={true}
            tilt={0.8}
            bounce={0.5}
            defaultOpen={false}
        /></div>,
    );
}
