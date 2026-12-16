<?php
$featuredServices = [
	'services/offices' => 'Interiér na klíč',
	'services/fit-out' => 'Fit-out a refit',
	'services/furniture' => 'Nábytek a vybavení',
	'services/interior-design' => 'Návrh interiéru',
];

$footerServices = ($site->footerServices()->isNotEmpty())
	? $site->footerServices()->toPages()
	: null;

$hasCta = !empty($GLOBALS['hasCtaSection']);
if (!$hasCta && method_exists($page, 'resolvedCta')) {
	$cta = $page->resolvedCta('contact') ?? $page->resolvedCta('career');
	$hasCta = ($cta && $cta->isNotEmpty());
}

$slogan = $site->footerSlogan()->isNotEmpty() ? $site->footerSlogan() : 'Dobrý design.<br>Dobrý byznys.';
$brnoTitle = $site->footerAddressBrnoTitle()->or('Brno, sídlo');
$brnoText = $site->footerAddressBrnoText()->isNotEmpty() ? nl2br($site->footerAddressBrnoText()->value()) : "Nejedlého 373/1<br>638 00 Brno-Lesná";
$prahaTitle = $site->footerAddressPrahaTitle()->value();
$prahaText = $site->footerAddressPrahaText()->isNotEmpty() ? nl2br($site->footerAddressPrahaText()->value()) : '';
$email1 = $site->footerEmail1()->or($site->contactEmail()->or('info@u1.cz'));
$email2 = $site->footerEmail2()->or('sales@u1.cz');
?>
<footer id="footer" class="footer border__top radius<?= $hasCta ? ' radius-t__0' : '' ?>" theme="dark" data-footer data-scroll>
	<div class="inner-x__4 inner-y__5 tablet:inner-x__2 tablet:inner-y__4 mobile:inner-x__1 mobile:inner-y__3">
		
		<div class="footer__grid">
			
			<!-- Značka -->
			<div class="footer__brand grid gap__1">
				<a class="footer__logo" href="<?= page('home')->url() ?>" aria-label="U1 Space Design, úvodní stránka">
					<?= svg('public/assets/images/fig_logo_type.svg') ?>
				</a>
				<h3 class="">
					<?= $slogan ?>
				</h3>
			</div>

			<!-- Web -->
			<div class="footer__col">
				<h3 class="footer__title label upper ">Web</h3>
				<ul class="footer__list ">
					<?php foreach ($pages->listed()->not('home') as $p): ?>
						<li>
							<a href="<?= $p->url() ?>" class="footer__link <?= $p->isActive() || $page->parents()->has($p) ? 'active' : '' ?>">
								<?= $p->title() ?>
							</a>
						</li>
					<?php endforeach ?>
				</ul>
			</div>

			<!-- Služby -->
			<div class="footer__col">
				<h3 class="footer__title label upper ">Služby</h3>
				<ul class="footer__list ">
					<?php if ($footerServices && $footerServices->isNotEmpty()): ?>
						<?php foreach ($footerServices as $sol): ?>
							<li>
								<a href="<?= $sol->url() ?>" class="footer__link <?= $sol->isActive() || $page->id() === $sol->id() ? 'active' : '' ?>">
									<?= $sol->title() ?>
								</a>
							</li>
						<?php endforeach ?>
					<?php else: ?>
						<?php foreach ($featuredServices as $slug => $label): ?>
							<?php 
							$targetPage = page($slug);
							$url = $targetPage ? $targetPage->url() : url('services');
							$isActive = $targetPage ? ($targetPage->isActive() || $page->id() === $targetPage->id()) : false;
							?>
							<li>
								<a href="<?= $url ?>" class="footer__link <?= $isActive ? 'active' : '' ?>">
									<?= $label ?>
								</a>
							</li>
						<?php endforeach ?>
					<?php endif ?>
				</ul>
			</div>

			<!-- Kde nás najdete -->
			<div class="footer__col">
				<h3 class="footer__title label upper ">Kde nás najdete</h3>
				<div class="">
					<address class="footer__address">
						<span class="strong op__10"><?= esc($brnoTitle) ?></span>
						<span class="op__7"><?= $brnoText ?></span>
					</address>
					<?php if (!empty($prahaText)): ?>
						<address class="footer__address">
							<?php if (!empty($prahaTitle)): ?><span class="strong op__10"><?= esc($prahaTitle) ?></span><?php endif ?>
							<span class="op__7"><?= $prahaText ?></span>
						</address>
					<?php endif ?>
				</div>
			</div>

			<!-- Kontakt -->
			<div class="footer__col">
				<h3 class="footer__title label upper ">Kontakt</h3>
				<ul class="footer__list ">
					<?php if ($email1): ?>
						<li><a href="mailto:<?= esc($email1) ?>" class="footer__link"><?= esc($email1) ?></a></li>
					<?php endif ?>
					<?php if ($email2): ?>
						<li><a href="mailto:<?= esc($email2) ?>" class="footer__link"><?= esc($email2) ?></a></li>
					<?php endif ?>
					<?php if ($site->social()->isNotEmpty()): ?>
						<?php foreach ($site->social()->toStructure() as $s): ?>
							<li>
								<a href="<?= $s->link()->url() ?>" target="_blank" rel="noopener noreferrer" class="footer__link">
									<?= $s->platform() ?>
								</a>
							</li>
						<?php endforeach ?>
					<?php else: ?>
						<li><a href="https://www.linkedin.com/company/u1spacedesign" target="_blank" rel="noopener noreferrer" class="footer__link">LinkedIn</a></li>
						<li><a href="https://www.instagram.com/u1space_design/" target="_blank" rel="noopener noreferrer" class="footer__link">Instagram</a></li>
						<li><a href="https://www.facebook.com/u1spacedesign" target="_blank" rel="noopener noreferrer" class="footer__link">Facebook</a></li>
					<?php endif ?>
				</ul>
			</div>

		</div>

		<!-- Právní informace -->
		<div class="footer__bottom font__size__small">
			<div class="footer__copy">
				<p class="font__size__small">© <?= date('Y') ?> U1 s.r.o., dříve U1 Interiors · IČO 26273179</p>
			</div>
			<nav class="footer__legal" aria-label="Právní informace">
				<a href="<?= url('privacy') ?>" class="footer__legal-link">Ochrana osobních údajů</a>
				<a href="<?= url('cookies') ?>" class="footer__legal-link">Cookies</a>
				<a href="<?= url('terms') ?>" class="footer__legal-link">Obchodní podmínky</a>
			</nav>
		</div>

	</div>
</footer>
