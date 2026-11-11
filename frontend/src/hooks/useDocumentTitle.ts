import { useEffect } from 'react'

/** Name appended to every page title. */
const APP_NAME = 'Claims Operations'

/**
 * Sets the browser tab title for the current page, which also tells screen
 * reader users which page they have navigated to.
 */
export function useDocumentTitle(title: string): void {
  useEffect(() => {
    document.title = title ? `${title} · ${APP_NAME}` : APP_NAME
  }, [title])
}
