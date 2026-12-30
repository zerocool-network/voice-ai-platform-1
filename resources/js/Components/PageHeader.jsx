export default function PageHeader({ eyebrow, title, subtitle, actions, className = '' }) {
    return (
        <div className={`flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between ${className}`}>
            <div className="min-w-0 flex-1">
                {eyebrow && (
                    <div className="mb-2 inline-flex items-center gap-2 rounded-full border border-cyan-200/70 bg-cyan-50/80 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-cyan-700 shadow-sm backdrop-blur">
                        {eyebrow}
                    </div>
                )}
                <h1 className="break-words text-xl font-semibold leading-tight tracking-tight text-slate-950 sm:text-[22px]">{title}</h1>
                {subtitle && (
                    typeof subtitle === 'string'
                        ? <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500">{subtitle}</p>
                        : <div className="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500">{subtitle}</div>
                )}
            </div>
            {actions && (
                <div className="flex w-full min-w-0 flex-wrap items-center gap-2 lg:w-auto lg:justify-end">{actions}</div>
            )}
        </div>
    )
}
