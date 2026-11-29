<template>
    <section class="attack-roller" :aria-label="`Tiradas de ${name}`">
        <h3>Tiradas</h3>
        <div class="attack-roller-row">
            <template v-if="attackable">
                <label>Bonificador de ataque
                    <input v-model.number="bonus" type="number" min="-20" max="30" aria-label="Bonificador de ataque">
                </label>
                <button type="button" class="primary-button" @click="attack">Tirar ataque {{ bonus >= 0 ? '+' : '' }}{{ bonus }}</button>
            </template>
            <template v-if="damageOptions.length">
                <label v-if="damageOptions.length > 1">{{ levelLabel }}
                    <select v-model.number="selectedKey" :aria-label="levelLabel">
                        <option v-for="entry in damageOptions" :key="entry.key" :value="entry.key">{{ entry.key }} · {{ entry.dice }}</option>
                    </select>
                </label>
                <button type="button" class="secondary-button" @click="damage">Tirar {{ currentDice }} <small>{{ damageType }}</small></button>
            </template>
        </div>
        <p v-if="saveText" class="attack-roller-save">{{ saveText }}</p>
    </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { rollD20, rollDice } from '../services/dice';
import { parseDice } from '../services/spellRolls';

const props = defineProps({
    name: { type: String, required: true },
    attackable: { type: Boolean, default: false },
    // [{ key, dice }]: nivel de espacio o de personaje, o una única entrada.
    damageOptions: { type: Array, default: () => [] },
    damageType: { type: String, default: 'daño' },
    levelLabel: { type: String, default: 'Nivel' },
    saveText: { type: String, default: '' },
});

const bonus = ref(0);
const selectedKey = ref(props.damageOptions[0]?.key ?? 0);
watch(() => props.damageOptions, (options) => { selectedKey.value = options[0]?.key ?? 0; });

const currentDice = computed(() => props.damageOptions.find((entry) => entry.key === selectedKey.value)?.dice || props.damageOptions[0]?.dice || '');

const attack = () => rollD20({ label: `${props.name} · ataque`, modifier: bonus.value });
const damage = () => {
    const parsed = parseDice(currentDice.value);
    if (parsed) rollDice({ label: `${props.name} · ${props.damageType}`, ...parsed });
};
</script>
