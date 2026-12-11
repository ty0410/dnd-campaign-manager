// Campaña en PDF: descripción, personajes, PNJ, lugares, sesiones y encuentros (con sus monstruos).
// Estética a juego con la web: cabecera violeta oscuro, acentos dorados y fichas lavanda.
// Los personajes, PNJ y lugares muestran su foto en un círculo pequeño a la izquierda.
import { loadPdfLib } from './characterPdf';
import { groupMonsters } from './monsters';

const PAGE = { width: 595, height: 842, margin: 44 };
const HEADER_HEIGHT = 128;
const AVATAR = 34;
const PAD = 9;

// Helvetica solo admite WinAnsi: se normalizan los caracteres que no caben.
const clean = (text) => String(text ?? '')
    .replace(/[‘’]/g, "'").replace(/[“”]/g, '"')
    .replace(/[–—]/g, '-').replace(/…/g, '...').replace(/×/g, 'x')
    .replace(/[^\n\x20-\x7E -ÿ]/g, '');

const dateText = (value) => {
    if (!value) return '';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' });
};

const blobToCanvas = async (url, width, height, { circle = false, focusY = 0.5 } = {}) => {
    const response = await fetch(url);
    if (!response.ok) throw new Error('imagen no disponible');
    const bitmap = await createImageBitmap(await response.blob());
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (circle) {
        ctx.beginPath();
        ctx.arc(width / 2, height / 2, width / 2, 0, Math.PI * 2);
        ctx.clip();
    }
    // Recorte tipo «cover»: llena el hueco sin deformar la imagen.
    const scale = Math.max(width / bitmap.width, height / bitmap.height);
    const drawW = bitmap.width * scale;
    const drawH = bitmap.height * scale;
    ctx.drawImage(bitmap, (width - drawW) / 2, (height - drawH) * focusY, drawW, drawH);
    return canvas;
};

const canvasBytes = async (canvas, type) => {
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, 0.85));
    return blob.arrayBuffer();
};

export async function downloadCampaignPdf({ campaign, characters = [], npcs = [], locations = [], sessions = [], encounters = [] }) {
    const { PDFDocument, StandardFonts, rgb } = await loadPdfLib();
    const pdf = await PDFDocument.create();
    const font = await pdf.embedFont(StandardFonts.Helvetica);
    const bold = await pdf.embedFont(StandardFonts.HelveticaBold);

    // Paleta de la web (violeta oscuro + dorado).
    const night = rgb(0.075, 0.043, 0.188);
    const violet = rgb(0.30, 0.227, 0.588);
    const gold = rgb(0.965, 0.769, 0.271);
    const card = rgb(0.945, 0.935, 0.99);
    const ink = rgb(0.105, 0.063, 0.267);
    const muted = rgb(0.36, 0.31, 0.54);
    const lilac = rgb(0.80, 0.76, 0.95);
    const width = PAGE.width - PAGE.margin * 2;

    let page;
    let y;

    const newPage = (first = false) => {
        page = pdf.addPage([PAGE.width, PAGE.height]);
        if (first) {
            y = PAGE.height - HEADER_HEIGHT - 20;
            return;
        }
        page.drawRectangle({ x: 0, y: PAGE.height - 10, width: PAGE.width, height: 10, color: night });
        page.drawRectangle({ x: 0, y: PAGE.height - 12, width: PAGE.width, height: 2, color: gold });
        y = PAGE.height - 36;
    };

    const ensure = (needed) => {
        if (y - needed >= PAGE.margin + 10) return;
        newPage();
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

    // ---- Imágenes ---------------------------------------------------------
    const avatarCache = new Map();
    const avatarFor = async (url) => {
        if (!url) return null;
        if (!avatarCache.has(url)) {
            try {
                const canvas = await blobToCanvas(url, 192, 192, { circle: true, focusY: 0.25 });
                avatarCache.set(url, await pdf.embedPng(await canvasBytes(canvas, 'image/png')));
            } catch {
                avatarCache.set(url, null);
            }
        }
        return avatarCache.get(url);
    };

    // ---- Cabecera -----------------------------------------------------------
    newPage(true);
    page.drawRectangle({ x: 0, y: PAGE.height - HEADER_HEIGHT, width: PAGE.width, height: HEADER_HEIGHT, color: night });
    if (campaign.image_url) {
        try {
            const canvas = await blobToCanvas(campaign.image_url, 1190, Math.round(1190 * HEADER_HEIGHT / PAGE.width), { focusY: 0.4 });
            const cover = await pdf.embedJpg(await canvasBytes(canvas, 'image/jpeg'));
            page.drawImage(cover, { x: 0, y: PAGE.height - HEADER_HEIGHT, width: PAGE.width, height: HEADER_HEIGHT });
            page.drawRectangle({ x: 0, y: PAGE.height - HEADER_HEIGHT, width: PAGE.width, height: HEADER_HEIGHT, color: night, opacity: 0.68 });
        } catch { /* sin portada: se queda el fondo liso */ }
    }
    page.drawRectangle({ x: 0, y: PAGE.height - HEADER_HEIGHT - 3, width: PAGE.width, height: 3, color: gold });

    // El título se reduce si el nombre es largo, para que nunca se salga de la página.
    const title = clean(campaign.name || 'Campaña').replace(/\s+/g, ' ');
    let titleSize = 28;
    while (titleSize > 14 && bold.widthOfTextAtSize(title, titleSize) > width) titleSize -= 1;
    page.drawText(title, { x: PAGE.margin, y: PAGE.height - 70, size: titleSize, font: bold, color: gold });
    if (campaign.master?.name) {
        page.drawText(clean(`Dungeon Master: ${campaign.master.name}`), { x: PAGE.margin, y: PAGE.height - 94, size: 11, font, color: lilac });
    }
    page.drawText('DIARIO DE CAMPAÑA', { x: PAGE.margin, y: PAGE.height - 112, size: 7.5, font: bold, color: gold });

    // ---- Texto suelto ---------------------------------------------------------
    const write = (text, { size = 10, usedFont = font, color = ink, gap = 3 } = {}) => {
        for (const line of wrap(text, usedFont, size, width)) {
            ensure(size + gap);
            y -= size + gap;
            if (line) page.drawText(line, { x: PAGE.margin, y, size, font: usedFont, color });
        }
    };

    if (campaign.description) write(campaign.description, { size: 11, gap: 4 });

    // ---- Secciones ----------------------------------------------------------------
    // El título de sección se dibuja junto con su primera ficha, para no quedar huérfano al final de una página.
    let pendingSection = null;
    const section = (titleText, count) => { pendingSection = { titleText, count }; };

    const drawSection = ({ titleText, count }) => {
        y -= 16;
        page.drawRectangle({ x: PAGE.margin, y: y - 22, width, height: 22, color: night });
        page.drawRectangle({ x: PAGE.margin, y: y - 22, width: 4, height: 22, color: gold });
        page.drawText(clean(titleText).toUpperCase(), { x: PAGE.margin + 14, y: y - 15, size: 11, font: bold, color: gold });
        if (count) {
            const label = String(count);
            page.drawText(label, { x: PAGE.margin + width - 12 - bold.widthOfTextAtSize(label, 10), y: y - 15, size: 10, font: bold, color: lilac });
        }
        y -= 22 + 8;
    };

    /**
     * Ficha: tarjeta lavanda con franja violeta a la izquierda.
     * `avatar`: undefined = sin columna de foto; null = hueco con inicial; imagen = foto circular.
     */
    const entry = ({ title: name, meta, body, avatar, initial }) => {
        const hasColumn = avatar !== undefined;
        const textX = PAGE.margin + 12 + (hasColumn ? AVATAR + 10 : 0);
        const textWidth = PAGE.margin + width - 10 - textX;

        const lines = [];
        wrap(name, bold, 11, textWidth).forEach((text) => lines.push({ text, usedFont: bold, size: 11, color: ink }));
        if (meta) wrap(meta, font, 8.5, textWidth).forEach((text) => lines.push({ text, usedFont: font, size: 8.5, color: muted }));
        if (body) wrap(body, font, 9.5, textWidth).forEach((text) => lines.push({ text, usedFont: font, size: 9.5, color: ink }));

        const textHeight = lines.reduce((sum, line) => sum + line.size + 3, 0);
        const height = Math.max(textHeight + PAD * 2, hasColumn ? AVATAR + PAD * 2 : 0);
        ensure(height + 6 + (pendingSection ? 46 : 0));
        if (pendingSection) { drawSection(pendingSection); pendingSection = null; }

        const top = y;
        page.drawRectangle({ x: PAGE.margin, y: top - height, width, height, color: card });
        page.drawRectangle({ x: PAGE.margin, y: top - height, width: 3, height, color: violet });

        if (hasColumn) {
            const cx = PAGE.margin + 12 + AVATAR / 2;
            const cy = top - height / 2;
            if (avatar) {
                page.drawImage(avatar, { x: cx - AVATAR / 2, y: cy - AVATAR / 2, width: AVATAR, height: AVATAR });
                page.drawCircle({ x: cx, y: cy, size: AVATAR / 2, borderColor: violet, borderWidth: 1.2 });
            } else {
                page.drawCircle({ x: cx, y: cy, size: AVATAR / 2, color: lilac, borderColor: violet, borderWidth: 1.2 });
                const letter = clean(initial || name).trim().slice(0, 1).toUpperCase() || '?';
                page.drawText(letter, { x: cx - bold.widthOfTextAtSize(letter, 14) / 2, y: cy - 5, size: 14, font: bold, color: violet });
            }
        }

        // Con foto y poco texto, el bloque de texto se centra en vertical.
        let ty = top - Math.max(PAD, (height - textHeight) / 2);
        for (const line of lines) {
            ty -= line.size + 3;
            if (line.text) page.drawText(line.text, { x: textX, y: ty + 3, size: line.size, font: line.usedFont, color: line.color });
        }

        y = top - height - 6;
    };

    // Reserva la columna de foto solo si alguien de la lista tiene foto: así todo queda alineado.
    const withAvatars = async (list) => {
        const urls = await Promise.all(list.map((item) => avatarFor(item.image_url)));
        const any = urls.some(Boolean);
        return list.map((item, index) => ({ item, avatar: any ? urls[index] : undefined }));
    };

    if (characters.length) {
        section('Personajes', characters.length);
        for (const { item: character, avatar } of await withAvatars(characters)) {
            const classes = (character.character_classes || []).map((c) => `${c.class} ${c.level}`).join(' / ');
            entry({
                title: character.name,
                meta: [character.race, classes || (character.level ? `Nivel ${character.level}` : ''), character.user?.name ? `Jugador: ${character.user.name}` : ''].filter(Boolean).join(' · '),
                avatar,
            });
        }
    }

    if (npcs.length) {
        section('Personajes no jugadores', npcs.length);
        for (const { item: npc, avatar } of await withAvatars(npcs)) {
            entry({ title: npc.name, meta: [npc.race, npc.role, npc.location].filter(Boolean).join(' · '), body: npc.description, avatar });
        }
    }

    if (locations.length) {
        section('Lugares', locations.length);
        for (const { item: location, avatar } of await withAvatars(locations)) {
            entry({ title: location.name, meta: location.type, body: location.description, avatar });
        }
    }

    if (sessions.length) {
        section('Sesiones', sessions.length);
        sessions.forEach((session) => entry({ title: session.title, meta: dateText(session.session_date), body: session.summary }));
    }

    if (encounters.length) {
        section('Encuentros', encounters.length);
        for (const encounter of encounters) {
            const groups = groupMonsters(encounter.combatants);
            entry({ title: encounter.name, body: groups.length ? groups.map((group) => `${group.count} x ${group.name}`).join(', ') : 'Sin monstruos.' });
        }
    }

    // ---- Pie de página ----------------------------------------------------------------
    const pages = pdf.getPages();
    pages.forEach((p, index) => {
        p.drawLine({ start: { x: PAGE.margin, y: 40 }, end: { x: PAGE.width - PAGE.margin, y: 40 }, thickness: 0.6, color: lilac });
        p.drawText(clean(campaign.name), { x: PAGE.margin, y: 27, size: 8, font, color: muted });
        const label = `${index + 1} / ${pages.length}`;
        p.drawText(label, { x: PAGE.width - PAGE.margin - font.widthOfTextAtSize(label, 8), y: 27, size: 8, font: bold, color: violet });
    });

    const blob = new Blob([await pdf.save()], { type: 'application/pdf' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${(campaign.name || 'campana').replace(/[^\w-]+/g, '_')}.pdf`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}
