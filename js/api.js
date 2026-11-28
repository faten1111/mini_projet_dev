'use strict';

/**
 * Client API pour communiquer avec le backend PHP
 */
class QuizAPI {
    constructor(baseUrl = 'php/api/') {
        this.baseUrl = baseUrl;
        this.timeout = 5000;
    }

    async fetchJSON(url, options = {}) {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), this.timeout);

        try {
            const response = await fetch(url, {
                ...options,
                credentials: 'same-origin', // cookie de session PHP (partie en cours)
                signal: controller.signal,
                headers: {
                    'Accept': 'application/json',
                    ...(options.headers || {}),
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            return await response.json();
        } finally {
            clearTimeout(timeoutId);
        }
    }

    /**
     * Récupère les questions depuis le serveur
     * @returns {Promise<Array>} Tableau de questions
     */
    async getQuestions(categorie, difficulte, limit = 5) {
        const params = new URLSearchParams({
            categorie,
            difficulte,
            limit: String(limit),
        });
        const data = await this.fetchJSON(`${this.baseUrl}get_questions.php?${params}`);
        return data.questions || [];
    }

    /**
     * Envoie une réponse au serveur, qui la corrige
     * @param {number} id            Identifiant de la question
     * @param {number|null} reponse  Index de la réponse (ordre d'origine), null si temps écoulé
     * @param {number} tempsRestant  Secondes restantes
     * @returns {Promise<Object>} { correct, bonne_reponse, explication, points, score }
     */
    async checkAnswer(id, reponse, tempsRestant) {
        return this.postJSON('check_answer.php', { id, reponse, temps_restant: tempsRestant });
    }

    /**
     * Enregistre le score de la partie en cours (calculé par le serveur)
     * @returns {Promise<Object>} { success, id, rang, score, bonnes, mauvaises, pourcentage }
     */
    async saveScore(pseudo) {
        return this.postJSON('save_score.php', { pseudo });
    }

    async postJSON(file, payload) {
        return this.fetchJSON(`${this.baseUrl}${file}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
    }

    /**
     * Récupère le classement
     * @returns {Promise<Array>} Classement
     */
    async getLeaderboard(categorie, difficulte, limit = 10) {
        const params = new URLSearchParams({ limit: String(limit) });
        if (categorie) params.set('categorie', categorie);
        if (difficulte) params.set('difficulte', difficulte);

        const data = await this.fetchJSON(`${this.baseUrl}get_scores.php?${params}`);
        return data.classement || [];
    }

    /**
     * Vérifie si le serveur PHP est disponible
     * @returns {Promise<boolean>}
     */
    async isAvailable() {
        try {
            await this.fetchJSON(`${this.baseUrl}get_scores.php?limit=1`);
            return true;
        } catch {
            return false;
        }
    }
}

// Exposition globale
window.QuizAPI = QuizAPI;