import { useState } from 'react';
import { ChevronLeft, ChevronRight, Play } from 'lucide-react';

/** One large picture or the video, arrows, and small pictures to choose from. */
export default function RoomGallery({ room }) {
  const [active, setActive] = useState(0);
  const items = [...room.photos.map((src) => ({ src })), ...(room.video ? [{ src: room.photos[0], video: room.video }] : [])];
  const item = items[active];
  const go = (step) => setActive((active + step + items.length) % items.length);

  function onKeyDown(event) {
    if (event.key === 'ArrowRight') go(1);
    if (event.key === 'ArrowLeft') go(-1);
  }

  return (
    <div className="gallery" role="group" aria-label={'Photos and video of ' + room.name}>
      <div className="gallery-main">
        {item.video
          ? <video key="video" src={item.video} poster={item.src} controls autoPlay muted loop playsInline aria-label={'Video of ' + room.name} />
          : <img key={item.src} src={item.src} alt={`${room.name}, photo ${active + 1} of ${room.photos.length}`} />}
        {items.length > 1 && (
          <>
            <button type="button" className="gallery-arrow is-left" aria-label="Previous" onClick={() => go(-1)}><ChevronLeft size={24} /></button>
            <button type="button" className="gallery-arrow is-right" aria-label="Next" onClick={() => go(1)}><ChevronRight size={24} /></button>
            <span className="gallery-count" aria-live="polite">{active + 1} / {items.length}</span>
          </>
        )}
      </div>
      {items.length > 1 && (
        <div className="gallery-thumbs" onKeyDown={onKeyDown}>
          {items.map((thumb, index) => (
            <button type="button" key={index} aria-label={thumb.video ? 'Play the video' : 'Photo ' + (index + 1)} aria-current={index === active} onClick={() => setActive(index)}>
              <img src={thumb.src} alt="" />
              {thumb.video && <span><Play size={22} fill="currentColor" /></span>}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
