import { CLASS_LABELS } from './multiclass';

export const PLAY_STYLES = [
    { key: 'narrativo', label: 'Narrativo', icon: 'book' },
    { key: 'combate', label: 'Combate', icon: 'swords' },
    { key: 'exploracion', label: 'Exploración', icon: 'pin' },
    { key: 'interpretacion', label: 'Interpretación', icon: 'npc' },
    { key: 'estrategia', label: 'Estrategia', icon: 'crown' },
];

export const playStyleLabel = (key) => PLAY_STYLES.find((style) => style.key === key)?.label || '';
export const classLabel = (key) => CLASS_LABELS[key] || '';
export const CLASS_OPTIONS = Object.entries(CLASS_LABELS).map(([key, label]) => ({ key, label }));
