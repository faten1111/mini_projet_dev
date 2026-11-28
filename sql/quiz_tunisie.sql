-- =============================================================
-- Base de données du Quiz Tunisie
-- Importer dans phpMyAdmin (onglet "Importer") ou :
--   mysql -u root -p < sql/quiz_tunisie.sql
-- Le script peut être relancé : il recrée les tables à zéro.
-- =============================================================

CREATE DATABASE IF NOT EXISTS quiz_tunisie
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE quiz_tunisie;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS sessions_jeu;
DROP TABLE IF EXISTS scores;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS categories;

-- Table des catégories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    icone VARCHAR(16) NOT NULL DEFAULT '📚',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des questions
CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NOT NULL,
    type ENUM('qcm', 'vf') NOT NULL DEFAULT 'qcm',
    niveau TINYINT NOT NULL DEFAULT 2 COMMENT '1=facile, 2=moyen, 3=difficile',
    question TEXT NOT NULL,
    reponse_1 VARCHAR(255) NOT NULL,
    reponse_2 VARCHAR(255) NOT NULL,
    reponse_3 VARCHAR(255) DEFAULT NULL,
    reponse_4 VARCHAR(255) DEFAULT NULL,
    bonne_reponse TINYINT NOT NULL COMMENT 'Index 0-3',
    explication TEXT,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des scores
CREATE TABLE scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pseudo VARCHAR(50) NOT NULL DEFAULT 'Anonyme',
    categorie_cle VARCHAR(50) NOT NULL,
    difficulte ENUM('facile', 'moyen', 'difficile') NOT NULL,
    score INT NOT NULL DEFAULT 0,
    bonnes_reponses TINYINT NOT NULL DEFAULT 0,
    mauvaises_reponses TINYINT NOT NULL DEFAULT 0,
    pourcentage TINYINT NOT NULL DEFAULT 0,
    date_partie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) DEFAULT NULL,
    INDEX idx_categorie_diff (categorie_cle, difficulte),
    INDEX idx_score (score),
    INDEX idx_date (date_partie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catégories
INSERT INTO categories (id, cle, nom, icone) VALUES
(1, 'histoire', 'Histoire', '🏛️'),
(2, 'geographie', 'Géographie', '🗺️'),
(3, 'informatique', 'Informatique', '💻'),
(4, 'comedie', 'Comédie', '🎭'),
(5, 'culture', 'Culture générale', '🇹🇳');

-- Questions (générées depuis js/questions.js)
INSERT INTO questions (categorie_id, type, niveau, question, reponse_1, reponse_2, reponse_3, reponse_4, bonne_reponse, explication) VALUES
(1, 'qcm', 1, 'En quelle année la Tunisie a-t-elle obtenu son indépendance ?', '1954', '1956', '1962', '1970', 1, 'L''indépendance a été proclamée le 20 mars 1956.'),
(1, 'qcm', 1, 'Qui a été le premier président de la République tunisienne ?', 'Habib Bourguiba', 'Zine El Abidine Ben Ali', 'Mohamed V', 'Ahmed Sékou Touré', 0, 'Habib Bourguiba est devenu président en 1957, à la proclamation de la République.'),
(1, 'qcm', 1, 'Quelle grande civilisation antique a fondé Carthage ?', 'Les Romains', 'Les Phéniciens', 'Les Grecs', 'Les Perses', 1, 'Carthage a été fondée par des Phéniciens venus de Tyr.'),
(1, 'vf', 1, 'Hannibal a traversé les Alpes avec des éléphants.', 'Vrai', 'Faux', NULL, NULL, 0, 'En 218 av. J.-C., Hannibal a franchi les Alpes avec son armée et des éléphants de guerre.'),
(1, 'qcm', 2, 'En quelle année la République tunisienne a-t-elle été proclamée ?', '1956', '1957', '1959', '1987', 1, 'La République a été proclamée le 25 juillet 1957, mettant fin à la monarchie beylicale.'),
(1, 'qcm', 2, 'Quelle ville a vu naître le soulèvement de la révolution tunisienne, en décembre 2010 ?', 'Sidi Bouzid', 'Gafsa', 'Kasserine', 'Sfax', 0, 'Le mouvement est parti de Sidi Bouzid. Le président Ben Ali a quitté le pays le 14 janvier 2011.'),
(1, 'qcm', 2, 'En quelle année le protectorat français a-t-il été établi en Tunisie ?', '1830', '1881', '1912', '1939', 1, 'Le traité du Bardo, signé en 1881, a instauré le protectorat français.'),
(1, 'vf', 2, 'La ville de Kairouan a été fondée au VIIe siècle.', 'Vrai', 'Faux', NULL, NULL, 0, 'Kairouan a été fondée vers 670 par Oqba ibn Nafi. C''est l''une des villes saintes de l''islam.'),
(1, 'qcm', 2, 'En 2015, quel prix Nobel a été attribué au Quartet du dialogue national tunisien ?', 'Prix Nobel de la paix', 'Prix Nobel de littérature', 'Prix Nobel d''économie', 'Prix Nobel de chimie', 0, 'Le Quartet a été récompensé pour son rôle dans la transition démocratique après 2011.'),
(1, 'qcm', 3, 'En quelle année Carthage a-t-elle été détruite par Rome ?', '264 av. J.-C.', '218 av. J.-C.', '202 av. J.-C.', '146 av. J.-C.', 3, 'Carthage fut détruite en 146 av. J.-C., à la fin de la troisième guerre punique.'),
(1, 'qcm', 3, 'Selon la tradition, qui a fondé Carthage ?', 'Hannibal', 'Élissa (Didon)', 'Scipion l''Africain', 'Massinissa', 1, 'La légende attribue la fondation de Carthage à la princesse tyrienne Élissa, appelée Didon par les Romains.'),
(2, 'qcm', 1, 'Quelle est la capitale de la Tunisie ?', 'Sfax', 'Sousse', 'Tunis', 'Bizerte', 2, 'Tunis est la capitale et la plus grande ville du pays.'),
(2, 'qcm', 1, 'Quels pays partagent une frontière terrestre avec la Tunisie ?', 'L''Algérie et la Libye', 'L''Algérie et le Maroc', 'La Libye et l''Égypte', 'Le Maroc et la Libye', 0, 'La Tunisie est bordée par l''Algérie à l''ouest et par la Libye au sud-est.'),
(2, 'qcm', 1, 'Quelle mer borde les côtes nord et est de la Tunisie ?', 'La mer Méditerranée', 'La mer Rouge', 'L''océan Atlantique', 'La mer Noire', 0, 'Toutes les côtes tunisiennes donnent sur la Méditerranée.'),
(2, 'qcm', 2, 'Quel est le point culminant de la Tunisie ?', 'Djebel Chambi', 'Djebel Zaghouan', 'Djebel Boukornine', 'Djebel Semmama', 0, 'Le Djebel Chambi, près de Kasserine, culmine à environ 1 544 m.'),
(2, 'vf', 2, 'Djerba est la plus grande île d''Afrique du Nord.', 'Vrai', 'Faux', NULL, NULL, 0, 'Djerba, dans le golfe de Gabès, est généralement citée comme la plus grande île d''Afrique du Nord.'),
(2, 'qcm', 2, 'Quel est le plus long cours d''eau de Tunisie ?', 'La Medjerda', 'Le Miliane', 'Le Zeroud', 'La Nebhana', 0, 'La Medjerda traverse le nord-ouest du pays et se jette dans le golfe de Tunis.'),
(2, 'qcm', 2, 'Combien de gouvernorats compte la Tunisie ?', '18', '24', '26', '30', 1, 'La Tunisie est divisée en 24 gouvernorats.'),
(2, 'qcm', 2, 'Quelle est la deuxième plus grande ville de Tunisie ?', 'Sfax', 'Sousse', 'Kairouan', 'Bizerte', 0, 'Sfax est la deuxième agglomération du pays, après Tunis.'),
(2, 'vf', 2, 'Le Chott el-Djerid est un grand lac salé du sud tunisien.', 'Vrai', 'Faux', NULL, NULL, 0, 'Le Chott el-Djerid est le plus grand lac salé du Sahara, entre Tozeur et Kébili.'),
(2, 'qcm', 3, 'Où se trouve le point le plus septentrional du continent africain ?', 'Ras Angela (région de Bizerte)', 'Cap Bon (région de Nabeul)', 'Tabarka (région de Jendouba)', 'Ras Kapoudia (région de Mahdia)', 0, 'Ras Angela (Ras Ben Sakka), près de Bizerte, est le point le plus au nord de l''Afrique.'),
(3, 'qcm', 1, 'Quel langage est principalement utilisé pour rendre une page web interactive côté navigateur ?', 'Python', 'JavaScript', 'C++', 'SQL', 1, 'JavaScript s''exécute dans le navigateur et gère l''interactivité des pages.'),
(3, 'qcm', 1, 'Que signifie HTML ?', 'HyperText Markup Language', 'High Tech Modern Language', 'Hyper Tool Markup Language', 'Hyperlinks Text Markup Language', 0, 'HTML est le langage de balisage qui structure le contenu des pages web.'),
(3, 'vf', 1, 'Le CSS sert à structurer le contenu d''une page (titres, paragraphes, listes).', 'Vrai', 'Faux', NULL, NULL, 1, 'C''est le HTML qui structure le contenu. Le CSS s''occupe de la mise en forme (couleurs, polices, disposition).'),
(3, 'qcm', 1, 'Que signifie CSS ?', 'Cascading Style Sheets', 'Computer Style Systems', 'Creative Style Syntax', 'Colorful Style Sheets', 0, 'CSS signifie « feuilles de style en cascade ».'),
(3, 'qcm', 2, 'Quelle balise HTML sert à créer un lien hypertexte ?', '<link>', '<a>', '<href>', '<url>', 1, 'La balise <a> (anchor) crée un lien, avec l''attribut href pour la destination.'),
(3, 'qcm', 2, 'Que signifie HTTP ?', 'HyperText Transfer Protocol', 'High Transfer Text Process', 'HyperText Transmission Program', 'Host Transfer Task Protocol', 0, 'HTTP est le protocole de communication utilisé par le Web.'),
(3, 'vf', 2, 'Java et JavaScript sont le même langage.', 'Vrai', 'Faux', NULL, NULL, 1, 'Ce sont deux langages distincts, malgré la ressemblance des noms.'),
(3, 'vf', 2, 'Git est un outil de gestion de versions.', 'Vrai', 'Faux', NULL, NULL, 0, 'Git permet de suivre l''historique des modifications d''un projet et de collaborer.'),
(3, 'qcm', 2, 'Combien de bits contient un octet ?', '4', '8', '16', '32', 1, 'Un octet est composé de 8 bits.'),
(3, 'qcm', 3, 'Que signifie SQL ?', 'Structured Query Language', 'Simple Question Language', 'System Quality Logic', 'Standard Query Library', 0, 'SQL est le langage standard pour interroger et manipuler les bases de données relationnelles.'),
(4, 'vf', 1, 'Le Festival international de Carthage accueille uniquement des spectacles d''humour.', 'Vrai', 'Faux', NULL, NULL, 1, 'Le festival programme de la musique, du théâtre, de la danse et de l''humour.'),
(4, 'qcm', 1, 'Comment appelle-t-on un spectacle d''humour joué par un seul artiste sur scène ?', 'Un one-man-show', 'Un opéra', 'Une comédie musicale', 'Un ballet', 0, 'Le one-man-show (ou seul-en-scène) repose sur un unique interprète.'),
(4, 'qcm', 1, 'Quel est le surnom français du célèbre personnage de Charlie Chaplin ?', 'Charlot', 'Pierrot', 'Guignol', 'Arlequin', 0, 'En France, le vagabond de Chaplin est connu sous le nom de Charlot.'),
(4, 'qcm', 1, 'Les Journées cinématographiques de Carthage sont un festival dédié à quel art ?', 'Le cinéma', 'La danse', 'La peinture', 'La poésie', 0, 'Les JCC, créées en 1966, sont l''un des plus anciens festivals de cinéma d''Afrique et du monde arabe.'),
(4, 'qcm', 2, 'Quel festival tunisien est consacré au théâtre ?', 'Les Journées théâtrales de Carthage', 'Les Journées cinématographiques de Carthage', 'Le Festival de la Médina', 'Le Festival du Sahara', 0, 'Les Journées théâtrales de Carthage (JTC) sont le grand rendez-vous théâtral tunisien.'),
(4, 'qcm', 2, 'De quel pays est originaire l''humoriste Fellag ?', 'L''Algérie', 'La Tunisie', 'Le Maroc', 'L''Égypte', 0, 'Mohamed Fellag est un humoriste et écrivain algérien, installé en France.'),
(4, 'qcm', 2, 'Dans quelle ville est né l''humoriste et acteur Michel Boujenah ?', 'Tunis', 'Paris', 'Alger', 'Casablanca', 0, 'Michel Boujenah est né à Tunis en 1952 avant de faire carrière en France.'),
(4, 'vf', 2, 'Charlie Chaplin a réalisé le film « Le Dictateur » (1940).', 'Vrai', 'Faux', NULL, NULL, 0, 'Chaplin a réalisé, écrit et joué dans ce film, satire du nazisme.'),
(4, 'qcm', 3, 'Dans quel type de site antique se déroulent les concerts du Festival international de Carthage ?', 'Le théâtre romain de Carthage', 'Le port punique', 'Les thermes d''Antonin', 'Le tophet', 0, 'Le festival se tient dans le théâtre romain de Carthage.'),
(5, 'qcm', 1, 'Quel plat emblématique du Maghreb est à base de semoule ?', 'Le couscous', 'Le brik', 'Le lablabi', 'La mloukhia', 0, 'Le couscous, à base de semoule de blé, est classé au patrimoine immatériel de l''UNESCO (2020).'),
(5, 'qcm', 1, 'Quelle est la monnaie officielle de la Tunisie ?', 'Dirham', 'Dinar tunisien', 'Livre', 'Euro', 1, 'Le dinar tunisien (TND) est la monnaie nationale.'),
(5, 'vf', 1, 'La harissa est une pâte à base de piments.', 'Vrai', 'Faux', NULL, NULL, 0, 'La harissa est préparée avec des piments, de l''ail, des épices et de l''huile d''olive.'),
(5, 'qcm', 1, 'Quelles sont les couleurs du drapeau tunisien ?', 'Rouge et blanc', 'Vert et blanc', 'Rouge et noir', 'Bleu et blanc', 0, 'Le drapeau est rouge, avec un disque blanc contenant un croissant et une étoile rouges.'),
(5, 'qcm', 1, 'Quelle fleur est l''un des symboles de la Tunisie ?', 'Le jasmin', 'La rose', 'La tulipe', 'Le lotus', 0, 'La Tunisie est surnommée « le pays du jasmin ».'),
(5, 'qcm', 1, 'Quel plat est une fine feuille de pâte frite, fourrée d''un œuf et souvent de thon ?', 'Le brik', 'Le lablabi', 'L''ojja', 'Le makroudh', 0, 'Le brik est un incontournable de la cuisine tunisienne, surtout pendant le ramadan.'),
(5, 'vf', 1, 'Sidi Bou Saïd est célèbre pour ses maisons blanches aux portes et fenêtres bleues.', 'Vrai', 'Faux', NULL, NULL, 0, 'Ce village perché au-dessus du golfe de Tunis est connu pour son architecture blanche et bleue.'),
(5, 'vf', 2, 'Le site archéologique de Dougga est classé au patrimoine mondial de l''UNESCO.', 'Vrai', 'Faux', NULL, NULL, 0, 'Dougga est classé depuis 1997. C''est l''un des sites romains les mieux conservés d''Afrique du Nord.'),
(5, 'qcm', 2, 'Dans quelle ville se trouve un amphithéâtre romain parmi les mieux conservés au monde, classé à l''UNESCO ?', 'El Jem', 'Sousse', 'Dougga', 'Kairouan', 0, 'L''amphithéâtre d''El Jem, construit au IIIe siècle, pouvait accueillir des dizaines de milliers de spectateurs.'),
(5, 'qcm', 2, 'Comment appelle-t-on le dialecte arabe parlé en Tunisie ?', 'Le tunisien (derja)', 'Le hassaniya', 'Le kabyle', 'Le maltais', 0, 'Le tunisien, ou « derja », est la langue du quotidien, à côté de l''arabe standard et du français.');
