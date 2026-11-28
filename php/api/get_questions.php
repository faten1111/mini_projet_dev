<?php
/**
 * API : Récupération des questions d'une nouvelle partie
 * GET /php/api/get_questions.php?categorie=histoire&difficulte=moyen&limit=5
 *
 * Les bonnes réponses et explications NE SONT PAS envoyées au navigateur :
 * elles restent en session, et c'est check_answer.php qui corrige.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$categorie  = getParam('categorie', 'tous');
$difficulte = getParam('difficulte', 'moyen');
$limit      = min(20, max(1, (int)getParam('limit', '5')));

if (!isset(DIFFICULTES[$difficulte])) {
    $difficulte = 'moyen';
}
$niveauCible = DIFFICULTES[$difficulte]['niveau'];

try {
    $pdo = getDB();

    $sql = 'SELECT q.*, c.cle AS categorie_cle, c.nom AS categorie_nom, c.icone AS categorie_icone
            FROM questions q
            JOIN categories c ON q.categorie_id = c.id
            WHERE q.actif = 1 AND c.actif = 1';
    $params = [];

    if ($categorie !== 'tous') {
        $sql .= ' AND c.cle = :categorie';
        $params[':categorie'] = $categorie;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $toutesQuestions = $stmt->fetchAll();

    if (empty($toutesQuestions)) {
        jsonResponse(['questions' => [], 'message' => 'Aucune question trouvée']);
    }

    // Mélange AVANT le tri : à écart de niveau égal, l'ordre devient aléatoire
    // (sinon on retombait toujours sur les mêmes questions).
    shuffle($toutesQuestions);
    usort($toutesQuestions, function (array $a, array $b) use ($niveauCible): int {
        return abs((int)$a['niveau'] - $niveauCible) <=> abs((int)$b['niveau'] - $niveauCible);
    });
    $selection = array_slice($toutesQuestions, 0, $limit);
    shuffle($selection);

    // Partie mémorisée côté serveur
    startSession();
    $partie = [
        'categorie'  => $categorie,
        'difficulte' => $difficulte,
        'questions'  => [],   // id => ['bonne' => int, 'explication' => string, 'reponses' => array]
        'ordre'      => [],
        'reponses'   => [],   // id => ['correct' => bool, 'points' => int]
        'score'      => 0,
        'debut'      => time(),
        'enregistre' => false,
    ];

    $questions = [];
    foreach ($selection as $q) {
        $reponses = array_values(array_filter(
            [$q['reponse_1'], $q['reponse_2'], $q['reponse_3'], $q['reponse_4']],
            fn($r) => $r !== null && $r !== ''
        ));
        $id = (int)$q['id'];

        $partie['questions'][$id] = [
            'bonne'       => (int)$q['bonne_reponse'],
            'explication' => (string)($q['explication'] ?? ''),
            'reponses'    => $reponses,
        ];
        $partie['ordre'][] = $id;

        // Pas de "correct" ni d'"explain" ici !
        $questions[] = [
            'id'             => $id,
            'type'           => $q['type'],
            'level'          => (int)$q['niveau'],
            'q'              => $q['question'],
            'answers'        => $reponses,
            'categorie'      => $q['categorie_cle'],
            'categorieNom'   => $q['categorie_nom'],
            'categorieIcone' => $q['categorie_icone'],
        ];
    }

    $_SESSION['partie'] = $partie;

    jsonResponse(['questions' => $questions, 'total' => count($questions)]);

} catch (PDOException $e) {
    error_log('Erreur get_questions : ' . $e->getMessage());
    jsonResponse(['error' => 'Erreur serveur'], 500);
}
