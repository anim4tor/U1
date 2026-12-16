<?php if ($page->about()->isNotEmpty()) : ?>
<section class="about radius" theme="invert">
	<div class="grid__12 place__stretch-stretch gap__2 tablet:grid__1 mobile:grid__1 inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
		<div class="grid span__7 tablet:span__1 mobile:span__1 gap__2 place__space-between-start mobile:inner-x__0">
			<div class="grid gap__1">
				<?= snippet('molecules/Header', ['header' => $page->about(), 'type' => ['label', 'heading', 'text', 'button']]) ?>
			</div>
		</div>
		<div class="tablet:none mobile:none"></div>
		<div class="span__4 tablet:span__1 mobile:span__1 grid">
			<?= snippet('sections/Figures') ?>
		</div>
	</div>
</section>
<?php endif ?>