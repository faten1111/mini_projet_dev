<?php
/**
 * API : Récupération du classement (leaderboard)
 * GET /php/api/get_scores.php?categorie=histoire&difficulte=moyen&limit=10
 * GET /php/api/get_scores.php?global=1&limit=20
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$categorie = getParam('categorie');
$difficulte = getParam('difficulte');
$global = getParam('global') !== '';
$limit = min(50, max(1, (int)getParam('limit', '10')));

try {
    $pdo = getDB();

    $where = [];
    $params = [];

    if (!$global) {
        if ($categorie) {
            $where[] = 'categorie_cle = :categorie';
            $params[':categorie'] = $categorie;
        }
        if (isset(DIFFICULTES[$difficulte])) {
            $where[] = 'difficulte = :difficulte';
            $params[':difficulte'] = $difficulte;
        }
    }

    $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT pseudo, categorie_cle, difficulte, score, bonnes_reponses, mauvaises_reponses, pourcentage, date_partie
            FROM scores
            $whereSql
            ORDER BY score DESC, pourcentage DESC, date_partie ASC
            LIMIT $limit";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $scores = $stmt->fetchAll();

    // Ajouter le rang
    $classement = [];
    $rang = 1;
    foreach ($scores as $s) {
        $classement[] = [
            'rang'         => $rang++,
            'pseudo'       => $s['pseudo'],
            'categorie'    => $s['categorie_cle'],
            'difficulte'   => $s['difficulte'],
            'score'        => (int)$s['score'],
            'bonnes'       => (int)$s['bonnes_reponses'],
            'mauvaises'    => (int)$s['mauvaises_reponses'],
            'pourcentage'  => (int)$s['pourcentage'],
            'date'         => $s['date_partie'],
        ];
    }

    jsonResponse(['classement' => $classement, 'total' => count($classement)]);

} catch (PDOException $e) {
    error_log('Erreur get_scores : ' . $e->getMessage());
    jsonResponse(['error' => 'Erreur serveur'], 500);
}