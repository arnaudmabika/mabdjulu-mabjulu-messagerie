<?php
/**
 * Fragment HTMX : résultat d'envoi d'e-mail.
 *
 * @var bool $ok
 * @var string $message
 */
$ok = !empty($ok);
$message = (string) ($message ?? '');
?>
<div class="msg-alerte <?= $ok ? 'msg-alerte-ok' : 'msg-alerte-erreur'; ?>">
	<?= $message; ?>
</div>
