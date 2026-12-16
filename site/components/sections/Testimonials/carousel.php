<?php
	$testimonials = $testimonials ?? $page->featuredTestimonials()->toPages();
	$theme   = (!isset($theme)   || trim($theme)   === '') ? 'dark' : $theme;
	$width   = (!isset($width)   || trim($width)   === '') ? '5' : $width;
	$template   = (!isset($template)   || trim($template)   === '') ? 'index' : $template;
?>	

<div class="testimonials" theme="<?= $theme ?>">
	<div class="testimonials__carousel inner-x__1">
		<div class="carsousel__track flex align__stretch gap__2">
			<div class="carousel__group flex align__stretch gap__2">
				<?php foreach ($testimonials as $testimonial) : ?>
					<?php if($testimonial->testimonialQuote()->isNotEmpty()) : ?>
					<div data-scroll class="carousel__item vw__<?= $width ?>">
						<?= snippet('molecules/Testimonial/' . $template, compact('testimonial')) ?>
					</div>
					<?php endif; ?>
				<?php endforeach ?>
			</div>
			<div class="carousel__group flex align__stretch gap__2" aria-hidden="true">
				<?php foreach ($testimonials as $testimonial) : ?>
					<?php if($testimonial->testimonialQuote()->isNotEmpty()) : ?>
					<div data-scroll class="carousel__item vw__<?= $width ?>">
						<?= snippet('molecules/Testimonial/' . $template, compact('testimonial')) ?>
					</div>
					<?php endif; ?>
				<?php endforeach ?>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">
(function() {
    function initTestimonialsCarousel() {
        const slider = document.querySelector(".testimonials__carousel");
        const track = document.querySelector(".carsousel__track");
        if (!slider || !track) return;
        const g = window.gsap || (typeof gsap !== 'undefined' ? gsap : null);
        if (!g) {
            setTimeout(initTestimonialsCarousel, 50);
            return;
        }

        let isDown = false;
        let startX = 0;
        let startY = 0;
        let touchAxis = null;
        let startProgress = 0;
        let lastX = 0;
        let lastTime = 0;
        let velocity = 0;
        let inertia = 2;

        let groupWidth = track.scrollWidth / 2;
        if (!groupWidth) return;
        const duration = 25;

        const createTween = () => g.to(track, {
            x: `-=${groupWidth}`,
            duration: duration,
            ease: "none",
            repeat: -1,
            modifiers: {
                x: g.utils.unitize(x => parseFloat(x) % groupWidth)
            }
        });

        let autoPlayTween = createTween();

        window.addEventListener("resize", () => {
            const nextWidth = track.scrollWidth / 2;
            if (!nextWidth || Math.abs(nextWidth - groupWidth) < 2) return;
            const prog = autoPlayTween.progress();
            autoPlayTween.kill();
            groupWidth = nextWidth;
            g.set(track, { x: 0 });
            autoPlayTween = createTween();
            autoPlayTween.progress(prog);
        });

        const pointerDown = (e) => {
            isDown = true;
            touchAxis = e.type.includes("mouse") ? "x" : null;
            if (touchAxis === "x") slider.classList.add("is-dragging");
            
            g.killTweensOf(autoPlayTween);
            autoPlayTween.pause();

            startX = e.type.includes("mouse") ? e.pageX : e.touches[0].clientX;
            startY = e.type.includes("mouse") ? e.pageY : e.touches[0].clientY;
            startProgress = autoPlayTween.time();
            
            lastX = startX;
            lastTime = performance.now();
            velocity = 0;
            inertia = 2;
        };

        const pointerMove = (e) => {
            if (!isDown) return;

            const x = e.type.includes("mouse") ? e.pageX : e.touches[0].clientX;
            const y = e.type.includes("mouse") ? e.pageY : e.touches[0].clientY;

            if (!e.type.includes("mouse") && touchAxis === null) {
                const dx = Math.abs(x - startX);
                const dy = Math.abs(y - startY);
                if (dx < 6 && dy < 6) return;
                if (dy > dx) {
                    touchAxis = "y";
                    isDown = false;
                    autoPlayTween.play();
                    return;
                }
                touchAxis = "x";
                slider.classList.add("is-dragging");
            }

            if (touchAxis === "y") return;
            if (e.cancelable) e.preventDefault();
            const now = performance.now();
            
            const dt = now - lastTime;
            if (dt > 0) {
                velocity = (x - lastX) / dt;
            }
            
            lastX = x;
            lastTime = now;

            const walk = (x - startX) * 1.2;
            let timeChange = (-walk / groupWidth) * duration;
            let newTime = (startProgress + timeChange) % duration;
            if (newTime < 0) newTime += duration;

            autoPlayTween.time(newTime);
        };

        const pointerUp = () => {
            if (!isDown) return;
            isDown = false;
            slider.classList.remove("is-dragging");

            let momentumTimeChange = -velocity * inertia; 
            let targetTime = autoPlayTween.time() + momentumTimeChange;

            g.to(autoPlayTween, {
                time: targetTime,
                duration: 0.8,
                ease: "power2.out",
                modifiers: {
                    time: g.utils.wrap(0, duration)
                },
                onComplete: () => {
                    autoPlayTween.play();
                }
            });
        };

        slider.addEventListener("mousedown", pointerDown);
        slider.addEventListener("mousemove", pointerMove);
        slider.addEventListener("mouseup", pointerUp);

        slider.addEventListener("touchstart", pointerDown, { passive: true });
        slider.addEventListener("touchmove", pointerMove, { passive: false });
        slider.addEventListener("touchend", pointerUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTestimonialsCarousel);
    } else {
        initTestimonialsCarousel();
    }
})();
</script>