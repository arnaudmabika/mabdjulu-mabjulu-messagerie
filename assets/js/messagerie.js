/* Module Messagerie — interactions client (aucun build, vanilla JS) */
(function () {
	'use strict';

	function defilerBas() {
		var liste = document.getElementById('messagerie-messages');
		if (liste) {
			liste.scrollTop = liste.scrollHeight;
		}
	}

	function ouvrirModal(id) {
		var modal = document.getElementById(id);
		if (modal) {
			modal.classList.add('ouvert');
		}
	}

	function fermerModals() {
		document.querySelectorAll('.msg-modal.ouvert').forEach(function (modal) {
			modal.classList.remove('ouvert');
		});
	}

	function basculerPanneau(id) {
		document.querySelectorAll('.msg-panneau').forEach(function (panneau) {
			if (panneau.id !== id) {
				panneau.hidden = true;
			}
		});
		var cible = document.getElementById(id);
		if (cible) {
			cible.hidden = !cible.hidden;
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		defilerBas();

		var form = document.getElementById('msg-formulaire');
		var textarea = document.getElementById('msg-contenu');
		if (textarea && form) {
			textarea.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' && !e.shiftKey) {
					e.preventDefault();
					if (textarea.value.trim() === '') {
						return;
					}
					if (form.requestSubmit) {
						form.requestSubmit();
					} else {
						form.submit();
					}
				}
			});
		}

		var fichier = document.getElementById('msg-fichier');
		if (fichier) {
			fichier.addEventListener('change', function () {
				var nom = document.getElementById('msg-fichier-nom');
				if (nom) {
					nom.textContent = (fichier.files && fichier.files.length) ? fichier.files[0].name : '';
				}
			});
		}
	});

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!(t instanceof Element)) {
			return;
		}

		var modalBtn = t.closest('[data-msg-modal]');
		if (modalBtn) {
			ouvrirModal(modalBtn.getAttribute('data-msg-modal'));
			return;
		}

		var fermer = t.closest('[data-msg-fermer]');
		if (fermer) {
			fermerModals();
			return;
		}

		if (t.classList.contains('msg-modal')) {
			fermerModals();
			return;
		}

		var bascule = t.closest('[data-msg-bascule]');
		if (bascule) {
			basculerPanneau(bascule.getAttribute('data-msg-bascule'));
			return;
		}

		if (!t.closest('.msg-dropdown')) {
			document.querySelectorAll('.msg-panneau').forEach(function (panneau) {
				panneau.hidden = true;
			});
		}

		var emoji = t.closest('[data-msg-emoji]');
		if (emoji) {
			var zone = document.getElementById('msg-contenu');
			if (zone) {
				var valeur = emoji.getAttribute('data-msg-emoji') || '';
				var debut = zone.selectionStart != null ? zone.selectionStart : zone.value.length;
				var fin = zone.selectionEnd != null ? zone.selectionEnd : zone.value.length;
				zone.value = zone.value.slice(0, debut) + valeur + zone.value.slice(fin);
				var pos = debut + valeur.length;
				zone.focus();
				if (zone.setSelectionRange) {
					zone.setSelectionRange(pos, pos);
				}
			}
			return;
		}

		var sticker = t.closest('[data-msg-sticker-bouton]');
		if (sticker) {
			var formulaire = document.getElementById('msg-formulaire');
			var champType = document.getElementById('msg-type');
			var champSticker = document.getElementById('msg-sticker');
			if (formulaire && champType && champSticker) {
				champType.value = 'sticker';
				champSticker.value = sticker.getAttribute('data-msg-sticker-bouton') || '';
				document.querySelectorAll('.msg-panneau').forEach(function (panneau) {
					panneau.hidden = true;
				});
				if (formulaire.requestSubmit) {
					formulaire.requestSubmit();
				} else {
					formulaire.submit();
				}
			}
			return;
		}

		var emailBtn = t.closest('[data-msg-email-contenu]');
		if (emailBtn) {
			var corps = document.getElementById('msg-email-corps');
			var apercu = document.getElementById('msg-email-apercu');
			var auteur = emailBtn.getAttribute('data-msg-email-auteur') || '';
			var contenu = emailBtn.getAttribute('data-msg-email-contenu') || '';
			if (corps) {
				var modele = apercu ? (apercu.getAttribute('data-modele') || '%s :') : '%s :';
				corps.value = modele.replace('%s', auteur) + ' ' + contenu;
			}
			var retour = document.getElementById('messagerie-email-retour');
			if (retour) {
				retour.innerHTML = '';
			}
			ouvrirModal('msg-modal-email');
		}
	});

	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!(f instanceof HTMLFormElement)) {
			return;
		}
		var question = f.getAttribute('data-msg-confirm');
		if (question && !window.confirm(question)) {
			e.preventDefault();
			e.stopImmediatePropagation();
		}
	}, true);

	document.addEventListener('htmx:afterSwap', function (e) {
		if (e.target && e.target.id === 'messagerie-messages') {
			defilerBas();
		}
	});

	document.addEventListener('htmx:afterRequest', function (e) {
		var elt = e.detail && e.detail.elt ? e.detail.elt : null;
		if (!elt || elt.id !== 'msg-formulaire') {
			return;
		}
		if (e.detail && e.detail.successful) {
			elt.reset();
			var type = document.getElementById('msg-type');
			var sticker = document.getElementById('msg-sticker');
			var nom = document.getElementById('msg-fichier-nom');
			if (type) {
				type.value = 'texte';
			}
			if (sticker) {
				sticker.value = '';
			}
			if (nom) {
				nom.textContent = '';
			}
			document.querySelectorAll('.msg-panneau').forEach(function (panneau) {
				panneau.hidden = true;
			});
		}
	});
})();
