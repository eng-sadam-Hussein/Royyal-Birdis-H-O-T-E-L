import { useEffect, useRef } from 'react';

/** Native dialog: the browser takes care of the keyboard and the focus. */
export default function Modal({ label, onClose, className = '', children }) {
  const ref = useRef(null);
  useEffect(() => {
    const dialog = ref.current;
    if (!dialog.open) dialog.showModal();
    return () => dialog.close();
  }, []);
  return (
    <dialog ref={ref} aria-label={label} className={className} onCancel={(event) => { event.preventDefault(); onClose?.(); }}>
      {children}
    </dialog>
  );
}
