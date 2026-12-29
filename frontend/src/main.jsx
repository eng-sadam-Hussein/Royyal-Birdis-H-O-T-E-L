import { createRoot } from 'react-dom/client';
import './index.css';
import { page } from './api.js';
import RoomsExplorer from './components/RoomsExplorer.jsx';
import SessionTimer from './components/SessionTimer.jsx';
import BookingChart from './components/BookingChart.jsx';
import ConfirmDialog from './components/ConfirmDialog.jsx';

/** Read the JSON that PHP printed in the page. */
const readData = (id) => JSON.parse(document.getElementById(id).textContent);

// React takes over single parts of the PHP pages. Without JavaScript the PHP version stays.
const rooms = document.getElementById('rooms-app');
if (rooms && !rooms.dataset.keepPhp) createRoot(rooms).render(<RoomsExplorer {...readData('rooms-data')} />);

const chart = document.getElementById('chart-app');
if (chart) createRoot(chart).render(<BookingChart rows={readData('chart-data')} />);

createRoot(document.getElementById('react-tools')).render(
  <>
    <ConfirmDialog />
    {page.loggedIn && <SessionTimer limit={page.sessionLimit} />}
  </>,
);
