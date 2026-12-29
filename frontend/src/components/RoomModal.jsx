import { useState } from 'react';
import { BedDouble, Check, Users, X } from 'lucide-react';
import { callApi, page } from '../api.js';
import Modal from './Modal.jsx';

const DAY = 86400000;
const addDays = (date, days) => new Date(Date.parse(date) + days * DAY).toISOString().slice(0, 10);

/** Room details and booking form. The total here is only a preview: PHP calculates the real one. */
export default function RoomModal({ room, filter, today, customer, onClose }) {
  const [form, setForm] = useState({
    check_in: filter.check_in || '',
    check_out: filter.check_out || '',
    number_of_guests: filter.guests || '1',
  });
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);

  const nights = form.check_in && form.check_out ? Math.max(0, (Date.parse(form.check_out) - Date.parse(form.check_in)) / DAY) : 0;

  function change(event) {
    const { name, value } = event.target;
    setForm((old) => {
      const next = { ...old, [name]: value };
      if (name === 'check_in' && value && (!next.check_out || next.check_out <= value)) next.check_out = addDays(value, 1);
      return next;
    });
  }

  async function submit(event) {
    event.preventDefault();
    if (sending) return;
    setSending(true);
    const answer = await callApi('bookings.php', { ...form, room_id: room.id });
    if (answer.ok) {
      location.href = answer.next;
      return;
    }
    setErrors(answer.errors || { form: answer.message });
    setSending(false);
  }

  const field = (name, label, props) => (
    <label>
      {label}
      <input name={name} required value={form[name]} onChange={change} aria-invalid={!!errors[name]} {...props} />
      {errors[name] && <small className="field-error" role="alert">{errors[name]}</small>}
    </label>
  );
  const back = 'rooms.php?' + new URLSearchParams({ room: room.id, ...(form.check_in && { check_in: form.check_in, check_out: form.check_out }) });

  return (
    <Modal label={room.name} onClose={onClose} className="p-0">
      <div className="relative">
        <img src={room.image} alt={room.name} className="room-modal-photo w-full object-cover" />
        <button type="button" aria-label="Close" onClick={onClose}
          className="absolute right-3 top-3 grid size-11 cursor-pointer place-items-center rounded-full border-0 bg-white text-navy shadow-md">
          <X size={22} />
        </button>
      </div>
      <div className="p-6">
        <p className="room-type">{room.type}, room {room.number}</p>
        <h2>{room.name}</h2>
        <p className="text-gray-text">{room.description}</p>
        <p className="flex flex-wrap gap-x-6 gap-y-2">
          <span className="flex items-center gap-2"><BedDouble size={20} className="text-brand" /> <strong>${room.price.toFixed(2)}</strong> per night</span>
          <span className="flex items-center gap-2"><Users size={20} className="text-brand" /> up to {room.capacity} guest(s)</span>
        </p>
        <ul className="m-0 mb-5 grid list-none grid-cols-2 gap-2 p-0 sm:grid-cols-3">
          {room.facilities.map((name) => (
            <li key={name} className="flex items-center gap-2 text-sm"><Check size={16} className="shrink-0 text-brand" /> {name}</li>
          ))}
        </ul>

        {!customer && (
          <div className="flex flex-wrap gap-3 border-0 border-t border-solid border-line pt-5">
            <a className="button" href={page.base + 'login.php?next=' + encodeURIComponent(back)}>Log in to book</a>
            <a className="button button-light" href={page.base + 'register.php'}>Create an account</a>
          </div>
        )}
        {customer && !customer.canBook && (
          <div className="flex flex-wrap gap-3 border-0 border-t border-solid border-line pt-5">
            <a className="button" href={page.base + 'admin/bookings.php?' + new URLSearchParams({ new: 1, room: room.id, check_in: form.check_in, check_out: form.check_out })}>Create a booking for a customer</a>
            <a className="button button-light" href={page.base + 'admin/rooms.php?view=' + room.id}>Open in the dashboard</a>
          </div>
        )}
        {customer?.canBook && (
          <form onSubmit={submit} className="form-grid border-0 border-t border-solid border-line pt-5">
            <p className="wide m-0 text-sm">
              Booking for <strong>{customer.name}</strong>, {customer.email}, {customer.phone}
            </p>
            {(errors.form || errors.room_id) && <p className="wide notice notice-error" role="alert">{errors.form || errors.room_id}</p>}
            {field('check_in', 'Check-in', { type: 'date', min: today })}
            {field('check_out', 'Check-out', { type: 'date', min: addDays(form.check_in || today, 1) })}
            {field('number_of_guests', 'Guests', { type: 'number', min: 1, max: room.capacity })}
            <label>Payment method <input value="Pay at Hotel" readOnly /></label>
            <div className="wide flex flex-wrap items-center justify-between gap-4 rounded-lg bg-sky-soft p-4">
              <span>
                {nights} night{nights === 1 ? '' : 's'} &times; ${room.price.toFixed(2)}
                <strong className="ml-3 text-xl">Total ${(nights * room.price).toFixed(2)}</strong>
              </span>
              <button className="button button-orange" disabled={sending}>{sending ? 'Saving...' : 'Submit Booking'}</button>
            </div>
          </form>
        )}
      </div>
    </Modal>
  );
}
