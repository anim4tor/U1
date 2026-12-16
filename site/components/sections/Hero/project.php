<?php
// Normalize hero input (podporuje Kirby Field i Blocks kolekci)
$hero ??= isset($page) ? $page->hero() : null;
$hasHero = false;
if ($hero instanceof \Kirby\Cms\Field) {
    $hasHero = $hero->toBlocks()->isNotEmpty();
} elseif ($hero instanceof \Kirby\Cms\Blocks) {
    $hasHero = $hero->isNotEmpty();
}

$cover = null;
if (isset($page) && $page->cover()->isNotEmpty()) {
    $cover = $page->cover()->toFile();
}
?>
<?php if ($hasHero || $cover || (isset($page) && $page->title()->isNotEmpty())) : ?>
<section class="intro --home radius" theme="dark" style="--in-delay: 500ms">
	<div class="intro__cover absolute inset__stretch grid overlay__harder" data-scroll>
		<?php if ($hasHero) : ?>
			<?= snippet('molecules/Header', ['header' => $hero, 'type' => ['cover']]) ?>
		<?php elseif ($cover) : ?>
			<?= snippet('atoms/Image', ['img' => $cover, 'parallax' => 2, 'reveal' => false, 'css' => '']) ?>
		<?php endif ?>
	</div>
	<div data-scroll class="z__1 intro__header place__stretch-stretch grid__4 intro__rows tablet:grid__1 mobile:grid__1 h__100v tablet:h__auto mobile:h__auto inner__4 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-b__2 mobile:inner-t__6 mobile:gap__2 relative color__invert">
		<div class="tablet:none mobile:none"></div>
		<div class="span__4 tablet:span__1 mobile:span__1 grid__2 tablet:grid__1 mobile:grid__1 place__space-between-stretch gap__2">
			<div class="span__2 tablet:span__1 mobile:span__1 h__5 mobile:h__auto place__start-start grid__4 mobile:grid__2 gap__2 border__top inner-t__05">
				<?= snippet('atoms/Label', [
					'text' => t('template.' . $page->intendedTemplate()->name(), t($page->intendedTemplate()->name(), $page->title()->value())),
					'css'  => 'span__2 mobile:span__1'
				]) ?>
				<div class="grid gap__1 place__start-start span__2 mobile:span__1">
					<div class="label"><?= $page->date()->toDate('Y') ?></div>
				</div>
			</div>
			<div class="intro__title relative place__end-stretch tablet:span__1 mobile:span__1 inner-y__05" style="--in-delay: 500ms">
				<?php if ($hasHero) : ?>
					<?= snippet('molecules/Header', ['header' => $hero, 'type' => ['heading']]) ?>
				<?php else : ?>
					<h1 class="font__size__1" data-reveal-text><?= $page->title() ?></h1>
				<?php endif ?>
			</div>
		</div>
	</div>
</section>
<?php endif ?>