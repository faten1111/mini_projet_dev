<?php
/**
 * Interface d'administration : gestion des questions et consultation des scores
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

startSession();

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Jeton anti-CSRF pour tous les formulaires de l'admin
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];

$error = null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Déconnexion
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

// Connexion (le mot de passe se règle dans php/config/database.php)
if (isset($_POST['password'])) {
    if (is_string($_POST['password']) && hash_equals(ADMIN_PASSWORD, $_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Mot de passe incorrect';
}

$isAdmin = !empty($_SESSION['admin']);

$stats = null;
$scores = [];
$questions = [];
$categories = [];
$dbError = null;

if ($isAdmin) {
    try {
        $pdo = getDB();

        // ----- Actions sur les questions -----
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
            if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
                $_SESSION['flash'] = 'Jeton de sécurité invalide, réessayez.';
            } else {
                $action = (string)$_POST['action'];
                $id = (int)($_POST['id'] ?? 0);

                if ($action === 'toggle' && $id > 0) {
                    $pdo->prepare('UPDATE questions SET actif = 1 - actif WHERE id = :id')->execute([':id' => $id]);
                    $_SESSION['flash'] = "Question n°$id activée / désactivée.";
                } elseif ($action === 'delete' && $id > 0) {
                    $pdo->prepare('DELETE FROM questions WHERE id = :id')->execute([':id' => $id]);
                    $_SESSION['flash'] = "Question n°$id supprimée.";
                } elseif ($action === 'add') {
                    $type = ($_POST['type'] ?? '') === 'vf' ? 'vf' : 'qcm';
                    $niveau = max(1, min(3, (int)($_POST['niveau'] ?? 2)));
                    $categorieId = (int)($_POST['categorie_id'] ?? 0);
                    $texte = cleanString($_POST['question'] ?? '', 1000);
                    $explication = cleanString($_POST['explication'] ?? '', 1000);

                    if ($type === 'vf') {
                        $rep = ['Vrai', 'Faux', null, null];
                    } else {
                        $rep = [];
                        for ($i = 1; $i <= 4; $i++) {
                            $r = cleanString($_POST["reponse_$i"] ?? '', 255);
                            $rep[] = $r === '' ? null : $r;
                        }
                    }
                    $nbRep = count(array_filter($rep, fn($r) => $r !== null));
                    $bonne = (int)($_POST['bonne_reponse'] ?? -1);

                    if ($texte === '' || $categorieId <= 0) {
                        $_SESSION['flash'] = 'Question et catégorie obligatoires.';
                    } elseif ($type === 'qcm' && ($rep[0] === null || $rep[1] === null || $nbRep < 2
                              || ($rep[2] === null && $rep[3] !== null))) {
                        $_SESSION['flash'] = 'Un QCM doit avoir au moins les réponses 1 et 2 (remplies dans l\'ordre).';
                    } elseif ($bonne < 0 || $bonne >= $nbRep) {
                        $_SESSION['flash'] = 'La bonne réponse doit correspondre à une réponse remplie.';
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO questions (categorie_id, type, niveau, question, reponse_1, reponse_2, reponse_3, reponse_4, bonne_reponse, explication)
                             VALUES (:cat, :type, :niveau, :q, :r1, :r2, :r3, :r4, :bonne, :expl)'
                        );
                        $stmt->execute([
                            ':cat' => $categorieId, ':type' => $type, ':niveau' => $niveau, ':q' => $texte,
                            ':r1' => $rep[0], ':r2' => $rep[1], ':r3' => $rep[2], ':r4' => $rep[3],
                            ':bonne' => $bonne, ':expl' => $explication === '' ? null : $explication,
                        ]);
                        $_SESSION['flash'] = 'Question ajoutée.';
                    }
                }
            }
            // Post/Redirect/Get : évite de renvoyer le formulaire en rafraîchissant
            header('Location: index.php');
            exit;
        }

        // ----- Statistiques -----
        $stats = [
            'total_scores'    => (int)$pdo->query('SELECT COUNT(*) FROM scores')->fetchColumn(),
            'total_questions' => (int)$pdo->query('SELECT COUNT(*) FROM questions WHERE actif = 1')->fetchColumn(),
            'meilleur_score'  => (int)($pdo->query('SELECT MAX(score) FROM scores')->fetchColumn() ?: 0),
        ];

        $scores = $pdo->query('SELECT * FROM scores ORDER BY date_partie DESC LIMIT 20')->fetchAll();

        $questions = $pdo->query(
            'SELECT q.*, c.nom AS categorie_nom, c.icone AS categorie_icone
             FROM questions q
             JOIN categories c ON q.categorie_id = c.id
             ORDER BY q.categorie_id, q.niveau, q.id'
        )->fetchAll();

        $categories = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();
    } catch (PDOException $e) {
        error_log('Erreur admin : ' . $e->getMessage());
        $dbError = 'Connexion à la base impossible. Vérifiez que MySQL est démarré et que sql/quiz_tunisie.sql a été importé.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Quiz Tunisie</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: #f4efee;
            color: #2a1d20;
            line-height: 1.6;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { font-family: Georgia, serif; color: #6d1a2b; margin-bottom: 20px; }
        h2 { font-family: Georgia, serif; color: #6d1a2b; margin: 24px 0 12px; font-size: 1.3rem; }
        .card {
            background: #fff;
            border: 1px solid #e4dad9;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(79,17,32,0.05);
        }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e4dad9; }
        th { background: #f6eaec; font-weight: 600; color: #6d1a2b; }
        tr:hover { background: #fbf8f7; }
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-facile { background: #e3f0e7; color: #3f7a55; }
        .badge-moyen { background: #f7ecd2; color: #8a6a1c; }
        .badge-difficile { background: #fbe6e3; color: #b3261e; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        .stat { padding: 16px; background: #fbf8f7; border-radius: 8px; border-left: 3px solid #6d1a2b; }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: #6d1a2b; font-family: Georgia, serif; }
        .stat-label { font-size: 0.85rem; color: #7a6d6f; }
        input[type="password"] {
            padding: 10px 14px;
            border: 1px solid #e4dad9;
            border-radius: 8px;
            font-size: 1rem;
            width: 100%;
            max-width: 300px;
        }
        button, .btn {
            padding: 10px 20px;
            background: #6d1a2b;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        button:hover, .btn:hover { background: #4f1120; }
        .btn-secondary { background: transparent; color: #6d1a2b; border: 1.5px solid #6d1a2b; }
        .error { color: #b3261e; margin-top: 8px; }
        .login-box { max-width: 400px; margin: 80px auto; text-align: center; }
        .flash { background: #f7ecd2; color: #6b5012; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        .inactive td { opacity: 0.5; }
        .actions { display: flex; gap: 6px; }
        .actions form { display: inline; }
        .btn-small { padding: 4px 10px; font-size: 0.8rem; }
        .btn-danger { background: #b3261e; }
        .btn-danger:hover { background: #8c1d17; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .form-grid label { display: flex; flex-direction: column; gap: 4px; font-size: 0.85rem; font-weight: 600; }
        .form-grid .wide { grid-column: 1 / -1; }
        input[type="text"], select, textarea {
            padding: 8px 12px; border: 1px solid #e4dad9; border-radius: 8px; font: inherit; font-weight: 400;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🔧 Administration - Quiz Tunisie</h1>

    <?php if (!$isAdmin): ?>
        <div class="card login-box">
            <h2>Connexion</h2>
            <form method="post">
                <label for="password" style="display:block;margin-bottom:8px;">Mot de passe administrateur</label>
                <input type="password" id="password" name="password" placeholder="Mot de passe" required autofocus>
                <button type="submit" style="margin-top: 12px;">Se connecter</button>
            </form>
            <?php if (!empty($error)): ?>
                <p class="error"><?= h($error) ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>

        <p style="margin-bottom: 20px;">
            <a href="?logout=1" class="btn btn-secondary">Se déconnecter</a>
            <a href="../../index.html" class="btn btn-secondary">← Retour au quiz</a>
        </p>

        <?php if ($flash): ?><p class="flash" role="status"><?= h($flash) ?></p><?php endif; ?>

        <?php if ($dbError): ?>
            <div class="card"><p class="error"><?= h($dbError) ?></p></div>
        <?php else: ?>

        <h2>📊 Statistiques</h2>
        <div class="card">
            <div class="stats">
                <div class="stat">
                    <div class="stat-value"><?= $stats['total_scores'] ?></div>
                    <div class="stat-label">Parties jouées</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?= $stats['total_questions'] ?></div>
                    <div class="stat-label">Questions actives</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?= $stats['meilleur_score'] ?></div>
                    <div class="stat-label">Meilleur score</div>
                </div>
            </div>
        </div>

        <h2>🏆 Derniers scores</h2>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Pseudo</th>
                        <th>Catégorie</th>
                        <th>Difficulté</th>
                        <th>Score</th>
                        <th>Réussite</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($scores)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#7a6d6f;">Aucun score enregistré</td></tr>
                <?php else: ?>
                    <?php foreach ($scores as $s): ?>
                        <tr>
                            <td><?= h(date('d/m/Y H:i', strtotime($s['date_partie']))) ?></td>
                            <td><strong><?= h($s['pseudo']) ?></strong></td>
                            <td><?= h($s['categorie_cle']) ?></td>
                            <td><span class="badge badge-<?= h($s['difficulte']) ?>"><?= h(ucfirst($s['difficulte'])) ?></span></td>
                            <td><strong><?= (int)$s['score'] ?> pts</strong></td>
                            <td><?= (int)$s['pourcentage'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2>📚 Questions (<?= count($questions) ?>)</h2>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Catégorie</th>
                        <th>Niv.</th>
                        <th>Type</th>
                        <th>Question</th>
                        <th>Bonne réponse</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($questions as $q): ?>
                    <tr class="<?= $q['actif'] ? '' : 'inactive' ?>">
                        <td><?= (int)$q['id'] ?></td>
                        <td><?= h($q['categorie_icone'] . ' ' . $q['categorie_nom']) ?></td>
                        <td><?= (int)$q['niveau'] ?></td>
                        <td><?= h(strtoupper($q['type'])) ?></td>
                        <td><?= h($q['question']) ?></td>
                        <td><strong><?= h($q['reponse_' . ((int)$q['bonne_reponse'] + 1)] ?? '?') ?></strong></td>
                        <td class="actions">
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                                <button class="btn-small" name="action" value="toggle"><?= $q['actif'] ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                            <form method="post" onsubmit="return confirm('Supprimer définitivement cette question ?');">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
                                <button class="btn-small btn-danger" name="action" value="delete">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2>➕ Ajouter une question</h2>
        <div class="card">
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="add">
                <label>Catégorie
                    <select name="categorie_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= h($c['icone'] . ' ' . $c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Type
                    <select name="type">
                        <option value="qcm">QCM (2 à 4 réponses)</option>
                        <option value="vf">Vrai / Faux</option>
                    </select>
                </label>
                <label>Niveau
                    <select name="niveau">
                        <option value="1">1 - Facile</option>
                        <option value="2" selected>2 - Moyen</option>
                        <option value="3">3 - Difficile</option>
                    </select>
                </label>
                <label class="wide">Question
                    <textarea name="question" rows="2" required maxlength="1000"></textarea>
                </label>
                <label>Réponse 1 (Vrai si V/F)<input type="text" name="reponse_1" maxlength="255"></label>
                <label>Réponse 2 (Faux si V/F)<input type="text" name="reponse_2" maxlength="255"></label>
                <label>Réponse 3<input type="text" name="reponse_3" maxlength="255"></label>
                <label>Réponse 4<input type="text" name="reponse_4" maxlength="255"></label>
                <label>Bonne réponse
                    <select name="bonne_reponse">
                        <option value="0">Réponse 1</option>
                        <option value="1">Réponse 2</option>
                        <option value="2">Réponse 3</option>
                        <option value="3">Réponse 4</option>
                    </select>
                </label>
                <label class="wide">Explication (facultative)
                    <textarea name="explication" rows="2" maxlength="1000"></textarea>
                </label>
                <div class="wide"><button type="submit">Ajouter la question</button></div>
            </form>
        </div>

        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>