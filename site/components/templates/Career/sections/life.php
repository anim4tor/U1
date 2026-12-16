<?php
	$theme   = (!isset($theme)   || trim($theme)   === '') ? 'invert' : $theme;
?>

<?php if ($page->life()->isNotEmpty()) : ?>
<section class="process radius" theme="light">
	<div class="grid__stack gap__2 relative" data-tabs="" data-autoplay="10000">
		<div class="gap__5 mobile:gap__2 grid place__space-between-stretch inner__4 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3" >
			<div class="grid absolute inset__stretch" theme="dark">
				<div data-pane-container class="grid__stack h__100">
					<?php foreach ($page->life()->toStructure() as $life) : ?>
						<?php if ($img = $life->image()->toFile()) : ?>
							<div data-scroll data-scroll-ignore data-tab-reveal data-pane="step-<?= $life->indexOf($page->life()->toStructure()) ?>" id="trigger-<?= $life->indexOf($page->life()->toStructure()) ?>" class="vh__20 tablet:h__100 mobile:h__100 grid overlay__bottom">
								<div class="grid w__100 h__100" data-reveal-image>
									<?= snippet('atoms/Image', ['img' => $img, 'reveal' => false, 'css' => 'overlay__bottom h__100']) ?>
								</div>
							</div>
						<?php endif ?>
					<?php endforeach ?>
				</div>
			</div>
			<div class="relative z__1 grid gap__2 color__invert">
				<?= snippet('atoms/Label', ['text' => t('life-at-u1')]) ?>
			</div>
			<!-- <div class="relative flex inner-x__1 z__1 color__invert">
				<?= snippet('atoms/Text', ['text' => '(Our process)', 'reveal' => true, 'css' => 'upper' ]) ?>	
			</div> -->
			<div class="grid gap__05 place__start-stretch z__1 relative color__invert inner-b__5 mobile:inner-b__1">
				<div class="grid__4 tablet:grid__2 mobile:grid__1 gap__1" data-scroll >
					<?php foreach ($page->life()->toStructure() as $life) : ?>
						<div class="grid place__end-start gap__1 inner-y__1 mobile:inner-y__05">
							<div data-tab="step-<?= $life->indexOf($page->life()->toStructure())?>" class="flex align__start gap__02 cursor__pointer" >
								<?= snippet('atoms/Heading', [ 'level' => 'h2', 'text' => $life->title(), 'reveal' => true, 'css' => '', 'node' => 'data-split-ignore' ]) ?>
								<div data-reveal-text="" class="font__size__small" data-split-ignore style="--in-delay: 800ms">(<?= $life->indexOf($page->life()->toStructure()) + 1 ?>)</div>
							</div>
						</div>

					<?php endforeach ?>
				</div>
				<div class="border__top grid relative">
					<div data-tabs-autoplay-line style="--duration: 10s; background-color: var(--color-acc); height: 2px; opacity: 1; top: -1px;"></div>
				</div>
				<div data-pane-container class="grid__4 tablet:grid__2 mobile:grid__1 gap__1" data-scroll>
					<?php foreach ($page->life()->toStructure() as $life) : ?>
						<div class="grid gap__1 inner-y__1" data-tab-reveal data-pane="step-<?= $life->indexOf($page->life()->toStructure()) ?>" id="trigger-<?= $life->indexOf($page->life()->toStructure()) + 1 ?>">
							<p class="" data-reveal-text="lines" data-split-ignore ><?= $life->text()->inline() ?></p>
						</div>

					<?php endforeach ?>
				</div>
			</div>

		</div>
		
		
	</div>
</section>
<?php endif ?>