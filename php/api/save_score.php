<?php
/**
 * API : Enregistrement du score de la partie en cours
 * POST /php/api/save_score.php
 * Body JSON : { pseudo }
 *
 * Le score, les bonnes/mauvaises réponses et le pourcentage sont calculés
 * par le serveur à partir de la session (check_answer.php) : le navigateur
 * ne peut pas envoyer un faux score.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

requirePost();
startSession();

$partie = $_SESSION['partie'] ?? null;
if (!is_array($partie)) {
    jsonResponse(['error' => 'Aucune partie en cours'], 409);
}
if ($partie['enregistre']) {
    jsonResponse(['error' => 'Score déjà enregistré pour cette partie'], 409);
}

$total = count($partie['questions']);
if ($total === 0 || count($partie['reponses']) < $total) {
    jsonResponse(['error' => 'La partie n\'est pas terminée'], 400);
}

$input = getJsonInput();
$pseudo = cleanString($input['pseudo'] ?? '', 50);
if ($pseudo === '') {
    $pseudo = 'Anonyme';
}

$categorie   = $partie['categorie'];
$difficulte  = $partie['difficulte'];
$score       = (int)$partie['score'];
$bonnes      = count(array_filter($partie['reponses'], fn($r) => $r['correct']));
$mauvaises   = $total - $bonnes;
$pourcentage = (int)round($bonnes / $total * 100);

try {
    $pdo = getDB();

    $stmt = $pdo->prepare(
        'INSERT INTO scores (pseudo, categorie_cle, difficulte, score, bonnes_reponses, mauvaises_reponses, pourcentage, ip_address)
         VALUES (:pseudo, :categorie, :difficulte, :score, :bonnes, :mauvaises, :pourcentage, :ip)'
    );
    $stmt->execute([
        ':pseudo'      => $pseudo,
        ':categorie'   => $categorie,
        ':difficulte'  => $difficulte,
        ':score'       => $score,
        ':bonnes'      => $bonnes,
        ':mauvaises'   => $mauvaises,
        ':pourcentage' => $pourcentage,
        ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
    $newId = (int)$pdo->lastInsertId();

    // Empêche un second enregistrement de la même partie
    $partie['enregistre'] = true;
    $_SESSION['partie'] = $partie;

    // Rang dans le classement de cette catégorie + difficulté
    $stmtRank = $pdo->prepare(
        'SELECT COUNT(*) + 1 FROM scores
         WHERE categorie_cle = :cat AND difficulte = :diff AND score > :score'
    );
    $stmtRank->execute([':cat' => $categorie, ':diff' => $difficulte, ':score' => $score]);
    $rang = (int)$stmtRank->fetchColumn();

    jsonResponse([
        'success'     => true,
        'id'          => $newId,
        'rang'        => $rang,
        'score'       => $score,
        'bonnes'      => $bonnes,
        'mauvaises'   => $mauvaises,
        'pourcentage' => $pourcentage,
        'message'     => 'Score enregistré avec succès',
    ]);

} catch (PDOException $e) {
    error_log('Erreur save_score : ' . $e->getMessage());
    jsonResponse(['error' => 'Erreur lors de l\'enregistrement'], 500);
}
