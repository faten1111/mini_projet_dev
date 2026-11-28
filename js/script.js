'use strict';

/* ========================================================
   1. CONFIGURATION
   ======================================================== */
const DIFFICULTIES = {
    facile:    { label: "Facile",    time: 20, points: 100, level: 1 },
    moyen:     { label: "Moyen",     time: 15, points: 150, level: 2 },
    difficile: { label: "Difficile", time: 10, points: 250, level: 3 }
};

const QUESTIONS_PER_GAME = 5;
const MIXED_KEY = 'tous';
const MIXED_CATEGORY = { name: "Toutes catégories", icon: "🎲" };
const KEY_SEPARATOR = '|';

// Clé localStorage pour le pseudo du joueur
const PSEUDO_STORAGE_KEY = 'quizTunisiePseudo';

function getCategory(key) {
    return key === MIXED_KEY ? MIXED_CATEGORY : CATEGORIES[key];
}

/* ========================================================
   2. CLASSE : Gestion du stockage local (fallback)
   ======================================================== */
class ScoreManager {
    constructor() {
        this.storageKey = 'quizTunisieScores_v4';
    }

    getBestScores() {
        try {
            const raw = localStorage.getItem(this.storageKey);
            const data = raw ? JSON.parse(raw) : {};
            return (data && typeof data === 'object') ? data : {};
        } catch (err) {
            return {};
        }
    }

    saveBestScore(categoryKey, difficultyKey, score) {
        const scores = this.getBestScores();
        const fullKey = `${categoryKey}${KEY_SEPARATOR}${difficultyKey}`;
        const currentBest = scores[fullKey] || 0;

        if (score > currentBest) {
            scores[fullKey] = score;
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(scores));
            } catch (err) {
                return false;
            }
            return true;
        }
        return false;
    }

    reset() {
        try {
            localStorage.removeItem(this.storageKey);
        } catch (err) { /* ignoré */ }
    }

    // --- Pseudo du joueur ---
    getPseudo() {
        try {
            return localStorage.getItem(PSEUDO_STORAGE_KEY) || '';
        } catch (err) {
            return '';
        }
    }

    setPseudo(pseudo) {
        try {
            localStorage.setItem(PSEUDO_STORAGE_KEY, pseudo);
        } catch (err) { /* ignoré */ }
    }
}

/* ========================================================
   3. CLASSE : Chronomètre
   ======================================================== */
class QuizTimer {
    constructor(onTick, onEnd) {
        this.timeLeft = 0;
        this.onTick = onTick;
        this.onEnd = onEnd;
        this.intervalId = null;
    }

    start(duration) {
        this.stop();
        this.timeLeft = duration;
        this.onTick(this.timeLeft);
        this.run();
    }

    run() {
        if (this.intervalId) return;
        this.intervalId = setInterval(() => {
            this.timeLeft--;
            this.onTick(this.timeLeft);
            if (this.timeLeft <= 0) {
                this.stop();
                this.onEnd();
            }
        }, 1000);
    }

    pause() {
        this.stop();
    }

    resume() {
        if (this.timeLeft > 0) this.run();
    }

    stop() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
    }
}

/* ========================================================
   4. CLASSE PRINCIPALE : Le Quiz
   ======================================================== */
class QuizGame {
    constructor() {
        this.scoreManager = new ScoreManager();
        this.api = new QuizAPI('php/api/');
        this.apiAvailable = false;

        this.timer = new QuizTimer(
            (time) => this.updateTimerUI(time),
            () => this.handleTimeout()
        );

        this.difficultyKey = 'moyen';

        this.categoryKey = null;
        this.activeDifficulty = 'moyen';
        this.maxTime = DIFFICULTIES.moyen.time;
        this.basePoints = DIFFICULTIES.moyen.points;
        this.questions = [];
        this.currentIndex = 0;
        this.score = 0;
        this.correctCount = 0;
        this.wrongCount = 0;
        this.mistakes = [];
        this.isAnswered = false;
        this.startTime = null;

        // true quand les questions viennent de PHP : la correction est faite par le serveur
        this.serverMode = false;
        // Identifiant de partie : ignore les réponses serveur arrivées après un abandon
        this.gameId = 0;
        this.isLoading = false;
        this.isFinishing = false;

        this.cacheDOM();
        this.bindEvents();
        this.renderCategories();
        this.displayBestScores();
        this.checkApiAvailability();
    }

    async checkApiAvailability() {
        try {
            this.apiAvailable = await this.api.isAvailable();
        } catch {
            this.apiAvailable = false;
        }
        // Affiche un petit indicateur dans le pied de page
        const statusEl = document.getElementById('api-status');
        if (statusEl) {
            statusEl.textContent = this.apiAvailable ? '🟢 Serveur connecté' : '🟡 Mode hors-ligne';
            statusEl.title = this.apiAvailable
                ? 'Les scores sont enregistrés sur le serveur'
                : 'Le serveur PHP est indisponible : utilisation du stockage local';
        }
    }

    cacheDOM() {
        const $ = (id) => document.getElementById(id);
        this.screens = {
            welcome: $('welcome-screen'),
            category: $('category-screen'),
            quiz: $('quiz-screen'),
            result: $('result-screen')
        };
        this.els = {
            startBtn: $('start-btn'),
            backHomeBtn: $('back-home-btn'),
            categoriesGrid: $('categories-grid'),
            categoryBadge: $('category-badge'),
            difficultyBadge: $('difficulty-badge'),
            questionText: $('question-text'),
            answersContainer: $('answers-container'),
            explanation: $('explanation'),
            questionCounter: $('question-counter'),
            scoreDisplay: $('score-display'),
            progressBar: $('progress-bar'),
            progressFill: $('progress-fill'),
            timerText: $('timer-text'),
            timerBox: document.querySelector('.timer'),
            timeFill: $('time-fill'),
            nextBtn: $('next-btn'),
            quitBtn: $('quit-btn'),
            finalScoreValue: $('final-score-value'),
            resultCategory: $('result-category'),
            resultMessage: $('result-message'),
            correctCount: $('correct-count'),
            wrongCount: $('wrong-count'),
            percentage: $('percentage'),
            replayCategoryBtn: $('replay-category-btn'),
            changeCategoryBtn: $('change-category-btn'),
            bestScoresContainer: $('best-scores-container'),
            bestScoresList: $('best-scores-list'),
            resetScoresBtn: $('reset-scores-btn'),
            newRecordMsg: $('new-record-msg'),
            reviewContainer: $('review-container'),
            reviewList: $('review-list'),
            diffBtns: document.querySelectorAll('.diff-btn'),
            pseudoInput: $('pseudo-input'),
            leaderboardContainer: $('leaderboard-container'),
            leaderboardList: $('leaderboard-list'),
            rankMsg: $('rank-msg')
        };
    }

    bindEvents() {
        this.els.startBtn.addEventListener('click', () => this.showScreen('category'));
        this.els.backHomeBtn.addEventListener('click', () => this.showScreen('welcome'));
        this.els.nextBtn.addEventListener('click', () => this.nextQuestion());
        this.els.quitBtn.addEventListener('click', () => this.quitGame());
        this.els.replayCategoryBtn.addEventListener('click', () => this.startGame(this.categoryKey));
        this.els.changeCategoryBtn.addEventListener('click', () => this.showScreen('category'));

        this.els.resetScoresBtn.addEventListener('click', () => {
            if (window.confirm("Effacer tous vos meilleurs scores locaux ?")) {
                this.scoreManager.reset();
                this.displayBestScores();
            }
        });

        // Pseudo
        if (this.els.pseudoInput) {
            this.els.pseudoInput.value = this.scoreManager.getPseudo();
            this.els.pseudoInput.addEventListener('input', () => {
                this.scoreManager.setPseudo(this.els.pseudoInput.value.trim().slice(0, 50));
            });
        }

        this.els.diffBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                this.els.diffBtns.forEach(b => {
                    b.classList.remove('active');
                    b.setAttribute('aria-checked', 'false');
                });
                btn.classList.add('active');
                btn.setAttribute('aria-checked', 'true');
                this.difficultyKey = btn.dataset.diff;
            });
        });

        document.addEventListener('visibilitychange', () => {
            const inQuestion = this.screens.quiz.classList.contains('active') && !this.isAnswered;
            if (!inQuestion) return;
            if (document.hidden) this.timer.pause();
            else this.timer.resume();
        });

        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            if (!this.screens.quiz.classList.contains('active') || this.isAnswered || this.isLoading) return;

            const key = e.key.toUpperCase();
            let index = '1234'.indexOf(key);
            if (index === -1) index = 'ABCD'.indexOf(key);
            if (index === -1) return;

            const buttons = this.els.answersContainer.querySelectorAll('.answer-btn');
            if (buttons[index]) buttons[index].click();
        });
    }

    showScreen(name) {
        Object.values(this.screens).forEach(s => s.classList.remove('active'));
        this.screens[name].classList.add('active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        if (name === 'welcome') this.displayBestScores();
    }

    quitGame() {
        if (!window.confirm("Quitter le quiz ? Votre progression sera perdue.")) return;
        this.timer.stop();
        this.gameId++;
        this.isLoading = false;
        this.showScreen('category');
    }

    displayBestScores() {
        const scores = this.scoreManager.getBestScores();
        const entries = Object.entries(scores).filter(([fullKey]) => {
            const [catKey, diffKey] = fullKey.split(KEY_SEPARATOR);
            return getCategory(catKey) && DIFFICULTIES[diffKey];
        });

        if (entries.length === 0) {
            this.els.bestScoresContainer.classList.add('hidden');
            return;
        }

        this.els.bestScoresContainer.classList.remove('hidden');
        this.els.bestScoresList.textContent = '';

        entries.forEach(([fullKey, value]) => {
            const [catKey, diffKey] = fullKey.split(KEY_SEPARATOR);
            const cat = getCategory(catKey);
            const li = document.createElement('li');
            li.textContent = `${cat.icon} ${cat.name} (${DIFFICULTIES[diffKey].label}) : ${value} pts`;
            this.els.bestScoresList.appendChild(li);
        });
    }

    renderCategories() {
        this.els.categoriesGrid.textContent = '';

        const entries = [
            [MIXED_KEY, MIXED_CATEGORY],
            ...Object.entries(CATEGORIES)
        ];

        entries.forEach(([key, cat]) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'category-tile';

            const icon = document.createElement('span');
            icon.className = 'cat-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = cat.icon;

            const name = document.createElement('span');
            name.className = 'cat-name';
            name.textContent = cat.name;

            btn.append(icon, name);
            btn.addEventListener('click', () => this.startGame(key));
            this.els.categoriesGrid.appendChild(btn);
        });
    }

    updateTimerUI(time) {
        this.els.timerText.textContent = `${time}s`;
        this.els.timeFill.style.width = `${Math.max(0, (time / this.maxTime) * 100)}%`;

        this.els.timerBox.classList.remove('warning', 'danger');
        if (time <= this.maxTime * 0.2) {
            this.els.timerBox.classList.add('danger');
        } else if (time <= this.maxTime * 0.5) {
            this.els.timerBox.classList.add('warning');
        }
    }

    /* --- DÉMARRAGE DE PARTIE --- */
    async startGame(categoryKey) {
        if (this.isLoading) return;
        const diff = DIFFICULTIES[this.difficultyKey];
        const gameId = ++this.gameId;

        this.timer.stop();
        this.categoryKey = categoryKey;
        this.activeDifficulty = this.difficultyKey;
        this.maxTime = diff.time;
        this.basePoints = diff.points;

        this.currentIndex = 0;
        this.score = 0;
        this.correctCount = 0;
        this.wrongCount = 0;
        this.mistakes = [];
        this.isAnswered = false;
        this.isFinishing = false;
        this.serverMode = false;
        this.startTime = Date.now();

        const cat = getCategory(categoryKey);
        this.els.categoryBadge.textContent = `${cat.icon} ${cat.name}`;
        this.els.difficultyBadge.textContent = diff.label;
        this.els.difficultyBadge.className = `difficulty-badge diff-${this.activeDifficulty}`;

        // 1. Essayer de charger les questions depuis PHP
        let questions = null;
        if (this.apiAvailable) {
            this.isLoading = true;
            // On vide l'écran pour ne pas laisser cliquables les réponses de la partie précédente
            this.els.questionText.textContent = 'Chargement des questions...';
            this.els.answersContainer.textContent = '';
            this.els.explanation.classList.add('hidden');
            this.els.nextBtn.classList.add('hidden');
            this.showScreen('quiz');
            try {
                questions = await this.api.getQuestions(categoryKey, this.activeDifficulty, QUESTIONS_PER_GAME);
            } catch (err) {
                console.warn('API PHP indisponible, fallback local', err);
            }
            this.isLoading = false;
            if (gameId !== this.gameId) return; // partie abandonnée pendant le chargement
        }

        // 2. Questions du serveur (corrigées par PHP) ou fallback local
        if (questions && questions.length > 0) {
            this.serverMode = true;
        } else {
            const pool = categoryKey === MIXED_KEY
                ? Object.values(CATEGORIES).flatMap(c => c.questions)
                : CATEGORIES[categoryKey].questions;
            questions = this.pickQuestions(pool);
        }

        this.questions = questions.slice(0, QUESTIONS_PER_GAME);

        this.showScreen('quiz');
        this.renderQuestion();
    }

    pickQuestions(pool) {
        const target = DIFFICULTIES[this.activeDifficulty].level;
        const selected = this.shuffleArray(pool)
            .map(q => ({ q, gap: Math.abs((q.level || 2) - target) }))
            .sort((a, b) => a.gap - b.gap)
            .slice(0, QUESTIONS_PER_GAME)
            .map(item => item.q);
        return this.shuffleArray(selected);
    }

    renderQuestion() {
        const q = this.questions[this.currentIndex];
        this.isAnswered = false;

        this.els.questionCounter.textContent = `Question ${this.currentIndex + 1} / ${this.questions.length}`;
        this.els.scoreDisplay.textContent = `Score : ${this.score} pts`;

        const progress = (this.currentIndex / this.questions.length) * 100;
        this.els.progressFill.style.width = `${progress}%`;
        this.els.progressBar.setAttribute('aria-valuenow', String(Math.round(progress)));

        this.els.questionText.textContent = q.q;

        this.els.questionText.style.animation = 'none';
        this.els.answersContainer.style.animation = 'none';
        void this.els.questionText.offsetWidth;
        this.els.questionText.style.animation = '';
        this.els.answersContainer.style.animation = '';

        // "index" = position d'origine de la réponse (c'est elle qu'on envoie au serveur)
        const indexed = q.answers.map((text, index) => ({ text, index }));
        const ordered = q.type === 'vf' ? indexed : this.shuffleArray(indexed);

        this.els.answersContainer.textContent = '';
        const letters = ['A', 'B', 'C', 'D'];

        ordered.forEach((item, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'answer-btn';
            btn.dataset.index = String(item.index);

            const letter = document.createElement('span');
            letter.className = 'answer-letter';
            letter.setAttribute('aria-hidden', 'true');
            letter.textContent = letters[idx];

            const label = document.createElement('span');
            label.textContent = item.text;

            btn.append(letter, label);
            btn.addEventListener('click', () => this.handleAnswer(btn, item.index));
            this.els.answersContainer.appendChild(btn);
        });

        this.els.explanation.classList.add('hidden');
        this.els.explanation.textContent = '';
        this.els.nextBtn.classList.add('hidden');

        this.timer.start(this.maxTime);
    }

    showExplanation(text) {
        if (!text) return;
        this.els.explanation.textContent = `💡 ${text}`;
        this.els.explanation.classList.remove('hidden');
    }

    /**
     * Corrige une réponse.
     * - mode serveur : PHP renvoie la correction et les points
     * - mode hors-ligne : correction locale avec js/questions.js
     * @param {number|null} chosenIndex index d'origine choisi, null si temps écoulé
     */
    async correct(chosenIndex) {
        const q = this.questions[this.currentIndex];
        const timeLeft = Math.max(0, this.timer.timeLeft);

        if (this.serverMode) {
            const res = await this.api.checkAnswer(q.id, chosenIndex, timeLeft);
            return {
                isCorrect: res.correct,
                correctIndex: res.bonne_reponse,
                explain: res.explication,
                points: res.points,
                score: res.score
            };
        }

        const isCorrect = chosenIndex === q.correct;
        const points = isCorrect
            ? Math.round(this.basePoints * (1 + 0.5 * (timeLeft / this.maxTime)))
            : 0;
        return {
            isCorrect,
            correctIndex: q.correct,
            explain: q.explain,
            points,
            score: this.score + points
        };
    }

    async handleAnswer(clickedBtn, chosenIndex) {
        if (this.isAnswered) return;
        this.isAnswered = true;
        this.timer.stop();
        const gameId = this.gameId;

        const buttons = this.els.answersContainer.querySelectorAll('.answer-btn');
        buttons.forEach(btn => { btn.disabled = true; });
        clickedBtn.classList.add('pending');

        await this.applyCorrection(gameId, chosenIndex, clickedBtn);
    }

    async handleTimeout() {
        if (this.isAnswered) return;
        this.isAnswered = true;
        const gameId = this.gameId;

        this.els.answersContainer.querySelectorAll('.answer-btn')
            .forEach(btn => { btn.disabled = true; });

        await this.applyCorrection(gameId, null, null);
    }

    async applyCorrection(gameId, chosenIndex, clickedBtn) {
        const q = this.questions[this.currentIndex];
        let result;
        try {
            result = await this.correct(chosenIndex);
        } catch (err) {
            console.warn('Correction serveur impossible', err);
            result = null;
        }
        if (gameId !== this.gameId) return; // partie quittée entre-temps

        if (clickedBtn) clickedBtn.classList.remove('pending');
        const buttons = this.els.answersContainer.querySelectorAll('.answer-btn');

        if (!result) {
            // Serveur injoignable : la question est comptée comme ratée
            this.wrongCount++;
            if (clickedBtn) clickedBtn.classList.add('wrong');
            this.mistakes.push({ question: q.q, chosen: clickedBtn ? q.answers[chosenIndex] : null, correct: '?', explain: '' });
            this.showExplanation('Le serveur n\'a pas pu corriger cette réponse.');
            this.serverMode = false; // le score ne pourra pas être enregistré
            this.apiAvailable = false;
        } else {
            this.score = result.score;
            this.els.scoreDisplay.textContent = `Score : ${this.score} pts`;

            buttons.forEach(btn => {
                if (Number(btn.dataset.index) === result.correctIndex) btn.classList.add('correct');
            });

            if (result.isCorrect) {
                this.correctCount++;
            } else {
                this.wrongCount++;
                if (clickedBtn) clickedBtn.classList.add('wrong');
                this.mistakes.push({
                    question: q.q,
                    chosen: chosenIndex === null ? null : q.answers[chosenIndex],
                    correct: q.answers[result.correctIndex],
                    explain: result.explain
                });
            }
            this.showExplanation(result.explain);
        }

        this.els.nextBtn.classList.remove('hidden');
        this.els.nextBtn.focus();
    }

    nextQuestion() {
        // Empêche un double-clic de sauter une question ou d'enregistrer 2 fois le score
        if (!this.isAnswered || this.isFinishing) return;
        this.els.nextBtn.classList.add('hidden');
        this.currentIndex++;
        if (this.currentIndex >= this.questions.length) {
            this.els.progressFill.style.width = '100%';
            this.els.progressBar.setAttribute('aria-valuenow', '100');
            this.isFinishing = true;
            setTimeout(() => this.showResults(), 300);
        } else {
            this.renderQuestion();
        }
    }

    async showResults() {
        this.timer.stop();
        const total = this.questions.length;
        let percentage = Math.round((this.correctCount / total) * 100);

        // 1. Enregistrement serveur : PHP recalcule lui-même score et statistiques
        let serverResult = null;
        if (this.serverMode) {
            try {
                const pseudo = this.scoreManager.getPseudo() || 'Anonyme';
                serverResult = await this.api.saveScore(pseudo);
                if (serverResult && serverResult.success) {
                    this.score = serverResult.score;
                    this.correctCount = serverResult.bonnes;
                    this.wrongCount = serverResult.mauvaises;
                    percentage = serverResult.pourcentage;
                }
            } catch (err) {
                console.warn('Impossible d\'enregistrer le score côté serveur', err);
            }
        }

        // 2. Record local
        const isRecord = this.scoreManager.saveBestScore(this.categoryKey, this.activeDifficulty, this.score);
        this.els.newRecordMsg.classList.toggle('hidden', !isRecord);

        this.els.finalScoreValue.textContent = this.score;
        this.els.correctCount.textContent = this.correctCount;
        this.els.wrongCount.textContent = this.wrongCount;
        this.els.percentage.textContent = `${percentage}%`;

        // Message de rang
        if (this.els.rankMsg) {
            if (serverResult && serverResult.rang) {
                const rang = serverResult.rang === 1 ? '1er' : `${serverResult.rang}e`;
                this.els.rankMsg.textContent = `🏅 Vous êtes classé ${rang} sur ce quiz !`;
                this.els.rankMsg.classList.remove('hidden');
            } else {
                this.els.rankMsg.classList.add('hidden');
            }
        }

        const cat = getCategory(this.categoryKey);
        this.els.resultCategory.textContent =
            `${cat.icon} ${cat.name} - Niveau ${DIFFICULTIES[this.activeDifficulty].label}`;

        let msg;
        if (percentage === 100) msg = '🏆 Parfait ! Vous maîtrisez le sujet !';
        else if (percentage >= 80) msg = '🌟 Excellent travail !';
        else if (percentage >= 60) msg = '👍 Bien joué, continuez comme ça !';
        else if (percentage >= 40) msg = '💪 Pas mal, encore un effort !';
        else msg = '📚 Continuez à vous entraîner !';
        this.els.resultMessage.textContent = msg;

        this.renderReview();
        this.isFinishing = false;
        this.showScreen('result');

        // Charger le classement
        this.loadLeaderboard();
    }

    async loadLeaderboard() {
        if (!this.els.leaderboardContainer) return;
        if (!this.apiAvailable) {
            this.els.leaderboardContainer.classList.add('hidden');
            return;
        }

        try {
            const classement = await this.api.getLeaderboard(this.categoryKey, this.activeDifficulty, 10);
            if (classement.length === 0) {
                this.els.leaderboardContainer.classList.add('hidden');
                return;
            }
            this.els.leaderboardList.textContent = '';
            classement.forEach(entry => {
                const li = document.createElement('li');
                li.innerHTML = `<span class="rank">#${entry.rang}</span>
                                <strong>${this.escapeHtml(entry.pseudo)}</strong>
                                <span class="pts">${entry.score} pts</span>`;
                this.els.leaderboardList.appendChild(li);
            });
            this.els.leaderboardContainer.classList.remove('hidden');
        } catch (err) {
            this.els.leaderboardContainer.classList.add('hidden');
        }
    }

    escapeHtml(s) {
        const div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    renderReview() {
        this.els.reviewList.textContent = '';

        if (this.mistakes.length === 0) {
            this.els.reviewContainer.classList.add('hidden');
            return;
        }

        this.mistakes.forEach(m => {
            const li = document.createElement('li');

            const question = document.createElement('strong');
            question.textContent = m.question;

            const yours = document.createElement('span');
            yours.className = 'review-yours';
            yours.textContent = m.chosen === null
                ? '⏱️ Temps écoulé'
                : `✗ Votre réponse : ${m.chosen}`;

            const good = document.createElement('span');
            good.className = 'review-good';
            good.textContent = `✓ Bonne réponse : ${m.correct}`;

            li.append(question, yours, good);

            if (m.explain) {
                const note = document.createElement('span');
                note.className = 'review-explain';
                note.textContent = `💡 ${m.explain}`;
                li.appendChild(note);
            }

            this.els.reviewList.appendChild(li);
        });

        this.els.reviewContainer.classList.remove('hidden');
    }

    shuffleArray(arr) {
        const copy = [...arr];
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }
}

/* ========================================================
   5. LANCEMENT
   ======================================================== */
document.addEventListener('DOMContentLoaded', () => {
    new QuizGame();
});