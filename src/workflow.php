<?php
declare(strict_types=1);

/** Разрешённые переходы и роль, которая выполняет каждый из них. */
function statusTransitions(): array
{
    return [
        'New' => ['Review' => 'tester'],
        'Review' => ['Confirmed' => 'tester', 'Rejected' => 'tester'],
        'Confirmed' => ['In Progress' => 'developer'],
        'In Progress' => ['Fixed' => 'developer'],
        'Fixed' => ['Closed' => 'tester', 'In Progress' => 'tester'],
    ];
}

function allowedStatuses(string $current, string $role): array
{
    return array_keys(array_filter(statusTransitions()[$current] ?? [],
        static fn(string $required): bool => $role === 'admin' || $role === $required));
}

function allowedBugStatuses(array $bug, array $user): array
{
    if ($user['role'] === 'developer' && (int) ($bug['assignee_id'] ?? 0) !== (int) $user['id']) {
        return [];
    }
    return allowedStatuses($bug['status'], $user['role']);
}

/** Смена статуса и запись истории выполняются атомарно. */
function changeBugStatus(int $id, array $user, string $next): bool
{
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status, assignee_id FROM bugs WHERE id = ?');
        $stmt->execute([$id]);
        $bug = $stmt->fetch();
        if (!$bug || !in_array($next, allowedBugStatuses($bug, $user), true)) {
            $pdo->rollBack();
            return false;
        }
        $old = $bug['status'];
        $stmt = $pdo->prepare('UPDATE bugs SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$next, $id, $old]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $stmt = $pdo->prepare('INSERT INTO bug_history (bug_id,actor_id,old_status,new_status) VALUES (?,?,?,?)');
        $stmt->execute([$id, $user['id'], $old, $next]);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function addBugComment(int $id, array $user, string $body): void
{
    $stmt = database()->prepare('INSERT INTO comments (bug_id,author_id,body) VALUES (?,?,?)');
    $stmt->execute([$id, $user['id'], $body]);
}

function bugDiscussion(int $id): array
{
    $stmt = database()->prepare('SELECT c.body,c.created_at,u.name AS author FROM comments c
        JOIN users u ON u.id=c.author_id WHERE c.bug_id=? ORDER BY c.id');
    $stmt->execute([$id]);
    $comments = $stmt->fetchAll();
    $stmt = database()->prepare('SELECT h.old_status,h.new_status,h.created_at,u.name AS author
        FROM bug_history h JOIN users u ON u.id=h.actor_id WHERE h.bug_id=? ORDER BY h.id');
    $stmt->execute([$id]);
    return [$comments, $stmt->fetchAll()];
}
