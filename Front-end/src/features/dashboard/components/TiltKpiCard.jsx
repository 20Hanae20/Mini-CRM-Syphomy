import { useState } from 'react';
import { Card } from '../../../shared/ui/index.js';
import { useReducedMotion } from '../../../shared/hooks/useReducedMotion.js';

export function TiltKpiCard({ label, value, hint, valueClassName = 'text-[var(--text-primary)]' }) {
  const reducedMotion = useReducedMotion();
  const [tilt, setTilt] = useState({ rx: 0, ry: 0 });

  const handleMove = (e) => {
    if (reducedMotion) return;
    const rect = e.currentTarget.getBoundingClientRect();
    const x = (e.clientX - rect.left) / rect.width - 0.5;
    const y = (e.clientY - rect.top) / rect.height - 0.5;
    setTilt({ rx: -y * 5, ry: x * 6 });
  };

  return (
    <div
      onMouseMove={handleMove}
      onMouseLeave={() => setTilt({ rx: 0, ry: 0 })}
      style={{
        transform: reducedMotion
          ? undefined
          : `perspective(800px) rotateX(${tilt.rx}deg) rotateY(${tilt.ry}deg)`,
        transition: 'transform 160ms cubic-bezier(0.16, 1, 0.3, 1)',
      }}
    >
      <Card className="h-full">
        <p className="text-xs font-medium text-[var(--text-muted)]">{label}</p>
        <p className={`mt-2 text-2xl font-semibold font-display tabular-nums ${valueClassName}`}>
          {value}
        </p>
        <p className="mt-1.5 text-xs text-[var(--text-secondary)] tabular-nums">{hint}</p>
      </Card>
    </div>
  );
}
