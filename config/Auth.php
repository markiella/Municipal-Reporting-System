<?php

class Auth {
    private $conn;
    private $table_name = "users"; // Changed to unified users table

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($email, $password) {
        $query = "SELECT id, email, password_hash, full_name, user_type, is_active 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND is_active = 1 
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($password, $row['password_hash'])) {
                // Update last login
                $this->updateLastLogin($row['id']);
                
                // Set session variables
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['user_type'] = $row['user_type'];
                $_SESSION['logged_in'] = true;
                
                return true;
            }
        }
        return false;
    }

    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET last_login = NOW() 
                  WHERE id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
    }

    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public function logout() {
        $_SESSION = array();
        session_destroy();
    }

    public function isCitizen() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'citizen';
    }

    public function isAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }

    public function isMunicipalAdmin() {
        return isset($_SESSION['user_type']) && strpos($_SESSION['user_type'], '_admin') !== false;
    }

    public function getMunicipality() {
        if ($this->isMunicipalAdmin()) {
            return str_replace('_admin', '', $_SESSION['user_type']);
        }
        return null;
    }

    public function isProvincialAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }

    // SINGLE requireAuth method - remove any duplicates!
    public function requireAuth($required_type = null) {
        if (!$this->isLoggedIn()) {
            header("Location: login.php");
            exit;
        }
        
        if ($required_type === 'admin' && !$this->isAdmin()) {
            header("Location: unauthorized.php");
            exit;
        }
        
        if ($required_type === 'citizen' && !$this->isCitizen()) {
            header("Location: unauthorized.php");
            exit;
        }

        if ($required_type === 'municipal_admin' && !$this->isMunicipalAdmin()) {
            header("Location: unauthorized.php");
            exit;
        }

        if ($required_type === 'any_admin' && !$this->isAdmin() && !$this->isMunicipalAdmin()) {
            header("Location: unauthorized.php");
            exit;
        }
    }

}
?>