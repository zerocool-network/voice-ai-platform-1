import clsx from 'clsx'
import { useTranslation } from '@/hooks/useTranslation'
import { Button } from './button'

export function Pagination({ 'aria-label': ariaLabel,
  className,
  ...props
 }) {
  const { t } = useTranslation()

  return <nav aria-label={ariaLabel ?? t('ui.page_navigation')} {...props} className={clsx(className, 'flex gap-x-2')} />
}

export function PaginationPrevious({ href = null,
  className,
  children,
 }) {
  const { t } = useTranslation()
  const label = children ?? t('ui.previous')

  return (
    <span className={clsx(className, 'grow basis-0')}>
      <Button {...(href === null ? { disabled: true } : { href })} plain aria-label={t('ui.previous_page')}>
        <svg className="stroke-current" data-slot="icon" viewBox="0 0 16 16" fill="none" aria-hidden="true">
          <path
            d="M2.75 8H13.25M2.75 8L5.25 5.5M2.75 8L5.25 10.5"
            strokeWidth={1.5}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
        {label}
      </Button>
    </span>
  )
}

export function PaginationNext({ href = null,
  className,
  children,
 }) {
  const { t } = useTranslation()
  const label = children ?? t('ui.next')

  return (
    <span className={clsx(className, 'flex grow basis-0 justify-end')}>
      <Button {...(href === null ? { disabled: true } : { href })} plain aria-label={t('ui.next_page')}>
        {label}
        <svg className="stroke-current" data-slot="icon" viewBox="0 0 16 16" fill="none" aria-hidden="true">
          <path
            d="M13.25 8L2.75 8M13.25 8L10.75 10.5M13.25 8L10.75 5.5"
            strokeWidth={1.5}
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </Button>
    </span>
  )
}

export function PaginationList({ className, ...props  }) {
  return <span {...props} className={clsx(className, 'hidden items-baseline gap-x-2 sm:flex')} />
}

export function PaginationPage({ href,
  className,
  current = false,
  children,
 }) {
  return (
    <Button
      href={href}
      plain
      aria-label={children}
      aria-current={current ? 'page' : undefined}
      className={clsx(
        className,
        'min-w-9 before:absolute before:-inset-px before:rounded-lg',
        current && 'before:bg-zinc-950/5 dark:before:bg-white/10'
      )}
    >
      <span className="-mx-0.5">{children}</span>
    </Button>
  )
}

export function PaginationGap({ className,
  children = <>&hellip;</>,
  ...props
 }) {
  return (
    <span
      aria-hidden="true"
      {...props}
      className={clsx(className, 'w-9 text-center text-sm/6 font-semibold text-zinc-950 select-none dark:text-white')}
    >
      {children}
    </span>
  )
}
