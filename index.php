<?php require_once 'header.php'; ?>

<!-- =============== КАРУСЕЛЬ =============== -->
<?php if (!empty($CONFIG['landing_carousel'])): ?>
<section class="carousel-section">
    <div class="carousel" id="carousel">
        <div class="carousel-track" id="carouselTrack">
            <?php foreach ($CONFIG['landing_carousel'] as $i => $slide): ?>
                <div class="carousel-slide <?php echo $i === 0 ? 'active' : ''; ?>"
                     style="<?php
                         if ($slide['image'] && file_exists($slide['image'])) {
                             echo "background-image: url('" . htmlspecialchars($slide['image']) . "');";
                         }
                     ?>">
                    <!-- Градиентный оверлей если нет фото -->
                    <div class="carousel-slide__overlay"></div>
                    <div class="carousel-slide__content">
                        <h2 class="carousel-slide__title"><?php echo htmlspecialchars($slide['title']); ?></h2>
                        <p class="carousel-slide__text"><?php echo htmlspecialchars($slide['text']); ?></p>
                        <?php if (!empty($slide['btn_text'])): ?>
                            <a href="<?php echo htmlspecialchars($slide['btn_url']); ?>"
                               class="btn btn--primary btn--lg carousel-slide__btn">
                                <?php echo htmlspecialchars($slide['btn_text']); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($CONFIG['landing_carousel']) > 1): ?>
            <button class="carousel-btn carousel-btn--prev" id="carouselPrev">‹</button>
            <button class="carousel-btn carousel-btn--next" id="carouselNext">›</button>
            <div class="carousel-dots" id="carouselDots">
                <?php foreach ($CONFIG['landing_carousel'] as $i => $s): ?>
                    <button class="carousel-dot <?php echo $i === 0 ? 'active' : ''; ?>"
                            data-index="<?php echo $i; ?>"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>


<!-- =============== ПРЕИМУЩЕСТВА =============== -->
<?php if (!empty($CONFIG['landing_advantages'])): ?>
<section class="advantages-section" id="advantages">
    <div class="section-inner">
        <h2 class="section-heading animate-on-scroll">Наши преимущества</h2>
        <div class="advantages-grid">
            <?php foreach ($CONFIG['landing_advantages'] as $j => $adv): ?>
                <div class="advantage-card animate-on-scroll" style="animation-delay: <?php echo ($j * 0.1); ?>s">
                    <div class="advantage-card__icon"><?php echo $adv['icon']; ?></div>
                    <h3 class="advantage-card__title"><?php echo htmlspecialchars($adv['title']); ?></h3>
                    <p class="advantage-card__text"><?php echo htmlspecialchars($adv['text']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- =============== ИНФОРМАЦИОННЫЕ СЕКЦИИ =============== -->
<?php if (!empty($CONFIG['landing_sections'])): ?>
    <?php foreach ($CONFIG['landing_sections'] as $k => $sec): ?>
        <section class="info-section <?php echo ($k % 2 === 1) ? 'info-section--alt' : ''; ?>">
            <div class="section-inner">
                <div class="info-block info-block--<?php echo htmlspecialchars($sec['image_position']); ?>">

                    <div class="info-block__text animate-on-scroll">
                        <h2><?php echo htmlspecialchars($sec['title']); ?></h2>
                        <p><?php echo nl2br(htmlspecialchars($sec['text'])); ?></p>
                    </div>

                    <?php if (!empty($sec['image']) && file_exists($sec['image'])): ?>
                        <div class="info-block__image animate-on-scroll">
                            <img src="<?php echo htmlspecialchars($sec['image']); ?>"
                                 alt="<?php echo htmlspecialchars($sec['title']); ?>">
                        </div>
                    <?php else: ?>
                        <!-- Декоративный блок вместо фото -->
                        <div class="info-block__image info-block__placeholder animate-on-scroll">
                            <div class="placeholder-shape">
                                <span>🖼️</span>
                                <small>Место для изображения</small>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>


<!-- =============== CTA =============== -->
<?php if (!empty($CONFIG['landing_cta'])): ?>
<section class="cta-section">
    <div class="section-inner cta-inner">
        <h2 class="cta-title animate-on-scroll"><?php echo htmlspecialchars($CONFIG['landing_cta']['title']); ?></h2>
        <p class="cta-text animate-on-scroll"><?php echo htmlspecialchars($CONFIG['landing_cta']['text']); ?></p>
        <?php if (!empty($CONFIG['landing_cta']['btn_text'])): ?>
            <a href="<?php echo htmlspecialchars($CONFIG['landing_cta']['btn_url']); ?>"
               class="btn btn--primary btn--lg animate-pulse-slow">
                <?php echo htmlspecialchars($CONFIG['landing_cta']['btn_text']); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
