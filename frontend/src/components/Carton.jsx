import Cancion from './Cancion.jsx';
import { obtenerEmocion, obtenerNombreTema } from '../lib/emociones.js';

export default function Carton({
    partida,
    ocupado,
    onMarcar,
    onAudioPlay,
}) {
    const partidaActiva = partida.estado === 'active';

    return (
        <section className="panel panel-carton" aria-label="Cartón de bingo 3 por 3">
            <div className="cabecera-partida">
                <h2>Partida #{partida.id}</h2>
                <div className="etiquetas">
                    <span className="etiqueta">
                        Modo: {partida.modo === 'mix' ? 'Mix (5 + 4)' : 'Simple (9)'}
                    </span>

                    {partida.emociones.map((slug, idx) => {
                        const emo = obtenerEmocion(slug);
                        return (
                            <span
                                key={slug}
                                className="etiqueta etiqueta-emocion"
                                style={{ backgroundColor: emo.color }}
                            >
                                Emoción {idx + 1}: {emo.nombre}
                            </span>
                        );
                    })}

                    {partida.temas.length > 0 && (
                        <span className="etiqueta">
                            Temas: {partida.temas.map(obtenerNombreTema).join(', ')}
                        </span>
                    )}

                    <span className="etiqueta">
                        Estado: {partidaActiva ? 'Activa' : 'Finalizada'}
                    </span>
                    <span className="etiqueta">
                        Marcadas: {partida.marcadas_total} de 9
                    </span>

                    {partida.linea && (
                        <span className="etiqueta etiqueta-premio" role="status">
                            Premio confirmado: ¡LÍNEA!
                        </span>
                    )}
                    {partida.bingo && (
                        <span className="etiqueta etiqueta-premio" role="status">
                            Premio confirmado: ¡BINGO!
                        </span>
                    )}
                </div>
            </div>

            {partida.bingo && (
                <p className="alerta alerta-ok mensaje-bingo" role="status">
                    ¡BINGO confirmado por el servidor! Has completado las 9 casillas y la
                    partida ha finalizado.
                </p>
            )}

            {!partida.bingo && partida.linea && (
                <p className="alerta alerta-ok" role="status">
                    ¡LÍNEA horizontal confirmada por el servidor! Sigue marcando hasta
                    completar el cartón.
                </p>
            )}

            <div className="carton">
                {partida.carton.map((celda) => (
                    <Cancion
                        key={celda.posicion_carton}
                        celda={celda}
                        partidaActiva={partidaActiva}
                        ocupado={ocupado}
                        onMarcar={onMarcar}
                        onAudioPlay={onAudioPlay}
                    />
                ))}
            </div>
        </section>
    );
}
