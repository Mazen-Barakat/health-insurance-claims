import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { Toaster } from 'sonner'
import { App } from '@/App'
import { isApiError } from '@/api/client'
import '@/styles/index.css'

/**
 * Server state cache.
 *
 * Data is considered fresh for a short time so moving between pages feels
 * instant, and is refetched when the window regains focus so a reviewer
 * returning to the tab sees decisions made by colleagues.
 */
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 15_000,
      refetchOnWindowFocus: true,
      // A request the server rejected (4xx) will not succeed on retry.
      retry: (failureCount, error) =>
        !(isApiError(error) && error.status >= 400 && error.status < 500) && failureCount < 2,
    },
    mutations: {
      // Decisions are never retried automatically: the user decides.
      retry: false,
    },
  },
})

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <BrowserRouter>
        <App />
      </BrowserRouter>
      <Toaster position="top-right" richColors closeButton toastOptions={{ duration: 5000 }} />
    </QueryClientProvider>
  </StrictMode>,
)
