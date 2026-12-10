// Dashboard /marketing — éditeur de contenu des e-mails (Quill), chargé uniquement sur la page « Contenu ».
import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import '../css/marketing-editeur.css';

const COULEURS = ['#334155', '#0A1628', '#FF6B35', '#E85A2B', '#2563EB', '#1E3A5F', '#059669', '#DC2626', false];

/**
 * Usage :
 *   <div id="editeur" data-editeur="champ_html">…contenu…</div>
 *   <input type="hidden" id="champ_html" name="contenu_html">
 *   <button type="button" data-variable="{{prenom}}" data-pour="editeur">Prénom</button>
 */
document.querySelectorAll('[data-editeur]').forEach((zone) => {
    const champ = document.getElementById(zone.dataset.editeur);

    const quill = new Quill(zone, {
        theme: 'snow',
        placeholder: zone.dataset.placeholder || 'Rédigez votre e-mail…',
        modules: {
            toolbar: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ color: COULEURS }],
                ['link', 'blockquote'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['clean'],
            ],
        },
    });

    // Boutons d'insertion des variables de personnalisation
    document.querySelectorAll(`[data-variable][data-pour="${zone.id}"]`).forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const variable = bouton.dataset.variable;
            const selection = quill.getSelection(true) || { index: quill.getLength() - 1, length: 0 };
            quill.deleteText(selection.index, selection.length, 'user');
            quill.insertText(selection.index, variable, 'user');
            quill.setSelection(selection.index + variable.length, 0, 'user');
        });
    });

    // HTML sémantique (<ul>, <ol>…) envoyé au serveur, qui le nettoie.
    const synchroniser = () => {
        champ.value = quill.getText().trim() === '' ? '' : quill.getSemanticHTML();
    };
    quill.on('text-change', synchroniser);
    champ.form?.addEventListener('submit', synchroniser);
    synchroniser();
});
