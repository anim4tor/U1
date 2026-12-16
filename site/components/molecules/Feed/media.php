<?php
/**
 * Molecule: Feed Media Mention Item (externí mediální výstup v U1 Design Systemu)
 */
$item = $item ?? null;
if (!$item) return;

$title     = $item->title()->value();
$publisher = $item->publisher()->or('Média')->value();
$dateMeta  = $item->date()->value();
$url       = $item->url()->value() ?: '#';
$context   = $item->context()->value();
$logoPath  = trim($item->logo()->value());
$coverPath = trim($item->cover()->value());

$coverUrl = ($coverPath && file_exists($coverPath)) ? url($coverPath) : null;
$logoUrl  = ($logoPath && file_exists($logoPath)) ? url($logoPath) : null;
?>
<div class="item --feed --feed-media" data-scroll>
	<a href="<?= esc($url) ?>" target="_blank" rel="noopener noreferrer" class="grid gap__1 relative">
		<div class="item__figure grid img__radius no__overflow relative aspect__4/3" style="background: var(--color-light, #EDECE7); aspect-ratio: 4 / 3;">
			<?php if ($coverUrl): ?>
				<?= snippet('atoms/Image', [
					'url'    => $coverUrl,
					'reveal' => true,
					'css'    => 'aspect__4/3',
					'node'   => 'data-reveal-image'
				]) ?>
			<?php else: ?>
				<div class="grid place__center-center inner__2 w__full h__full">
					<?php if ($logoUrl): ?>
						<img src="<?= esc($logoUrl) ?>" alt="<?= esc($publisher) ?>" loading="lazy" style="max-height:36px;max-width:140px;object-fit:contain;filter:brightness(0);opacity:.75;">
					<?php else: ?>
						<span class="label font__size__label op__6"><?= esc($publisher) ?></span>
					<?php endif ?>
				</div>
			<?php endif ?>
			<div class="absolute top__1 left__1 z__1 flex align__center gap__05 inner-x__05" style="background:#fff;color:#151314;border-radius:6px;min-height:30px;padding:4px 8px;">
				<?php if ($logoUrl): ?>
					<img src="<?= esc($logoUrl) ?>" alt="<?= esc($publisher) ?>" loading="lazy" style="height:16px;width:auto;max-width:84px;object-fit:contain;display:block;">
				<?php else: ?>
					<span class="font__size__small font__weight__600"><?= esc($publisher) ?></span>
				<?php endif ?>
			</div>
		</div>
		<div class="grid gap__05">
			<?php if ($dateMeta): ?>
				<p class="font__size__small op__6"><?= esc($dateMeta) ?></p>
			<?php endif ?>
			<h3 class="font__size__3"><?= esc($title) ?></h3>
			<?php if ($context): ?>
				<p class="font__size__small op__7"><?= esc($context) ?></p>
			<?php endif ?>
		</div>
	</a>
</div>
