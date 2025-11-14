<?php
class Auth {
    private $conn;
    private $table_name = "api_keys";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function validateApiKey($api_key) {
    if (empty($api_key)) {
        return false;
    }

    $query = "SELECT user_id FROM " . $this->table_name . " 
              WHERE api_key = :api_key AND is_active = 1";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(":api_key", $api_key);
    $stmt->execute();

    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row['user_id'];
    }
    return false;
}

    public function getApiKeyFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            return $headers['x-api-key'];
        } elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
            return $_SERVER['HTTP_X_API_KEY'];
        }
        
        return null;
    }
}
?>