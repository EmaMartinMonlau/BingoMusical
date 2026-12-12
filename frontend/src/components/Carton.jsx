
import Cancion from './Cancion.jsx';

export default function Carton({ canciones }) {

    return (
        <div className="carton">

            {canciones.map(c => (

                <Cancion
                    key={c.id}
                    cancion={c}
                />

            ))}

        </div>
    );
}
