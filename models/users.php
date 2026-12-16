<?php
function find_user_for_authentication(PDO $database, $email) {
    $statement = $database->prepare(
        'SELECT u.*, COALESCE(v.status,"menunggu") AS status_pengguna
         FROM users u
         LEFT JOIN verifikasi_pengguna v ON v.user_id=u.id
         WHERE u.email=?'
    );
    $statement->execute([$email]);
    $record = $statement->fetch();
    return $record === false ? null : $record;
}
