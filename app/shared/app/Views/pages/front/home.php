<?php
/**
 * Home page: one door per module.
 * The studs of each door draw the subject of the module (a dotted SVG line, see .door__studs).
 * @var list<Module> $modules
 * @var list<array{0: int, 1: string, 2: string}> $chapters second, title and content of each chapter of the video
 */
$video = static fn (string $name): string => asset('shared/assets/video/' . $name) . '?v=' . (string)@filemtime(__DIR__ . '/../../../../assets/video/' . $name);
$drawings = [
    'body-atlas' => 'M12 1.500a2.700 2.700 0 1 1 0 5.400 2.700 2.700 0 1 1 0-5.400M4.500 11h15M12 9v7M12 16l-4 7M12 16l4 7',
    'health-tracker' => 'M0 13h5l2.500-7 5 14 3-9 1.500 2H24',
    'health-map' => 'M12 23s-8-7.500-8-13.300a8 8 0 0 1 16 0C20 15.500 12 23 12 23ZM12 7a2.700 2.700 0 1 1 0 5.400A2.700 2.700 0 1 1 12 7',
    'blood-donation' => 'M12 1s7.500 8.600 7.500 14a7.500 7.500 0 0 1-15 0C4.500 9.600 12 1 12 1ZM8.300 15.500a3.700 3.700 0 0 0 3.700 3.700',
    'mental-health' => 'M1.500 10v4M5 7v10M8.500 9.500v5M12 2.500v19M15.500 7.500v9M19 4.500v15M22.500 10v4',
    'health-guide' => 'M2 3h20v13.500H12L6.500 22v-5.500H2ZM12 6v7.500M8.200 9.750h7.600',
];
$paints = ['#1b4db3', '#143a8c', '#2a67cf', '#17439f', '#1f58c2', '#123380'];
$heart = 'M100 236c-7-5.800-19-14-19-25 0-7 5-11 10-11 4 0 7.300 2.300 9 5.700 1.700-3.400 5-5.700 9-5.700 5 0 10 4 10 11 0 11-12 19.200-19 25Z';
$needs = [
    ['Find the nearest emergency service', 'Health Map', '../feature-MedicalMap/index.php?page=specialty&id=12'],
    ['Understand where it hurts', 'Body Atlas', '../feature-BodyAtlas/index.php?page=body-atlas'],
    ['Take my medicine on time', 'Health Tracker', '../feature-HealthTracker/index.php?page=treatment-schedule'],
    ['Give blood near me', 'Blood Donation', '../feature-Sang/index.php?r=book'],
    ['Talk about how I feel', 'SafeSpace', '../feature-Record/index.php?page=record'],
    ['Ask a health question', 'AI Assistant', '../feature-AI/index.php?page=assistant'],
];
?>
<div class="home">
  <header class="home-hello">
    <div>
      <h1>Saha means health. Come in.</h1>
      <p>Six doors, one account. Learn how your body works, find care anywhere in Tunisia, give blood, or say how you feel.</p>
      <a class="tour-link" href="#tour" data-tour-play><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.500v13L19 12Z"/></svg>Watch how it works <span>3:27</span></a>
    </div>
    <span class="home-hello__arabic" lang="ar" dir="rtl" aria-hidden="true">صحة</span>
    <svg class="home-line" viewBox="0 0 2000 90" aria-hidden="true"><path pathLength="1" d="M0 58H850l14-10 14 10h30l10 12 20-66 22 82 14-28h34l18-13 18 13H2000"/></svg>
  </header>

  <ul class="doors">
    <?php foreach ($modules as $index => $module): $drawing = $drawings[$module->key] ?? $drawings['health-tracker']; ?>
      <li>
        <a class="door" href="<?= e($module->url()) ?>" style="--i: <?= (int)$index ?>; --paint: <?= $paints[$index % count($paints)] ?>">
          <span class="door__frame" aria-hidden="true">
            <span class="door__room"><svg viewBox="0 0 24 24"><path d="<?= $drawing ?>"/></svg>Come in</span>
            <?php foreach (['left', 'right'] as $side): ?>
              <span class="door__leaf door__leaf--<?= $side ?>"><svg viewBox="0 0 200 320" preserveAspectRatio="none">
                <path class="door__panel" d="M22 300V104a78 78 0 0 1 156 0v196ZM100 0v320"/>
                <path class="door__studs" stroke-width="6" stroke-dasharray="0 12.500" d="M12 316V100a88 88 0 0 1 176 0v216"/>
                <path class="door__studs" stroke-width="6" stroke-dasharray="0 12.300" d="M32 258h136M32 276h136M32 294h136"/>
                <g transform="translate(46 76) scale(4.500)"><path class="door__studs" stroke-width="1.350" stroke-dasharray="0 2.050" d="<?= $drawing ?>"/></g>
                <path class="door__heart" d="<?= $heart ?>"/>
              </svg></span>
            <?php endforeach; ?>
          </span>
          <span class="door__name"><?= e($module->name) ?></span>
          <span class="door__does"><?= e($module->description) ?></span>
          <span class="door__by">Made by <?= e($module->owner) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <section class="tour" id="tour" aria-labelledby="tourTitle">
    <div class="tour__screen" id="tourScreen">
      <video id="tourVideo" controls playsinline preload="metadata" poster="<?= e($video('saha-tour.jpg')) ?>" aria-label="Guided tour of Saha+">
        <source src="<?= e(base_url('index.php?page=tour-video&v=' . (string)@filemtime(__DIR__ . '/../../../../assets/video/saha-tour.mp4'))) ?>" type="video/mp4">
        <track kind="subtitles" srclang="en" label="English" src="<?= e($video('saha-tour.en.vtt')) ?>" default>
        <track kind="subtitles" srclang="fr" label="Français" src="<?= e($video('saha-tour.fr.vtt')) ?>">
        <track kind="subtitles" srclang="ar" label="العربية" src="<?= e($video('saha-tour.ar.vtt')) ?>">
      </video>
    </div>
    <div class="tour__side">
      <h2 id="tourTitle">See how it works</h2>
      <p>Follow Amira through the site, door by door. Choose a moment to jump straight to it.</p>
      <ol class="tour__chapters">
        <?php foreach ($chapters as [$second, $name, $about]): ?>
          <li><button type="button" data-tour-time="<?= (int)$second ?>"><time><?= sprintf('%d:%02d', intdiv($second, 60), $second % 60) ?></time><span><b><?= e($name) ?></b> <?= e($about) ?></span></button></li>
        <?php endforeach; ?>
      </ol>
      <div class="tour__subtitles" role="group" aria-label="Subtitles">
        <span>Subtitles</span>
        <button type="button" data-tour-subtitles="en" aria-pressed="true">English</button>
        <button type="button" data-tour-subtitles="fr" aria-pressed="false" lang="fr">Français</button>
        <button type="button" data-tour-subtitles="ar" aria-pressed="false" lang="ar">العربية</button>
        <button type="button" data-tour-subtitles="" aria-pressed="false">Off</button>
      </div>
    </div>
  </section>

  <section class="needs" aria-labelledby="needsTitle">
    <div class="needs__inner">
      <div><h2 id="needsTitle">What do you need today?</h2><p>Go straight to it. You may be asked to log in for the pages that keep your personal data.</p></div>
      <ul>
        <?php foreach ($needs as [$need, $where, $link]): ?>
          <li><a href="<?= e($link) ?>"><?= e($need) ?><span><?= e($where) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <div class="home-190"><a href="tel:190">In an emergency, call SAMU first <b>190</b></a></div>
  <p class="home-foot">Saha+ is a student project from Esprit School of Engineering. It does not replace a doctor.</p>
</div>
