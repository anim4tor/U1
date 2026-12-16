<?php 
$solutions = collection('Solutions')->filterBy('category', 'Celý projekt');
if ($solutions->isEmpty()) {
    $solutions = collection('Solutions')->limit(5);
}
?>
<?php if ($page->services()->isNotEmpty() && $solutions->isNotEmpty()) : ?>
<section class="solutions radius" theme="dark" data-tabs="hoverable" data-tabs-reset>
	<div class="grid__4 gap__2 tablet:grid__1 mobile:grid__1 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
		<div class="grid span__2 tablet:span__1 mobile:span__1 gap__3 mobile:gap__2 place__space-between-stretch mobile:inner-x__0">
			<div class="grid gap__1">
				<?= snippet('molecules/Header', ['header' => $page->services(), 'type' => ['label', 'heading']]) ?>
				<div class="grid__stack place__start-start " data-pane-container data-scroll data-reveal-image >
					<div class="services-intro" data-service-intro>
						<?= snippet('molecules/Header', ['header' => $page->services(), 'type' => ['text']]) ?>
					</div>
					<?php foreach ($solutions as $solution) : ?>
						<?php 
						$serviceText = $solution->intro()->isNotEmpty() 
							? $solution->intro()->inline() 
							: ($solution->excerpt()->isNotEmpty() ? $solution->excerpt()->inline() : null);
						?>
						<div data-pane="service-<?= $solution->slug() ?>" class="" data-scroll data-scroll-ignore data-tab-reveal>
							<div class="op__7">
								<?= snippet('atoms/Text', ['text' => $serviceText, 'reveal' => true, 'node' => 'data-split-ignore data-scroll-ignore']) ?>
							</div>
						</div>
					<?php endforeach ?>
				</div>
				<?= snippet('molecules/Header', ['header' => $page->services(), 'type' => ['button']]) ?>
			</div>
			<div class="grid">
				<ol class="grid place__start-stretch gap-y__0 gap-x__1" data-scroll >
					<?php foreach ($solutions as $solution) : ?>
						<a href="<?= $solution->url() ?>" class="flex justify__space-between align__center border__top inner-y__075 gap__02" data-tab="service-<?= $solution->slug() ?>">
							<h3 data-reveal-text data-split-ignore class=""><?= $solution->title() ?></h3>
							<?= snippet('atoms/Icon', ['name' => 'arrow-right', 'css' => 'service__arrow']) ?>
						</a>
					<?php endforeach ?>
				</ol>
			</div>
		</div>
		<div class="span__2 tablet:span__1 mobile:span__1 solutions__media">
			<div class="grid__stack place__stretch-stretch no__overflow img__radius" data-pane-container data-scroll data-reveal-image >
				<?php foreach ($solutions as $solution) : ?>
					<div data-pane="service-<?= $solution->slug() ?>" class="grid place__stretch-stretch" data-scroll data-scroll-ignore data-tab-reveal>
						<?php if ($img = $solution->cover()->toFile()) : ?>
							<div class="grid place__stretch-stretch" data-reveal-image><?= snippet('atoms/Image', ['img' => $img, 'reveal' => false, 'css' => 'img__radius']) ?></div>
						<?php endif ?>
					</div>
				<?php endforeach ?>
			</div>
		</div>
	</div>
</section>
<?php endif ?>