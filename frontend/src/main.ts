import { mount } from 'svelte'
import './app.css'
import App from './App.svelte'
import { registerServiceWorker } from './lib/pwa'

const target = document.getElementById('app')

if (!target) {
  throw new Error('Elemen #app tidak ditemukan.')
}

const app = mount(App, { target })

registerServiceWorker()

export default app
