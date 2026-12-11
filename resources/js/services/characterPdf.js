// Ficha en PDF: rellena la plantilla oficial editable con los datos del personaje.
// Adaptado del plugin dnd-5e-character-json-params-to-pdf (pdf-lib + plantilla 5E).

const PDF_LIB_URL = 'https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js';
const TEMPLATE_URL = '/pdf/5E_CharacterSheet_Fillable.pdf';

// Casillas de competencia de la plantilla.
const SAVE_BOXES = { strength: 'Check Box 11', dexterity: 'Check Box 18', constitution: 'Check Box 19', intelligence: 'Check Box 20', wisdom: 'Check Box 21', charisma: 'Check Box 22' };

// Habilidad (índice de la API) → [campo de texto, casilla de competencia].
const SKILL_FIELDS = {
    acrobatics: ['Acrobatics', 'Check Box 23'], 'animal-handling': ['Animal', 'Check Box 24'], arcana: ['Arcana', 'Check Box 25'],
    athletics: ['Athletics', 'Check Box 26'], deception: ['Deception', 'Check Box 27'], history: ['History', 'Check Box 28'],
    insight: ['Insight', 'Check Box 29'], intimidation: ['Intimidation', 'Check Box 30'], investigation: ['Investigation', 'Check Box 31'],
    medicine: ['Medicine', 'Check Box 32'], nature: ['Nature', 'Check Box 33'], perception: ['Perception', 'Check Box 34'],
    performance: ['Performance', 'Check Box 35'], persuasion: ['Persuasion', 'Check Box 36'], religion: ['Religion', 'Check Box 37'],
    'sleight-of-hand': ['SleightofHand', 'Check Box 38'], stealth: ['Stealth', 'Check Box 39'], survival: ['Survival', 'Check Box 40'],
};

// Campos «Spells NNNN» por nivel de conjuro (0 = trucos), en el orden de la plantilla.
const range = (from, to) => Array.from({ length: to - from + 1 }, (_, i) => `Spells ${from + i}`);
const SPELL_FIELDS = {
    0: range(1014, 1021), 1: range(1022, 1033), 2: range(1034, 1046), 3: range(1047, 1059), 4: range(1060, 1072),
    5: range(1073, 1081), 6: range(1082, 1090), 7: range(1091, 1099), 8: ['Spells 10100', 'Spells 10101', 'Spells 10102', 'Spells 10103', 'Spells 10104', 'Spells 10105', 'Spells 10106'],
    9: ['Spells 10107', 'Spells 10108', 'Spells 10109', 'Spells 101010', 'Spells 101011', 'Spells 101012', 'Spells 101013'],
};
const SLOT_FIELDS = Object.fromEntries(Array.from({ length: 9 }, (_, i) => [i + 1, [`SlotsTotal ${19 + i}`, `SlotsRemaining ${19 + i}`]]));

const signed = (value) => (value === null || value === undefined ? '' : `${value >= 0 ? '+' : ''}${value}`);
const ABILITY_KEYS = [['strength', 'STR', 'STRmod'], ['dexterity', 'DEX', 'DEXmod'], ['constitution', 'CON', 'CONmod'], ['intelligence', 'INT', 'INTmod'], ['wisdom', 'WIS', 'WISmod'], ['charisma', 'CHA', 'CHamod']];

/**
 * Convierte el personaje (y su hoja calculada) en {campoPDF: valor}.
 * Los valores booleanos marcan casillas; el resto son textos.
 */
export function buildPdfValues(character, sheet, owner = '') {
    const values = {};
    const classes = character.character_classes || [];
    const level = sheet?.total_level || character.level || 1;
    const primary = classes.find((entry) => entry.is_primary) || classes[0];

    values.CharacterName = character.name || '';
    values['CharacterName 2'] = character.name || '';
    values.PlayerName = owner || character.user?.username || '';
    values.ClassLevel = classes.length ? classes.map((entry) => `${entry.class} ${entry.level}`).join(' / ') : `Nivel ${level}`;
    values.Background = character.background || '';
    values.Race = character.race || '';
    values.XP = String(character.experience_points ?? 0);
    values.Inspiration = character.inspiration ? '1' : '';
    values.ProfBonus = signed(sheet?.proficiency_bonus ?? character.proficiency_bonus);

    for (const [key, field, modField] of ABILITY_KEYS) {
        const ability = sheet?.ability_scores?.[key];
        values[field] = String(ability?.effective_score ?? '');
        values[modField] = signed(ability?.modifier);
    }

    values.AC = String(sheet?.armor_class?.value ?? '');
    values.Speed = character.speed ? `${character.speed} ft` : '30 ft';
    values.Initiative = signed(sheet?.ability_scores?.dexterity?.modifier);
    values.HPMax = String(character.maximum_hit_points ?? '');
    values.HPCurrent = String(character.current_hit_points ?? '');
    values.HPTemp = character.temporary_hit_points ? String(character.temporary_hit_points) : '';

    // Dados de golpe agrupados por tipo: «5d10 + 2d6».
    const dice = {};
    classes.forEach((entry) => { if (entry.hit_die) dice[entry.hit_die] = (dice[entry.hit_die] || 0) + entry.level; });
    const diceText = Object.entries(dice).map(([die, count]) => `${count}d${die}`).join(' + ');
    values.HDTotal = diceText;
    values.HD = primary?.hit_die ? `d${primary.hit_die}` : '';

    for (const [key] of ABILITY_KEYS) {
        const save = sheet?.saving_throws?.[key];
        const label = { strength: 'ST Strength', dexterity: 'ST Dexterity', constitution: 'ST Constitution', intelligence: 'ST Intelligence', wisdom: 'ST Wisdom', charisma: 'ST Charisma' }[key];
        values[label] = signed(save?.modifier);
        values[SAVE_BOXES[key]] = (save?.proficiency_level || 0) > 0;
    }

    for (const [index, [field, box]] of Object.entries(SKILL_FIELDS)) {
        const skill = sheet?.skills?.[index];
        values[field] = signed(skill?.modifier);
        values[box] = (skill?.proficiency_level || 0) > 0;
    }
    const perception = sheet?.skills?.perception?.modifier;
    values.Passive = perception === null || perception === undefined ? '' : String(10 + perception);

    // Ataques: los tres primeros en la tabla de armas; todos en el cuadro de texto.
    const attacks = character.attacks || [];
    const profBonus = sheet?.proficiency_bonus || 2;
    const attackLines = [];
    attacks.forEach((attack, position) => {
        const abilityMod = sheet?.ability_scores?.[attack.ability]?.modifier ?? 0;
        const toHit = attack.kind === 'save'
            ? `CD ${8 + profBonus + abilityMod + Number(attack.bonus || 0)} ${String(attack.save_ability || '').slice(0, 3).toUpperCase()}`
            : signed(abilityMod + (attack.add_proficiency ? profBonus : 0) + Number(attack.bonus || 0));
        const damageBonus = Number(attack.damage_bonus || 0) + (attack.damage_add_ability ? abilityMod : 0);
        const damage = attack.damage_dice ? `${attack.damage_dice}${damageBonus ? signed(damageBonus) : ''} ${attack.damage_type || ''}`.trim() : '';
        if (position < 3) {
            const suffix = position === 0 ? '' : ` ${position + 1}`;
            values[`Wpn Name${suffix}`] = attack.name;
            values[`Wpn${position + 1} AtkBonus`] = toHit;
            values[`Wpn${position + 1} Damage`] = damage;
        }
        attackLines.push(`${attack.name}: ${toHit}${damage ? `, ${damage}` : ''}${attack.notes ? ` (${attack.notes})` : ''}`);
    });
    values.AttacksSpellcasting = attackLines.join('\n');

    // Competencias e idiomas.
    const proficiencies = character.proficiencies || [];
    const names = (category) => proficiencies.filter((entry) => entry.is_active && entry.category === category).map((entry) => entry.proficiency_name);
    values.ProficienciesLang = [
        `Armaduras: ${names('armor').join(', ') || '—'}`,
        `Armas: ${names('weapon').join(', ') || '—'}`,
        `Herramientas: ${names('tool').join(', ') || '—'}`,
        '',
        `Idiomas: ${names('language').join(', ') || '—'}`,
    ].join('\n');

    // Rasgos de clase (subclases) y notas.
    values['Features and Traits'] = classes
        .map((entry) => `${entry.class} ${entry.level}${entry.subclass_name ? ` — ${entry.subclass_name}` : ''}`)
        .join('\n');

    // Equipo y monedas.
    const inventory = character.inventory || [];
    values.Equipment = inventory.map((item) => `${item.item_name}${item.quantity > 1 ? ` x${item.quantity}` : ''}${item.is_equipped ? ' (equipado)' : ''}`).join('\n');
    const money = character.currency || {};
    values.CP = String(money.copper ?? 0);
    values.SP = String(money.silver ?? 0);
    values.EP = String(money.electrum ?? 0);
    values.GP = String(money.gold ?? 0);
    values.PP = String(money.platinum ?? 0);

    // Personalidad e historia.
    values.PersonalityTraits = character.personality_trait || '';
    values.Ideals = character.ideal || '';
    values.Bonds = character.bond || '';
    values.Flaws = character.flaw || '';
    values.Backstory = [character.description, character.notes].filter(Boolean).join('\n\n');

    // Conjuros por nivel (hasta donde caben en la plantilla) y espacios.
    const spells = character.spells || [];
    const spellClass = classes.find((entry) => spells.some((spell) => spell.source_class_index === entry.class_index));
    if (spellClass) {
        values['Spellcasting Class 2'] = spellClass.class;
        const abilityKey = { bard: 'charisma', sorcerer: 'charisma', warlock: 'charisma', paladin: 'charisma', cleric: 'wisdom', druid: 'wisdom', ranger: 'wisdom', wizard: 'intelligence' }[spellClass.class_index];
        if (abilityKey) {
            const mod = sheet?.ability_scores?.[abilityKey]?.modifier ?? 0;
            values['SpellcastingAbility 2'] = sheet?.ability_scores?.[abilityKey]?.name || '';
            values['SpellSaveDC  2'] = String(8 + profBonus + mod);
            values['SpellAtkBonus 2'] = signed(profBonus + mod);
        }
    }
    const byLevel = {};
    spells.forEach((spell) => { (byLevel[Number(spell.spell_level) || 0] ||= []).push(spell); });
    for (const [spellLevel, fields] of Object.entries(SPELL_FIELDS)) {
        (byLevel[spellLevel] || []).slice(0, fields.length).forEach((spell, position) => {
            values[fields[position]] = spell.is_prepared && Number(spellLevel) > 0 ? `${spell.spell_name} (P)` : spell.spell_name;
        });
    }
    (character.spell_slots || []).filter((slot) => slot.slot_type === 'normal').forEach((slot) => {
        const fields = SLOT_FIELDS[slot.spell_level];
        if (fields) {
            values[fields[0]] = String(slot.total_slots);
            values[fields[1]] = String(Math.max(0, slot.total_slots - (slot.used_slots || 0)));
        }
    });

    return values;
}

export function loadPdfLib() {
    if (window.PDFLib) return Promise.resolve(window.PDFLib);

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = PDF_LIB_URL;
        script.onload = () => resolve(window.PDFLib);
        script.onerror = () => reject(new Error('No se pudo cargar el generador de PDF.'));
        document.head.appendChild(script);
    });
}

/**
 * Mayor tamaño de letra (de 10 a 5 pt) con el que el texto cabe en el cuadro del campo.
 * Si no cabe ni a 5 pt, se queda en 5 (el texto se recorta en vez de salir enorme).
 */
function fitFontSize(field, text, font) {
    const widget = field.acroField.getWidgets()[0];
    const rect = widget?.getRectangle();
    if (!rect) return 8;

    const maxWidth = rect.width - 6;
    const maxHeight = rect.height - 4;

    for (let size = 10; size > 5; size -= 0.5) {
        let lines = 0;
        for (const paragraph of text.split('\n')) {
            let line = '';
            lines += 1;
            for (const word of paragraph.split(/\s+/).filter(Boolean)) {
                const test = line ? `${line} ${word}` : word;
                let tooWide = false;
                try { tooWide = font.widthOfTextAtSize(test, size) > maxWidth; } catch { /* carácter fuera de WinAnsi */ }
                if (tooWide && line) { lines += 1; line = word; } else line = test;
            }
        }
        if (lines * size * 1.2 <= maxHeight) return size;
    }
    return 5;
}

/** Genera el PDF y lo descarga. */
export async function downloadCharacterPdf(character, sheet, owner = '') {
    const PDFLib = await loadPdfLib();
    const response = await fetch(TEMPLATE_URL);
    if (!response.ok) throw new Error('No se encontró la plantilla de la ficha.');

    const pdf = await PDFLib.PDFDocument.load(await response.arrayBuffer());
    const form = pdf.getForm();

    // La plantilla tiene algunos nombres con espacios finales: se buscan sin ellos.
    const byName = new Map(form.getFields().map((field) => [field.getName().trim(), field]));

    const sheetFont = await pdf.embedFont(PDFLib.StandardFonts.Helvetica);

    for (const [name, value] of Object.entries(buildPdfValues(character, sheet, owner))) {
        const field = byName.get(name.trim());
        if (!field) continue;
        try {
            if (typeof value === 'boolean') {
                if (field.check) value ? field.check() : field.uncheck();
            } else if (field.setText) {
                // En los cuadros de varias líneas la plantilla usa tamaño automático y el
                // texto sale enorme: se calcula un tamaño fijo que quepa en el cuadro.
                if (field.isMultiline?.()) {
                    // Algunos campos de la plantilla no traen apariencia por defecto (/DA): se crea antes de fijar el tamaño.
                    if (!field.acroField.getDefaultAppearance()) field.acroField.setDefaultAppearance('/Helv 0 Tf 0 g');
                    field.setFontSize(fitFontSize(field, String(value), sheetFont));
                }
                field.setText(String(value));
            }
        } catch { /* un campo que no admite el valor no debe impedir el resto */ }
    }

    const bytes = await pdf.save();
    const url = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
    const slug = String(character.name || 'personaje').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'personaje';
    const link = document.createElement('a');
    link.href = url;
    link.download = `${slug}.pdf`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 10000);
}
