<?php
/**
 * ProductosController - Controlador para gestionar operaciones de productos
 * Implementa los métodos POST, GET y PUT de la API REST
 */

// Incluir archivos necesarios
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Producto.php';

class ProductosController {
    private $db;
    private $producto;

    /**
     * Constructor - inicializa la conexión y el modelo
     */
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();

        // Verificar conexión
        if($this->db === null) {
            http_response_code(500);
            echo json_encode([
                "mensaje" => "Error: No se pudo conectar a la base de datos",
                "error" => true
            ]);
            exit();
        }

        $this->producto = new Producto($this->db);
    }

    /**
     * Método POST - Crear un nuevo producto
     * Implementación guiada según el laboratorio
     */
    public function post() {
        try {
            // Obtener datos JSON del cuerpo de la petición
            $data = json_decode(file_get_contents("php://input"));

            // Validar que se recibieron datos
            if(!$data) {
                http_response_code(400);
                echo json_encode([
                    "mensaje" => "Error: No se recibieron datos válidos",
                    "error" => true
                ]);
                return;
            }

            // Asignar valores al objeto producto
            $this->producto->codigo = $data->codigo ?? null;
            $this->producto->producto = $data->producto ?? null;
            $this->producto->precio = $data->precio ?? null;
            $this->producto->cantidad = $data->cantidad ?? null;

            // Validar datos antes de crear
            $errores = $this->producto->validar();
            if(!empty($errores)) {
                http_response_code(400);
                echo json_encode([
                    "mensaje" => "Error en la validación de datos",
                    "errores" => $errores,
                    "error" => true
                ]);
                return;
            }

            // Intentar crear el producto
            if($this->producto->crear()) {
                // Código 201: Created (recurso creado exitosamente)
                http_response_code(201);
                echo json_encode([
                    "mensaje" => "Producto creado exitosamente",
                    "producto" => [
                        "id" => $this->producto->id,
                        "codigo" => $this->producto->codigo,
                        "producto" => $this->producto->producto,
                        "precio" => $this->producto->precio,
                        "cantidad" => $this->producto->cantidad
                    ],
                    "error" => false
                ]);
            } else {
                http_response_code(503);
                echo json_encode([
                    "mensaje" => "Error: No se pudo crear el producto",
                    "error" => true
                ]);
            }

        } catch(Exception $e) {
            http_response_code(500);
            echo json_encode([
                "mensaje" => "Error interno del servidor",
                "detalle" => $e->getMessage(),
                "error" => true
            ]);
        }
    }

    /**
     * Método GET - Obtener productos
     * ACTIVIDAD 1: Implementación autónoma del estudiante
     */
    public function get() {
        try {
            // Verificar si se solicita un producto específico por ID
            $id = $_GET['id'] ?? null;

            if($id) {
                // Obtener un producto específico
                $this->producto->id = $id;
                
                if($this->producto->leerUno()) {
                    http_response_code(200);
                    echo json_encode([
                        "mensaje" => "Producto encontrado",
                        "producto" => [
                            "id" => $this->producto->id,
                            "codigo" => $this->producto->codigo,
                            "producto" => $this->producto->producto,
                            "precio" => $this->producto->precio,
                            "cantidad" => $this->producto->cantidad
                        ],
                        "error" => false
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        "mensaje" => "Producto no encontrado",
                        "error" => true
                    ]);
                }
            } else {
                // Obtener todos los productos
                $stmt = $this->producto->leer();

                if($stmt === false) {
                    http_response_code(500);
                    echo json_encode([
                        "mensaje" => "Error al obtener los productos",
                        "error" => true
                    ]);
                    return;
                }

                $productos_arr = [];

                // Recorrer los resultados
                while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $producto_item = [
                        "id" => $row['id'],
                        "codigo" => $row['codigo'],
                        "producto" => $row['producto'],
                        "precio" => (float)$row['precio'],
                        "cantidad" => (int)$row['cantidad'],
                        "fecha_creacion" => $row['fecha_creacion'],
                        "fecha_actualizacion" => $row['fecha_actualizacion']
                    ];

                    array_push($productos_arr, $producto_item);
                }

                // Código 200: OK
                http_response_code(200);
                echo json_encode([
                    "mensaje" => "Productos obtenidos exitosamente",
                    "total" => count($productos_arr),
                    "productos" => $productos_arr,
                    "error" => false
                ]);
            }

        } catch(Exception $e) {
            http_response_code(500);
            echo json_encode([
                "mensaje" => "Error interno del servidor",
                "detalle" => $e->getMessage(),
                "error" => true
            ]);
        }
    }

    /**
     * Método PUT - Actualizar un producto existente
     * ACTIVIDAD 2: Implementación autónoma del estudiante
     */
    public function put() {
        try {
            // Obtener datos JSON del cuerpo de la petición
            $data = json_decode(file_get_contents("php://input"));

            // Validar que se recibieron datos
            if(!$data) {
                http_response_code(400);
                echo json_encode([
                    "mensaje" => "Error: No se recibieron datos válidos",
                    "error" => true
                ]);
                return;
            }

            // Validar que se proporcionó un ID
            if(!isset($data->id) || empty($data->id)) {
                http_response_code(400);
                echo json_encode([
                    "mensaje" => "Error: El ID del producto es requerido",
                    "error" => true
                ]);
                return;
            }

            // Verificar que el producto existe
            $this->producto->id = $data->id;
            if(!$this->producto->leerUno()) {
                http_response_code(404);
                echo json_encode([
                    "mensaje" => "Error: Producto no encontrado",
                    "error" => true
                ]);
                return;
            }

            // Asignar nuevos valores (mantener los actuales si no se envían)
            $this->producto->codigo = $data->codigo ?? $this->producto->codigo;
            $this->producto->producto = $data->producto ?? $this->producto->producto;
            $this->producto->precio = $data->precio ?? $this->producto->precio;
            $this->producto->cantidad = $data->cantidad ?? $this->producto->cantidad;

            // Validar datos antes de actualizar
            $errores = $this->producto->validar();
            if(!empty($errores)) {
                http_response_code(400);
                echo json_encode([
                    "mensaje" => "Error en la validación de datos",
                    "errores" => $errores,
                    "error" => true
                ]);
                return;
            }

            // Intentar actualizar el producto
            if($this->producto->actualizar()) {
                // Código 200: OK (actualización exitosa)
                http_response_code(200);
                echo json_encode([
                    "mensaje" => "Producto actualizado exitosamente",
                    "producto" => [
                        "id" => $this->producto->id,
                        "codigo" => $this->producto->codigo,
                        "producto" => $this->producto->producto,
                        "precio" => $this->producto->precio,
                        "cantidad" => $this->producto->cantidad
                    ],
                    "error" => false
                ]);
            } else {
                http_response_code(503);
                echo json_encode([
                    "mensaje" => "Error: No se pudo actualizar el producto",
                    "error" => true
                ]);
            }

        } catch(Exception $e) {
            http_response_code(500);
            echo json_encode([
                "mensaje" => "Error interno del servidor",
                "detalle" => $e->getMessage(),
                "error" => true
            ]);
        }
    }
}
?>