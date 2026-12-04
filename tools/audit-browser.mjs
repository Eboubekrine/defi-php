import { createRequire } from 'node:module'
import { readFile, mkdir, writeFile } from 'node:fs/promises'

const require = createRequire('/home/eboubekrine/Downloads/chronos-2046/package.json')
const { chromium } = require('@playwright/test')
const data = JSON.parse(await readFile(new URL('../app/museum.json', import.meta.url), 'utf8'))
const base = process.env.CHRONOS_URL || 'http://127.0.0.1:8100'
const staticRoutes = ['/', '/musee', '/flux', '/labo', '/terre', '/archives-humaines', '/capsule', '/passeport', '/final', '/catalogue', '/batisseurs', '/nouakchott-2046', '/inexistante']
const routes = [...staticRoutes, ...data.rooms.map((r) => `/salles/${r.slug}`), ...data.archives.map((a) => `/exposition/${a.id}`)]
const profiles = {
  desktop: { width: 1440, height: 900 },
  tablet: { width: 768, height: 1024 },
  mobile: { width: 390, height: 844 },
  narrow: { width: 320, height: 640 },
}
const failures = []
const checks = []
const browser = await chromium.launch({ headless: true })

function check(ok, label, details = '') {
  checks.push({ ok, label, details })
  if (!ok) failures.push(`${label}${details ? ` — ${details}` : ''}`)
}

// Toutes les routes et tous les liens, dans un contexte sans progression.
{
  const context = await browser.newContext({ viewport: profiles.desktop, reducedMotion: 'reduce' })
  const page = await context.newPage()
  const links = new Set()
  for (const route of routes) {
    const errors = []
    page.removeAllListeners('console')
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()) })
    const response = await page.goto(base + route, { waitUntil: 'networkidle' })
    const expected = route === '/inexistante' ? 404 : 200
    check(response?.status() === expected, `HTTP ${route}`, String(response?.status()))
    check(route === '/inexistante' || errors.length === 0, `Console ${route}`, errors.join(' | '))
    check(await page.locator('script').count() === 0, `Sans script ${route}`)
    check(await page.locator('button[type="button"]').count() === 0, `Aucun bouton inerte ${route}`)
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    check(overflow <= 1, `Pas de débordement desktop ${route}`, String(overflow))
    for (const href of await page.locator('a[href]').evaluateAll((nodes) => nodes.map((n) => n.getAttribute('href')))) {
      if (href?.startsWith('/')) links.add(href.split('#')[0].split('?')[0])
    }
  }
  for (const href of links) {
    const response = await context.request.get(base + href)
    check(href === '/inexistante' || response.status() < 400, `Lien interne ${href}`, String(response.status()))
  }
  await context.close()
}

// Responsive complet : toutes les pages en mobile, représentatives en tablette/narrow.
for (const [name, viewport] of Object.entries(profiles)) {
  const context = await browser.newContext({ viewport, reducedMotion: 'reduce' })
  const page = await context.newPage()
  const selection = name === 'mobile' ? routes : name === 'desktop' ? routes : ['/', '/musee', '/salles/gaia', '/exposition/grande-muraille-verte', '/flux', '/labo', '/terre', '/capsule', '/passeport', '/catalogue', '/final']
  for (const route of selection) {
    await page.goto(base + route, { waitUntil: 'domcontentloaded' })
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    check(overflow <= 1, `Pas de débordement ${name} ${route}`, String(overflow))
  }
  await context.close()
}

// Parcours fonctionnel complet dans une même session.
{
  const context = await browser.newContext({ viewport: profiles.desktop, reducedMotion: 'reduce' })
  const page = await context.newPage()
  for (const room of data.rooms) await page.goto(`${base}/salles/${room.slug}`)
  for (const archive of data.archives) {
    await page.goto(`${base}/exposition/${archive.id}`)
    await page.locator('input[value="correct"]').check()
    await page.getByRole('button', { name: 'Valider et restaurer' }).click()
    check((await page.locator('body').innerText()).includes('Mémoire reconnectée'), `Défi restauré ${archive.id}`)
  }
  await page.goto(`${base}/passeport`)
  check((await page.locator('body').innerText()).includes('20/20'), 'Passeport à 20/20')
  check((await page.locator('body').innerText()).includes('6/6 salles visitées'), 'Six salles suivies')
  await page.goto(`${base}/final`)
  check((await page.locator('body').innerText()).toLocaleLowerCase('fr').includes('musée entièrement restauré'), 'Épilogue complet débloqué')

  await page.goto(`${base}/labo`)
  await page.getByRole('button', { name: 'Équilibré', exact: true }).click()
  check((await page.locator('.allocation').innerText()).includes('0/100 restantes'), 'Preset Future Lab totalise 100')
  await page.getByRole('button', { name: 'Enregistrer ce futur' }).click()
  check((await page.locator('body').innerText()).includes('Votre futur pédagogique a été enregistré'), 'Future Lab enregistré')
  await page.getByRole('button', { name: 'Vérifier ma répartition' }).first().click()
  check((await page.locator('body').innerText()).match(/Mission (réussie|non validée)/) !== null, 'Défi Future Lab évalué')
  await page.goto(`${base}/labo#nouakchott`)
  await page.getByRole('button', { name: 'Plan équilibré' }).click()
  check((await page.locator('.nk-budget').innerText()).includes('100/100'), 'Preset Nouakchott totalise 100')
  await page.getByRole('button', { name: 'Valider mon plan' }).click()
  check((await page.locator('body').innerText()).includes('Plan Nouakchott 2046 validé'), 'Mission Nouakchott enregistrée')

  await page.goto(`${base}/capsule`)
  await page.getByLabel('01 · Le problème que je refuse d’oublier').fill('Préserver une planète habitable')
  await page.getByLabel('02 · L’innovation que j’espère voir naître').fill('Une énergie propre accessible')
  await page.getByLabel('03 · Mon engagement dès aujourd’hui').fill('Agir localement')
  await page.getByLabel('04 · Signature').fill('Audit CHRONOS')
  await page.getByRole('button', { name: 'Sceller ma capsule' }).click()
  check((await page.locator('body').innerText()).includes('Message reçu par le futur'), 'Capsule scellée')

  await page.goto(`${base}/catalogue?q=muraille&status=historique&room=gaia`)
  check(await page.locator('.catalogue-grid > a').count() === 1, 'Catalogue recherche et filtres')
  await context.close()
}

await browser.close()
await mkdir(new URL('../artifacts/audit/', import.meta.url), { recursive: true })
await writeFile(new URL('../artifacts/audit/browser-report.json', import.meta.url), JSON.stringify({ date: new Date().toISOString(), checks, failures }, null, 2))
console.log(`${checks.length} contrôles, ${failures.length} échec(s).`)
if (failures.length) {
  console.error(failures.join('\n'))
  process.exit(1)
}
