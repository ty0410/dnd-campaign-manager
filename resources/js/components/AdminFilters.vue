<template>
    <div class="admin-filters" role="search">
        <div v-if="searchField" class="search-field admin-search">
            <AppIcon name="search" />
            <input :value="modelValue[searchField.key]" type="search" :placeholder="searchField.placeholder" :aria-label="searchField.label" @input="update(searchField.key, $event.target.value.trim())">
        </div>

        <label v-for="field in controls" :key="field.key" class="filter-field" :class="{ 'is-set': modelValue[field.key] }">
            <span>{{ field.label }}</span>
            <select v-if="field.type === 'select'" :value="modelValue[field.key]" @change="update(field.key, $event.target.value)">
                <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <input v-else :value="modelValue[field.key]" :type="field.type" :min="field.min" :max="field.max" :placeholder="field.placeholder" @input="update(field.key, $event.target.value.trim())">
        </label>

        <button v-if="activeCount" type="button" class="chip-button admin-clear" @click="clear"><AppIcon name="x" /> Limpiar ({{ activeCount }})</button>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from './AppIcon.vue';

// fields: [{ key, label, type: 'search' | 'select' | 'text' | 'number' | 'date', options?, placeholder?, min?, max? }]
// El primer campo de tipo «search» es el buscador principal; el campo `sort` no cuenta como filtro activo.
const props = defineProps({
    modelValue: { type: Object, required: true },
    fields: { type: Array, required: true },
});
const emit = defineEmits(['update:modelValue']);

const searchField = computed(() => props.fields.find((field) => field.type === 'search'));
const controls = computed(() => props.fields.filter((field) => field.type !== 'search'));
const activeCount = computed(() => props.fields.filter((field) => field.key !== 'sort' && props.modelValue[field.key]).length);

const update = (key, value) => emit('update:modelValue', { ...props.modelValue, [key]: value });
const clear = () => emit('update:modelValue', Object.fromEntries(Object.keys(props.modelValue).map((key) => [key, ''])));
</script>
