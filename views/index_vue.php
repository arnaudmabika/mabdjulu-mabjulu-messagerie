<?php
/**
 * Vue principale du module Messagerie (type Slack).
 *
 * @var \App\Controllers\BaseControllers $app
 * @var list<array<string, mixed>> $salons
 * @var array<string, mixed> $salon
 * @var list<array<string, mixed>> $membres
 * @var list<array<string, mixed>> $messages
 * @var list<array<string, mixed>> $utilisateurs
 * @var list<string> $emojis
 * @var array<string, string> $stickers
 * @var int $uid
 * @var string $nomUtilisateur
 * @var string $jeton
 */
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$salons = is_array($salons ?? null) ? $salons : [];
$salon = is_array($salon ?? null) ? $salon : [];
$membres = is_array($membres ?? null) ? $membres : [];
$messages = is_array($messages ?? null) ? $messages : [];
$utilisateurs = is_array($utilisateurs ?? null) ? $utilisateurs : [];
$emojis = is_array($emojis ?? null) ? $emojis : [];
$stickers = is_array($stickers ?? null) ? $stickers : [];
$uid = (int) ($uid ?? 0);
$nomUtilisateur = (string) ($nomUtilisateur ?? '');
$jeton = (string) ($jeton ?? session()->csrfToken());
$salonId = (int) ($salon['id'] ?? 0);
$typeSalon = (string) ($salon['type'] ?? 'public');
$nomSalon = (string) ($salon['nom_affiche'] ?? ($salon['nom'] ?? ''));
if ($nomSalon === '') {
    $nomSalon = html_entity_decode(laLang($typeSalon === 'direct' ? 'messagerie_direct_titre' : 'messagerie_titre'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
$dossierPublic = dirname(__DIR__, 3) . '/public/assets';
$assetHtmx = $dossierPublic . '/js/htmx.min.js';
$assetJs = $dossierPublic . '/modules/messagerie/js/messagerie.js';
$urlEnvoyer = $app->base_url('messagerie/envoyer/' . $salonId);
$urlMessages = $app->base_url('messagerie/messages/' . $salonId);
$urlCreerSalon = $app->base_url('messagerie/creerSalon');
$urlDirect = $app->base_url('messagerie/direct');
$urlEmail = $app->base_url('messagerie/email');
$urlQuitter = $app->base_url('messagerie/quitter/' . $salonId);
$publics = [];
$prives = [];
$directs = [];
foreach ($salons as $s) {
    $type = (string) ($s['type'] ?? 'public');
    if ($type === 'public') {
        $publics[] = $s;
    } elseif ($type === 'prive') {
        $prives[] = $s;
    } else {
        $directs[] = $s;
    }
}
$iconeSalon = static fn (string $type): string => $type === 'public' ? '#' : ($type === 'prive' ? '🔒' : '@');
?>
<?php if (is_file($assetHtmx)): ?>
<script src="<?= $esc($app->assets('js/htmx.min.js')); ?>"></script>
<?php endif; ?>
<?php if (is_file($assetJs)): ?>
<script src="<?= $esc($app->assets('modules/messagerie/js/messagerie.js')); ?>" defer></script>
<?php endif; ?>

<div class="msg-page">
<div class="msg-app" hx-headers='<?= $esc(json_encode(['X-CSRF-Token' => $jeton])); ?>'>

	<aside class="msg-side">
		<div>
			<div class="msg-side-titre">💬 <?= laLang('messagerie_titre'); ?></div>
			<div class="msg-side-utilisateur"><?= laLang('messagerie_connecte_comme', null, $nomUtilisateur); ?></div>
		</div>
		<div class="msg-side-actions">
			<button type="button" class="msg-btn msg-btn-clair" data-msg-modal="msg-modal-canal">+ <?= laLang('messagerie_nouveau_canal'); ?></button>
			<button type="button" class="msg-btn msg-btn-clair" data-msg-modal="msg-modal-direct">@ <?= laLang('messagerie_nouveau_direct'); ?></button>
		</div>

		<div class="msg-section-titre"><?= laLang('messagerie_canaux_publics'); ?></div>
		<?php if ($publics === []): ?>
			<div class="msg-side-utilisateur"><?= laLang('messagerie_aucun_canal'); ?></div>
		<?php endif; ?>
		<?php foreach ($publics as $s): ?>
			<?php $sid = (int) ($s['id'] ?? 0); $nomAffiche = (string) ($s['nom_affiche'] ?? ''); ?>
			<a class="msg-canal <?= $sid === $salonId ? 'actif' : ''; ?>" href="<?= $esc($app->base_url('messagerie/salon/' . $sid)); ?>">
				<span class="msg-canal-nom"><?= $iconeSalon('public'); ?> <?= $esc($nomAffiche); ?></span>
				<?php if ((int) ($s['non_lus'] ?? 0) > 0): ?>
					<span class="msg-badge"><?= (int) $s['non_lus']; ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>

		<?php if ($prives !== []): ?>
			<div class="msg-section-titre"><?= laLang('messagerie_groupes_prives'); ?></div>
			<?php foreach ($prives as $s): ?>
				<?php $sid = (int) ($s['id'] ?? 0); ?>
				<a class="msg-canal <?= $sid === $salonId ? 'actif' : ''; ?>" href="<?= $esc($app->base_url('messagerie/salon/' . $sid)); ?>">
					<span class="msg-canal-nom"><?= $iconeSalon('prive'); ?> <?= $esc($s['nom_affiche'] ?? ''); ?></span>
					<?php if ((int) ($s['non_lus'] ?? 0) > 0): ?>
						<span class="msg-badge"><?= (int) $s['non_lus']; ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		<?php endif; ?>

		<?php if ($directs !== []): ?>
			<div class="msg-section-titre"><?= laLang('messagerie_directs'); ?></div>
			<?php foreach ($directs as $s): ?>
				<?php $sid = (int) ($s['id'] ?? 0); $nomDirect = (string) ($s['nom_affiche'] ?? ''); ?>
				<a class="msg-canal <?= $sid === $salonId ? 'actif' : ''; ?>" href="<?= $esc($app->base_url('messagerie/salon/' . $sid)); ?>">
					<span class="msg-canal-nom"><?= $iconeSalon('direct'); ?> <?= $esc($nomDirect !== '' ? $nomDirect : laLang('messagerie_direct_titre')); ?></span>
					<?php if ((int) ($s['non_lus'] ?? 0) > 0): ?>
						<span class="msg-badge"><?= (int) $s['non_lus']; ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		<?php endif; ?>
	</aside>

	<main class="msg-main">
		<header class="msg-entete">
			<div>
				<strong><?= $iconeSalon($typeSalon); ?> <?= $esc($nomSalon); ?></strong>
				<?php if ((string) ($salon['description'] ?? '') !== ''): ?>
					<span class="msg-desc"><?= $esc((string) $salon['description']); ?></span>
				<?php endif; ?>
			</div>
			<div class="msg-entete-actions">
				<button type="button" class="msg-btn msg-btn-secondaire" data-msg-modal="msg-modal-membres">👥 <?= laLang('messagerie_membres'); ?> (<?= count($membres); ?>)</button>
				<button type="button" class="msg-btn msg-btn-secondaire" data-msg-modal="msg-modal-email">✉ <?= laLang('messagerie_email'); ?></button>
				<form method="post" action="<?= $esc($urlQuitter); ?>" class="msg-inline-form">
					<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
					<button type="submit" class="msg-btn msg-btn-danger"><?= laLang('messagerie_quitter'); ?></button>
				</form>
			</div>
		</header>

		<div id="messagerie-messages" class="msg-messages"
			hx-get="<?= $esc($urlMessages); ?>" hx-trigger="every 4s" hx-swap="innerHTML">
			<?php require __DIR__ . '/messages_vue.php'; ?>
		</div>

		<form class="msg-composeur" id="msg-formulaire" method="post" action="<?= $esc($urlEnvoyer); ?>" enctype="multipart/form-data"
			hx-post="<?= $esc($urlEnvoyer); ?>" hx-target="#messagerie-messages" hx-swap="innerHTML" hx-encoding="multipart/form-data">
			<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
			<input type="hidden" name="type" id="msg-type" value="texte" />
			<input type="hidden" name="sticker" id="msg-sticker" value="" />

			<div class="msg-outils">
				<div class="msg-dropdown">
					<button type="button" class="msg-btn msg-btn-icone" data-msg-bascule="msg-panneau-emojis" title="<?= laLang('messagerie_emoticones'); ?>">😊</button>
					<div class="msg-panneau" id="msg-panneau-emojis" hidden>
						<?php foreach ($emojis as $emoji): ?>
							<button type="button" class="msg-emoji" data-msg-emoji="<?= $esc($emoji); ?>"><?= $esc($emoji); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="msg-dropdown">
					<button type="button" class="msg-btn msg-btn-icone" data-msg-bascule="msg-panneau-stickers" title="<?= laLang('messagerie_stickers'); ?>">🎟️</button>
					<div class="msg-panneau msg-panneau-stickers" id="msg-panneau-stickers" hidden>
						<?php foreach ($stickers as $code => $emoji): ?>
							<button type="button" class="msg-sticker-bouton" data-msg-sticker-bouton="<?= $esc($code); ?>" title="<?= laLang('messagerie_sticker_' . $code); ?>">
								<span class="msg-sticker-emoji"><?= $esc($emoji); ?></span>
								<span class="msg-sticker-label"><?= laLang('messagerie_sticker_' . $code); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
				<label class="msg-btn msg-btn-icone msg-fichier-label" title="<?= laLang('messagerie_joindre'); ?>">
					📎<input type="file" name="fichier" id="msg-fichier" class="msg-fichier-input" />
				</label>
				<span id="msg-fichier-nom" class="msg-fichier-nom"></span>
			</div>

			<div class="msg-saisie">
				<textarea name="contenu" id="msg-contenu" class="msg-textarea" rows="2" maxlength="4000"
					placeholder="<?= laLang('messagerie_message_placeholder'); ?>"></textarea>
				<button type="submit" class="msg-btn msg-btn-primaire"><?= laLang('messagerie_envoyer'); ?></button>
			</div>
			<div>
				<label class="msg-notif"><input type="checkbox" name="notifier" value="1" /> <?= laLang('messagerie_notifier_email'); ?></label>
				<span class="msg-aide"><?= laLang('messagerie_raccourci_envoyer'); ?></span>
			</div>
		</form>
	</main>
</div>

<!-- Modale : nouveau canal -->
<div class="msg-modal" id="msg-modal-canal" role="dialog" aria-modal="true">
	<div class="msg-modal-boite">
		<div class="msg-modal-titre">
			<h3><?= laLang('messagerie_nouveau_canal'); ?></h3>
			<button type="button" class="msg-fermer" data-msg-fermer aria-label="<?= laLang('messagerie_fermer'); ?>">×</button>
		</div>
		<form method="post" action="<?= $esc($urlCreerSalon); ?>">
			<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
			<div class="msg-champ">
				<label for="msg-canal-nom"><?= laLang('messagerie_nom'); ?></label>
				<input type="text" id="msg-canal-nom" name="nom" maxlength="120" required />
			</div>
			<div class="msg-champ">
				<label for="msg-canal-description"><?= laLang('messagerie_description'); ?></label>
				<input type="text" id="msg-canal-description" name="description" maxlength="255" />
			</div>
			<div class="msg-champ">
				<label for="msg-canal-type"><?= laLang('messagerie_type'); ?></label>
				<select id="msg-canal-type" name="type">
					<option value="public"><?= laLang('messagerie_type_public'); ?></option>
					<option value="prive"><?= laLang('messagerie_type_prive'); ?></option>
				</select>
			</div>
			<div class="msg-champ">
				<label><?= laLang('messagerie_membres_choisir'); ?></label>
				<?php if ($utilisateurs === []): ?>
					<span class="small text-muted"><?= laLang('messagerie_aucun_utilisateur'); ?></span>
				<?php else: ?>
					<div class="msg-cases">
						<?php foreach ($utilisateurs as $u): ?>
							<label>
								<input type="checkbox" name="membres[]" value="<?= (int) ($u['id'] ?? 0); ?>" />
								<?= $esc($u['username'] ?? ''); ?>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<button type="submit" class="msg-btn msg-btn-primaire"><?= laLang('messagerie_creer'); ?></button>
		</form>
	</div>
</div>

<!-- Modale : nouveau message direct -->
<div class="msg-modal" id="msg-modal-direct" role="dialog" aria-modal="true">
	<div class="msg-modal-boite">
		<div class="msg-modal-titre">
			<h3><?= laLang('messagerie_nouveau_direct'); ?></h3>
			<button type="button" class="msg-fermer" data-msg-fermer aria-label="<?= laLang('messagerie_fermer'); ?>">×</button>
		</div>
		<form method="post" action="<?= $esc($urlDirect); ?>">
			<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
			<div class="msg-champ">
				<label for="msg-direct-user"><?= laLang('messagerie_choisir_utilisateur'); ?></label>
				<?php if ($utilisateurs === []): ?>
					<span class="small text-muted"><?= laLang('messagerie_aucun_utilisateur'); ?></span>
				<?php else: ?>
					<select id="msg-direct-user" name="user_id" required>
						<?php foreach ($utilisateurs as $u): ?>
							<option value="<?= (int) ($u['id'] ?? 0); ?>"><?= $esc($u['username'] ?? ''); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			</div>
			<button type="submit" class="msg-btn msg-btn-primaire" <?= $utilisateurs === [] ? 'disabled' : ''; ?>><?= laLang('messagerie_ouvrir'); ?></button>
		</form>
	</div>
</div>

<!-- Modale : membres -->
<div class="msg-modal" id="msg-modal-membres" role="dialog" aria-modal="true">
	<div class="msg-modal-boite">
		<div class="msg-modal-titre">
			<h3><?= laLang('messagerie_membres'); ?> (<?= count($membres); ?>)</h3>
			<button type="button" class="msg-fermer" data-msg-fermer aria-label="<?= laLang('messagerie_fermer'); ?>">×</button>
		</div>
		<?php if ($membres === []): ?>
			<p class="small text-muted mb-0"><?= laLang('messagerie_aucun_membre'); ?></p>
		<?php else: ?>
			<ul class="msg-liste-membres">
				<?php foreach ($membres as $m): ?>
					<li>
						<span><?= $esc($m['username'] ?? ''); ?></span>
						<span class="msg-role"><?= $esc($m['role'] ?? ''); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>

<!-- Modale : e-mail -->
<div class="msg-modal" id="msg-modal-email" role="dialog" aria-modal="true">
	<div class="msg-modal-boite">
		<div class="msg-modal-titre">
			<h3><?= laLang('messagerie_email_titre'); ?></h3>
			<button type="button" class="msg-fermer" data-msg-fermer aria-label="<?= laLang('messagerie_fermer'); ?>">×</button>
		</div>
		<span id="msg-email-apercu" data-modele="<?= laLang('messagerie_email_apercu'); ?>" hidden></span>
		<form method="post" action="<?= $esc($urlEmail); ?>"
			hx-post="<?= $esc($urlEmail); ?>" hx-target="#messagerie-email-retour" hx-swap="innerHTML">
			<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
			<input type="hidden" name="salon_id" value="<?= $salonId; ?>" />
			<div class="msg-champ">
				<label for="msg-email-destinataire"><?= laLang('messagerie_email_destinataire'); ?></label>
				<input type="email" id="msg-email-destinataire" name="email" required />
			</div>
			<div class="msg-champ">
				<label for="msg-email-objet"><?= laLang('messagerie_email_objet'); ?></label>
				<input type="text" id="msg-email-objet" name="objet" maxlength="160" placeholder="<?= laLang('messagerie_email_objet_defaut'); ?>" />
			</div>
			<div class="msg-champ">
				<label for="msg-email-corps"><?= laLang('messagerie_email_corps'); ?></label>
				<textarea id="msg-email-corps" name="corps" rows="5" required></textarea>
			</div>
			<div id="messagerie-email-retour"></div>
			<button type="submit" class="msg-btn msg-btn-primaire"><?= laLang('messagerie_email_envoyer'); ?></button>
		</form>
	</div>
</div>
</div>
