<?php
class TicketModel {
    private $conn;
    private $table_name = "tickets";

    public function __construct($db) {
        $this->conn = $db;
    }

    // GET все билеты
    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // GET один билет по ID
    public function readOne($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    // POST создать билет
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (event_id, type, price, available_quantity) 
                 VALUES (:event_id, :type, :price, :available_quantity)";
        
        $stmt = $this->conn->prepare($query);
        
        // Санитизация данных
        $event_id = htmlspecialchars(strip_tags($data['event_id']));
        $type = htmlspecialchars(strip_tags($data['type']));
        $price = htmlspecialchars(strip_tags($data['price']));
        $available_quantity = htmlspecialchars(strip_tags($data['available_quantity']));
        
        // Привязка параметров
        $stmt->bindParam(":event_id", $event_id);
        $stmt->bindParam(":type", $type);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":available_quantity", $available_quantity);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // PUT обновить билет
    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                 SET event_id = :event_id, type = :type, 
                     price = :price, available_quantity = :available_quantity 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Санитизация данных
        $event_id = htmlspecialchars(strip_tags($data['event_id']));
        $type = htmlspecialchars(strip_tags($data['type']));
        $price = htmlspecialchars(strip_tags($data['price']));
        $available_quantity = htmlspecialchars(strip_tags($data['available_quantity']));
        
        // Привязка параметров
        $stmt->bindParam(":event_id", $event_id);
        $stmt->bindParam(":type", $type);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":available_quantity", $available_quantity);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    // DELETE удалить билет
    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    // Проверка существования билета
    public function exists($id) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?>