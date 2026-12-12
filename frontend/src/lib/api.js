
export async function obtenerCatalogo() {

    const respuesta = await fetch('/api/catalogo.php');

    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.ok) {
        throw new Error(
            resultado.error?.message || 'Error al obtener el catálogo'
        );
    }

    return resultado.data;
}

