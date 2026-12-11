<?php
// setup_accounts.php — run ONCE to create four demo accounts, then DELETE it.
// Synthetic accounts only. Passwords are hashed before they are saved.
require_once __DIR__ . '/includes/db.php';

// ---------- A. Stop if accounts already exist (so it cannot run twice)
$countStmt = $pdo->query('SELECT COUNT(*) FROM users');
$count = (int) $countStmt->fetchColumn();
if ($count > 0) {
    exit('Accounts already exist. Delete setup_accounts.php now.');
}

// ---------- B. One INSERT, prepared once, run four times
$sql = 'INSERT INTO users (username, password_hash, role, student_id)
        VALUES (:username, :hash, :role, :sid)';
$stmt = $pdo->prepare($sql);

// 1. An administrator (no student profile)
$stmt->bindValue(':username', 'admin');
$stmt->bindValue(':hash', password_hash('Admin#2026', PASSWORD_DEFAULT));
$stmt->bindValue(':role', 'Admin');
$stmt->bindValue(':sid', null);
$stmt->execute();

// 2. A Registration officer (no student profile)
$stmt->bindValue(':username', 'registrar');
$stmt->bindValue(':hash', password_hash('Reg#2026', PASSWORD_DEFAULT));
$stmt->bindValue(':role', 'Registration');
$stmt->bindValue(':sid', null);
$stmt->execute();

// 3. Student T001 (student_id 1)
$stmt->bindValue(':username', 't001');
$stmt->bindValue(':hash', password_hash('Student#2026', PASSWORD_DEFAULT));
$stmt->bindValue(':role', 'Student');
$stmt->bindValue(':sid', 1);
$stmt->execute();

// 4. Student T002 (student_id 2) — same password, different hash!
$stmt->bindValue(':username', 't002');
$stmt->bindValue(':hash', password_hash('Student#2026', PASSWORD_DEFAULT));
$stmt->bindValue(':role', 'Student');
$stmt->bindValue(':sid', 2);
$stmt->execute();

echo 'Created 4 accounts. Now delete setup_accounts.php.';