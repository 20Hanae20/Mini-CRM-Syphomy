export function Card({ children, className = '', elevated = false, padding = 'p-6', ...props }) {
  return (
    <div
      className={`${elevated ? 'surface-elevated' : 'surface-card'} ${padding} ${className}`}
      {...props}
    >
      {children}
    </div>
  );
}
