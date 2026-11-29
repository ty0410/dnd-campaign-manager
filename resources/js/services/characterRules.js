// Reglas sencillas del personaje que el cliente necesita antes de guardarlo.
// Debe coincidir con Character::defaultSpeed() del servidor.
export function defaultSpeed(raceIndex, subraceIndex) {
    if (subraceIndex === 'wood-elf') return 35;
    return ['dwarf', 'halfling', 'gnome'].includes(raceIndex) ? 25 : 30;
}
