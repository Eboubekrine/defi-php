import { createRequire } from 'node:module'
import { mkdir } from 'node:fs/promises'

const require = createRequire('/home/eboubekrine/Downloads/chronos-2046/package.json')
const { chromium } = require('@playwright/test')
const base = process.env.CHRONOS_URL || 'http://127.0.0.1:8100'
const out = new URL('../artifacts/audit/screenshots/', import.meta.url)
const routes = ['/', '/musee', '/salles/gaia', '/salles/humania', '/exposition/grande-muraille-verte', '/flux', '/labo', '/terre', '/archives-humaines', '/capsule', '/passeport', '/final', '/catalogue', '/batisseurs', '/nouakchott-2046', '/inexistante']
const profiles = { desktop: { width: 1440, height: 900 }, tablet: { width: 768, height: 1024 }, mobile: { width: 390, height: 844 } }
await mkdir(out, { recursive: true })
const browser = await chromium.launch({ headless: true })
for (const [name, viewport] of Object.entries(profiles)) {
  const context = await browser.newContext({ viewport, reducedMotion: 'reduce' })
  const page = await context.newPage()
  for (const route of routes) {
    await page.goto(base + route, { waitUntil: 'networkidle' })
    const slug = route === '/' ? 'home' : route.slice(1).replaceAll('/', '_')
    await page.screenshot({ path: new URL(`${name}_${slug}.png`, out).pathname, fullPage: true, animations: 'disabled' })
  }
  await context.close()
}
await browser.close()
console.log(`${routes.length * Object.keys(profiles).length} captures générées.`)
