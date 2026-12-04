// Extrait en JSON les données pures du prototype de référence (défis, Terre 2046, Nouakchott, missions).
// Usage : node tools/extract-engine-data.mjs [chemin-du-projet-de-référence]
// Le projet de référence est lu seulement ; aucun fichier n'y est écrit. Ce script n'est jamais chargé par le site.
import { readFileSync, writeFileSync, existsSync } from 'node:fs'
import { createRequire } from 'node:module'
import { resolve, dirname } from 'node:path'
import vm from 'node:vm'

const root = resolve(process.argv[2] ?? new URL('../.tmp-reference', import.meta.url).pathname)
const ts = createRequire(resolve(root, 'package.json'))('typescript')
const cache = new Map()

function resolveModule(spec, fromDir) {
  const base = spec.startsWith('@/') ? resolve(root, spec.slice(2)) : resolve(fromDir, spec)
  for (const candidate of [base, `${base}.ts`, `${base}/index.ts`]) {
    if (existsSync(candidate) && candidate.endsWith('.ts')) return candidate
  }
  throw new Error(`Module introuvable : ${spec}`)
}

function load(file) {
  if (cache.has(file)) return cache.get(file).exports
  const js = ts.transpileModule(readFileSync(file, 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
  }).outputText
  const module = { exports: {} }
  cache.set(file, module)
  const require = (spec) => load(resolveModule(spec, dirname(file)))
  vm.runInNewContext(js, { module, exports: module.exports, require }, { filename: file })
  return module.exports
}

const challenges = load(resolve(root, 'lib/challenge-data.ts'))
const earth = load(resolve(root, 'components/earth/earth-data.ts'))
const earthLogic = load(resolve(root, 'components/earth/earth-logic.ts'))
const nk = load(resolve(root, 'lib/nouakchott-data.ts'))
const nkEngine = load(resolve(root, 'lib/nouakchott-engine.ts'))
const lab = load(resolve(root, 'components/lab/lab-missions.ts'))
const engine = load(resolve(root, 'lib/future-engine.ts'))

const out = {
  challenges: challenges.CHALLENGES,
  earth: { regions: earth.REGIONS, nav: earthLogic.REGION_NAV, eras: earthLogic.ERA_LABEL },
  nouakchott: {
    themes: nk.NK_THEMES,
    futureLabel: nk.FUTURE_LABEL,
    futureSubtitle: nk.FUTURE_SUBTITLE,
    presets: nkEngine.PLAN_PRESETS,
    hints: nkEngine.INVESTMENT_HINTS,
    assumptions: nkEngine.ASSUMPTIONS,
  },
  lab: { missions: lab.LAB_MISSIONS, presets: engine.PRESETS, assumptions: engine.ASSUMPTIONS },
}

// Contours des terres émergées (Natural Earth 1:110m, domaine public, via world-atlas) pour le globe PHP.
const requireRef = createRequire(resolve(root, 'package.json'))
const topojson = requireRef('topojson-client')
const atlas = JSON.parse(readFileSync(requireRef.resolve('world-atlas/land-110m.json'), 'utf8'))
const land = topojson.feature(atlas, atlas.objects.land)
const rings = []
for (const f of land.features ?? [land]) {
  const g = f.geometry
  const polys = g.type === 'Polygon' ? [g.coordinates] : g.coordinates
  for (const poly of polys) for (const ring of poly) {
    if (ring.length < 4) continue
    rings.push(ring.map(([lon, lat]) => [Math.round(lon * 10) / 10, Math.round(lat * 10) / 10]))
  }
}
writeFileSync(new URL('../app/Data/land.json', import.meta.url), JSON.stringify(rings))
console.log(`OK — ${rings.length} contours de terres, ${rings.reduce((n, r) => n + r.length, 0)} points.`)

const target = new URL('../app/Data/engine.json', import.meta.url)
writeFileSync(target, `${JSON.stringify(out, null, 2)}\n`)
console.log(`OK — ${out.challenges.length} défis, ${out.earth.regions.length} régions, ${out.nouakchott.themes.length} thèmes Nouakchott, ${out.lab.missions.length} missions.`)
