<?php
// Private messages between site users.
require __DIR__ . '/_bootstrap.php';
$user = api_user();
$me = (int) $user['id'];

// You may message an available donor, someone you already have a thread with,
// or the other side of a blood request that was accepted.
function chat_partner(int $me, int $other): ?array
{
    $stmt = db()->prepare(
        'SELECT u.id, u.name, d.blood_group, d.city, COALESCE(d.is_available, 0) AS available
           FROM users u LEFT JOIN donors d ON d.user_id = u.id
          WHERE u.id = ? AND u.is_active = 1'
    );
    $stmt->execute([$other]);
    $partner = $stmt->fetch();
    if (!$partner || $other === $me) {
        return null;
    }
    if (!(int) $partner['available']) {
        $link = db()->prepare(
            'SELECT EXISTS(SELECT 1 FROM messages WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
                 OR EXISTS(SELECT 1 FROM blood_requests WHERE (user_id = ? AND accepted_by = ?) OR (user_id = ? AND accepted_by = ?))'
        );
        $link->execute([$me, $other, $other, $me, $me, $other, $other, $me]);
        if (!(int) $link->fetchColumn()) {
            return null;
        }
    }
    return $partner;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $with = api_int($_GET['with'] ?? null);

    if ($with) {
        $partner = chat_partner($me, $with);
        if (!$partner) json_out(['error' => 'This person is not available for messages.'], 404);

        db()->prepare('UPDATE messages SET read_at = NOW() WHERE recipient_id = ? AND sender_id = ? AND read_at IS NULL')
            ->execute([$me, $with]);
        $stmt = db()->prepare(
            'SELECT id, sender_id, body, UNIX_TIMESTAMP(created_at) AS sent
               FROM messages
              WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
              ORDER BY id DESC LIMIT 100'
        );
        $stmt->execute([$me, $with, $with, $me]);
        json_out([
            'partner' => ['name' => $partner['name'], 'blood_group' => $partner['blood_group'], 'city' => $partner['city']],
            'messages' => array_map(static fn (array $m): array => [
                'id' => (int) $m['id'],
                'mine' => (int) $m['sender_id'] === $me,
                'body' => $m['body'],
                'sent' => (int) $m['sent'],
            ], array_reverse($stmt->fetchAll())),
        ]);
    }

    // Conversation list: newest message per partner, with unread count
    $stmt = db()->prepare(
        'SELECT t.other_id, u.name, m.body, UNIX_TIMESTAMP(m.created_at) AS sent,
                (SELECT COUNT(*) FROM messages x WHERE x.sender_id = t.other_id AND x.recipient_id = ? AND x.read_at IS NULL) AS unread
           FROM (SELECT IF(sender_id = ?, recipient_id, sender_id) AS other_id, MAX(id) AS last_id
                   FROM messages WHERE sender_id = ? OR recipient_id = ?
                  GROUP BY other_id) t
           JOIN messages m ON m.id = t.last_id
           JOIN users u ON u.id = t.other_id
          ORDER BY t.last_id DESC LIMIT 50'
    );
    $stmt->execute([$me, $me, $me, $me]);
    json_out(['threads' => array_map(static fn (array $t): array => [
        'id' => (int) $t['other_id'],
        'name' => $t['name'],
        'preview' => mb_substr($t['body'], 0, 60),
        'sent' => (int) $t['sent'],
        'unread' => (int) $t['unread'],
    ], $stmt->fetchAll())]);
}

api_require_method('POST');
api_require_csrf();

$to = api_int($_POST['to'] ?? null);
$body = input('body');
if (!$to || !text_length_ok($body, 1, 1000)) {
    json_out(['error' => 'Write a message of up to 1000 characters.'], 422);
}
if (!chat_partner($me, $to)) {
    json_out(['error' => 'This person is not available for messages.'], 404);
}
if (!rate_limit_allowed('msg:' . $me, 15, 60)) {
    json_out(['error' => 'You are sending messages too quickly. Wait a minute.'], 429);
}
db()->prepare('INSERT INTO messages (sender_id, recipient_id, body) VALUES (?, ?, ?)')->execute([$me, $to, $body]);
json_out(['message' => 'Sent.']);
