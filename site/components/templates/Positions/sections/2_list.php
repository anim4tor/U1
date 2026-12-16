<?php if ($jobs->isNotEmpty()) : ?>
<section class="list" theme="invert">
	<ol class="grid__3 tablet:grid__2 mobile:grid__1 gap__2 inner__4 tablet:inner-x__2 mobile:inner-x__1 inner-t__2">
		<?php foreach ($jobs as $job) : ?>
			<li data-slide class="inner-b__3 mobile:inner-b__1">
				<?= snippet('molecules/Job/list', compact('job')) ?>
			</li>
		<?php endforeach ?>
	</ol>
</section>
<?php else : ?>
<section class="list" theme="invert">
	<div class="inner__4 tablet:inner-x__2 mobile:inner-x__1 inner-t__2 inner-y__5 op__4">
		<p>Momentálně nemáme žádné otevřené pozice.</p>
	</div>
</section>
<?php endif ?>
