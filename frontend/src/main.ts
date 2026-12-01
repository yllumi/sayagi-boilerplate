import Framework7 from 'framework7/bundle'
import Framework7Svelte from 'framework7-svelte'
import { mount } from 'svelte'
import './app.css'
import App from './App.svelte'
import { registerServiceWorker } from './lib/pwa'

// Framework7 must know about the Svelte router adapter before <App> mounts.
Framework7.use(Framework7Svelte)

const target = document.getElementById('app')

if (!target) {
  throw new Error('Elemen #app tidak ditemukan.')
}

const app = mount(App, { target })

registerServiceWorker()

export default app
