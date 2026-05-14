import { clsx } from 'clsx';

const Table = ({ columns, data, onRowClick, loading, emptyMessage = 'No data found' }) => {
    return (
        <div className="overflow-x-auto rounded-xl border border-slate-200/70">
            <table className="w-full">
                <thead>
                    <tr className="border-b border-slate-200 bg-slate-50/70">
                        {columns.map((column, index) => (
                            <th
                                key={index}
                                className={clsx(
                                    'px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider',
                                    column.className
                                )}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100 bg-white/80">
                    {loading ? (
                        <tr>
                            <td colSpan={columns.length} className="px-4 py-8 text-center text-slate-500">
                                <div className="flex justify-center items-center gap-2">
                                    <svg className="animate-spin h-5 w-5 text-primary-600" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" fill="none" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                    </svg>
                                    Loading...
                                </div>
                            </td>
                        </tr>
                    ) : data.length === 0 ? (
                        <tr>
                            <td colSpan={columns.length} className="px-4 py-8 text-center text-slate-500">
                                {emptyMessage}
                            </td>
                        </tr>
                    ) : (
                        data.map((row, rowIndex) => (
                            <tr
                                key={rowIndex}
                                onClick={() => onRowClick?.(row)}
                                className={clsx(
                                    'hover:bg-slate-50/70 transition-colors',
                                    onRowClick && 'cursor-pointer'
                                )}
                            >
                                {columns.map((column, colIndex) => (
                                    <td
                                        key={colIndex}
                                        className={clsx(
                                            'px-4 py-3 text-sm text-slate-700',
                                            column.className
                                        )}
                                    >
                                        {column.render ? column.render(row) : row[column.accessor]}
                                    </td>
                                ))}
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
};

export default Table;
