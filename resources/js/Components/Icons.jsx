const IconBase = ({ children, size = 20, className = '', ...props }) => (
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
        strokeLinecap="round"
        strokeLinejoin="round"
        width={size}
        height={size}
        className={className}
        aria-hidden="true"
        focusable="false"
        {...props}
    >
        {children}
    </svg>
);

export const HomeIcon = (props) => (
    <IconBase {...props}>
        <path d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12" />
        <path d="M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
    </IconBase>
);

export const DashboardIcon = (props) => (
    <IconBase {...props}>
        <rect x="3" y="3" width="7.5" height="7.5" rx="2" />
        <rect x="13.5" y="3" width="7.5" height="7.5" rx="2" />
        <rect x="3" y="13.5" width="7.5" height="7.5" rx="2" />
        <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2" />
    </IconBase>
);

export const HistoryIcon = (props) => (
    <IconBase {...props}>
        <path d="M3.75 3.75v4.5h4.5" />
        <path d="M3.75 8.25A8.25 8.25 0 1112 20.25a8.21 8.21 0 01-6.75-3.52" />
        <path d="M12 7.5V12l3 1.5" />
    </IconBase>
);

export const FileTextIcon = (props) => (
    <IconBase {...props}>
        <path d="M14.25 2.25H6.75A2.25 2.25 0 004.5 4.5v15a2.25 2.25 0 002.25 2.25h10.5a2.25 2.25 0 002.25-2.25V8.25l-6-6z" />
        <path d="M14.25 2.25v6h6M8.25 12.75h7.5M8.25 16.5h7.5M8.25 9h2.25" />
    </IconBase>
);

export const QrCodeIcon = (props) => (
    <IconBase {...props}>
        <rect x="3" y="3" width="6.5" height="6.5" rx="1.2" />
        <rect x="14.5" y="3" width="6.5" height="6.5" rx="1.2" />
        <rect x="3" y="14.5" width="6.5" height="6.5" rx="1.2" />
        <path d="M6.1 6.1h.3M17.6 6.1h.3M6.1 17.6h.3" />
        <path d="M14.5 14.5h2.3v2.3h-2.3zM18.7 18.7H21v2.3h-2.3zM14.5 20.5h1.5M20.5 14.5v1.5" />
    </IconBase>
);

export const UserIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="8" r="4" />
        <path d="M4.5 21a7.5 7.5 0 0115 0" />
    </IconBase>
);

export const UsersIcon = (props) => (
    <IconBase {...props}>
        <circle cx="9" cy="8" r="3.5" />
        <path d="M2.5 20.5a6.5 6.5 0 0113 0" />
        <path d="M16 5a3 3 0 010 6M17.5 14a5.5 5.5 0 014 5.5" />
    </IconBase>
);

export const ShieldCheckIcon = (props) => (
    <IconBase {...props}>
        <path d="M12 2.5l7.5 3v5.75c0 4.55-3.1 8.4-7.5 9.75-4.4-1.35-7.5-5.2-7.5-9.75V5.5l7.5-3z" />
        <path d="M8.75 11.75l2.25 2.25 4.25-4.5" />
    </IconBase>
);

export const SettingsIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="12" r="3" />
        <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33h.05a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51h.05a1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82v.05a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" />
    </IconBase>
);

export const LogoutIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 21H5.25A2.25 2.25 0 013 18.75V5.25A2.25 2.25 0 015.25 3H9" />
        <path d="M16 17l5-5-5-5M21 12H9" />
    </IconBase>
);

export const SearchIcon = (props) => (
    <IconBase {...props}>
        <circle cx="10.5" cy="10.5" r="6.75" />
        <path d="M15.5 15.5L21 21" />
    </IconBase>
);

export const PlusIcon = (props) => (
    <IconBase {...props}>
        <path d="M12 5v14M5 12h14" />
    </IconBase>
);

export const BellIcon = (props) => (
    <IconBase {...props}>
        <path d="M18 8a6 6 0 10-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
        <path d="M10 21h4" />
    </IconBase>
);

export const PhoneIcon = (props) => (
    <IconBase {...props}>
        <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6A19.79 19.79 0 012.12 4.18 2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.69 2.8a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.91.33 1.85.56 2.81.69A2 2 0 0122 16.92z" />
    </IconBase>
);

export const CalendarIcon = (props) => (
    <IconBase {...props}>
        <rect x="3" y="5" width="18" height="16" rx="2" />
        <path d="M16 3v4M8 3v4M3 11h18" />
    </IconBase>
);

export const ClockIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3.25 2" />
    </IconBase>
);

export const StethoscopeIcon = (props) => (
    <IconBase {...props}>
        <path d="M6 3v5a4 4 0 008 0V3" />
        <path d="M4 3h4M12 3h4M10 12v3a5 5 0 0010 0v-2" />
        <circle cx="20" cy="10" r="2" />
    </IconBase>
);

export const HeartIcon = (props) => (
    <IconBase {...props}>
        <path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 00-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 000-7.8z" />
    </IconBase>
);

export const ActivityIcon = (props) => (
    <IconBase {...props}>
        <path d="M3 12h4l2.5-7 5 14 2.5-7h4" />
    </IconBase>
);

export const ThermometerIcon = (props) => (
    <IconBase {...props}>
        <path d="M10 13.5V5a2 2 0 114 0v8.5a4 4 0 11-4 0z" />
        <path d="M12 17v-4" />
    </IconBase>
);

export const AlertTriangleIcon = (props) => (
    <IconBase {...props}>
        <path d="M10.3 3.9L1.9 18a2 2 0 001.7 3h16.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
        <path d="M12 9v4M12 17h.01" />
    </IconBase>
);

export const CheckCircleIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="12" r="9" />
        <path d="M8.5 12.5l2.3 2.3 4.7-5" />
    </IconBase>
);

export const XCircleIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="12" r="9" />
        <path d="M9 9l6 6M15 9l-6 6" />
    </IconBase>
);

export const ChevronRightIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 5l7 7-7 7" />
    </IconBase>
);

export const ChevronLeftIcon = (props) => (
    <IconBase {...props}>
        <path d="M15 19l-7-7 7-7" />
    </IconBase>
);

export const ChevronDownIcon = (props) => (
    <IconBase {...props}>
        <path d="M6 9l6 6 6-6" />
    </IconBase>
);

export const DownloadIcon = (props) => (
    <IconBase {...props}>
        <path d="M12 3v12M7 10l5 5 5-5" />
        <path d="M4 21h16" />
    </IconBase>
);

export const ExternalLinkIcon = (props) => (
    <IconBase {...props}>
        <path d="M14 3h7v7M10 14L21 3" />
        <path d="M21 14v4a3 3 0 01-3 3H6a3 3 0 01-3-3V6a3 3 0 013-3h4" />
    </IconBase>
);

export const PrinterIcon = (props) => (
    <IconBase {...props}>
        <path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" />
        <path d="M6 14h12v7H6z" />
    </IconBase>
);

export const EyeIcon = (props) => (
    <IconBase {...props}>
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
        <circle cx="12" cy="12" r="3" />
    </IconBase>
);

export const EyeOffIcon = (props) => (
    <IconBase {...props}>
        <path d="M3 3l18 18" />
        <path d="M10.6 10.6A3 3 0 0012 15a3 3 0 002.4-1.2" />
        <path d="M6.7 6.7C4 8.4 2 12 2 12s3.5 7 10 7a10.9 10.9 0 005.3-1.4M9.9 5.2A9.9 9.9 0 0112 5c6.5 0 10 7 10 7a17.8 17.8 0 01-2.2 3.2" />
    </IconBase>
);

export const LockIcon = (props) => (
    <IconBase {...props}>
        <rect x="4" y="10" width="16" height="11" rx="2" />
        <path d="M8 10V7a4 4 0 118 0v3" />
    </IconBase>
);

export const KeyIcon = (props) => (
    <IconBase {...props}>
        <circle cx="7.5" cy="15.5" r="4.5" />
        <path d="M11 13L21 3M16 8l3 3M18 6l3 3" />
    </IconBase>
);

export const MenuIcon = (props) => (
    <IconBase {...props}>
        <path d="M4 7h16M4 12h16M4 17h16" />
    </IconBase>
);

export const CloseIcon = (props) => (
    <IconBase {...props}>
        <path d="M6 6l12 12M18 6L6 18" />
    </IconBase>
);

export const ArrowRightIcon = (props) => (
    <IconBase {...props}>
        <path d="M5 12h14M13 6l6 6-6 6" />
    </IconBase>
);

export const ArrowLeftIcon = (props) => (
    <IconBase {...props}>
        <path d="M19 12H5M11 18l-6-6 6-6" />
    </IconBase>
);

export const RefreshIcon = (props) => (
    <IconBase {...props}>
        <path d="M21 3v6h-6M3 21v-6h6" />
        <path d="M20.5 9A9 9 0 006.3 5.7L3 9M3.5 15A9 9 0 0017.7 18.3L21 15" />
    </IconBase>
);

export const SaveIcon = (props) => (
    <IconBase {...props}>
        <path d="M5 3h11l5 5v13H3V5a2 2 0 012-2z" />
        <path d="M7 3v6h8V3M7 21v-8h10v8" />
    </IconBase>
);

export const BabyIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="8" r="5" />
        <path d="M9.5 7.5h.01M14.5 7.5h.01M10 10.5c1.2 1 2.8 1 4 0" />
        <path d="M5 21a7 7 0 0114 0" />
    </IconBase>
);

export const PillIcon = (props) => (
    <IconBase {...props}>
        <path d="M10.5 20.5l10-10a4.95 4.95 0 00-7-7l-10 10a4.95 4.95 0 007 7z" />
        <path d="M8.5 8.5l7 7" />
    </IconBase>
);

export const BeakerIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 3h6M10 3v6L4.8 18.4A2 2 0 006.6 21h10.8a2 2 0 001.8-2.6L14 9V3" />
        <path d="M7.5 15h9" />
    </IconBase>
);

export const FingerprintIcon = (props) => (
    <IconBase {...props}>
        <path d="M12 11a2 2 0 00-2 2c0 3-1 5-2 7" />
        <path d="M8.5 6.5A6 6 0 0120 11c0 4-1 7-3 10" />
        <path d="M5 11a7 7 0 0114 0c0 2-.2 4-.6 6" />
        <path d="M11 15c0 3-1 5-2 6M15 11a3 3 0 00-6 0c0 4-1 7-3 9" />
    </IconBase>
);

export const MapPinIcon = (props) => (
    <IconBase {...props}>
        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 1116 0z" />
        <circle cx="12" cy="10" r="3" />
    </IconBase>
);

export const MailIcon = (props) => (
    <IconBase {...props}>
        <rect x="3" y="5" width="18" height="14" rx="2" />
        <path d="M3 7l9 6 9-6" />
    </IconBase>
);

export const ClipboardIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 4h6a1 1 0 011 1v1H8V5a1 1 0 011-1z" />
        <path d="M8 5H6a2 2 0 00-2 2v13a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
        <path d="M8 11h8M8 15h8M8 19h5" />
    </IconBase>
);

export const ClipboardCheckIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 4h6a1 1 0 011 1v1H8V5a1 1 0 011-1z" />
        <path d="M8 5H6a2 2 0 00-2 2v13a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
        <path d="M8.5 14l2.2 2.2 4.8-5" />
    </IconBase>
);

export const PlayIcon = (props) => (
    <IconBase {...props}>
        <path d="M6 4l14 8-14 8V4z" />
    </IconBase>
);

export const CrossIcon = (props) => (
    <IconBase {...props}>
        <path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z" />
    </IconBase>
);

export const DropletIcon = (props) => (
    <IconBase {...props}>
        <path d="M12 2.7s6.5 7.1 6.5 12a6.5 6.5 0 11-13 0c0-4.9 6.5-12 6.5-12z" />
    </IconBase>
);

export const InfoIcon = (props) => (
    <IconBase {...props}>
        <circle cx="12" cy="12" r="9" />
        <path d="M12 11v5M12 8h.01" />
    </IconBase>
);
