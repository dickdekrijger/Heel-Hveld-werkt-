// Logt in op de oude backoffice en bewaart de sessie in state.json (niet committen!).
// Gebruik: HHW_U=... HHW_P=... node login.cjs
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext();
  const p = await ctx.newPage();
  await p.goto('https://heelhardinxveldwerkt.nl/beheer/login', { waitUntil: 'networkidle' });
  await p.fill('input[type=email]', process.env.HHW_U);
  await p.fill('input[type=password]', process.env.HHW_P);
  await p.click('button[type=submit]');
  await p.waitForTimeout(4000);
  await ctx.storageState({ path: process.env.STATE_FILE || __dirname + '/state.json' });
  console.log('Ingelogd:', p.url());
  await b.close();
})();
