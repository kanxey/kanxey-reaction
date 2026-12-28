(function () {
	'use strict';

	if (typeof kanxeyReactionConfig === 'undefined') {
		return;
	}

	var nepaliMap = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

	function formatNum(num, useNepali) {
		var str = String(num);
		if (!useNepali) {
			return str;
		}
		return str.replace(/\d/g, function (d) {
			return nepaliMap[Number(d)];
		});
	}

	function formatStat(count, pct, useNepali, mode) {
		var c = formatNum(count, useNepali);
		var p = formatNum(pct, useNepali);
		if (mode === 'count') {
			return c;
		}
		if (mode === 'percent') {
			return p + '%';
		}
		return c + ' (' + p + '%)';
	}

	function storageKey(postId) {
		return 'kanxey_reaction_voted_' + postId;
	}

	function getSavedVote(postId) {
		try {
			return window.localStorage.getItem(storageKey(postId)) || '';
		} catch (e) {
			return '';
		}
	}

	function setSavedVote(postId, reaction) {
		try {
			if (reaction) {
				window.localStorage.setItem(storageKey(postId), reaction);
			} else {
				window.localStorage.removeItem(storageKey(postId));
			}
		} catch (e) {
			// Ignore storage restrictions.
		}
	}

	function syncSelectedUI(postId, activeReaction) {
		document.querySelectorAll('.kanxey-reaction-box[data-post-id="' + postId + '"]').forEach(function (box) {
			box.querySelectorAll('.kanxey-card').forEach(function (btn) {
				var isMatch = btn.getAttribute('data-reaction') === activeReaction;
				btn.classList.toggle('is-selected', isMatch);
				btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
			});
		});
	}

	function syncAllBoxesStats(postId, data) {
		document.querySelectorAll('.kanxey-reaction-box[data-post-id="' + postId + '"]').forEach(function (box) {
			var useNepali = box.getAttribute('data-nepali-digits') === '1';
			var statMode = box.getAttribute('data-stat-mode') || kanxeyReactionConfig.statMode || 'both';
			var feedbackEl = box.querySelector('.kanxey-feedback-msg');

			box.querySelectorAll('.kanxey-card').forEach(function (card) {
				var key = card.getAttribute('data-reaction');
				var count = data.counts && typeof data.counts[key] !== 'undefined' ? data.counts[key] : 0;
				var pct = data.percentages && typeof data.percentages[key] !== 'undefined' ? data.percentages[key] : 0;
				var statsEl = card.querySelector('.kanxey-stats');
				if (statsEl) {
					statsEl.textContent = formatStat(count, pct, useNepali, statMode);
				}
			});

			if (feedbackEl) {
				if (data.active) {
					feedbackEl.textContent = kanxeyReactionConfig.thanksText || '';
					feedbackEl.classList.add('is-visible');
				} else {
					feedbackEl.textContent = kanxeyReactionConfig.removedText || '';
					feedbackEl.classList.toggle('is-visible', Boolean(feedbackEl.textContent));
				}
			}
		});
	}

	function initKanxeyBox(box) {
		var postId = box.getAttribute('data-post-id');
		if (!postId || box.getAttribute('data-kx-init') === '1') {
			return;
		}
		box.setAttribute('data-kx-init', '1');

		var saved = getSavedVote(postId);
		if (saved) {
			syncSelectedUI(postId, saved);
		}

		var busy = false;

		box.addEventListener('click', function (event) {
			var btn = event.target.closest('.kanxey-card');
			if (!btn || busy) {
				return;
			}

			var reaction = btn.getAttribute('data-reaction');
			var prevReaction = getSavedVote(postId);

			busy = true;
			box.querySelectorAll('.kanxey-card').forEach(function (card) {
				card.classList.add('is-loading');
			});

			var formData = new FormData();
			formData.append('action', 'kanxey_submit_reaction');
			formData.append('nonce', kanxeyReactionConfig.nonce);
			formData.append('post_id', postId);
			formData.append('reaction', reaction);
			if (prevReaction) {
				formData.append('prev_reaction', prevReaction);
			}

			fetch(kanxeyReactionConfig.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						return;
					}
					var data = payload.data;
					setSavedVote(postId, data.active || '');
					syncSelectedUI(postId, data.active || '');
					syncAllBoxesStats(postId, data);
				})
				.catch(function () {
					// Recover silently on network interruption.
				})
				.finally(function () {
					busy = false;
					box.querySelectorAll('.kanxey-card').forEach(function (card) {
						card.classList.remove('is-loading');
					});
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.kanxey-reaction-box').forEach(initKanxeyBox);
	});
})();
