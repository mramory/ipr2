<?php
require_once __DIR__ . '/../config/Database.php';

class PostModel {
    private $conn;
    private $table_name = "posts";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAll() {
        $query = "SELECT id, title, content, author_id, published_at, created_at 
                  FROM " . $this->table_name . " 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $query = "SELECT id, title, content, author_id, published_at, created_at 
                  FROM " . $this->table_name . " 
                  WHERE id = :id 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $post = $stmt->fetch();
        return $post ? $post : false;
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (title, content, author_id, published_at) 
                  VALUES (:title, :content, :author_id, :published_at)";
        
        $stmt = $this->conn->prepare($query);
        
        $title = htmlspecialchars(strip_tags($data['title']));
        $content = htmlspecialchars(strip_tags($data['content']));
        $author_id = intval($data['author_id']);
        $published_at = isset($data['published_at']) ? $data['published_at'] : date('Y-m-d H:i:s');
        
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':content', $content);
        $stmt->bindParam(':author_id', $author_id, PDO::PARAM_INT);
        $stmt->bindParam(':published_at', $published_at);
        
        if ($stmt->execute()) {
            $lastId = $this->conn->lastInsertId();
            return $this->getById($lastId);
        }
        
        return false;
    }

    public function update($id, $data) {
        $fields = [];
        $params = [':id' => $id];
        
        if (isset($data['title'])) {
            $fields[] = "title = :title";
            $params[':title'] = htmlspecialchars(strip_tags($data['title']));
        }
        
        if (isset($data['content'])) {
            $fields[] = "content = :content";
            $params[':content'] = htmlspecialchars(strip_tags($data['content']));
        }
        
        if (isset($data['author_id'])) {
            $fields[] = "author_id = :author_id";
            $params[':author_id'] = intval($data['author_id']);
        }
        
        if (isset($data['published_at'])) {
            $fields[] = "published_at = :published_at";
            $params[':published_at'] = $data['published_at'];
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $query = "UPDATE " . $this->table_name . " 
                  SET " . implode(", ", $fields) . " 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        if ($stmt->execute()) {
            return $this->getById($id);
        }
        
        return false;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function validate($data, $requireAll = false) {
        $errors = [];
        
        if ($requireAll || isset($data['title'])) {
            if (empty($data['title']) || strlen(trim($data['title'])) < 1) {
                $errors[] = "Поле 'title' обязательно и не может быть пустым";
            } elseif (strlen($data['title']) > 255) {
                $errors[] = "Поле 'title' не может быть длиннее 255 символов";
            }
        }
        
        if ($requireAll || isset($data['content'])) {
            if (empty($data['content']) || strlen(trim($data['content'])) < 1) {
                $errors[] = "Поле 'content' обязательно и не может быть пустым";
            }
        }
        
        if ($requireAll || isset($data['author_id'])) {
            if (!isset($data['author_id']) || !is_numeric($data['author_id']) || intval($data['author_id']) <= 0) {
                $errors[] = "Поле 'author_id' обязательно и должно быть положительным числом";
            }
        }
        
        if (isset($data['published_at'])) {
            $date = DateTime::createFromFormat('Y-m-d H:i:s', $data['published_at']);
            if (!$date || $date->format('Y-m-d H:i:s') !== $data['published_at']) {
                $errors[] = "Поле 'published_at' должно быть в формате 'Y-m-d H:i:s' (например, '2025-11-15 12:00:00')";
            }
        }
        
        return $errors;
    }
}
?>

