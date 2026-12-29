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
$prices = array_column($rooms, 'price_per_night');
$facilities = query("SELECT content_value FROM website_content WHERE section_name = 'facilities' AND status = 'Active' ORDER BY sort_order, id")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <img src="<?= image_url(content('home', 'hero_image')) ?>" alt="" fetchpriority="high">
  <div class="wrap">
    <h1><?= e(content('home', 'hero_title', $hotel_name)) ?></h1>
    <p><?= e(content('home', 'hero_description')) ?></p>
  </div>
</section>

<section class="wrap search-bar" aria-label="Find a room">
  <form action="<?= url('rooms.php') ?>" method="get">
    <label><span><?= icon('calendar') ?>Check-in</span><input type="date" name="check_in" min="<?= date('Y-m-d') ?>"></label>
    <label><span><?= icon('calendar') ?>Check-out</span><input type="date" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>"></label>
    <label><span><?= icon('users') ?>Guests</span><input type="number" name="guests" min="1" max="10" placeholder="Any"></label>
    <label><span><?= icon('bed') ?>Room type</span><select name="type"><option value="">All types</option><?= options(ROOM_TYPES, '') ?></select></label>
    <button class="button button-orange button-large"><?= e(content('home', 'hero_button', 'Book Now')) ?></button>
  </form>
</section>

<main id="content">
  <div class="wrap page-grid">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="page-main">
      <section class="intro">
        <h2><?= e(content('home', 'intro_title')) ?></h2>
        <p><?= nl2br(e(content('home', 'intro_text'))) ?></p>
        <?php if ($rooms): ?>
          <dl class="numbers">
            <div><dt>Rooms</dt><dd><?= count($rooms) ?></dd></div>
            <div><dt>Room types</dt><dd><?= count($featured) ?></dd></div>
            <div><dt>Price per night from</dt><dd><?= money(min($prices)) ?></dd></div>
          </dl>
        <?php endif; ?>
      </section>

      <section>
        <div class="section-head">
          <h2><?= e(content('home', 'featured_title', 'Featured rooms')) ?></h2>
          <a class="more" href="<?= url('rooms.php') ?>">See all rooms <?= icon('arrow') ?></a>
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
    </div>
  </div>

  <section class="band">
    <div class="wrap">
      <h2><?= e(content('home', 'facilities_title', 'Hotel facilities')) ?></h2>
      <ul class="facility-list">
        <?php foreach ($facilities as $facility): ?>
          <li><?= facility_icon($facility['content_value']) ?><span><?= e($facility['content_value']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="wrap steps">
    <h2><?= e(content('home', 'steps_title', 'How booking works')) ?></h2>
    <ol>
      <?php foreach ([1, 2, 3] as $number): ?>
        <li>
          <h3><?= e(content('home', "step_{$number}_title")) ?></h3>
          <p><?= e(content('home', "step_{$number}_text")) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section class="wrap">
    <div class="help-band">
      <div>
        <h2><?= e(content('home', 'help_title', 'Do you need help with your booking?')) ?></h2>
        <p><?= e(content('home', 'help_text')) ?></p>
      </div>
      <div class="help-actions">
        <a class="button button-white" href="tel:<?= e(preg_replace('/[^+\d]/', '', content('global', 'phone'))) ?>"><?= icon('phone') ?><?= e(content('global', 'phone')) ?></a>
        <a class="button button-clear" href="<?= url('contact.php') ?>"><?= e(content('global', 'nav_contact', 'Contact Us')) ?></a>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
