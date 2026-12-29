/** Simple bars, one per room type. The numbers come from MySQL. */
export default function BookingChart({ rows }) {
  const highest = Math.max(1, ...rows.map((row) => Number(row.value)));
  return (
    <ul className="m-0 mb-3 grid list-none gap-4 p-0">
      {rows.map((row) => (
        <li key={row.label}>
          <div className="mb-1 flex justify-between text-sm">
            <span>{row.label}</span><strong className="tabular-nums">{row.value}</strong>
          </div>
          <div className="h-3 rounded-full bg-sky-soft">
            <div className="h-3 rounded-full bg-brand" style={{ width: (Number(row.value) / highest) * 100 + '%' }} />
          </div>
        </li>
      ))}
    </ul>
  );
}
