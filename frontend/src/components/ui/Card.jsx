const Card = ({ children, className = '', title, action }) => {
    return (
        <div className={`card ${className}`}>
            {(title || action) && (
                <div className="flex items-center justify-between mb-5">
                    {title && <h2 className="text-lg font-semibold text-slate-900">{title}</h2>}
                    {action && <div>{action}</div>}
                </div>
            )}
            {children}
        </div>
    );
};

export default Card;
