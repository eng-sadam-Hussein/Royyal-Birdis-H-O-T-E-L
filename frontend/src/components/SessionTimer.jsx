import { useEffect, useRef, useState } from 'react';
import { callApi, page } from '../api.js';
import Modal from './Modal.jsx';

const WARNING = 60; // seconds before the end

/** Shows a warning one minute before the PHP session ends, and a message when it has ended. */
export default function SessionTimer({ limit }) {
  const end = useRef(Date.now() + limit * 1000);
  const [left, setLeft] = useState(limit);

  useEffect(() => {
    const timer = setInterval(() => setLeft(Math.ceil((end.current - Date.now()) / 1000)), 1000);
    return () => clearInterval(timer);
  }, []);

  async function stay() {
    const answer = await callApi('auth.php', { action: 'ping' });
    if (answer.ok) {
      end.current = Date.now() + answer.secondsLeft * 1000;
      setLeft(answer.secondsLeft);
    }
  }

  if (left > WARNING) return null;
  if (left <= 0) {
    return (
      <Modal label="Session expired" className="max-w-md" key="ended">
        <h2>Session expired</h2>
        <p>Your session has expired. Please log in again.</p>
        <a className="button" href={page.base + 'login.php?expired=1'}>Log in again</a>
      </Modal>
    );
  }
  return (
    <Modal label="Session ends soon" className="max-w-md" onClose={stay} key="warning">
      <h2>Are you still there?</h2>
      <p>You will be logged out in <strong className="tabular-nums">{left}</strong> seconds because nothing happened for a while.</p>
      <button className="button" onClick={stay}>Stay logged in</button>
    </Modal>
  );
}
