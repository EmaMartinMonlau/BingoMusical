import { useEffect, useRef } from 'react';
import { obtenerEmocion, obtenerNombreTema } from '../lib/emociones.js';

export default function PanelSorteo({
    partida,
    ocupado,
    onAvanzar,
    onAudioPlay,
}) {
    const audioRef = useRef(null);
    const actual = partida.cancion_actual;

    // Pausa y reinicia el reproductor del sorteo al cambiar de canción o partida.
    useEffect(() => {
        if (audioRef.current) {
            audioRef.current.pause();
            audioRef.current.currentTime = 0;
        }
    }, [partida.id, actual?.origen_id]);

    const infoEmocionActual = actual ? obtenerEmocion(actual.emotion_slug) : null;

    return (
        <section className="panel panel-sorteo" aria-label="Panel del sorteo musical">
            <div className="cabecera-sorteo">
                <div>
                    <h3>Sorteo musical</h3>
                    <p className="subtexto">
                        Ronda {partida.ronda} de {partida.total_sorteo} · Versión {partida.version}
                    </p>
                </div>

                <button
                    type="button"
                    className="btn-primario"
                    onClick={onAvanzar}
                    disabled={ocupado || !partida.puede_avanzar}
                >
                    {ocupado
                        ? 'Actualizando...'
                        : partida.puede_avanzar
                            ? 'Sacar siguiente canción'
                            : 'No quedan canciones'}
                </button>
            </div>

            {actual ? (
                <div
                    className="cancion-sorteada"
                    style={{ borderLeftColor: infoEmocionActual.color }}
                >
                    <p className="estado-badge">
                        Sonando en ronda #{actual.posicion_sorteo}
                    </p>
                    <h4>
                        {actual.title} — <span>{actual.artist}</span>
                    </h4>
                    <p className="subtexto">
                        Emoción: {infoEmocionActual.nombre} · Tema:{' '}
                        {obtenerNombreTema(actual.theme_slug)}
                    </p>
                    <audio
                        ref={audioRef}
                        controls
                        preload="metadata"
                        src={actual.audio_path}
                        onPlay={(e) => onAudioPlay(e.currentTarget)}
                    >
                        Tu navegador no admite audio.
                    </audio>
                </div>
            ) : (
                <p className="subtexto">
                    El sorteo aún no ha empezado. Pulsa «Sacar siguiente canción» para
                    extraer la primera canción y luego pulsa Play para escucharla.
                </p>
            )}

            {partida.sorteo_salidas.length > 0 && (
                <details className="desplegable-sorteo">
                    <summary>
                        Canciones que ya han salido ({partida.sorteo_salidas.length})
                    </summary>
                    <ol className="lista-sorteo">
                        {partida.sorteo_salidas.map((item) => (
                            <li key={item.posicion_sorteo}>
                                <strong>{item.title}</strong> — {item.artist} (
                                {item.en_carton ? 'En tu cartón' : 'Fuera de cartón'})
                            </li>
                        ))}
                    </ol>
                </details>
            )}
        </section>
    );
}
