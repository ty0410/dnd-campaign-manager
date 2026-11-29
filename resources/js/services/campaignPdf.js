// Campaña en PDF: descripción, personajes, PNJ, lugares, sesiones y encuentros (con sus monstruos).
import { loadPdfLib } from './characterPdf';
import { groupMonsters } from './monsters';

const PAGE = { width: 595, height: 842, margin: 50 };

// Helvetica solo admite WinAnsi: se normalizan los caracteres que no caben.
const clean = (text) => String(text ?? '')
    .replace(/[‘’]/g, "'").replace(/[“”]/g, '"')
    .replace(/[–—]/g, '-').replace(/…/g, '...').replace(/×/g, 'x')
    .replace(/[^\n\x20-\x7E -ÿ]/g, '');

const dateText = (value) => {
    if (!value) return '';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' });
};

export async function downloadCampaignPdf({ campaign, characters = [], npcs = [], locations = [], sessions = [], encounters = [] }) {
    const { PDFDocument, StandardFonts, rgb } = await loadPdfLib();
    const pdf = await PDFDocument.create();
    const font = await pdf.embedFont(StandardFonts.Helvetica);
    const bold = await pdf.embedFont(StandardFonts.HelveticaBold);
    const ink = rgb(0.13, 0.11, 0.1);
    const accent = rgb(0.55, 0.12, 0.12);
    const muted = rgb(0.4, 0.37, 0.35);
    const width = PAGE.width - PAGE.margin * 2;

    let page = pdf.addPage([PAGE.width, PAGE.height]);
    let y = PAGE.height - PAGE.margin;

    const ensure = (needed) => {
        if (y - needed >= PAGE.margin) return;
        page = pdf.addPage([PAGE.width, PAGE.height]);
        y = PAGE.height - PAGE.margin;
    };

    const wrap = (text, usedFont, size, maxWidth) => {
        const lines = [];
        for (const paragraph of clean(text).split('\n')) {
            let line = '';
            for (const word of paragraph.split(/\s+/).filter(Boolean)) {
                const test = line ? `${line} ${word}` : word;
                if (usedFont.widthOfTextAtSize(test, size) > maxWidth && line) { lines.push(line); line = word; } else line = test;
            }
            lines.push(line);
        }
        return lines;
    };

    const write = (text, { size = 10, usedFont = font, color = ink, indent = 0, gap = 3 } = {}) => {
        for (const line of wrap(text, usedFont, size, width - indent)) {
            ensure(size + gap);
            y -= size + gap;
            if (line) page.drawText(line, { x: PAGE.margin + indent, y, size, font: usedFont, color });
        }
    };

    const section = (title) => {
        ensure(40);
        y -= 18;
        write(title.toUpperCase(), { size: 13, usedFont: bold, color: accent });
        page.drawLine({ start: { x: PAGE.margin, y: y - 3 }, end: { x: PAGE.width - PAGE.margin, y: y - 3 }, thickness: 1, color: accent });
        y -= 6;
    };

    const entry = (title, meta, body) => {
        ensure(34);
        y -= 4;
        write(title, { size: 11, usedFont: bold });
        if (meta) write(meta, { size: 9, color: muted, indent: 8, gap: 2 });
        if (body) write(body, { size: 10, indent: 8 });
    };

    write(campaign.name || 'Campaña', { size: 24, usedFont: bold, color: accent, gap: 6 });
    if (campaign.master?.name) write(`Dungeon Master: ${campaign.master.name}`, { size: 11, color: muted });
    if (campaign.description) { y -= 6; write(campaign.description, { size: 11 }); }

    if (characters.length) {
        section('Personajes');
        for (const character of characters) {
            const classes = (character.character_classes || []).map((c) => `${c.class} ${c.level}`).join(' / ');
            entry(character.name, [character.race, classes || (character.level ? `Nivel ${character.level}` : ''), character.user?.name ? `Jugador: ${character.user.name}` : ''].filter(Boolean).join(' · '));
        }
    }

    if (npcs.length) {
        section('Personajes no jugadores');
        npcs.forEach((npc) => entry(npc.name, '', npc.description));
    }

    if (locations.length) {
        section('Lugares');
        locations.forEach((location) => entry(location.name, location.type, location.description));
    }

    if (sessions.length) {
        section('Sesiones');
        sessions.forEach((session) => entry(session.title, dateText(session.session_date), session.summary));
    }

    if (encounters.length) {
        section('Encuentros');
        for (const encounter of encounters) {
            const groups = groupMonsters(encounter.combatants);
            entry(encounter.name, '', groups.length ? groups.map((group) => `${group.count} x ${group.name}`).join(', ') : 'Sin monstruos.');
        }
    }

    const pages = pdf.getPages();
    pages.forEach((p, index) => p.drawText(`${clean(campaign.name)} - ${index + 1}/${pages.length}`, { x: PAGE.margin, y: 28, size: 8, font, color: muted }));

    const blob = new Blob([await pdf.save()], { type: 'application/pdf' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${(campaign.name || 'campana').replace(/[^\w-]+/g, '_')}.pdf`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}
