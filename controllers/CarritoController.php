<?php
// Cargo la clase Carrito (maneja todo lo relacionado con los ítems en la BD)
require_once __DIR__ . '/../models/Carrito.php';

// Cargo la clase User (sirve para buscar usuarios y validar el token)
require_once __DIR__ . '/../models/User.php';

// Cargo la clase Response (manda respuestas JSON con un formato uniforme)
require_once __DIR__ . '/../utils/Response.php';

// Controlador del carrito: recibe pedidos del frontend,
// valida al usuario y llama al modelo Carrito para hacer las operaciones reales.
class CarritoController {

    private $carrito; // Acceso al modelo Carrito
    private $user;    // Acceso al modelo User

    public function __construct() {
        // Creo las instancias para poder usarlas en todos los métodos
        $this->carrito = new Carrito();
        $this->user = new User();
    }

    /** ================================
     *  OBTENER CARRITO
     *  ================================ */
    // Devuelve el carrito del usuario según su token
    //ayuda a guardar las cosas 'guardadas' en el carrito de X usuario
    public function obtener(string $token): void {

        // Verifica el token y obtiene los datos del usuario
        $u = $this->user->findByToken($token);

        // Si no existe usuario → no tiene permiso
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403);
            return; 
        }

        // Busca todos los ítems del carrito del usuario
        $items = $this->carrito->obtener((int)$u['id']);

        // Envía los ítems como JSON
        Response::json($items);
    }

    /** ================================
     *  AGREGAR PRODUCTO AL CARRITO
     *  ================================ */
    public function agregar(string $token, array $data): void {

        // Valida el token
        $u = $this->user->findByToken($token);

        // Si es inválido → no deja continuar
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403);
            return; 
        }

        // Inserta el producto en el carrito
        // Si faltan datos, usa valores por defecto
        $ok = $this->carrito->agregar(
            (int)$u['id'],                         // Usuario dueño del carrito
            (int)($data['id_producto'] ?? 0),      // Producto
            (int)($data['cantidad'] ?? 1),         // Cantidad
            (float)($data['precio_unitario'] ?? 0) // Precio
        );

        // Obtiene el carrito actualizado
        $items = $this->carrito->obtener((int)$u['id']);

        // Devuelve si funcionó y el carrito actualizado
        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 201 : 400);
    }

    /** ================================
     *  ACTUALIZAR CANTIDAD
     *  ================================ */
    public function actualizar(string $token, int $idDetalleCarrito, array $data): void {

        // Valida el token
        $u = $this->user->findByToken($token);

        // Si no está autorizado
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403);
            return; 
        }

        // Nueva cantidad (si no viene, la deja en 1)
        $cantidad = (int)($data['cantidad'] ?? 1);

        // Actualiza ese ítem del carrito
        $ok = $this->carrito->actualizarDetalle($idDetalleCarrito, $cantidad);

        // Obtiene el carrito actualizado
        $items = $this->carrito->obtener((int)$u['id']);

        // Devuelve el resultado
        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 200 : 400);
    }

    /** ================================
     *  ELIMINAR UN ÍTEM DEL CARRITO
     *  ================================ */
    public function eliminar(string $token, int $idDetalleCarrito): void {

        // Valida el token
        $u = $this->user->findByToken($token);

        // Si no está autorizado
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403);
            return; 
        }

        // Borra el ítem del carrito según su ID
        $ok = $this->carrito->eliminarDetalle($idDetalleCarrito);

        // Obtiene el carrito luego de eliminar
        $items = $this->carrito->obtener((int)$u['id']);

        // Devuelve la respuesta
        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 200 : 400);
    }

    /** ================================
     *  VACIAR TODO EL CARRITO
     *  ================================ */
    public function vaciar(string $token): void {

        // Valida token
        $u = $this->user->findByToken($token);

        // Si falla → no permite la acción
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403);
            return; 
        }

        // Elimina todos los ítems del carrito del usuario
        $ok = $this->carrito->vaciar((int)$u['id']);

        // Devuelve el carrito vacío
        Response::json([
            'success' => (bool)$ok,
            'carrito' => []
        ], $ok ? 200 : 400);
    }
}

?>
