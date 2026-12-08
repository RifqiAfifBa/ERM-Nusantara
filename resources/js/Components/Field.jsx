import { AlertTriangleIcon } from './Icons';

export default function Field({
    label,
    htmlFor,
    error,
    hint,
    required = false,
    className = '',
    children,
}) {
    return (
        <div className={className}>
            {label ? (
                <label htmlFor={htmlFor} className="field-label">
                    {label}
                    {required ? (
                        <span className="ml-1 text-red-600" aria-hidden="true">
                            *
                        </span>
                    ) : null}
                </label>
            ) : null}
            {children}
            {error ? (
                <p className="field-error" role="alert">
                    <AlertTriangleIcon size={16} className="mt-0.5 shrink-0" />
                    <span>{error}</span>
                </p>
            ) : null}
            {!error && hint ? <p className="field-hint">{hint}</p> : null}
        </div>
    );
}
