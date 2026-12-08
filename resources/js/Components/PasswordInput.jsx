import { useState } from 'react';
import { EyeIcon, EyeOffIcon } from './Icons';

export default function PasswordInput({
    id,
    value,
    onChange,
    placeholder = 'Masukkan kata sandi',
    autoComplete = 'current-password',
    error = false,
    disabled = false,
    className = '',
    name,
}) {
    const [visible, setVisible] = useState(false);

    return (
        <div className={`relative ${className}`}>
            <input
                id={id}
                name={name}
                type={visible ? 'text' : 'password'}
                value={value}
                onChange={onChange}
                placeholder={placeholder}
                autoComplete={autoComplete}
                disabled={disabled}
                aria-invalid={error || undefined}
                className={`field-input pr-14 ${error ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''}`}
            />
            <button
                type="button"
                onClick={() => setVisible((isVisible) => !isVisible)}
                className="absolute right-2 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                aria-pressed={visible}
                tabIndex={0}
            >
                {visible ? <EyeOffIcon size={19} /> : <EyeIcon size={19} />}
            </button>
        </div>
    );
}
