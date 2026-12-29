import { createRoot } from 'react-dom/client';
import './index.css';
import { page } from './api.js';
import RoomsExplorer from './components/RoomsExplorer.jsx';
import SessionTimer from './components/SessionTimer.jsx';
import BookingChart from './components/BookingChart.jsx';
import ConfirmDialog from './components/ConfirmDialog.jsx';

/** Read the JSON that PHP put in the data-json attribute. */
const readData = (element) => JSON.parse(element.dataset.json);

// React takes over single parts of the PHP pages. Without JavaScript the PHP version stays.
const rooms = document.getElementById('rooms-app');
if (rooms && !rooms.dataset.keepPhp) createRoot(rooms).render(<RoomsExplorer {...readData(rooms)} />);

const chart = document.getElementById('chart-app');
if (chart) createRoot(chart).render(<BookingChart rows={readData(chart)} />);

createRoot(document.getElementById('react-tools')).render(
  <>
    <ConfirmDialog />
    {page.loggedIn && <SessionTimer limit={page.sessionLimit} />}
  </>,
);
