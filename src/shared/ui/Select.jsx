import { forwardRef, useId } from 'react';

export const Select = forwardRef(function Select(
  { label, error, options = [], id, className = '', placeholder, children, ...props },
  ref,
) {
  const autoId = useId();
  const selectId = id || autoId;

  return (
    <div className="flex flex-col gap-1.5 w-full">
      {label ? (
        <label htmlFor={selectId} className="text-sm font-medium text-[var(--text-primary)]">
          {label}
        </label>
      ) : null}
      <select
        ref={ref}
        id={selectId}
        aria-invalid={error ? 'true' : undefined}
        className={`w-full h-11 px-3.5 rounded-xl bg-[var(--bg-surface)] text-[var(--text-primary)] border text-sm transition-colors duration-150 ${
          error
            ? 'border-rose-500'
            : 'border-[var(--border-subtle)] hover:border-[var(--border-strong)] focus:border-indigo-500'
        } ${className}`}
        {...props}
      >
        {placeholder ? <option value="">{placeholder}</option> : null}
        {options.length > 0
          ? options.map((opt) => (
              <option key={opt.value} value={opt.value}>
                {opt.label}
              </option>
            ))
          : children}
      </select>
      {error ? (
        <p role="alert" className="text-xs text-rose-600 dark:text-rose-400">
          {error}
        </p>
      ) : null}
    </div>
  );
});
