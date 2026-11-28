<?php
/**
 * API : Vérification d'une réponse côté serveur
 * POST /php/api/check_answer.php
 * Body JSON : { id, reponse, temps_restant }
 *   - id            : identifiant de la question
 *   - reponse       : index de la réponse choisie (ordre d'origine), ou null si temps écoulé
 *   - temps_restant : secondes restantes au chronomètre
 *
 * Réponse : { correct, bonne_reponse, explication, points, score }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

requirePost();
startSession();

$partie = $_SESSION['partie'] ?? null;
if (!is_array($partie)) {
    jsonResponse(['error' => 'Aucune partie en cours'], 409);
}

$input = getJsonInput();
$id = (int)($input['id'] ?? 0);

if (!isset($partie['questions'][$id])) {
    jsonResponse(['error' => 'Question inconnue pour cette partie'], 400);
}
if (isset($partie['reponses'][$id])) {
    jsonResponse(['error' => 'Question déjà répondue'], 409);
}

$question = $partie['questions'][$id];
$nbReponses = count($question['reponses']);

// null (ou absent) = temps écoulé
$reponse = $input['reponse'] ?? null;
$reponse = ($reponse === null || !is_numeric($reponse)) ? null : (int)$reponse;
if ($reponse !== null && ($reponse < 0 || $reponse >= $nbReponses)) {
    jsonResponse(['error' => 'Réponse invalide'], 400);
}

// Le temps restant est borné par le temps maximum de la difficulté
$diff = DIFFICULTES[$partie['difficulte']];
$tempsRestant = max(0, min($diff['temps'], (int)($input['temps_restant'] ?? 0)));

$correct = $reponse !== null && $reponse === $question['bonne'];

// Même formule que le front : base × (1 + 0,5 × proportion de temps restant)
$points = $correct
    ? (int)round($diff['points'] * (1 + 0.5 * ($tempsRestant / $diff['temps'])))
    : 0;

$partie['reponses'][$id] = ['correct' => $correct, 'points' => $points];
$partie['score'] += $points;
$_SESSION['partie'] = $partie;

jsonResponse([
    'correct'       => $correct,
    'bonne_reponse' => $question['bonne'],
    'explication'   => $question['explication'],
    'points'        => $points,
    'score'         => $partie['score'],
]);
