<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    $category = sanitizeText($input['category'] ?? 'Romantic');
    $question = sanitizeText($input['question'] ?? '');
    $correct = sanitizeText($input['correct_answer'] ?? '');
    $options = $input['options'] ?? [];

    if (empty($question) || empty($correct)) {
        jsonError('Question and expected answer are required');
    }

    if (empty($options) || !is_array($options)) {
        $options = [$correct, 'Option 2', 'Option 3', 'Option 4'];
    }

    $uuid = generateUuid();
    Database::query("
        INSERT INTO couple_questions (uuid, category, question, options_json, correct_answer, created_by, is_custom, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, datetime('now'))
    ", [$uuid, $category, $question, json_encode($options, JSON_UNESCAPED_UNICODE), $correct, $userId]);

    jsonSuccess(['uuid' => $uuid], 'Question added successfully');
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE' || isset($_GET['delete'])) {
    $uuid = sanitizeText($_GET['delete'] ?? '');
    Database::query("DELETE FROM couple_questions WHERE uuid = ? AND is_custom = 1", [$uuid]);
    jsonSuccess([], 'Question deleted');
} else {
    // GET questions
    $questions = Database::fetchAll("SELECT * FROM couple_questions ORDER BY is_custom DESC, id DESC");
    foreach ($questions as &$q) {
        $q['options'] = !empty($q['options_json']) ? json_decode($q['options_json'], true) : [];
    }
    jsonSuccess(['questions' => $questions]);
}

