import { useEffect, useState } from 'react';
import { TriangleAlert } from 'lucide-react';
import Modal from './Modal.jsx';

/** Asks before a form with data-confirm="question" is sent. */
export default function ConfirmDialog() {
  const [form, setForm] = useState(null);
  useEffect(() => {
    const ask = (event) => {
      if (event.target.dataset.confirm) {
        event.preventDefault();
        setForm(event.target);
      }
    };
    document.addEventListener('submit', ask);
    return () => document.removeEventListener('submit', ask);
  }, []);
  if (!form) return null;
  return (
    <Modal label="Please confirm" className="max-w-md" onClose={() => setForm(null)}>
      <p className="flex items-start gap-3 text-lg"><TriangleAlert className="mt-1 shrink-0 text-red-600" /> {form.dataset.confirm}</p>
      <div className="flex gap-3">
        <button className="button button-danger" onClick={() => form.submit()}>Yes, continue</button>
        <button className="button button-light" onClick={() => setForm(null)}>No</button>
      </div>
    </Modal>
  );
}
