// Génère tests/fixtures/reference-engines.json à partir des moteurs TypeScript de référence,
// pour vérifier que les ports PHP produisent exactement les mêmes résultats.
// Usage : node tools/generate-engine-fixtures.mjs [chemin-du-projet-de-référence]
import { readFileSync, writeFileSync, existsSync, mkdirSync } from 'node:fs'
import { createRequire } from 'node:module'
import { resolve, dirname } from 'node:path'
import vm from 'node:vm'

const root = resolve(process.argv[2] ?? new URL('../.tmp-reference', import.meta.url).pathname)
const ts = createRequire(resolve(root, 'package.json'))('typescript')
const cache = new Map()
const resolveModule = (spec, fromDir) => {
  const base = spec.startsWith('@/') ? resolve(root, spec.slice(2)) : resolve(fromDir, spec)
  for (const c of [base, `${base}.ts`]) if (existsSync(c) && c.endsWith('.ts')) return c
  throw new Error(spec)
}
const load = (file) => {
  if (cache.has(file)) return cache.get(file).exports
  const js = ts.transpileModule(readFileSync(file, 'utf8'), { compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 } }).outputText
  const module = { exports: {} }
  cache.set(file, module)
  vm.runInNewContext(js, { module, exports: module.exports, require: (s) => load(resolveModule(s, dirname(file))) }, { filename: file })
  return module.exports
}
const fe = load(resolve(root, 'lib/future-engine.ts'))
const nk = load(resolve(root, 'lib/nouakchott-engine.ts'))
const lm = load(resolve(root, 'components/lab/lab-missions.ts'))
const ch = load(resolve(root, 'lib/challenges.ts'))
const data = load(resolve(root, 'lib/challenge-data.ts'))

// Générateur pseudo-aléatoire déterministe pour des répartitions variées.
let s = 2046
const rnd = () => ((s = (s * 1103515245 + 12345) % 2147483648) / 2147483648)
const split = (keys) => {
  const cuts = keys.slice(1).map(() => Math.floor(rnd() * 21) * 5).sort((a, b) => a - b)
  const bounds = [0, ...cuts.map((c) => Math.min(100, c)), 100]
  return Object.fromEntries(keys.map((k, i) => [k, bounds[i + 1] - bounds[i]]))
}
const labCases = [...fe.PRESETS.map((p) => ({ ...p.alloc })), { ...fe.ZERO_ALLOC }, { sante: 0, education: 0, energie: 0, eau: 0, tech: 100, env: 0 }]
for (let i = 0; i < 25; i++) labCases.push(split([...fe.LEVER_KEYS]))
const nkCases = nk.PLAN_PRESETS.map((p) => ({ ...p.plan }))
for (let i = 0; i < 25; i++) nkCases.push(split([...nk.INVESTMENT_KEYS]))

const out = {
  lab: labCases.map((a) => {
    const sim = fe.simulate(a)
    return { alloc: a, indicators: sim.indicators.map((i) => ({ key: i.key, value: i.value, level: i.level, penalty: i.penalty, tradeoff: i.tradeoff })), notes: sim.notes,
      missions: lm.LAB_MISSIONS.map((m) => { const e = lm.evaluateMission(m, a); return { id: m.id, met: e.met, feedback: e.feedback } }) }
  }),
  nouakchott: nkCases.map((p) => {
    const r = nk.simulatePlan(p)
    return { plan: p, dimensions: r.value.dimensions.map((d) => ({ key: d.key, value: d.value, level: d.level, capped: d.capped, explanation: d.explanation })), notes: r.value.notes, floodRisk: r.value.floodRisk }
  }),
  challenges: data.CHALLENGES.map((c) => ({ id: c.id, correct: ch.correctAnswer(c), empty: ch.evaluate(c, ch.emptyAnswer(c)) })),
}
mkdirSync(new URL('../tests/fixtures/', import.meta.url), { recursive: true })
writeFileSync(new URL('../tests/fixtures/reference-engines.json', import.meta.url), JSON.stringify(out, null, 1))
console.log(`OK — ${out.lab.length} cas Future Lab, ${out.nouakchott.length} cas Nouakchott, ${out.challenges.length} défis.`)
