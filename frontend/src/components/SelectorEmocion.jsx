import { useState } from 'react';
import { postJson } from '../lib/api.js';
import { emociones, temas } from '../lib/emociones.js';

export default function SelectorEmocion() {

    const [emocion, setEmocion] = useState('calma');
    const [seleccionados, setSeleccionados] = useState([]);
    const [mensaje, setMensaje] = useState('');
    const [error, setError] = useState('');
    const [enviando, setEnviando] = useState(false);

    function cambiarTema(id) {
        setSeleccionados(actual =>
            actual.includes(id)
                ? actual.filter(t => t !== id)
                : [...actual, id]
        );
    }

    async function enviar(e) {
        e.preventDefault();

        setEnviando(true);
        setMensaje('');
        setError('');

        try {
            const resultado = await postJson(
                '/api/disponibilidad.php',
                {
                    emotion: emocion,
                    themes: seleccionados
                }
            );

            setMensaje(
                `Selección aceptada: ${resultado.emotion}`
            );

        } catch (e) {
            setError(e.message);

        } finally {
            setEnviando(false);
        }
    }

    return (
        <section className="selector">

            <h2>¿Cómo te sientes hoy?</h2>

            <form onSubmit={enviar}>

                <label htmlFor="emocion">
                    Selecciona una emoción
                </label>

                <select
                    id="emocion"
                    value={emocion}
                    onChange={e => setEmocion(e.target.value)}
                >
                    {emociones.map(e => (
                        <option key={e.id} value={e.id}>
                            {e.nombre}
                        </option>
                    ))}
                </select>

                <h3>Selecciona tus temas favoritos</h3>

                {temas.map(t => (
                    <label key={t.id}>
                        <input
                            type="checkbox"
                            checked={seleccionados.includes(t.id)}
                            onChange={() => cambiarTema(t.id)}
                        />
                        {t.nombre}
                    </label>
                ))}

                <button type="submit" disabled={enviando}>
                    {enviando ? 'Enviando...' : 'Enviar selección'}
                </button>

            </form>

            {mensaje && <p role="status">{mensaje}</p>}
            {error && <p role="alert">{error}</p>}

        </section>
    );
}
