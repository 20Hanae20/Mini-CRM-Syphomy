export function PublicFloatingFallback() {
  return (
    <div
      className="w-full h-full flex items-center justify-center p-6"
      aria-hidden="true"
    >
      <svg viewBox="0 0 260 220" className="w-60 h-48 opacity-90">
        <defs>
          <linearGradient id="pf-g1" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stopColor="#6366f1" stopOpacity="0.9" />
            <stop offset="100%" stopColor="#14b8a6" stopOpacity="0.7" />
          </linearGradient>
        </defs>
        <circle cx="95" cy="95" r="46" fill="url(#pf-g1)" />
        <rect x="128" y="65" width="76" height="76" rx="18" fill="#0d9488" fillOpacity="0.75" />
        <circle cx="175" cy="148" r="24" fill="#818cf8" fillOpacity="0.8" />
      </svg>
    </div>
  );
}
