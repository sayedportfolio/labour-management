import { clsx } from 'clsx';

const variants = {
    success: 'badge-success',
    warning: 'badge-warning',
    danger: 'badge-danger',
    info: 'badge-info',
    default: 'bg-gray-100 text-gray-800',
};

const Badge = ({ children, variant = 'default', className = '' }) => {
    return (
        <span className={clsx('badge', variants[variant], className)}>
            {children}
        </span>
    );
};

export default Badge;
