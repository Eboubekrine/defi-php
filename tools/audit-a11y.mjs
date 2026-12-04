import { createRequire } from 'node:module'
import { readFile, writeFile } from 'node:fs/promises'

const require = createRequire('/home/eboubekrine/Downloads/chronos-2046/package.json')
const { chromium } = require('@playwright/test')
const AxeBuilder = require('@axe-core/playwright').default
const data = JSON.parse(await readFile(new URL('../app/museum.json', import.meta.url), 'utf8'))
const base = process.env.CHRONOS_URL || 'http://127.0.0.1:8100'
const routes = ['/', '/musee', '/flux', '/labo', '/terre', '/archives-humaines', '/capsule', '/passeport', '/final', '/catalogue', '/batisseurs', '/nouakchott-2046', ...data.rooms.map((r) => `/salles/${r.slug}`), ...data.archives.map((a) => `/exposition/${a.id}`)]
const browser = await chromium.launch({ headless: true })
const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' })
const page = await context.newPage()
const results = []
for (const route of routes) {
  await page.goto(base + route, { waitUntil: 'domcontentloaded' })
  const audit = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze()
  results.push({ route, violations: audit.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length, targets: v.nodes.map((n) => n.target) })) })
}
await browser.close()
await writeFile(new URL('../artifacts/audit/accessibility-report.json', import.meta.url), JSON.stringify(results, null, 2))
const violations = results.flatMap((r) => r.violations.map((v) => ({ route: r.route, ...v })))
console.log(`${routes.length} pages analysées, ${violations.length} violation(s) WCAG automatisée(s).`)
for (const v of violations) console.log(`${v.impact ?? 'unknown'} ${v.id} ${v.route} (${v.nodes} nœud(s))`)
if (violations.some((v) => v.impact === 'critical' || v.impact === 'serious')) process.exit(1)
