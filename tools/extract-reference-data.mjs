import { readFileSync, writeFileSync, mkdirSync } from 'node:fs'
import { createRequire } from 'node:module'
import { resolve } from 'node:path'
import vm from 'node:vm'

const referenceRoot = resolve(process.argv[2] ?? new URL('../../chronos-2046', import.meta.url).pathname)
const requireFromReference = createRequire(resolve(referenceRoot, 'package.json'))
const ts = requireFromReference('typescript')
const sourcePath = resolve(referenceRoot, 'lib/museum-data.ts')
const source = readFileSync(sourcePath, 'utf8')
const js = ts.transpileModule(source, {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
}).outputText
const module = { exports: {} }
vm.runInNewContext(js, { module, exports: module.exports }, { filename: sourcePath })
const { ROOMS, ARCHIVES, HUMAN_STORIES, TEXT_STORIES } = module.exports

mkdirSync(new URL('../app/', import.meta.url), { recursive: true })
writeFileSync(
  new URL('../app/museum.json', import.meta.url),
  `${JSON.stringify({ rooms: ROOMS, archives: ARCHIVES, humanStories: HUMAN_STORIES, textStories: TEXT_STORIES }, null, 2)}\n`,
)
