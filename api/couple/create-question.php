<?php
/**
 * DUO PLAY - Create Custom Couple Question
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId() ?? 1;
$input = getJsonInput();

$category = sanitizeText($input['category'] ?? 'Romantic');
$question = trim($input['question'] ?? '');
$options = $input['options'] ?? [];
$correctAnswer = trim($input['correct_answer'] ?? '');

if (empty($question)) {
    jsonError('Question prompt cannot be empty');
}

if (!is_array($options) || count($options) < 2) {
    jsonError('At least 2 answer options are required');
}

$cleanOptions = array_values(array_filter(array_map('trim', $options)));
if (empty($correctAnswer) && !empty($cleanOptions)) {
    $correctAnswer = $cleanOptions[0];
}

$uuid = 'custom-cq-' . bin2hex(random_bytes(6));

try {
    Database::query("
        INSERT INTO couple_questions (uuid, category, question, options_json, correct_answer, created_by, is_custom, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, datetime('now'))
    ", [
        $uuid,
        $category,
        $question,
        json_encode($cleanOptions, JSON_UNESCAPED_UNICODE),
        $correctAnswer,
        $userId
    ]);

    jsonSuccess([
        'uuid' => $uuid,
        'category' => $category,
        'question' => $question,
        'options' => $cleanOptions,
        'created_by' => $userId
    ], 'Custom couple question created successfully!');
} catch (Exception $e) {
    jsonError('Failed to create question: ' . $e->getMessage());
}

