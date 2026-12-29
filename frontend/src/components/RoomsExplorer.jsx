import { useEffect, useState } from 'react';
import { Camera, Users } from 'lucide-react';
import { callApi } from '../api.js';
import RoomModal from './RoomModal.jsx';

/** Room cards. The search form in the PHP sidebar updates them without loading the page again. */
export default function RoomsExplorer({ rooms: firstRooms, selected, filter: firstFilter, today, customer }) {
  const [rooms, setRooms] = useState(firstRooms);
  const [filter, setFilter] = useState(firstFilter);
  const [open, setOpen] = useState(selected);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    const form = document.getElementById('room-search');
    async function search(event) {
      event.preventDefault();
      const values = Object.fromEntries(new FormData(form));
      const query = new URLSearchParams(Object.entries(values).filter(([, value]) => value !== ''));
      setLoading(true);
      const answer = await callApi('rooms.php?' + query);
      setLoading(false);
      setError(answer.ok ? '' : answer.message);
      if (answer.ok) {
        setRooms(answer.rooms);
        setFilter(values);
        history.replaceState(null, '', 'rooms.php' + (query.size ? '?' + query : ''));
      }
    }
    form.addEventListener('submit', search);
    return () => form.removeEventListener('submit', search);
  }, []);

  const hasDates = filter.check_in && filter.check_out;
  return (
    <div aria-busy={loading}>
      {error && <p className="notice notice-error" role="alert">{error}</p>}
      <p className="room-count" role="status">
        {loading ? 'Searching...' : `${rooms.length} room${rooms.length === 1 ? '' : 's'} found`}
      </p>
      <div className={'room-grid transition-opacity ' + (loading ? 'opacity-50' : '')}>
        {rooms.map((room) => (
          <article className="room-card" key={room.id}>
            <div className="room-photo">
              <img src={room.image} alt={room.name} loading="lazy" width="400" height="260" />
              <p className={room.available ? 'is-free' : 'is-booked'}>
                {room.available ? 'Available' : 'Booked'} {hasDates ? 'for your dates' : 'today'}
              </p>
              <p className="media-count">
                <Camera className="icon" />{room.photos.length} photo{room.photos.length === 1 ? '' : 's'}{room.video && ', 1 video'}
              </p>
            </div>
            <div className="room-body">
              <p className="room-type">{room.type}, room {room.number}</p>
              <h3>{room.name}</h3>
              <p className="room-text">{room.description}</p>
              <p className="room-facts">
                <span><strong>${room.price.toFixed(2)}</strong> per night</span>
                <span><Users className="icon" /> up to {room.capacity}</span>
              </p>
              <div className="room-actions">
                <button className="button button-light" onClick={() => setOpen(room)}>View Details</button>
                <button className="button button-orange" onClick={() => setOpen(room)}>Book Now</button>
              </div>
            </div>
          </article>
        ))}
      </div>
      {!rooms.length && <p className="empty">No room matches your search. Try other dates or another type.</p>}
      {open && <RoomModal room={open} filter={filter} today={today} customer={customer} onClose={() => setOpen(null)} />}
    </div>
  );
}
