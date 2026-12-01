<?php
require_once __DIR__ . '/master.php';

class UserModel extends MasterModel {
  public function findByEmail(string $email): ?array {
    $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
  }

  public function findByLoginInput(string $username): ?array {
    $sql = "SELECT * FROM users
            WHERE email = :input
               OR phone = :input
               OR fullname = :input
            ORDER BY id DESC
            LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':input' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
  }

  public function createUser(array $data): bool {
    $sql = "INSERT INTO users (fullname, phone, province, district, birthday, password, email)
            VALUES (:fullname, :phone, :province, :district, :birthday, :password, :email)";
    $stmt = $this->conn->prepare($sql);

    return $stmt->execute([
      ':fullname' => $data['fullname'],
      ':phone'    => $data['phone'],
      ':province' => $data['province'],
      ':district' => $data['district'],
      ':birthday' => $data['birthday'],
      ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
      ':email'    => $data['email'],
    ]);
  }

  public function getUserById($id) {
    $id = (int) $id;
    if ($id <= 0) return null;

    if (isset($this->conn) && $this->conn instanceof mysqli) {
      $stmt = $this->conn->prepare("SELECT id, fullname, phone, province, district, birthday, email, created_at FROM users WHERE id = ? LIMIT 1");
      if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
      }
    } elseif (isset($this->conn) && $this->conn instanceof PDO) {
      $stmt = $this->conn->prepare("SELECT id, fullname, phone, province, district, birthday, email, created_at FROM users WHERE id = :id LIMIT 1");
      $stmt->execute([':id' => $id]);
      return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    return null;
  }

  public function updateUserProfile($id, $fullname, $phone, $province, $district, $birthday) {
    $id = (int) $id;
    if ($id <= 0) return false;

    if (isset($this->conn) && $this->conn instanceof mysqli) {
      $stmt = $this->conn->prepare("UPDATE users SET fullname = ?, phone = ?, province = ?, district = ?, birthday = ? WHERE id = ?");
      if ($stmt) {
        $stmt->bind_param("sssssi", $fullname, $phone, $province, $district, $birthday, $id);
        return $stmt->execute();
      }
    } elseif (isset($this->conn) && $this->conn instanceof PDO) {
      $stmt = $this->conn->prepare("UPDATE users SET fullname = :fullname, phone = :phone, province = :province, district = :district, birthday = :birthday WHERE id = :id");
      return $stmt->execute([
        ':fullname' => $fullname,
        ':phone'    => $phone,
        ':province' => $province,
        ':district' => $district,
        ':birthday' => $birthday,
        ':id'       => $id,
      ]);
    }
    return false;
  }
}