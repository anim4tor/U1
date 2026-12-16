<?php
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$isLocal = str_ends_with($host, '.test') || in_array($host, ['localhost', '127.0.0.1'], true);
if (!$isLocal) return;
?>
<?= css('site/components/atoms/Review/review.css?v=' . @filemtime(__DIR__ . '/review.css')) ?>

<div class="u1-rev-pins" id="u1-rev-pins" data-u1-review aria-hidden="false"></div>

<div class="u1-rev-highlight" id="u1-rev-highlight" data-u1-review hidden aria-hidden="true">
	<span class="u1-rev-highlight__tag" id="u1-rev-highlight-tag"></span>
</div>

<div class="u1-rev-drag-rect" id="u1-rev-drag-rect" data-u1-review hidden aria-hidden="true">
	<span class="u1-rev-highlight__tag" id="u1-rev-drag-tag"></span>
</div>

<div class="u1-rev-banner" id="u1-rev-banner" data-u1-review hidden>
	<span class="u1-rev-banner__dot" aria-hidden="true"></span>
	<span>Klikni na prvek <b>nebo táhni myší obdélník</b> (<kbd>↑</kbd> rodič, <kbd>Esc</kbd> konec)</span>
	<button type="button" class="u1-rev-banner__close" id="u1-rev-banner-close">Zrušit</button>
</div>

<div class="u1-rev-toolbar" data-u1-review>
	<button type="button" class="u1-rev-btn u1-rev-btn--solve" id="u1-rev-solve-btn" hidden title="Odeslat otevřené poznámky AI agentovi k okamžité úpravě">
		<span class="u1-rev-pulse" aria-hidden="true"></span>
		<span id="u1-rev-solve-label">⚡ Vyřeš poznámky</span>
	</button>

	<button type="button" class="u1-rev-btn" id="u1-rev-pick-btn" aria-pressed="false" title="Označit prvek k úpravě (Alt+K)">
		<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<circle cx="12" cy="12" r="9"></circle>
			<circle cx="12" cy="12" r="3"></circle>
			<line x1="12" y1="1" x2="12" y2="5"></line>
			<line x1="12" y1="19" x2="12" y2="23"></line>
			<line x1="1" y1="12" x2="5" y2="12"></line>
			<line x1="19" y1="12" x2="23" y2="12"></line>
		</svg>
		<span>Označit</span>
	</button>

	<button type="button" class="u1-rev-btn" id="u1-rev-list-btn" title="Seznam poznámek k úpravám">
		<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
		</svg>
		<span class="u1-rev-badge is-zero" id="u1-rev-count">0</span>
	</button>
</div>

<dialog class="u1-rev-modal" id="u1-review-modal" closedby="any" aria-labelledby="u1-review-modal-title" data-u1-review data-lenis-prevent>
	<div class="u1-rev-modal__head">
		<h1 class="u1-rev-modal__title" id="u1-review-modal-title">Nová poznámka k úpravě</h1>
		<button type="button" class="u1-rev-icon-close" id="u1-rev-modal-close" aria-label="Zavřít">×</button>
	</div>

	<div class="u1-rev-scopes" id="u1-rev-scopes"></div>
	<div class="u1-rev-target-info" id="u1-rev-target-info"></div>

	<form id="u1-rev-form">
		<textarea
			id="u1-rev-textarea"
			class="u1-rev-textarea"
			placeholder="Napiš, co upravit (např. „větší mezera pod nadpisem“, „přenést sem styl karet z v44“)…  Ctrl+Enter uloží"
			autofocus
			required
		></textarea>
		<div class="u1-rev-modal__actions" style="margin-top: 10px;">
			<button type="button" class="u1-rev-action-btn u1-rev-action-btn--danger" id="u1-rev-delete-btn" hidden>Smazat</button>
			<button type="button" class="u1-rev-action-btn u1-rev-action-btn--resolve" id="u1-rev-resolve-btn" hidden>Označit jako hotové</button>
			<div class="u1-rev-modal__right">
				<button type="button" class="u1-rev-action-btn" id="u1-rev-cancel-btn">Zrušit</button>
				<button type="submit" class="u1-rev-action-btn u1-rev-action-btn--primary">Uložit poznámku</button>
			</div>
		</div>
	</form>
</dialog>

<dialog class="u1-rev-drawer" id="u1-review-drawer" popover="manual" aria-labelledby="u1-review-drawer-title" data-u1-review data-lenis-prevent>
	<div class="u1-rev-drawer__head">
		<h2 class="u1-rev-drawer__title" id="u1-review-drawer-title">Poznámky k úpravám</h2>
		<div style="display:flex;align-items:center;gap:6px;margin-left:auto;">
			<button type="button" class="u1-rev-action-btn u1-rev-action-btn--primary" id="u1-rev-drawer-solve-btn" style="height:28px;padding:0 10px;font-size:11.5px;" hidden>⚡ Vyřeš poznámky</button>
			<button type="button" class="u1-rev-icon-close" id="u1-rev-drawer-close" aria-label="Zavřít panel poznámek">×</button>
		</div>
	</div>
	<div class="u1-rev-drawer__bar">
		<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">
			<input type="checkbox" id="u1-rev-all-pages"> Všechny podstránky
		</label>
		<label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;">
			<input type="checkbox" id="u1-rev-show-pins" checked> Špendlíky
		</label>
		<button type="button" id="u1-rev-clear-resolved" style="background:none;border:0;color:#ff7aa5;font-size:11px;cursor:pointer;padding:0;height:auto;min-width:0;text-transform:none;">Vyčistit hotové</button>
	</div>
	<div class="u1-rev-list" id="u1-rev-list"></div>
</dialog>

<?= js('site/components/atoms/Review/review.js?v=' . @filemtime(__DIR__ . '/review.js')) ?>
