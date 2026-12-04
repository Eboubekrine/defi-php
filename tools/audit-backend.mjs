import { createRequire } from 'node:module'
import { writeFile } from 'node:fs/promises'

const require = createRequire('/home/eboubekrine/Downloads/chronos-2046/package.json')
const { chromium } = require('@playwright/test')
const base = process.env.CHRONOS_URL || 'http://127.0.0.1:8100'
const browser = await chromium.launch({ headless: true })
const failures = []
const checks = []
const check = (ok, label) => { checks.push({ ok, label }); if (!ok) failures.push(label) }
const text = async (page) => (await page.locator('body').innerText()).replaceAll(/\s+/g, ' ')

const contextA = await browser.newContext()
const contextB = await browser.newContext()
const pageA = await contextA.newPage()
const pageB = await contextB.newPage()

// Deux visiteurs anonymes ont des jetons distincts et un état isolé.
await pageA.goto(`${base}/exposition/grande-muraille-verte`)
await pageB.goto(`${base}/passeport`)
const cookiesA = await contextA.cookies()
const cookiesB = await contextB.cookies()
const visitorA = cookiesA.find((c) => c.name === 'chronos_visitor')?.value
const visitorB = cookiesB.find((c) => c.name === 'chronos_visitor')?.value
check(Boolean(visitorA && visitorB && visitorA !== visitorB && visitorA.length === 64), 'Identifiants visiteurs aléatoires et distincts')

await pageA.locator('input[value="correct"]').check()
await pageA.getByRole('button', { name: 'Valider et restaurer' }).click()
await pageA.goto(`${base}/passeport`)
check((await text(pageA)).includes('01/20'), 'Progression persistée pour le visiteur A')
await pageB.reload()
check((await text(pageB)).includes('00/20'), 'Progression isolée pour le visiteur B')

// Nouvelle instance navigateur avec les mêmes cookies : progression retrouvée.
const savedA = await contextA.storageState()
const resumed = await browser.newContext({ storageState: savedA })
const resumedPage = await resumed.newPage()
await resumedPage.goto(`${base}/passeport`)
check((await text(resumedPage)).includes('01/20'), 'Progression retrouvée dans une nouvelle visite navigateur')

// CSRF absent ou falsifié : aucune écriture.
const csrfRejected = await contextB.request.post(`${base}/capsule`, {
  maxRedirects: 0,
  form: { action: 'capsule', problem: 'x', innovation: 'y', commitment: 'z', csrf_token: 'invalid' },
})
check(csrfRejected.status() === 403, 'Soumission sans jeton CSRF refusée en 403')

// Données invalides : validation serveur, même si les attributs HTML sont contournés.
await pageB.goto(`${base}/capsule`)
const csrfB = await pageB.locator('input[name="csrf_token"]').inputValue()
const invalid = await contextB.request.post(`${base}/capsule`, {
  maxRedirects: 0,
  form: { action: 'capsule', return: '/capsule', csrf_token: csrfB, problem: '', innovation: '', commitment: '' },
})
check(invalid.status() === 303, 'Données capsule invalides traitées sans erreur serveur')
await pageB.goto(`${base}/capsule`)
check(!(await text(pageB)).includes('Message reçu par le futur'), 'Capsule invalide non enregistrée')

// XSS stockée comme texte puis échappée au rendu ; aucune balise script créée.
await pageB.getByLabel('01 · Le problème que je refuse d’oublier').fill('<script>window.pwned=1</script>')
await pageB.getByLabel('02 · L’innovation que j’espère voir naître').fill('Innovation')
await pageB.getByLabel('03 · Mon engagement dès aujourd’hui').fill('Action')
await pageB.getByRole('button', { name: 'Sceller ma capsule' }).click()
check(await pageB.locator('script').count() === 0, 'Contenu capsule XSS rendu uniquement comme texte')
check((await text(pageB)).includes('<script>window.pwned=1</script>'), 'Texte hostile conservé sans exécution')

// Soumission répétée : le seuil capsule produit 429.
const contextC = await browser.newContext()
const pageC = await contextC.newPage()
await pageC.goto(`${base}/capsule`)
const csrfC = await pageC.locator('input[name="csrf_token"]').inputValue()
let lastStatus = 0
for (let i = 0; i < 6; i++) {
  const response = await contextC.request.post(`${base}/capsule`, {
    maxRedirects: 0,
    form: { action: 'capsule', return: '/capsule', csrf_token: csrfC, problem: '', innovation: '', commitment: '' },
  })
  lastStatus = response.status()
}
check(lastStatus === 429, 'Limitation des soumissions répétées active')

// Suppression complète, rotation et impossibilité de rejouer l’ancien identifiant.
await pageA.goto(`${base}/passeport`)
await pageA.getByText('Réinitialiser mon parcours').click()
await pageA.getByRole('button', { name: 'Tout effacer' }).click()
check((await text(pageA)).includes('00/20'), 'Suppression complète visible immédiatement')
const rotatedToken = (await contextA.cookies()).find((c) => c.name === 'chronos_visitor')?.value
check(rotatedToken !== visitorA, 'Identifiant anonyme renouvelé après suppression')
const replay = await browser.newContext({ storageState: savedA })
const replayPage = await replay.newPage()
await replayPage.goto(`${base}/passeport`)
check((await text(replayPage)).includes('00/20'), 'Ancien identifiant supprimé impossible à rejouer')

await Promise.all([contextA.close(), contextB.close(), contextC.close(), resumed.close(), replay.close()])
await browser.close()
await writeFile(new URL('../artifacts/audit/backend-browser-report.json', import.meta.url), JSON.stringify({ checks, failures }, null, 2))
console.log(`${checks.length} contrôles backend navigateur, ${failures.length} échec(s).`)
if (failures.length) { console.error(failures.join('\n')); process.exit(1) }
