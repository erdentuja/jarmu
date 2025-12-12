<?php
$theme = $theme ?? 'dark';
?>
<link rel="stylesheet" href="/steps/steps.css">
<section class="steps" data-theme="<?= htmlspecialchars($theme) ?>">
  <div class="step">
    <div class="step-icon">📝</div>
    <div>
      <span class="step-num">1</span>
      <h3>Ajánlatkérés</h3><p>Töltse ki az űrlapot</p>
    </div>
  </div>
  <div class="step">
    <div class="step-icon">📞</div>
    <div>
      <span class="step-num">2</span>
      <h3>Árajánlat</h3><p>24 órán belül hívjuk</p>
    </div>
  </div>
  <div class="step">
    <div class="step-icon">🚚</div>
    <div>
      <span class="step-num">3</span>
      <h3>Átvétel</h3><p>Ingyenes elszállítás</p>
    </div>
  </div>
  <div class="step">
    <div class="step-icon">💰</div>
    <div>
      <span class="step-num">4</span>
      <h3>Kifizetés</h3><p>Azonnal, biztonságosan</p>
    </div>
  </div>
</section>
