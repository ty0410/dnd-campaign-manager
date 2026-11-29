<template>
    <span class="roll-text">
        <template v-for="(part, index) in parts" :key="index">
            <button v-if="part.type === 'attack'" type="button" class="roll-chip" :title="`Tirar ataque (${part.text})`" @click="rollAttack(part)">{{ part.text }}</button>
            <button v-else-if="part.type === 'dice'" type="button" class="roll-chip roll-chip--damage" :title="`Tirar ${part.expression}`" @click="rollDamage(part)">{{ part.text }}</button>
            <template v-else>{{ part.text }}</template>
        </template>
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { rollD20, rollDice } from '../services/dice';

const props = defineProps({
    text: { type: String, default: '' },
    label: { type: String, default: 'Tirada' },
});

// «+5 to hit» → ataque; «(2d6 + 3)» o «8d6» → dados.
const PATTERN = /([+-]\d+) to hit|\(?(\d+)d(\d+)(?:\s*([+-])\s*(\d+))?\)?/gi;

const parts = computed(() => {
    const text = props.text || '';
    const result = [];
    let last = 0;

    for (const match of text.matchAll(PATTERN)) {
        if (match.index > last) result.push({ type: 'text', text: text.slice(last, match.index) });

        if (match[1]) {
            result.push({ type: 'attack', text: `${match[1]} to hit`, bonus: Number(match[1]) });
        } else {
            const modifier = match[5] ? (match[4] === '-' ? -1 : 1) * Number(match[5]) : 0;
            result.push({ type: 'dice', text: match[0], expression: `${match[2]}d${match[3]}${modifier ? (modifier > 0 ? `+${modifier}` : modifier) : ''}`, count: Number(match[2]), sides: Number(match[3]), modifier });
        }

        last = match.index + match[0].length;
    }

    if (last < text.length) result.push({ type: 'text', text: text.slice(last) });

    return result;
});

const rollAttack = (part) => rollD20({ label: `${props.label} · ataque`, modifier: part.bonus });
const rollDamage = (part) => rollDice({ label: `${props.label} · ${part.expression}`, count: part.count, sides: part.sides, modifier: part.modifier });
</script>
