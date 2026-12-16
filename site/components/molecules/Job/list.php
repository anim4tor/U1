<div class="item --job" data-scroll>
	<a href="<?= $job->url() ?>" class="grid gap__05 relative">
		<?php if ($cover = $job->cover()->toFile()) : ?>
			<div class="item__figure grid img__radius no__overflow"><?= snippet('atoms/Image', ['img' => $cover, 'reveal' => true, 'css' => 'aspect__4/3 grid', 'node' => 'data-reveal-image']) ?></div>
		<?php endif ?>
		<div class="item__meta relative flex flex__wrap justify__space-between align__start gap__1">
			<div class="flex gap__05 upper">
				<h3 class="wrap font__size__4"><?= $job->title() ?></h3>
			</div>
			<div class="flex flex__wrap gap__05 align__center">
				<?php if ($job->location()->isNotEmpty()) : ?>
					<p class="font__size__small">(<?= $job->location() ?>)</p>
				<?php endif ?>
				<?php if ($job->duration()->isNotEmpty()) : ?>
					<p class="font__size__small"><?= $job->duration() ?></p>
				<?php endif ?>
			</div>
		</div>
	</a>
</div>
