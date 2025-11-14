<?php
/**
 * Clase Producto - Modelo de datos y operaciones CRUD
 */
class Producto {
    private $conn;
    private $table_name = "productos";

    // Propiedades del producto
    public $id;
    public $codigo;
    public $producto;
    public $precio;
    public $cantidad;

    /**
     * Constructor - recibe la conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crear un nuevo producto en la base de datos
     * @return bool True si se creó exitosamente, False en caso contrario
     */
    public function crear() {
        try {
            // Preparar query con placeholders para evitar SQL injection
            $query = "INSERT INTO " . $this->table_name . " 
                      (codigo, producto, precio, cantidad) 
                      VALUES (:codigo, :producto, :precio, :cantidad)";

            $stmt = $this->conn->prepare($query);

            // Sanitizar datos de entrada
            $this->codigo = htmlspecialchars(strip_tags($this->codigo));
            $this->producto = htmlspecialchars(strip_tags($this->producto));
            $this->precio = htmlspecialchars(strip_tags($this->precio));
            $this->cantidad = htmlspecialchars(strip_tags($this->cantidad));

            // Vincular parámetros
            $stmt->bindParam(":codigo", $this->codigo);
            $stmt->bindParam(":producto", $this->producto);
            $stmt->bindParam(":precio", $this->precio);
            $stmt->bindParam(":cantidad", $this->cantidad);

            // Ejecutar query
            if($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }

            return false;

        } catch(PDOException $e) {
            error_log("Error al crear producto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Leer todos los productos de la base de datos
     * @return PDOStatement|false Resultados de la consulta
     */
    public function leer() {
        try {
            $query = "SELECT id, codigo, producto, precio, cantidad, 
                      fecha_creacion, fecha_actualizacion 
                      FROM " . $this->table_name . " 
                      ORDER BY id DESC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            return $stmt;

        } catch(PDOException $e) {
            error_log("Error al leer productos: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Leer un producto específico por ID
     * @return bool True si se encontró el producto
     */
    public function leerUno() {
        try {
            $query = "SELECT id, codigo, producto, precio, cantidad, 
                      fecha_creacion, fecha_actualizacion 
                      FROM " . $this->table_name . " 
                      WHERE id = :id LIMIT 1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $this->id);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if($row) {
                $this->codigo = $row['codigo'];
                $this->producto = $row['producto'];
                $this->precio = $row['precio'];
                $this->cantidad = $row['cantidad'];
                return true;
            }

            return false;

        } catch(PDOException $e) {
            error_log("Error al leer producto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualizar un producto existente
     * @return bool True si se actualizó exitosamente
     */
    public function actualizar() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET codigo = :codigo, 
                          producto = :producto, 
                          precio = :precio, 
                          cantidad = :cantidad 
                      WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            // Sanitizar datos
            $this->codigo = htmlspecialchars(strip_tags($this->codigo));
            $this->producto = htmlspecialchars(strip_tags($this->producto));
            $this->precio = htmlspecialchars(strip_tags($this->precio));
            $this->cantidad = htmlspecialchars(strip_tags($this->cantidad));
            $this->id = htmlspecialchars(strip_tags($this->id));

            // Vincular parámetros
            $stmt->bindParam(":codigo", $this->codigo);
            $stmt->bindParam(":producto", $this->producto);
            $stmt->bindParam(":precio", $this->precio);
            $stmt->bindParam(":cantidad", $this->cantidad);
            $stmt->bindParam(":id", $this->id);

            if($stmt->execute()) {
                return true;
            }

            return false;

        } catch(PDOException $e) {
            error_log("Error al actualizar producto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validar los datos del producto
     * @return array Array con errores de validación (vacío si no hay errores)
     */
    public function validar() {
        $errores = [];

        if(empty($this->codigo)) {
            $errores[] = "El código es requerido";
        }

        if(empty($this->producto)) {
            $errores[] = "El nombre del producto es requerido";
        }

        if(!isset($this->precio) || $this->precio < 0) {
            $errores[] = "El precio debe ser un valor positivo";
        }

        if(!isset($this->cantidad) || $this->cantidad < 0) {
            $errores[] = "La cantidad debe ser un valor positivo";
        }

        return $errores;
    }
}
?>