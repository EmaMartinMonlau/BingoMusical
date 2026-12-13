import { obtenerEmocion, obtenerNombreTema } from '../lib/emociones.js';

export default function Cancion({
    celda,
    partidaActiva,
    ocupado,
    onMarcar,
    onAudioPlay,
}) {
    const infoEmocion = obtenerEmocion(celda.emotion_slug);

    let claseEstado = 'casilla';
    let textoEstado = 'Estado: Pendiente de sorteo';

    if (celda.marcada) {
        claseEstado += ' marcada';
        textoEstado = 'Estado: Marcada';
    } else if (celda.ha_salido) {
        claseEstado += ' salida';
        textoEstado = `Estado: Ha salido (ronda ${celda.posicion_sorteo})`;
    }

    const botonDeshabilitado = ocupado || celda.marcada || !partidaActiva;

    return (
        <article
            className={claseEstado}
            style={{ borderTopColor: infoEmocion.color }}
        >
            <div className="casilla-cabecera">
                <span className="estado-badge">{textoEstado}</span>
                <span
                    className="etiqueta-mini"
                    style={{ backgroundColor: infoEmocion.color }}
                >
                    {infoEmocion.nombre}
                </span>
            </div>

            <div className="casilla-info">
                <strong>{celda.title}</strong>
                <small>{celda.artist}</small>
                <small className="tema-texto">
                    {obtenerNombreTema(celda.theme_slug)} · Posición {celda.posicion_carton + 1}
                </small>
            </div>

            <audio
                controls
                preload="metadata"
                src={celda.audio_path}
                onPlay={(e) => onAudioPlay(e.currentTarget)}
            >
                Tu navegador no admite audio.
            </audio>

            <button
                type="button"
                className={celda.marcada ? 'btn-marcada' : 'btn-primario'}
                onClick={() => onMarcar(celda.posicion_carton)}
                disabled={botonDeshabilitado}
                aria-pressed={celda.marcada}
            >
                {celda.marcada
                    ? 'Casilla marcada'
                    : !partidaActiva
                        ? 'Partida finalizada'
                        : 'Marcar casilla'}
            </button>
        </article>
    );
}
