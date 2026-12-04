import { createRequire } from 'node:module'
import { mkdir, writeFile } from 'node:fs/promises'

const require = createRequire('/home/eboubekrine/Downloads/chronos-2046/package.json')
const { chromium } = require('@playwright/test')

const label = process.argv[2] || 'measurement'
const targets = [
  { name: 'php', base: process.env.CHRONOS_PHP_URL || 'http://127.0.0.1:8100' },
  { name: 'next', base: process.env.CHRONOS_NEXT_URL || 'http://127.0.0.1:3000' },
]
const routes = ['/', '/musee', '/salles/gaia', '/exposition/grande-muraille-verte', '/labo', '/terre', '/nouakchott-2046', '/capsule', '/passeport', '/final']
const profiles = {
  desktop: { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 },
  mobile: { viewport: { width: 390, height: 844 }, deviceScaleFactor: 1, isMobile: true },
}
const browser = await chromium.launch({ headless: true })
const records = []

function median(values) {
  const sorted = [...values].sort((a, b) => a - b)
  return sorted[Math.floor(sorted.length / 2)]
}

for (const target of targets) {
  for (const [profile, options] of Object.entries(profiles)) {
    for (const route of routes) {
      const samples = []
      for (let run = 0; run < 3; run++) {
        const context = await browser.newContext({ ...options, reducedMotion: 'reduce' })
        const page = await context.newPage()
        await page.addInitScript(() => {
          window.__chronosVitals = { lcp: 0, cls: 0 }
          new PerformanceObserver((list) => {
            const entries = list.getEntries()
            window.__chronosVitals.lcp = entries.at(-1)?.startTime || 0
          }).observe({ type: 'largest-contentful-paint', buffered: true })
          new PerformanceObserver((list) => {
            for (const entry of list.getEntries()) {
              if (!entry.hadRecentInput) window.__chronosVitals.cls += entry.value
            }
          }).observe({ type: 'layout-shift', buffered: true })
        })
        const response = await page.goto(target.base + route, { waitUntil: 'networkidle', timeout: 45_000 })
        await page.waitForTimeout(250)
        const metrics = await page.evaluate(() => {
          const navigation = performance.getEntriesByType('navigation')[0]
          const resources = performance.getEntriesByType('resource')
          const scriptResources = resources.filter((entry) => entry.initiatorType === 'script' || /\.m?js(?:\?|$)/.test(entry.name))
          return {
            requestCount: resources.length + 1,
            transferredBytes: navigation.transferSize + resources.reduce((sum, entry) => sum + entry.transferSize, 0),
            decodedBytes: navigation.decodedBodySize + resources.reduce((sum, entry) => sum + entry.decodedBodySize, 0),
            javascriptBytes: scriptResources.reduce((sum, entry) => sum + entry.transferSize, 0),
            javascriptRequests: scriptResources.length,
            ttfbMs: navigation.responseStart - navigation.requestStart,
            domContentLoadedMs: navigation.domContentLoadedEventEnd,
            loadMs: navigation.loadEventEnd,
            lcpMs: window.__chronosVitals.lcp,
            cls: window.__chronosVitals.cls,
          }
        })
        samples.push({ status: response?.status() || 0, ...metrics })
        await context.close()
      }
      const numericKeys = Object.keys(samples[0]).filter((key) => key !== 'status')
      const aggregate = { status: samples[0].status }
      for (const key of numericKeys) aggregate[key] = median(samples.map((sample) => sample[key]))
      records.push({ target: target.name, profile, route, ...aggregate })
    }
  }
}

await browser.close()
const summary = {}
for (const target of targets) {
  summary[target.name] = {}
  for (const profile of Object.keys(profiles)) {
    const selection = records.filter((row) => row.target === target.name && row.profile === profile)
    summary[target.name][profile] = {
      pages: selection.length,
      transferredBytesMedian: median(selection.map((row) => row.transferredBytes)),
      javascriptBytesMedian: median(selection.map((row) => row.javascriptBytes)),
      requestCountMedian: median(selection.map((row) => row.requestCount)),
      ttfbMsMedian: median(selection.map((row) => row.ttfbMs)),
      lcpMsMedian: median(selection.map((row) => row.lcpMs)),
      clsMedian: median(selection.map((row) => row.cls)),
      loadMsMedian: median(selection.map((row) => row.loadMs)),
    }
  }
}

const report = { label, date: new Date().toISOString(), method: 'median of 3 cold local Chromium navigations per route', routes, summary, records }
await mkdir(new URL('../artifacts/final/', import.meta.url), { recursive: true })
await writeFile(new URL(`../artifacts/final/performance-${label}.json`, import.meta.url), JSON.stringify(report, null, 2))
console.log(JSON.stringify(summary, null, 2))
