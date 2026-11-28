// Filtre des sujets
const cartes = [...document.querySelectorAll(".projet:not(.projet-js):not(.projet-php)")];
document.querySelectorAll(".tabs .tab").forEach((onglet) => {
    onglet.addEventListener("click", () => {
        document.querySelectorAll(".tabs .tab").forEach((b) => b.classList.toggle("actif", b === onglet));
        const filtre = onglet.dataset.filtre;
        cartes.forEach((c) => { c.hidden = filtre !== "tous" && c.dataset.type !== filtre; });
    });
});

// Choix d'un sujet (mémorisé dans ce navigateur uniquement)
const CLE = "mini-projet-choisi";
let choix = null;
try { choix = localStorage.getItem(CLE); } catch (e) {}

const afficherChoix = () => {
    cartes.forEach((c) => {
        const actif = c.dataset.n === choix;
        c.classList.toggle("choisi", actif);
        const bouton = c.querySelector(".choisir");
        bouton.setAttribute("aria-pressed", String(actif));
        bouton.textContent = actif ? "✓ Sujet choisi" : "Choisir ce sujet";
    });
    // Met en évidence la fiche JavaScript correspondant au sujet choisi
    document.querySelectorAll(".projet-js, .projet-php").forEach((c) => c.classList.toggle("choisi", c.dataset.n === choix));
    const noteJs = document.getElementById("note-js");
    if (noteJs) noteJs.hidden = choix !== "4";
    const carte = cartes.find((c) => c.dataset.n === choix);
    document.getElementById("choix").textContent = carte
        ? `Mon choix : sujet ${choix}, ${carte.querySelector("h2 span:last-child").textContent}`
        : "Aucun sujet choisi pour l'instant";
};

cartes.forEach((c) => {
    c.querySelector(".choisir").addEventListener("click", () => {
        choix = choix === c.dataset.n ? null : c.dataset.n;
        try { choix ? localStorage.setItem(CLE, choix) : localStorage.removeItem(CLE); } catch (e) {}
        afficherChoix();
    });
});
afficherChoix();
