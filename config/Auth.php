<?php
require_once __DIR__ . '/Database.php';

class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function validateApiKey() {
        $headers = getallheaders();
        $apiKey = null;

        if (isset($headers['X-API-Key'])) {
            $apiKey = $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            $apiKey = $headers['x-api-key'];
        } elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
            $apiKey = $_SERVER['HTTP_X_API_KEY'];
        }

        if (!$apiKey) {
            return false;
        }

        try {
            $query = "SELECT id, api_key, user_id, is_active FROM api_keys WHERE is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $keys = $stmt->fetchAll();

            foreach ($keys as $keyData) {
                if (password_verify($apiKey, $keyData['api_key'])) {
                    return [
                        'id' => $keyData['id'],
                        'user_id' => $keyData['user_id'],
                        'is_active' => $keyData['is_active']
                    ];
                }
            }

            return false;
        } catch(PDOException $e) {
            error_log("Auth error: " . $e->getMessage());
            return false;
        }
    }

    public function createApiKey($userId, $plainKey) {
        try {
            $hashedKey = password_hash($plainKey, PASSWORD_DEFAULT);
            $query = "INSERT INTO api_keys (api_key, user_id, is_active) VALUES (:api_key, :user_id, 1)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':api_key', $hashedKey);
            $stmt->bindParam(':user_id', $userId);
            
            if ($stmt->execute()) {
                return $hashedKey;
            }
            return false;
        } catch(PDOException $e) {
            error_log("Create API key error: " . $e->getMessage());
            return false;
        }
    }
}
?>

