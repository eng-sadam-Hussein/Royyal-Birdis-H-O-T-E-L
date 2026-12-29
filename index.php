<?php
/** Home page: header, horizontal navigation, left sidebar, content area and footer. */
require __DIR__ . '/includes/bootstrap.php';

$page = 'home';
$page_title = content('global', 'nav_home', 'Home');
$rooms = find_rooms();
$featured = [];
foreach ($rooms as $room) {
    // The first room of each type is shown on the home page.
    $featured[$room['room_type']] ??= $room;
}
$facilities = query("SELECT content_value FROM website_content WHERE section_name = 'facilities' AND status = 'Active' ORDER BY sort_order, id")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <img src="<?= image_url(content('home', 'hero_image')) ?>" alt="" fetchpriority="high">
  <div class="wrap">
    <h1><?= e(content('home', 'hero_title', $hotel_name)) ?></h1>
    <p><?= e(content('home', 'hero_description')) ?></p>
    <a class="button button-large" href="<?= url('rooms.php') ?>"><?= e(content('home', 'hero_button', 'Book Now')) ?></a>
  </div>
</section>
<div class="wrap page-grid">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main id="content">
    <section class="intro">
      <h2><?= e(content('home', 'intro_title')) ?></h2>
      <p><?= nl2br(e(content('home', 'intro_text'))) ?></p>
    </section>

    <section>
      <div class="section-head">
        <h2><?= e(content('home', 'featured_title', 'Featured rooms')) ?></h2>
        <a href="<?= url('rooms.php') ?>">See all rooms</a>
      </div>
      <div class="chips" data-filter-group>
        <button type="button" class="chip active" data-filter="">All</button>
        <?php foreach (array_keys($featured) as $type): ?>
          <button type="button" class="chip" data-filter="<?= e($type) ?>"><?= e($type) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="room-grid two-columns">
        <?php foreach ($featured as $room): ?>
          <?php include __DIR__ . '/includes/room_card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php if (!$featured): ?><p class="empty">No rooms are open for booking right now.</p><?php endif; ?>
    </section>

    <section>
      <h2><?= e(content('home', 'facilities_title', 'Hotel facilities')) ?></h2>
      <ul class="facility-list">
        <?php foreach ($facilities as $facility): ?>
          <li><?= e($facility['content_value']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
