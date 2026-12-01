<?php

use App\Core\Database;

require_once __DIR__ . '/../legacy/deny-entry-point.php';
require_once __DIR__ . '/../bootstrap.php';

class Movie
{
    private $conn;
    private $table = "movies";

    public function __construct()
    {
        $this->conn = Database::connection();
    }

    // READ: Lấy tất cả phim kèm tên thể loại
    public function getAll($search = null)
    {
        $sql = "SELECT m.*, c.name AS category_name
                FROM movies m
                INNER JOIN categories c
                ON m.category_id = c.id
                WHERE (:search IS NULL OR m.title LIKE :title_search
                    OR m.director LIKE :director_search
                    OR c.name LIKE :category_search)
                ORDER BY m.id DESC";

        $stmt = $this->conn->prepare($sql);
        $term = $search === null ? null : '%' . $search . '%';
        $stmt->execute([
            'search' => $term,
            'title_search' => $term,
            'director_search' => $term,
            'category_search' => $term
        ]);

        return $stmt->fetchAll();
    }

    // READ: Lấy phim theo ID
    public function getById($id)
    {
        $sql = "SELECT m.*, c.name AS category_name,
                    (SELECT ROUND(AVG(r.rating), 1)
                     FROM reviews r WHERE r.movie_id = m.id) AS average_rating,
                    (SELECT COUNT(*) FROM reviews r
                     WHERE r.movie_id = m.id) AS review_count
                FROM movies m
                INNER JOIN categories c
                ON m.category_id = c.id
                WHERE m.id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    // CREATE: Thêm phim
    public function create($data)
    {
        $sql = "INSERT INTO {$this->table}
                (title, description, director, duration,
                 release_date, poster, category_id)
                VALUES
                (:title, :description, :director, :duration,
                 :release_date, :poster, :category_id)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'director' => $data['director'] ?? null,
            'duration' => $data['duration'],
            'release_date' => $data['release_date'] ?: null,
            'poster' => $data['poster'] ?? null,
            'category_id' => $data['category_id']
        ]);
    }

    // UPDATE: Cập nhật phim
    public function update($id, $data)
    {
        $sql = "UPDATE {$this->table}
                SET title = :title,
                    description = :description,
                    director = :director,
                    duration = :duration,
                    release_date = :release_date,
                    poster = :poster,
                    category_id = :category_id
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'director' => $data['director'] ?? null,
            'duration' => $data['duration'],
            'release_date' => $data['release_date'] ?: null,
            'poster' => $data['poster'] ?? null,
            'category_id' => $data['category_id']
        ]);
    }

    // DELETE: Xóa phim
    public function delete($id)
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }
}
