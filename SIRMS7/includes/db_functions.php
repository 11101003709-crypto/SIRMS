<?php
// includes/db_functions.php — Week 7, Section 05
// Queries that were copied on several pages now live here, ONCE.
// $pdo is passed in: a function cannot see the page's variables.

function find_student($pdo, $number) {
    $sql = 'SELECT * FROM students WHERE student_number = :number';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':number', $number);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);      // one row, or false
}

function open_revisions($pdo, $studentId) {
    $sql = "SELECT COUNT(*) FROM profile_revisions
            WHERE student_id = :id
              AND status IN ('Draft', 'Submitted', 'Returned')";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $studentId);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

// Week 8: find a student using the ID stored in the session.
function find_student_by_id($pdo, $studentId) {
    $sql = 'SELECT * FROM students WHERE student_id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $studentId);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);      // one row, or false
}