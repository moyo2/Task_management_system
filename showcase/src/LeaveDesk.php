<?php
declare(strict_types=1);

final class LeaveError extends RuntimeException {}

final class LeaveDesk
{
    public function __construct(private PDO $db) {}

    public static function connect(string $path): PDO
    {
        $db = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 4000');
        return $db;
    }

    public static function initialize(PDO $db): void
    {
        $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS leave_request (
 id INTEGER PRIMARY KEY,
 owner TEXT NOT NULL CHECK(owner IN ('employee-a','employee-b')),
 start_on TEXT NOT NULL,
 end_on TEXT NOT NULL,
 days INTEGER NOT NULL CHECK(days BETWEEN 1 AND 30),
 category TEXT NOT NULL CHECK(category IN ('Annual','Personal','Other')),
 status TEXT NOT NULL CHECK(status IN ('Pending','Approved','Declined')) DEFAULT 'Pending',
 created_at TEXT NOT NULL,
 CHECK(end_on >= start_on)
);
CREATE INDEX IF NOT EXISTS leave_owner_idx ON leave_request(owner,id);
CREATE INDEX IF NOT EXISTS leave_status_idx ON leave_request(status,id);
CREATE TABLE IF NOT EXISTS leave_event (
 id INTEGER PRIMARY KEY,
 leave_id INTEGER NOT NULL REFERENCES leave_request(id),
 actor TEXT NOT NULL,
 action TEXT NOT NULL CHECK(action IN ('Requested','Approved','Declined')),
 recorded_at TEXT NOT NULL,
 UNIQUE(leave_id, action)
);
SQL);
    }

    public function request(string $role, mixed $start, mixed $end, mixed $category): int
    {
        if (!in_array($role, ['employee-a','employee-b'], true)) {
            throw new LeaveError('Only employees can submit requests.');
        }
        $first = self::date($start);
        $last = self::date($end);
        if (!$first || !$last || $last < $first) {
            throw new LeaveError('Enter valid dates, with the end on or after the start.');
        }
        $days = (int)$first->diff($last)->format('%a') + 1;
        if ($days > 30) {
            throw new LeaveError('A request can cover at most 30 calendar days.');
        }
        if (!in_array($category, ['Annual','Personal','Other'], true)) {
            throw new LeaveError('Choose a valid leave category.');
        }

        return $this->atomic(function () use ($role, $first, $last, $days, $category): int {
            $now = gmdate('Y-m-d H:i:s');
            $this->execute('INSERT INTO leave_request (owner,start_on,end_on,days,category,created_at) VALUES (?,?,?,?,?,?)',
                [$role,$first->format('Y-m-d'),$last->format('Y-m-d'),$days,$category,$now]);
            $id = (int)$this->db->lastInsertId();
            $this->execute('INSERT INTO leave_event (leave_id,actor,action,recorded_at) VALUES (?,?,?,?)', [$id,$role,'Requested',$now]);
            return $id;
        });
    }

    public function decide(string $role, int $id, string $decision): bool
    {
        if ($role !== 'reviewer') {
            throw new LeaveError('Only the reviewer can make a decision.');
        }
        if ($id < 1 || !in_array($decision, ['Approved','Declined'], true)) {
            throw new LeaveError('Invalid review decision.');
        }
        return $this->atomic(function () use ($role, $id, $decision): bool {
            $updated = $this->execute("UPDATE leave_request SET status=? WHERE id=? AND status='Pending'", [$decision,$id]);
            if ($updated->rowCount() === 0) {
                $existing = $this->execute('SELECT status FROM leave_request WHERE id=?', [$id])->fetchColumn();
                if ($existing === $decision) {
                    return false;
                }
                throw new LeaveError('The request is no longer pending or does not exist.');
            }
            $this->execute('INSERT INTO leave_event (leave_id,actor,action,recorded_at) VALUES (?,?,?,?)',
                [$id,$role,$decision,gmdate('Y-m-d H:i:s')]);
            return true;
        });
    }

    public function recent(string $role): array
    {
        [$where,$params] = $this->scope($role, 'r.');
        return $this->execute('SELECT r.* FROM leave_request r'.$where.' ORDER BY r.id DESC LIMIT 50', $params)->fetchAll();
    }

    public function activity(string $role): array
    {
        [$where,$params] = $this->scope($role, 'r.');
        return $this->execute('SELECT e.* FROM leave_event e JOIN leave_request r ON r.id=e.leave_id'.$where.' ORDER BY e.id DESC LIMIT 12', $params)->fetchAll();
    }

    private function scope(string $role, string $alias): array
    {
        return match ($role) {
            'reviewer' => ['',[]],
            'employee-a','employee-b' => [' WHERE '.$alias.'owner=?',[$role]],
            default => throw new LeaveError('Unknown role.'),
        };
    }

    private function execute(string $sql, array $params): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query;
    }

    private function atomic(callable $operation): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $operation();
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private static function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/\A[2-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        return $dt && $dt->format('Y-m-d') === $value ? $dt : null;
    }
}
