import { obtenerEmocion } from '../lib/emociones.js';

export default function HistorialPartidas({
    partidas,
    partidaActivaId,
    cargando,
    onAbrir,
}) {
    return (
        <section className="panel" aria-label="Historial de partidas guardadas">
            <h2>Historial de partidas ({partidas.length})</h2>

            {cargando && <p role="status">Cargando historial...</p>}

            {!cargando && partidas.length === 0 && (
                <p className="subtexto">
                    Todavía no tienes partidas guardadas. Crea tu primera partida arriba.
                </p>
            )}

            {!cargando && partidas.length > 0 && (
                <div className="tabla-scroll">
                    <table className="tabla-historial">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Modo y emociones</th>
                                <th>Estado</th>
                                <th>Ronda</th>
                                <th>Marcadas</th>
                                <th>Premio</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            {partidas.map((p) => {
                                const abierta = p.id === partidaActivaId;
                                return (
                                    <tr key={p.id} className={abierta ? 'fila-activa' : ''}>
                                        <td>#{p.id}</td>
                                        <td>
                                            <div className="celda-emociones">
                                                <span>{p.modo === 'mix' ? 'Mix:' : 'Simple:'}</span>
                                                {p.emociones.map((slug) => {
                                                    const emo = obtenerEmocion(slug);
                                                    return (
                                                        <span
                                                            key={slug}
                                                            className="etiqueta-mini"
                                                            style={{ backgroundColor: emo.color }}
                                                        >
                                                            {emo.nombre}
                                                        </span>
                                                    );
                                                })}
                                            </div>
                                        </td>
                                        <td>{p.estado === 'finished' ? 'Finalizada' : 'Activa'}</td>
                                        <td>
                                            {p.ronda} / {p.total_sorteo}
                                        </td>
                                        <td>{p.marcadas_total} / 9</td>
                                        <td>
                                            {p.bingo
                                                ? 'BINGO'
                                                : p.linea
                                                    ? 'Línea'
                                                    : 'Sin premio'}
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                className="btn-secundario"
                                                onClick={() => onAbrir(p.id)}
                                                disabled={abierta}
                                            >
                                                {abierta ? 'Abierta' : 'Abrir'}
                                            </button>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}
