<?php if ($page->featuredProjects()->isNotEmpty()) : ?>
<section class="projects radius" theme="dark" >
	<div class="grid__3 gap__3 tablet:grid__1 mobile:grid__1 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3 mobile:gap__2" data-carousel data-per="4" data-per-tablet="2" data-per-mobile="1">
		<div data-scroll class="span__3 tablet:span__1 mobile:span__1 flex justify__space-between align__center tablet:flow__vertical tablet:align__start mobile:flow__vertical mobile:align__start gap__2 mobile:gap__1">
			<div class="grid gap__05">
				<?= snippet('molecules/Header', ['header' => $page->projects(), 'type' => ['label']]) ?>
				<?= snippet('molecules/Header', ['header' => $page->projects(), 'type' => ['heading']]) ?>
			</div>
			<div class="flex gap__02 align__center flex__wrap">
				<div class="flex align__center">
					<?= snippet('molecules/Header', ['header' => $page->projects(), 'type' => ['button']]) ?>
				</div>
				<div class="flex gap__02 align__center no__wrap">
					<button data-carousel-prev class="button upper" theme="invert-ghost" hover="invert" aria-label="Předchozí"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-left.svg') ?></span></button>
					<button data-carousel-next class="button upper" theme="invert-ghost" hover="invert" aria-label="Další"><span class="icon"><?= svg('public/assets/images/ui/ui_arrow-right.svg') ?></span></button>
				</div>
			</div>
		</div>
		<div class="span__3 tablet:span__1 mobile:span__1" data-carousel-scroll>
			<ol class="flex justify__start align__start no__wrap gap__2  " data-carousel-slides >	
			<?php foreach ($page->featuredProjects()->toPages() as $project) : ?>
				<li data-slide class="project__wrapper">	
					<?= snippet('molecules/Project', compact('project')) ?>
				</li>
			<?php endforeach ?>
			</ol>
		</div>
		<div class="span__3 tablet:span__1 mobile:span__1 inner-t__1">
			<?= snippet('sections/Testimonials/carousel') ?>
		</div>
	</div>
</section>
<?php endif ?>