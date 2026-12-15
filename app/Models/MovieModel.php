<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * NHÁNH 2: MOVIES / GENRES
 * Bảng: movies, genres, movie_genres
 * Lưu ý nghiệp vụ #4: Không xóa cứng movies đã phát sinh giao dịch; ưu tiên cập nhật status ('hidden' / 'ended').
 */
class MovieModel extends BaseModel
{
    protected string $table = 'movies';

    /**
     * Lấy danh sách phim có hỗ trợ phân trang.
     * @return array{movies: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getMovies(?string $status = null, ?string $keyword = null, ?int $genreId = null, int $page = 1, int $perPage = 8): array
    {
        $where = [];
        $params = [];

        if ($status) {
            $where[] = "m.status = :status";
            $params['status'] = $status;
        } else {
            $where[] = "m.status != 'hidden'";
        }

        if ($keyword) {
            $where[] = "(m.title LIKE :kw1 OR m.title_vi LIKE :kw2)";
            $params['kw1'] = "%{$keyword}%";
            $params['kw2'] = "%{$keyword}%";
        }

        if ($genreId !== null && $genreId > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM movie_genres filter_mg WHERE filter_mg.movie_id = m.id AND filter_mg.genre_id = :genre_id)';
            $params['genre_id'] = $genreId;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Đếm tổng số phim
        $countSql = "SELECT COUNT(DISTINCT m.id)
                 FROM movies m
                 LEFT JOIN movie_genres mg ON mg.movie_id = m.id
                 {$whereSql}";
        $stmtCount = $this->db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT m.*, GROUP_CONCAT(g.name SEPARATOR ', ') AS genre_names
            FROM movies m
            LEFT JOIN movie_genres mg ON mg.movie_id = m.id
            LEFT JOIN genres g ON g.id = mg.genre_id
            {$whereSql}
            GROUP BY m.id
            ORDER BY m.release_date DESC, m.id DESC
            LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $movies = $stmt->fetchAll();

        return [
            'movies' => $movies,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function findWithDetails(int $id): ?array
    {
        $sql = "SELECT m.*, GROUP_CONCAT(g.name SEPARATOR ', ') AS genre_names
                FROM movies m
                LEFT JOIN movie_genres mg ON mg.movie_id = m.id
                LEFT JOIN genres g ON g.id = mg.genre_id
                WHERE m.id = :id
                GROUP BY m.id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $movie = $stmt->fetch();
        return $movie ?: null;
    }

    public function getAllGenres(): array
    {
        return $this->db->query("SELECT * FROM genres ORDER BY name ASC")->fetchAll();
    }

    public function getAllMoviesWithGenres(): array
    {
        $sql = "SELECT m.*,
                       GROUP_CONCAT(g.name SEPARATOR ', ') AS genre_names,
                       GROUP_CONCAT(g.id SEPARATOR ',') AS genre_ids_csv
                FROM movies m
                LEFT JOIN movie_genres mg ON mg.movie_id = m.id
                LEFT JOIN genres g ON g.id = mg.genre_id
                GROUP BY m.id
                ORDER BY m.id DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function syncGenres(int $movieId, array $genreIds): void
    {
        $stmtDel = $this->db->prepare("DELETE FROM movie_genres WHERE movie_id = :mid");
        $stmtDel->execute(['mid' => $movieId]);

        $stmtIns = $this->db->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (:mid, :gid)");
        foreach ($genreIds as $gid) {
            $stmtIns->execute(['mid' => $movieId, 'gid' => (int) $gid]);
        }
    }

    public function deleteOrHideMovie(int $movieId): string
    {
        $stmtBookings = $this->db->prepare("
            SELECT COUNT(*)
            FROM bookings b
            INNER JOIN shows sh ON sh.id = b.show_id
            WHERE sh.movie_id = :mid AND b.status IN ('confirmed', 'pending')
        ");
        $stmtBookings->execute(['mid' => $movieId]);
        $hasActiveBookings = (int) $stmtBookings->fetchColumn() > 0;

        if ($hasActiveBookings) {
            $this->update($movieId, ['status' => 'hidden']);
            return 'hidden';
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM bookings WHERE show_id IN (SELECT id FROM shows WHERE movie_id = :mid)")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM show_seats WHERE show_id IN (SELECT id FROM shows WHERE movie_id = :mid)")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM shows WHERE movie_id = :mid")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM movie_genres WHERE movie_id = :mid")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM reviews WHERE movie_id = :mid")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM wishlists WHERE movie_id = :mid")->execute(['mid' => $movieId]);
            $this->db->prepare("DELETE FROM movies WHERE id = :mid")->execute(['mid' => $movieId]);
            $this->db->commit();
            return 'deleted';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->update($movieId, ['status' => 'hidden']);
            return 'hidden';
        }
    }

    public function findGenre(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM genres WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createGenre(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO genres (name, slug, created_at, updated_at) VALUES (:name, :slug, NOW(), NOW())");
        $stmt->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateGenre(int $id, array $data): void
    {
        $stmt = $this->db->prepare("UPDATE genres SET name = :name, slug = :slug, updated_at = NOW() WHERE id = :id");
        $stmt->execute([
            'id'   => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
        ]);
    }

    public function deleteGenre(int $id): void
    {
        $this->db->prepare("DELETE FROM movie_genres WHERE genre_id = :id")->execute(['id' => $id]);
        $this->db->prepare("DELETE FROM genres WHERE id = :id")->execute(['id' => $id]);
    }
}
