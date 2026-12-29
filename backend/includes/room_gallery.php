<?php /** Four pictures and the video of $gallery_room. React shows the same in RoomGallery.jsx. */ ?>
<div class="media-grid">
  <?php foreach (room_photos($gallery_room) as $number => $photo): ?>
    <a href="<?= $photo ?>" target="_blank" rel="noopener"><img src="<?= $photo ?>" alt="<?= e($gallery_room['room_name']) ?>, photo <?= $number + 1 ?>" loading="lazy"></a>
  <?php endforeach; ?>
  <?php if ($video = room_video($gallery_room)): ?>
    <video controls muted playsinline preload="none" poster="<?= image_url($gallery_room['image']) ?>" aria-label="Video of <?= e($gallery_room['room_name']) ?>"><source src="<?= $video ?>" type="video/mp4"></video>
  <?php endif; ?>
</div>
