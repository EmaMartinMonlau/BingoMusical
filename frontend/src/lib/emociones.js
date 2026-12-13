export const emociones = [
    { id: 'tristeza', nombre: 'Tristeza', color: '#4679BD' },
    { id: 'alegria', nombre: 'Alegría', color: '#C99612' },
    { id: 'rabia', nombre: 'Rabia', color: '#C74440' },
    { id: 'calma', nombre: 'Calma', color: '#319B92' },
    { id: 'melancolia', nombre: 'Melancolía', color: '#786791' },
    { id: 'energia', nombre: 'Energía', color: '#D4661B' },
    { id: 'esperanza', nombre: 'Esperanza', color: '#3B874F' },
    { id: 'nostalgia', nombre: 'Nostalgia', color: '#9C6B47' },
    { id: 'euforia', nombre: 'Euforia', color: '#B83D8B' },
    { id: 'tension', nombre: 'Tensión', color: '#694A99' },
    { id: 'ternura', nombre: 'Ternura', color: '#BD6884' },
    { id: 'sorpresa', nombre: 'Sorpresa', color: '#248799' },
];

export const temas = [
    { id: 'pop_internacional', nombre: 'Pop internacional' },
    { id: 'pop_latino', nombre: 'Pop latino' },
    { id: 'urbano_latino', nombre: 'Urbano latino' },
    { id: 'baladas', nombre: 'Baladas' },
];

export function obtenerEmocion(slug) {
    return emociones.find((e) => e.id === slug) ?? {
        id: slug,
        nombre: slug,
        color: '#24476b',
    };
}

export function obtenerNombreTema(slug) {
    return temas.find((t) => t.id === slug)?.nombre ?? slug;
}
