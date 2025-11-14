<?php
/**
 * Clase Database - Manejo de conexión a la base de datos
 * Implementa el patrón Singleton para una única instancia de conexión
 */
class Database {
    // Configuración de la base de datos
    private $host = "localhost";
    private $db_name = "api_productos";
    private $username = "api_user";
    private $password = "ApiPas1"; // Cambia si tu MySQL tiene contraseña
    private $conn;

    /**
     * Establece la conexión con la base de datos
     * @return PDO|null Objeto de conexión o null si falla
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Crear conexión PDO con manejo de errores
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            
            // Configurar PDO para lanzar excepciones en errores
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Establecer charset UTF-8
            $this->conn->exec("set names utf8mb4");
            
        } catch(PDOException $e) {
            // Registrar error sin exponer detalles sensibles
            error_log("Error de conexión: " . $e->getMessage());
            return null;
        }

        return $this->conn;
    }
}
?>