<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Controllers;

use App\Controllers\BaseControllers;
use MabDJULU\Modules\Messagerie\Models\Fichier;
use MabDJULU\Modules\Messagerie\Models\Message;
use MabDJULU\Modules\Messagerie\Models\Salon;
use MabDJULU\Modules\Messagerie\Models\Utilisateur;
use MabDJULU\Modules\Messagerie\Services\Mailer;
use MabDJULU\Modules\Messagerie\Services\StockageFichiers;

/**
 * Contrôleur du module Messagerie (type Slack).
 *
 * Canaux publics, groupes privés, messages directs, pièces jointes, e-mails,
 * émoticônes et stickers. Bootstrap 5 + HTMX + CSS ; les actions HTMX
 * renvoient un fragment de messages, les actions de navigation redirigent.
 */
class Messagerie extends BaseControllers
{
    /** @var list<string> */
    public const EMOJIS = [
        '😀', '😄', '😁', '😂', '🤣', '😊', '😍', '😘', '😎', '🤔',
        '👍', '👎', '👏', '🙏', '💪', '🎉', '🔥', '❤️', '💡', '✅',
        '❌', '⚠️', '🚀', '☕', '📎', '📌', '📅', '📚', '🎓', '🏫',
        '✏️', '📝', '💬', '🔔', '⏰', '🌟', '😢', '😡', '🤝', '👋',
    ];

    /** @var array<string, string> Code de sticker => emoji */
    public const STICKERS = [
        'bravo' => '🎉',
        'merci' => '🙏',
        'ok' => '👍',
        'rire' => '😂',
        'coeur' => '❤️',
        'fete' => '🥳',
        'feu' => '🔥',
        'idee' => '💡',
        'fier' => '💪',
        'urgence' => '🚨',
        'cafe' => '☕',
        'sourire' => '😊',
    ];

    /** @return list<string> */
    public function actions(): array
    {
        return [
            'index', 'salon', 'messages', 'envoyer', 'supprimer',
            'creerSalon', 'direct', 'rejoindre', 'quitter', 'email', 'fichier',
        ];
    }

    /** Ouvre le premier canal accessible (ou le crée). */
    public function index(): void
    {
        $uid = $this->utilisateurId();
        $salonId = (new Salon())->assurerGeneral($uid);
        if ($salonId <= 0) {
            setFlash('notifs_gritter_error', laLang('messagerie_erreur_introuvable'));
            redirect()->to('accueil');
            return;
        }
        redirect()->to('messagerie/salon/' . $salonId);
    }

    /** Page complète du salon courant. */
    public function salon(): void
    {
        $id = (int) ($this->param(1) ?? 0);
        $salon = $this->salonAutorise($id);
        if ($salon === null) {
            setFlash('notifs_gritter_error', laLang('messagerie_erreur_acces'));
            $this->index();
            return;
        }
        $uid = $this->utilisateurId();
        $modeleSalon = new Salon();
        $messages = $this->messagesAvecFichiers($id);
        $modeleSalon->marquerLu($id, $uid, $this->dernierId($messages));
        $salon['nom_affiche'] = $modeleSalon->nomAffichage($salon, $uid);

        viewsAll('messagerie/index', [
            'app' => $this,
            'titre' => \App\AppConfigurations::NOM_APPLICATION . ' | ' . laLang('messagerie_titre'),
            'salons' => $modeleSalon->accessiblesPour($uid),
            'salon' => $salon,
            'membres' => $modeleSalon->membres($id),
            'messages' => $messages,
            'utilisateurs' => (new Utilisateur())->tous($uid),
            'emojis' => self::EMOJIS,
            'stickers' => self::STICKERS,
            'uid' => $uid,
            'nomUtilisateur' => $this->utilisateurNom(),
            'jeton' => session()->csrfToken(),
            'erreur' => '',
            'notice' => '',
        ]);
    }

    /** Fragment HTMX : messages du salon (rafraîchi par polling). */
    public function messages(): void
    {
        $id = (int) ($this->param(1) ?? 0);
        $salon = $this->salonAutorise($id);
        if ($salon === null) {
            $this->refuser(403, laLang('messagerie_erreur_acces'));
        }
        $uid = $this->utilisateurId();
        $messages = $this->messagesAvecFichiers($id);
        (new Salon())->marquerLu($id, $uid, $this->dernierId($messages));
        vue('messagerie/messages', [
            'app' => $this,
            'salon' => $salon,
            'messages' => $messages,
            'uid' => $uid,
            'jeton' => session()->csrfToken(),
            'erreur' => '',
            'notice' => '',
        ]);
    }

    /** POST : envoie un texte, un sticker ou un fichier. */
    public function envoyer(): void
    {
        $id = (int) ($this->param(1) ?? $this->input('salon_id', 0));
        if (!$this->estPost()) {
            redirect()->to($id > 0 ? 'messagerie/salon/' . $id : 'messagerie/index');
            return;
        }
        $salon = $this->salonAutorise($id);
        if ($salon === null) {
            $this->index();
            return;
        }
        $uid = $this->utilisateurId();
        $nom = $this->utilisateurNom();
        $contenu = mb_substr(trim((string) $this->input('contenu', '')), 0, 4000);
        $typeDemande = (string) $this->input('type', 'texte');
        $sticker = '';
        if ($typeDemande === 'sticker') {
            $code = (string) $this->input('sticker', '');
            if (isset(self::STICKERS[$code])) {
                $sticker = $code;
            } else {
                $typeDemande = 'texte';
            }
        }

        $erreur = '';
        $fichierStocke = null;
        $fichierEnvoye = $this->requete()->fichiers('fichier');
        if (is_array($fichierEnvoye) && (int) ($fichierEnvoye['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $fichierStocke = (new StockageFichiers())->enregistrer($fichierEnvoye);
            } catch (\RuntimeException $e) {
                $erreur = laLang($this->cleErreur($e->getMessage()));
            }
        }

        $notice = '';
        if ($erreur === '' && ($contenu !== '' || $sticker !== '' || $fichierStocke !== null)) {
            $type = $sticker !== ''
                ? 'sticker'
                : ($fichierStocke !== null && $contenu === '' ? 'fichier' : 'texte');
            $messageId = (new Message())->ajouter(
                $id,
                $uid,
                $nom,
                $sticker !== '' ? '' : $contenu,
                $type,
                $sticker
            );
            if ($messageId > 0) {
                if ($fichierStocke !== null) {
                    (new Fichier())->ajouter(
                        $messageId,
                        $id,
                        $uid,
                        $fichierStocke['nom_origine'],
                        $fichierStocke['nom_stocke'],
                        $fichierStocke['type_mime'],
                        $fichierStocke['taille']
                    );
                }
                if ($this->input('notifier') !== null) {
                    $apercu = $contenu !== ''
                        ? $contenu
                        : ($sticker !== ''
                            ? laLang('messagerie_sticker_' . $sticker)
                            : (string) ($fichierStocke['nom_origine'] ?? ''));
                    $notice = $this->notifierMembres($salon, $nom, $apercu);
                }
            }
        } elseif ($erreur === '') {
            $erreur = laLang('messagerie_erreur_message_vide');
        }

        if (!$this->estHtmx()) {
            redirect()->to('messagerie/salon/' . $id);
            return;
        }
        $messages = $this->messagesAvecFichiers($id);
        (new Salon())->marquerLu($id, $uid, $this->dernierId($messages));
        vue('messagerie/messages', [
            'app' => $this,
            'salon' => $salon,
            'messages' => $messages,
            'uid' => $uid,
            'jeton' => session()->csrfToken(),
            'erreur' => $erreur,
            'notice' => $notice,
        ]);
    }

    /** POST : supprime un message (auteur ou administrateur). */
    public function supprimer(): void
    {
        $messageId = (int) ($this->param(1) ?? $this->input('id', 0));
        $modeleMessage = new Message();
        $message = $messageId > 0 ? $modeleMessage->trouver($messageId) : null;
        if ($message === null) {
            $this->index();
            return;
        }
        $salonId = (int) ($message['salon_id'] ?? 0);
        if (!$this->estPost()) {
            redirect()->to('messagerie/salon/' . $salonId);
            return;
        }
        $salon = $this->salonAutorise($salonId, false);
        $uid = $this->utilisateurId();
        $estAuteur = (int) ($message['user_id'] ?? 0) === $uid;
        if ($salon === null || (!$estAuteur && !estAdmin())) {
            $this->index();
            return;
        }

        $modeleFichier = new Fichier();
        $stockage = new StockageFichiers();
        foreach ($modeleFichier->duMessage($messageId) as $fichier) {
            $stockage->supprimer((string) ($fichier['nom_stocke'] ?? ''));
            $modeleFichier->supprimer((int) ($fichier['id'] ?? 0));
        }
        $modeleMessage->supprimer($messageId);

        if (!$this->estHtmx()) {
            redirect()->to('messagerie/salon/' . $salonId);
            return;
        }
        vue('messagerie/messages', [
            'app' => $this,
            'salon' => $salon,
            'messages' => $this->messagesAvecFichiers($salonId),
            'uid' => $uid,
            'jeton' => session()->csrfToken(),
            'erreur' => '',
            'notice' => '',
        ]);
    }

    /** POST : crée un canal public ou un groupe privé. */
    public function creerSalon(): void
    {
        if (!$this->estPost()) {
            $this->index();
            return;
        }
        $nom = mb_substr(trim((string) $this->input('nom', '')), 0, 120);
        if ($nom === '') {
            setFlash('notifs_gritter_error', laLang('messagerie_erreur_nom'));
            redirect()->to('messagerie/index');
            return;
        }
        $description = mb_substr(trim((string) $this->input('description', '')), 0, 255);
        $type = (string) $this->input('type', 'public');
        if (!in_array($type, ['public', 'prive'], true)) {
            $type = 'public';
        }
        $uid = $this->utilisateurId();
        $bruts = (array) $this->input('membres', []);
        $membres = [];
        foreach ($bruts as $brut) {
            if (!is_scalar($brut)) {
                continue;
            }
            $membreId = (int) $brut;
            if ($membreId > 0 && $membreId !== $uid) {
                $membres[$membreId] = $membreId;
            }
        }
        $id = (new Salon())->creer($nom, $type, $uid, $description, array_values($membres));
        if ($id <= 0) {
            setFlash('notifs_gritter_error', laLang('messagerie_erreur_action'));
            redirect()->to('messagerie/index');
            return;
        }
        redirect()->to('messagerie/salon/' . $id);
    }

    /** POST : ouvre une conversation directe avec un utilisateur. */
    public function direct(): void
    {
        if (!$this->estPost()) {
            $this->index();
            return;
        }
        $cible = (int) ($this->param(1) ?? $this->input('user_id', 0));
        $uid = $this->utilisateurId();
        if ($cible <= 0 || $cible === $uid || (new Utilisateur())->trouver($cible) === null) {
            setFlash('notifs_gritter_error', laLang('messagerie_erreur_introuvable'));
            redirect()->to('messagerie/index');
            return;
        }
        $id = (new Salon())->creerDirect($uid, $cible);
        if ($id <= 0) {
            redirect()->to('messagerie/index');
            return;
        }
        redirect()->to('messagerie/salon/' . $id);
    }

    /** POST : rejoint un canal public. */
    public function rejoindre(): void
    {
        $id = (int) ($this->param(1) ?? 0);
        if (!$this->estPost()) {
            redirect()->to($id > 0 ? 'messagerie/salon/' . $id : 'messagerie/index');
            return;
        }
        $salon = (new Salon())->trouver($id);
        if ($salon !== null && ($salon['type'] ?? '') === 'public') {
            (new Salon())->rejoindre($id, $this->utilisateurId());
        }
        redirect()->to($id > 0 ? 'messagerie/salon/' . $id : 'messagerie/index');
    }

    /** POST : quitte un salon. */
    public function quitter(): void
    {
        $id = (int) ($this->param(1) ?? 0);
        if (!$this->estPost()) {
            redirect()->to($id > 0 ? 'messagerie/salon/' . $id : 'messagerie/index');
            return;
        }
        if ($id > 0) {
            (new Salon())->quitter($id, $this->utilisateurId());
        }
        redirect()->to('messagerie/index');
    }

    /** POST : envoie un e-mail depuis la messagerie. */
    public function email(): void
    {
        $salonId = (int) ($this->param(1) ?? $this->input('salon_id', 0));
        if (!$this->estPost()) {
            redirect()->to($salonId > 0 ? 'messagerie/salon/' . $salonId : 'messagerie/index');
            return;
        }
        $destinataire = trim((string) $this->input('email', ''));
        $objet = trim((string) $this->input('objet', ''));
        $corps = trim((string) $this->input('corps', ''));
        if ($objet === '') {
            $objet = html_entity_decode(laLang('messagerie_email_objet_defaut'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $ok = false;
        if ($destinataire !== '' && filter_var($destinataire, FILTER_VALIDATE_EMAIL) !== false && $corps !== '') {
            $signature = $this->utilisateurNom() . ' — ' . \App\AppConfigurations::NOM_APPLICATION;
            $ok = (new Mailer())->envoyer($destinataire, $objet, $corps . "\n\n— " . $signature);
        }
        if (!$this->estHtmx()) {
            redirect()->to($salonId > 0 ? 'messagerie/salon/' . $salonId : 'messagerie/index');
            return;
        }
        vue('messagerie/email_resultat', [
            'ok' => $ok,
            'message' => $ok
                ? laLang('messagerie_email_ok', null, $destinataire)
                : laLang('messagerie_email_erreur'),
        ]);
    }

    /** GET : télécharge une pièce jointe après contrôle d'accès. */
    public function fichier(): void
    {
        $fichierId = (int) ($this->param(1) ?? 0);
        $modele = new Fichier();
        $fichier = $fichierId > 0 ? $modele->trouver($fichierId) : null;
        if ($fichier === null) {
            $this->refuser(404, laLang('messagerie_erreur_introuvable'));
        }
        $salon = $this->salonAutorise((int) ($fichier['salon_id'] ?? 0), false);
        if ($salon === null) {
            $this->refuser(403, laLang('messagerie_erreur_acces'));
        }
        $stockage = new StockageFichiers();
        $dossierReel = realpath($stockage->dossier());
        $cheminReel = realpath($stockage->chemin((string) ($fichier['nom_stocke'] ?? '')));
        if (
            $dossierReel === false
            || $cheminReel === false
            || !str_starts_with($cheminReel, $dossierReel . DIRECTORY_SEPARATOR)
            || !is_file($cheminReel)
        ) {
            $this->refuser(404, laLang('messagerie_erreur_introuvable'));
        }
        $this->reponse()->telecharger($cheminReel, (string) ($fichier['nom_origine'] ?? 'fichier'));
    }

    /** @return array<string, mixed>|null */
    private function salonAutorise(int $id, bool $autoRejoindre = true): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $modele = new Salon();
        $salon = $modele->trouver($id);
        if ($salon === null) {
            return null;
        }
        $uid = $this->utilisateurId();
        if ((string) ($salon['type'] ?? '') === 'public') {
            if (!$modele->estMembre($id, $uid) && $autoRejoindre) {
                $modele->rejoindre($id, $uid);
            }
            return $salon;
        }

        return $modele->estMembre($id, $uid) ? $salon : null;
    }

    /** @return list<array<string, mixed>> */
    private function messagesAvecFichiers(int $salonId): array
    {
        $messages = (new Message())->parSalon($salonId);
        $ids = [];
        foreach ($messages as $message) {
            $ids[] = (int) ($message['id'] ?? 0);
        }
        $parMessage = (new Fichier())->parMessages($ids);
        foreach ($messages as $index => $message) {
            $mid = (int) ($message['id'] ?? 0);
            $messages[$index]['fichiers'] = $parMessage[$mid] ?? [];
        }

        return $messages;
    }

    /** @param list<array<string, mixed>> $messages */
    private function dernierId(array $messages): int
    {
        if ($messages === []) {
            return 0;
        }
        $dernier = end($messages);

        return (int) ($dernier['id'] ?? 0);
    }

    /**
     * Envoie une notification e-mail aux membres du salon (sauf l'auteur).
     *
     * @param array<string, mixed> $salon
     */
    private function notifierMembres(array $salon, string $auteur, string $contenu): string
    {
        $salonId = (int) ($salon['id'] ?? 0);
        $nomSalon = (string) ($salon['nom'] ?? '');
        if (($salon['type'] ?? '') === 'direct' || $nomSalon === '') {
            $nomSalon = html_entity_decode(laLang('messagerie_direct_titre'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $expediteurEmail = $this->utilisateurEmail();
        $mailer = new Mailer();
        $envoyes = 0;
        foreach ((new Salon())->membres($salonId) as $membre) {
            $email = trim((string) ($membre['email'] ?? ''));
            if ($email === '' || strcasecmp($email, $expediteurEmail) === 0) {
                continue;
            }
            $objet = html_entity_decode(laLang('messagerie_email_notif_objet', null, $nomSalon), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $corps = html_entity_decode(
                laLang('messagerie_email_notif_corps', null, $auteur, $nomSalon, mb_substr($contenu, 0, 500)),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );
            if ($mailer->envoyer($email, $objet, $corps)) {
                $envoyes++;
            }
        }

        return $envoyes > 0 ? laLang('messagerie_notifications_envoyees', null, $envoyes) : '';
    }

    /**
     * Stoppe la requête avec un code HTTP et un message texte.
     *
     * terminerRequete() court-circuite le flush du middleware debug qui
     * écraserait sinon le code de statut par 200.
     */
    private function refuser(int $code, string $message): never
    {
        $this->reponse()->statut($code)->typeContenu('text/plain; charset=utf-8');
        echo $message;
        \terminerRequete();
    }

    private function cleErreur(string $message): string
    {
        return str_starts_with($message, 'messagerie_') ? $message : 'messagerie_erreur_fichier_upload';
    }

    private function utilisateurId(): int
    {
        return (int) (getSess('id_user') ?? 0);
    }

    private function utilisateurNom(): string
    {
        $nom = trim((string) (getSess('name_user') ?? ''));

        return $nom !== '' ? $nom : 'Invité';
    }

    private function utilisateurEmail(): string
    {
        return trim((string) (getSess('email_user') ?? ''));
    }
}
