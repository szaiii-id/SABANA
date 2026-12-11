import { createApp } from 'vue'
import './style.css'
import App from './App.vue'
import router from './router'

const app = createApp(App)

// Optional error monitoring: only loaded when a DSN is configured at
// build time, so local/CI bundles stay free of the Sentry runtime.
const sentryDsn = import.meta.env.VITE_SENTRY_DSN as string | undefined
if (!sentryDsn && import.meta.env.PROD) {
  // Production build without a DSN: frontend errors only reach server logs.
  // Set VITE_SENTRY_DSN at build time (see docs/ARCHITECTURE.md runbook).
  console.warn('[SABANA] VITE_SENTRY_DSN is not set for this production build; frontend error reporting is disabled.')
}
if (sentryDsn) {
  // Awaited before mount: Sentry's Vue integration must be installed
  // before the app renders, otherwise it warns and misses early errors.
  const Sentry = await import('@sentry/vue')
  Sentry.init({
    app,
    dsn: sentryDsn,
    environment: import.meta.env.MODE,
    tracesSampleRate: 0.1,
    integrations: [Sentry.browserTracingIntegration({ router })],
  })
}

app.use(router)
app.mount('#app')
