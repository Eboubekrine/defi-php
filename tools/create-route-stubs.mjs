import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'

const root = resolve(new URL('../public', import.meta.url).pathname)
const data = JSON.parse(readFileSync(new URL('../app/museum.json', import.meta.url), 'utf8'))
const routes = [
  'musee', 'flux', 'labo', 'terre', 'archives-humaines', 'capsule', 'passeport', 'final',
  'catalogue', 'batisseurs', 'nouakchott-2046', 'inexistante',
  ...data.rooms.map((room) => `salles/${room.slug}`),
  ...data.archives.map((archive) => `exposition/${archive.id}`),
]
for (const route of routes) {
  const directory = resolve(root, route)
  const depth = route.split('/').length
  mkdirSync(directory, { recursive: true })
  writeFileSync(resolve(directory, 'index.php'), `<?php\nrequire dirname(__DIR__, ${depth}) . '/index.php';\n`)
}
