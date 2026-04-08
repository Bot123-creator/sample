<?php
// ============================================
// User Model
// ============================================
class UserModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function authenticate($username, $password) {
        $username = esc($this->conn, $username);
        $result = mysqli_query($this->conn, "SELECT * FROM users WHERE username='$username' AND is_active=1 LIMIT 1");
        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                return $user;
            }
        }
        return false;
    }

    public function getAll() {
        $result = mysqli_query($this->conn, "SELECT id, username, full_name, email, role, is_active, created_at FROM users ORDER BY created_at DESC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = mysqli_query($this->conn, "SELECT * FROM users WHERE id=$id LIMIT 1");
        return mysqli_fetch_assoc($result);
    }

    public function create($data) {
        $username  = esc($this->conn, $data['username']);
        $password  = password_hash($data['password'], PASSWORD_BCRYPT);
        $full_name = esc($this->conn, $data['full_name']);
        $email     = esc($this->conn, $data['email']);
        $role      = esc($this->conn, $data['role']);
        $sql = "INSERT INTO users (username, password, full_name, email, role) VALUES ('$username','$password','$full_name','$email','$role')";
        return mysqli_query($this->conn, $sql);
    }

    public function update($id, $data) {
        $id        = (int)$id;
        $full_name = esc($this->conn, $data['full_name']);
        $email     = esc($this->conn, $data['email']);
        $role      = esc($this->conn, $data['role']);
        $is_active = (int)$data['is_active'];
        $sql = "UPDATE users SET full_name='$full_name', email='$email', role='$role', is_active=$is_active WHERE id=$id";
        if (!empty($data['password'])) {
            $password = password_hash($data['password'], PASSWORD_BCRYPT);
            $sql = "UPDATE users SET full_name='$full_name', email='$email', role='$role', is_active=$is_active, password='$password' WHERE id=$id";
        }
        return mysqli_query($this->conn, $sql);
    }

    public function delete($id) {
        $id = (int)$id;
        return mysqli_query($this->conn, "DELETE FROM users WHERE id=$id AND role!='admin'");
    }

    public function usernameExists($username, $excludeId = 0) {
        $username = esc($this->conn, $username);
        $excludeId = (int)$excludeId;
        $result = mysqli_query($this->conn, "SELECT id FROM users WHERE username='$username' AND id!=$excludeId LIMIT 1");
        return mysqli_num_rows($result) > 0;
    }
}
