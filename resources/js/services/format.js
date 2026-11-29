// Utilidades de formato compartidas por las vistas.

export const signed = (value) => (value === null || value === undefined || Number.isNaN(Number(value)) ? '—' : `${Number(value) >= 0 ? '+' : ''}${Number(value)}`);

const dateFormat = (options) => (value) => (value ? new Intl.DateTimeFormat('es-ES', options).format(new Date(value)) : '');
export const formatLongDate = dateFormat({ day: 'numeric', month: 'long', year: 'numeric' });
export const shortDate = dateFormat({ day: '2-digit', month: '2-digit', year: 'numeric' });
export const monthYear = dateFormat({ month: 'long', year: 'numeric' });

// Texto de error de una respuesta de la API (validaciones o mensaje general).
export const errorText = (err, fallback) => Object.values(err.response?.data?.errors || {}).flat().join(' ')
    || err.response?.data?.message
    || fallback;

export const pluralize = (count, one, many) => `${count} ${count === 1 ? one : many}`;

// Minúsculas y sin tildes, para buscar sin importar acentos.
export const normalize = (text) => String(text ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
