<?php
/**
 * Fragment HTMX : liste des messages d'un salon.
 *
 * @var \App\Controllers\BaseControllers $app
 * @var array<string, mixed> $salon
 * @var list<array<string, mixed>> $messages
 * @var int $uid
 * @var string $jeton
 * @var string $erreur
 * @var string $notice
 */
$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$messages = is_array($messages ?? null) ? $messages : [];
$uid = (int) ($uid ?? 0);
$jeton = (string) ($jeton ?? session()->csrfToken());
$salon = is_array($salon ?? null) ? $salon : [];
$erreur = isset($erreur) ? (string) $erreur : '';
$notice = isset($notice) ? (string) $notice : '';
$urlSupprimerBase = $app->base_url('messagerie/supprimer');
?>
<?php if ($erreur !== ''): ?>
	<div class="msg-alerte msg-alerte-erreur"><?= $esc($erreur); ?></div>
<?php endif; ?>
<?php if ($notice !== ''): ?>
	<div class="msg-alerte msg-alerte-ok"><?= $esc($notice); ?></div>
<?php endif; ?>
<?php if ($messages === []): ?>
	<div class="msg-vide"><?= laLang('messagerie_aucun_message'); ?></div>
<?php else: ?>
	<?php foreach ($messages as $message): ?>
		<?php
		$mid = (int) ($message['id'] ?? 0);
		$auteur = (string) ($message['auteur'] ?? '');
		$type = (string) ($message['type'] ?? 'texte');
		$stickerCode = (string) ($message['sticker'] ?? '');
		$stickerEmoji = isset(\MabDJULU\Modules\Messagerie\Controllers\Messagerie::STICKERS[$stickerCode])
			? \MabDJULU\Modules\Messagerie\Controllers\Messagerie::STICKERS[$stickerCode]
			: '';
		$estMoi = (int) ($message['user_id'] ?? 0) === $uid;
		$fichiers = is_array($message['fichiers'] ?? null) ? $message['fichiers'] : [];
		$initiales = mb_strtoupper(mb_substr($auteur !== '' ? $auteur : '?', 0, 2));
		$heure = '';
		$brut = (string) ($message['cree_le'] ?? '');
		$ts = $brut !== '' ? strtotime($brut) : false;
		if ($ts !== false) {
			$heure = date('d/m H:i', $ts);
		}
		?>
		<article class="msg-message <?= $estMoi ? 'msg-message-moi' : ''; ?>" id="msg-message-<?= $mid; ?>">
			<div class="msg-avatar"><?= $esc($initiales); ?></div>
			<div class="msg-corps">
				<div class="msg-meta">
					<strong><?= $esc($auteur); ?></strong>
					<?php if ($estMoi): ?><span class="msg-moi-tag"><?= laLang('messagerie_vous'); ?></span><?php endif; ?>
					<span class="msg-heure"><?= $esc($heure); ?></span>
				</div>
				<?php if ($type === 'sticker' && $stickerEmoji !== ''): ?>
					<div class="msg-sticker" title="<?= laLang('messagerie_sticker_' . $stickerCode); ?>"><?= $esc($stickerEmoji); ?></div>
				<?php endif; ?>
				<?php if ((string) ($message['contenu'] ?? '') !== ''): ?>
					<div class="msg-texte"><?= nl2br($esc((string) $message['contenu'])); ?></div>
				<?php endif; ?>
				<?php if ($fichiers !== []): ?>
					<div class="msg-fichiers">
						<?php foreach ($fichiers as $f): ?>
							<?php
							$fid = (int) ($f['id'] ?? 0);
							$taille = (int) ($f['taille'] ?? 0);
							if ($taille >= 1048576) {
								$tailleTexte = number_format($taille / 1048576, 1, ',', ' ') . ' Mo';
							} elseif ($taille >= 1024) {
								$tailleTexte = number_format($taille / 1024, 1, ',', ' ') . ' Ko';
							} else {
								$tailleTexte = $taille . ' o';
							}
							?>
							<a class="msg-fichier" href="<?= $esc($app->base_url('messagerie/fichier/' . $fid)); ?>">
								<span class="msg-fichier-icone">📎</span>
								<span class="msg-fichier-nom-fichier"><?= $esc($f['nom_origine'] ?? 'fichier'); ?></span>
								<span class="msg-fichier-taille"><?= $esc($tailleTexte); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="msg-actions">
					<button type="button" class="msg-lien" data-msg-email-auteur="<?= $esc($auteur); ?>" data-msg-email-contenu="<?= $esc((string) ($message['contenu'] ?? '')); ?>">✉ <?= laLang('messagerie_email'); ?></button>
					<?php if ($estMoi || estAdmin()): ?>
						<form method="post" action="<?= $esc($urlSupprimerBase . '/' . $mid); ?>"
							hx-post="<?= $esc($urlSupprimerBase . '/' . $mid); ?>" hx-target="#messagerie-messages" hx-swap="innerHTML"
							class="msg-inline-form" data-msg-confirm="<?= laLang('messagerie_supprimer_question'); ?>">
							<input type="hidden" name="le__csrf" value="<?= $esc($jeton); ?>" />
							<button type="submit" class="msg-lien msg-lien-danger"><?= laLang('messagerie_supprimer'); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</article>
	<?php endforeach; ?>
<?php endif; ?>
