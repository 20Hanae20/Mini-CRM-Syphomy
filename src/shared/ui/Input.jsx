import { forwardRef, useId } from 'react';

export const Input = forwardRef(function Input(
  { label, error, hint, id, className = '', leftIcon = null, rightAction = null, ...props },
  ref,
) {
  const autoId = useId();
  const inputId = id || autoId;

  return (
    <div className="flex flex-col gap-1.5 w-full">
      {label ? (
        <label
          htmlFor={inputId}
          className="text-sm font-medium text-[var(--text-primary)] select-none"
        >
          {label}
        </label>
      ) : null}
      <div className="relative flex items-center">
        {leftIcon ? (
          <span
            className="absolute left-3.5 text-[var(--text-muted)] pointer-events-none"
            aria-hidden="true"
          >
            {leftIcon}
          </span>
        ) : null}
        <input
          ref={ref}
          id={inputId}
          aria-invalid={error ? 'true' : undefined}
          aria-describedby={error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined}
          className={`w-full h-11 rounded-xl bg-[var(--bg-surface)] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] border transition-colors duration-150 text-sm ${
            leftIcon ? 'pl-10' : 'px-3.5'
          } ${rightAction ? 'pr-11' : 'pr-3.5'} ${
            error
              ? 'border-rose-500 focus:border-rose-500'
              : 'border-[var(--border-subtle)] hover:border-[var(--border-strong)] focus:border-indigo-500'
          } ${className}`}
          {...props}
        />
        {rightAction ? (
          <div className="absolute right-2 flex items-center">{rightAction}</div>
        ) : null}
      </div>
      {error ? (
        <p id={`${inputId}-error`} role="alert" className="text-xs text-rose-600 dark:text-rose-400">
          {error}
        </p>
      ) : hint ? (
        <p id={`${inputId}-hint`} className="text-xs text-[var(--text-muted)]">
          {hint}
        </p>
      ) : null}
    </div>
  );
});
