<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-text">
      <span class="badge"><?= e($hero['badge']) ?></span>
      <h1><?= e($hero['title1']) ?><br><span class="g"><?= e($hero['title2']) ?></span> <span class="drop big"></span> <?= e($hero['title3']) ?></h1>
      <p class="lead"><?= e($hero['text']) ?></p>
      <div class="cta">
        <a class="btn" href="<?= e($appUrl) ?>">Ouvrir l'application</a>
        <a class="btn ghost" href="#acteurs">Découvrir le projet</a>
      </div>
      <div class="stats">
        <?php foreach ($stats as $s): ?>
          <div class="stat"><b><?= e($s['value']) ?></b><span><?= e($s['label']) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="hero-deco" aria-hidden="true"><i class="c1"></i><i class="c2"></i></div>
  </div>
</section>

<section id="acteurs" class="sec">
  <div class="wrap">
    <h2>Qui utilise la plateforme ?</h2>
    <p class="sub">Trois profils, trois parcours pensés pour être simples et clairs.</p>
    <div class="grid3">
      <?php foreach ($actors as $a): ?>
        <article class="pcard">
          <span class="ico"><?= $a['icon'] ?></span>
          <h3><?= e($a['name']) ?></h3>
          <ul><?php foreach ($a['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="modele" class="sec alt">
  <div class="wrap">
    <h2>Le modèle de données</h2>
    <p class="sub">Un centre (Facility) détient plusieurs stocks et reçoit des rendez-vous de don.</p>
    <div class="er">
      <?php
      $rels = [['0..*', '1'], ['1', '0..*']];
      foreach ($entities as $i => $en): ?>
        <div class="ent">
          <div class="ent-h"><?= e($en['name']) ?></div>
          <?php foreach ($en['fields'] as $f): ?>
            <div class="fld<?= !empty($f['pk']) ? ' pk' : '' ?>">
              <?= e($f['name']) ?>
              <?php if (!empty($f['note'])): ?><small>(<?= e($f['note']) ?>)</small><?php endif; ?>
              <?php foreach (($f['pills'] ?? []) as $p): ?><span class="tag <?= e($p) ?>"><?= e($p) ?></span><?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (isset($rels[$i])): ?>
          <div class="rel"><span><?= e($rels[$i][0]) ?></span><hr><span><?= e($rels[$i][1]) ?></span></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="parcours" class="sec">
  <div class="wrap narrow">
    <h2>Le parcours d'un don</h2>
    <p class="sub">De la vérification à la confirmation, en quatre étapes.</p>
    <div class="steps">
      <?php foreach ($steps as $n => $s): ?>
        <article class="step">
          <span class="num"><?= $n + 1 ?></span>
          <h3><?= e($s['title']) ?></h3>
          <p><?= $s['text'] ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="atouts" class="sec alt">
  <div class="wrap">
    <h2>Nos atouts</h2>
    <p class="sub">Ce qui rend la plateforme utile au quotidien.</p>
    <div class="grid3">
      <?php foreach ($strengths as $s): ?>
        <article class="pcard top">
          <span class="ico"><?= $s['icon'] ?></span>
          <h3><?= e($s['title']) ?></h3>
          <p><?= e($s['text']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <h4 class="techs-t">Technologies</h4>
    <div class="chips"><?php foreach ($techs as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div>
  </div>
</section>
