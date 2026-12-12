import { Suspense } from 'react';
import { useReducedMotion } from '../hooks/useReducedMotion.js';
import { getWebGLCapability } from './webglCapabilities.js';

export function ThreeCanvasShell({
  fallback,
  children,
  className = '',
  allowOnReducedMotion = false,
}) {
  const reducedMotion = useReducedMotion();
  const { available } = getWebGLCapability();

  if (!available || (reducedMotion && !allowOnReducedMotion)) {
    return <div className={className}>{fallback}</div>;
  }

  return (
    <div className={className}>
      <Suspense fallback={fallback}>{children}</Suspense>
    </div>
  );
}
