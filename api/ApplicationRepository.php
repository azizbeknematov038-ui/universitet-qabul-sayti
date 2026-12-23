<?php
declare(strict_types=1);

final class ApplicationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(array $data): array
    {
        $s1 = round((float)$data['subject1_score'], 2);
        $s2 = round((float)$data['subject2_score'], 2);
        $total = round($s1 + $s2, 2);
        $appNumber = 'QAB-' . date('Y') . '-' . random_int(100000, 999999);

        $sql = 'INSERT INTO applications
                (app_number, full_name, phone, email, direction, subject1_score, subject2_score, total_score, status)
                VALUES
                (:app_number, :full_name, :phone, :email, :direction, :s1, :s2, :total, :status)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':app_number' => $appNumber,
            ':full_name'  => trim((string)$data['full_name']),
            ':phone'      => trim((string)$data['phone']),
            ':email'      => trim((string)$data['email']),
            ':direction'  => trim((string)$data['direction']),
            ':s1'         => $s1,
            ':s2'         => $s2,
            ':total'      => $total,
            ':status'     => 'pending',
        ]);

        return $this->findById((int)$this->pdo->lastInsertId()) ?? [];
    }

    public function findAll(?string $direction = null, ?string $search = null): array
    {
        $sql = 'SELECT * FROM applications WHERE 1=1';
        $params = [];

        if ($direction !== null && $direction !== '' && $direction !== 'all') {
            $sql .= ' AND direction = :direction';
            $params[':direction'] = $direction;
        }

        if ($search !== null && $search !== '') {
            $sql .= ' AND (app_number LIKE :search OR full_name LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM applications WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function update(int $id, array $data): ?array
    {
        $current = $this->findById($id);
        if ($current === null) {
            return null;
        }

        $s1 = array_key_exists('subject1_score', $data) ? round((float)$data['subject1_score'], 2) : (float)$current['subject1_score'];
        $s2 = array_key_exists('subject2_score', $data) ? round((float)$data['subject2_score'], 2) : (float)$current['subject2_score'];
        $total = round($s1 + $s2, 2);
        $direction = isset($data['direction']) ? trim((string)$data['direction']) : (string)$current['direction'];
        $status = isset($data['status']) ? (string)$data['status'] : (string)$current['status'];

        $sql = 'UPDATE applications
                SET direction = :direction,
                    subject1_score = :s1,
                    subject2_score = :s2,
                    total_score = :total,
                    status = :status
                WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':direction' => $direction,
            ':s1'        => $s1,
            ':s2'        => $s2,
            ':total'     => $total,
            ':status'    => $status,
            ':id'        => $id,
        ]);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM applications WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
