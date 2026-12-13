import { useState } from 'react';
import Cancion from './Cancion.jsx';

export default function Carton({ canciones }) {

    const [marcadas, setMarcadas] = useState([]);

    function cambiarMarca(id) {
        setMarcadas(actual =>
            actual.includes(id)
                ? actual.filter(c => c !== id)
                : [...actual, id]
        );
    }

    const bingo = canciones.length === 9
        && marcadas.length === 9;

    return (
        <>
            <div className="carton">

                {canciones.map(c => (
                    <Cancion
                        key={c.id}
                        cancion={c}
                        marcada={marcadas.includes(c.id)}
                        onToggle={() => cambiarMarca(c.id)}
                    />
                ))}

            </div>

            <p className="progreso">
                Canciones acertadas: {marcadas.length} de 9
            </p>

            {bingo && (
                <h2 className="mensaje-bingo" role="status">
                    🎉 ¡BINGO! ¡Has completado el cartón!
                </h2>
            )}

        </>
    );
}
