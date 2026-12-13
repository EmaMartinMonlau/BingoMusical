import { useMemo, useRef, useState } from 'react';
import { comprobarDisponibilidad, crearPartida } from '../lib/api.js';
import { emociones, obtenerEmocion, temas } from '../lib/emociones.js';

function generarRequestId() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return `req-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

export default function SelectorEmocion({
    catalogo,
    usuario,
    onPartidaCreada,
    onCambioVistaPrevia,
}) {
    const [modo, setModo] = useState('simple');
    const [emocion1, setEmocion1] = useState('euforia');
    const [emocion2, setEmocion2] = useState('melancolia');
    const [temasSeleccionados, setTemasSeleccionados] = useState([]);
    const [mensaje, setMensaje] = useState('');
    const [error, setError] = useState('');
    const [enviando, setEnviando] = useState(false);

    const requestIdRef = useRef(generarRequestId());

    const conteoPorEmocion = useMemo(() => {
        const mapa = {};
        for (const e of emociones) {
            mapa[e.id] = 0;
        }
        for (const cancion of catalogo) {
            if (
                temasSeleccionados.length > 0 &&
                !temasSeleccionados.includes(cancion.theme_slug)
            ) {
                continue;
            }
            if (Object.hasOwn(mapa, cancion.emotion_slug)) {
                mapa[cancion.emotion_slug] += 1;
            }
        }
        return mapa;
    }, [catalogo, temasSeleccionados]);

    const minimo1 = modo === 'mix' ? 5 : 9;
    const minimo2 = 4;

    function notificarPrevia(nuevoModo, nueva1, nueva2) {
        if (!onCambioVistaPrevia) return;
        const lista = nuevoModo === 'mix' ? [nueva1, nueva2] : [nueva1];
        onCambioVistaPrevia(lista);
    }

    function cambiarModo(nuevoModo) {
        setModo(nuevoModo);
        setMensaje('');
        setError('');
        requestIdRef.current = generarRequestId();

        let siguiente1 = emocion1;
        let siguiente2 = emocion2;

        const minReq1 = nuevoModo === 'mix' ? 5 : 9;
        if ((conteoPorEmocion[siguiente1] ?? 0) < minReq1) {
            const valida1 = emociones.find((e) => (conteoPorEmocion[e.id] ?? 0) >= minReq1);
            if (valida1) siguiente1 = valida1.id;
        }

        if (nuevoModo === 'mix' && (siguiente2 === siguiente1 || (conteoPorEmocion[siguiente2] ?? 0) < minimo2)) {
            const valida2 = emociones.find(
                (e) => e.id !== siguiente1 && (conteoPorEmocion[e.id] ?? 0) >= minimo2
            );
            if (valida2) siguiente2 = valida2.id;
        }

        setEmocion1(siguiente1);
        setEmocion2(siguiente2);
        notificarPrevia(nuevoModo, siguiente1, siguiente2);
    }

    function cambiarEmocion1(valor) {
        setEmocion1(valor);
        setMensaje('');
        setError('');
        requestIdRef.current = generarRequestId();
        notificarPrevia(modo, valor, emocion2);
    }

    function cambiarEmocion2(valor) {
        setEmocion2(valor);
        setMensaje('');
        setError('');
        requestIdRef.current = generarRequestId();
        notificarPrevia(modo, emocion1, valor);
    }

    function cambiarTema(id) {
        setTemasSeleccionados((actual) =>
            actual.includes(id) ? actual.filter((t) => t !== id) : [...actual, id]
        );
        setMensaje('');
        setError('');
        requestIdRef.current = generarRequestId();
    }

    const emocionesPayload = modo === 'mix' ? [emocion1, emocion2] : [emocion1];

    async function manejarComprobar() {
        setEnviando(true);
        setMensaje('');
        setError('');

        try {
            const res = await comprobarDisponibilidad({
                modo,
                emociones: emocionesPayload,
                temas: temasSeleccionados,
            });
            setMensaje(
                `Selección válida (${res.modo}): ${res.total_elegibles} canciones elegibles disponibles.`
            );
        } catch (err) {
            setError(err.message);
        } finally {
            setEnviando(false);
        }
    }

    async function manejarCrear(e) {
        e.preventDefault();
        if (!usuario) {
            setError('Inicia sesión para crear una partida persistente.');
            return;
        }

        setEnviando(true);
        setMensaje('');
        setError('');

        try {
            const partida = await crearPartida({
                modo,
                emociones: emocionesPayload,
                temas: temasSeleccionados,
                request_id: requestIdRef.current,
            });
            requestIdRef.current = generarRequestId();
            setMensaje(`Partida #${partida.id} creada y guardada en el servidor.`);
            onPartidaCreada(partida);
        } catch (err) {
            setError(err.message);
        } finally {
            setEnviando(false);
        }
    }

    const infoEmo1 = obtenerEmocion(emocion1);
    const infoEmo2 = obtenerEmocion(emocion2);

    return (
        <section className="panel selector" aria-label="Configurar nueva partida">
            <h2>Configurar partida musical</h2>

            <div className="etiquetas" aria-label="Emociones elegidas">
                <span
                    className="etiqueta etiqueta-emocion"
                    style={{ backgroundColor: infoEmo1.color }}
                >
                    {modo === 'mix' ? 'Emoción 1 (5 casillas): ' : 'Emoción (9 casillas): '}
                    {infoEmo1.nombre}
                </span>
                {modo === 'mix' && (
                    <span
                        className="etiqueta etiqueta-emocion"
                        style={{ backgroundColor: infoEmo2.color }}
                    >
                        Emoción 2 (4 casillas): {infoEmo2.nombre}
                    </span>
                )}
            </div>

            <form onSubmit={manejarCrear} className="formulario">
                <fieldset className="grupo-modo">
                    <legend>Modo de juego</legend>
                    <label>
                        <input
                            type="radio"
                            name="modo"
                            value="simple"
                            checked={modo === 'simple'}
                            onChange={() => cambiarModo('simple')}
                        />
                        Simple (1 emoción · 9 canciones)
                    </label>
                    <label>
                        <input
                            type="radio"
                            name="modo"
                            value="mix"
                            checked={modo === 'mix'}
                            onChange={() => cambiarModo('mix')}
                        />
                        Mix (2 emociones distintas · 5 + 4 canciones)
                    </label>
                </fieldset>

                <div className="fila-selects">
                    <div className="campo">
                        <label htmlFor="emocion-1">
                            {modo === 'mix'
                                ? 'Primera emoción (mín. 5 canciones)'
                                : 'Emoción (mín. 9 canciones)'}
                        </label>
                        <select
                            id="emocion-1"
                            value={emocion1}
                            onChange={(e) => cambiarEmocion1(e.target.value)}
                        >
                            {emociones.map((e) => {
                                const disponibles = conteoPorEmocion[e.id] ?? 0;
                                const deshabilitada = disponibles < minimo1;
                                return (
                                    <option
                                        key={e.id}
                                        value={e.id}
                                        disabled={deshabilitada}
                                    >
                                        {e.nombre} ({disponibles} canciones
                                        {deshabilitada ? ' · insuficientes' : ''})
                                    </option>
                                );
                            })}
                        </select>
                    </div>

                    {modo === 'mix' && (
                        <div className="campo">
                            <label htmlFor="emocion-2">
                                Segunda emoción (mín. 4 canciones)
                            </label>
                            <select
                                id="emocion-2"
                                value={emocion2}
                                onChange={(e) => cambiarEmocion2(e.target.value)}
                            >
                                {emociones.map((e) => {
                                    const disponibles = conteoPorEmocion[e.id] ?? 0;
                                    const esIgual = e.id === emocion1;
                                    const deshabilitada = esIgual || disponibles < minimo2;
                                    return (
                                        <option
                                            key={e.id}
                                            value={e.id}
                                            disabled={deshabilitada}
                                        >
                                            {e.nombre} ({disponibles} canciones
                                            {esIgual
                                                ? ' · ya elegida'
                                                : disponibles < minimo2
                                                    ? ' · insuficientes'
                                                    : ''}
                                            )
                                        </option>
                                    );
                                })}
                            </select>
                        </div>
                    )}
                </div>

                <fieldset className="grupo-temas">
                    <legend>Filtrar por temas (opcional)</legend>
                    <div className="temas-lista">
                        {temas.map((t) => (
                            <label key={t.id}>
                                <input
                                    type="checkbox"
                                    checked={temasSeleccionados.includes(t.id)}
                                    onChange={() => cambiarTema(t.id)}
                                />
                                {t.nombre}
                            </label>
                        ))}
                    </div>
                </fieldset>

                <div className="acciones-form">
                    <button
                        type="button"
                        className="btn-secundario"
                        disabled={enviando}
                        onClick={manejarComprobar}
                    >
                        {enviando ? 'Comprobando...' : 'Comprobar disponibilidad'}
                    </button>

                    {usuario && (
                        <button
                            type="submit"
                            className="btn-primario"
                            disabled={enviando}
                        >
                            {enviando ? 'Creando partida...' : 'Crear y empezar partida'}
                        </button>
                    )}
                </div>
            </form>

            {mensaje && (
                <p className="alerta alerta-ok" role="status">
                    {mensaje}
                </p>
            )}
            {error && (
                <p className="alerta alerta-error" role="alert">
                    {error}
                </p>
            )}
        </section>
    );
}
